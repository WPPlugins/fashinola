<?php
/**
 * WordPress-side Fashinola account connection flow.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

use Fashinola\Api\ApiEnvironment;
use Fashinola\Api\ApiException;
use Fashinola\Api\ConnectionClient;
use Fashinola\Installation\InstallationIdentity;
use Fashinola\Installation\RegistrationService;
use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Starts, completes, and removes an account connection for the current installation.
 */
class ConnectionService {

	/**
	 * Create an authorization request and return the Fashinola URL.
	 *
	 * @return string
	 * @throws ApiException When the installation or authorization request is not usable.
	 */
	public static function begin() {
		self::register_for_account_connection();
		self::assert_callback_is_usable();

		$existing = self::reusable_authorization();

		if ( is_string( $existing ) ) {
			return $existing;
		}

		$pkce    = Pkce::generate();
		$state   = bin2hex( random_bytes( 32 ) );
		$binding = BrowserBinding::generate();
		$uuid    = InstallationIdentity::get_installation_uuid();
		$redirect = SiteContext::redirect_uri();

		PendingAuthorization::store(
			array(
				'state'                 => $state,
				'code_verifier'         => $pkce['code_verifier'],
				'installation_uuid'     => $uuid,
				'redirect_uri'          => $redirect,
				'authorization_url'     => '',
				'browser_binding_hash'  => BrowserBinding::hash( $binding ),
				'created_at'            => time(),
				'expires_at'            => time() + 600,
				'user_id'               => function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0,
			)
		);

		try {
			$response = ( new ConnectionClient() )->authorize(
				array(
					'installation_uuid'     => $uuid,
					'site_url'              => SiteContext::connection_site_url(),
					'admin_email'           => SiteContext::admin_email(),
					'redirect_uri'          => $redirect,
					'state'                 => $state,
					'code_challenge'        => $pkce['code_challenge'],
					'code_challenge_method' => 'S256',
				)
			);
		} catch ( ApiException $exception ) {
			PendingAuthorization::delete();
			throw $exception;
		}

		$url = AuthorizationUrlValidator::validate( $response['authorization_url'] );

		if ( is_wp_error( $url ) ) {
			PendingAuthorization::delete();

			throw new ApiException(
				esc_html( $url->get_error_message() ),
				'fashinola_authorization_url_rejected',
				502
			);
		}

		$pending                      = PendingAuthorization::get();
		$pending                      = is_array( $pending ) ? $pending : array();
		$pending['authorization_url'] = $url;
		$pending['expires_at']        = time() + (int) $response['expires_in'];
		PendingAuthorization::store( $pending );
		BrowserBinding::issue( $binding );

		return $url;
	}

	/**
	 * Exchange a callback code after the state and browser binding match.
	 *
	 * @param string $code    Authorization code.
	 * @param string $state   OAuth state.
	 * @param string $binding Browser binding token.
	 * @return array<string, mixed>
	 * @throws ApiException When validation or the token exchange fails.
	 */
	public static function complete( $code, $state, $binding ) {
		$code  = self::sanitize_code( $code );
		$state = self::sanitize_state( $state );

		if ( '' === $code || '' === $state ) {
			throw new ApiException(
				esc_html__( 'The connection attempt could not be verified. Start it again from Fashinola settings.', 'fashinola' ),
				'fashinola_invalid_state',
				400
			);
		}

		$pending = self::require_matching_pending( $state, $binding );

		if ( ! PendingAuthorization::consume( $state ) ) {
			throw new ApiException(
				esc_html__( 'This connection link was already used. Start the connection again.', 'fashinola' ),
				'fashinola_authorization_replayed',
				400
			);
		}

		$payload = ( new ConnectionClient() )->exchange(
			array(
				'grant_type'         => 'authorization_code',
				'code'               => $code,
				'code_verifier'      => (string) $pending['code_verifier'],
				'installation_uuid'  => (string) $pending['installation_uuid'],
				'state'              => $state,
			)
		);

		AccountStore::save( self::account_from_payload( $payload ) );
		ConnectionStatus::forget_cache();
		ConnectionStatus::get( true );
		BrowserBinding::clear();

		return $payload;
	}

	/**
	 * Cancel a callback that came back without an authorization code.
	 *
	 * Pending authorization and the browser-binding cookie are cleared only after
	 * the callback proves the original state, installation, and browser binding.
	 *
	 * @param string $error   Provider error code.
	 * @param string $state   OAuth state.
	 * @param string $binding Browser binding token.
	 * @return void
	 * @throws ApiException When the callback cannot be verified.
	 */
	public static function cancel( $error, $state, $binding ) {
		unset( $error );

		$state = self::sanitize_state( $state );

		if ( '' === $state ) {
			throw new ApiException(
				esc_html__( 'The connection attempt could not be verified. Start it again from Fashinola settings.', 'fashinola' ),
				'fashinola_invalid_state',
				400
			);
		}

		self::require_matching_pending( $state, $binding );

		if ( ! PendingAuthorization::consume( $state ) ) {
			throw new ApiException(
				esc_html__( 'This connection link was already used. Start the connection again.', 'fashinola' ),
				'fashinola_authorization_replayed',
				400
			);
		}

		BrowserBinding::clear();
	}

	/**
	 * Confirm that a callback belongs to the pending authorization for this browser.
	 *
	 * Invalid callbacks leave the pending record and browser-binding cookie in place.
	 *
	 * @param string $state   OAuth state.
	 * @param string $binding Browser binding token.
	 * @return array<string, mixed>
	 * @throws ApiException When the callback cannot be verified.
	 */
	private static function require_matching_pending( $state, $binding ) {
		$pending = PendingAuthorization::get();

		if ( ! is_array( $pending ) ) {
			throw new ApiException(
				esc_html__( 'This connection link is no longer valid. Start it again from Fashinola settings.', 'fashinola' ),
				'fashinola_invalid_state',
				400
			);
		}

		if ( ! self::equals( (string) $pending['state'], $state ) ) {
			throw new ApiException(
				esc_html__( 'The connection attempt could not be verified. Start it again from Fashinola settings.', 'fashinola' ),
				'fashinola_invalid_state',
				400
			);
		}

		if ( ! self::equals( (string) $pending['installation_uuid'], InstallationIdentity::get_installation_uuid() ) ) {
			throw new ApiException(
				esc_html__( 'The connection attempt could not be verified. Start it again from Fashinola settings.', 'fashinola' ),
				'fashinola_invalid_state',
				400
			);
		}

		if ( ! self::equals( (string) $pending['browser_binding_hash'], BrowserBinding::hash( $binding ) ) ) {
			throw new ApiException(
				esc_html__( 'The connection attempt could not be verified. Start it again from Fashinola settings.', 'fashinola' ),
				'fashinola_invalid_state',
				400
			);
		}

		if ( (int) $pending['expires_at'] < time() ) {
			PendingAuthorization::consume( $state );

			throw new ApiException(
				esc_html__( 'The connection request expired. Start it again from Fashinola settings.', 'fashinola' ),
				'fashinola_authorization_expired',
				400
			);
		}

		return $pending;
	}

	/**
	 * Disconnect the Fashinola account and keep the installation registration.
	 *
	 * @return void
	 * @throws ApiException When Fashinola cannot confirm the disconnect.
	 */
	public static function disconnect() {
		self::assert_installation_ready();

		try {
			( new ConnectionClient() )->disconnect();
		} catch ( ApiException $exception ) {
			if ( 'fashinola_not_connected' !== $exception->get_error_code() ) {
				throw $exception;
			}
		}

		AccountStore::clear();
		PendingAuthorization::delete();
		ConnectionStatus::forget_cache();
		BrowserBinding::clear();
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function refresh() {
		ConnectionStatus::forget_cache();

		return ConnectionStatus::get( true );
	}

	/**
	 * Register this installation when the merchant clicks Connect Account.
	 *
	 * @return void
	 * @throws ApiException When the installation cannot be registered.
	 */
	private static function register_for_account_connection() {
		InstallationIdentity::ensure_identifiers();

		if ( ! Settings::has_api_token_key() || '1' === (string) get_option( RegistrationService::NEEDS_REGISTRATION_OPTION, '0' ) ) {
			RegistrationService::maybe_register();
		}

		if ( ! RegistrationService::is_plugin_installation_linked() ) {
			RegistrationService::ensure_plugin_installation();
		}

		RegistrationService::sync_development_site_if_needed();

		self::assert_installation_ready();
	}

	/**
	 * @return void
	 * @throws ApiException When this site has not been registered yet.
	 */
	private static function assert_installation_ready() {
		if ( ! InstallationIdentity::has_installation_uuid() || ! Settings::has_api_token_key() ) {
			throw new ApiException(
				esc_html__( 'This site is not registered with Fashinola yet. Try again in a few minutes.', 'fashinola' ),
				'fashinola_not_registered',
				400
			);
		}
	}

	/**
	 * @return void
	 * @throws ApiException When the callback URL cannot be registered.
	 */
	private static function assert_callback_is_usable() {
		$redirect = SiteContext::redirect_uri();

		if ( ! SiteContext::redirect_uri_is_supported( $redirect ) ) {
			throw new ApiException(
				esc_html__( 'Account connection needs pretty permalinks so WordPress can use the Fashinola callback address.', 'fashinola' ),
				'fashinola_permalinks_required',
				400
			);
		}

		$scheme = wp_parse_url( $redirect, PHP_URL_SCHEME );

		if ( 'https' !== $scheme && ApiEnvironment::ENV_DEVELOPMENT !== ApiEnvironment::resolve() ) {
			throw new ApiException(
				esc_html__( 'Account connection needs an HTTPS callback address on this site.', 'fashinola' ),
				'fashinola_https_required',
				400
			);
		}
	}

	/**
	 * @return string|null
	 */
	private static function reusable_authorization() {
		$pending = PendingAuthorization::get();

		if ( ! is_array( $pending ) || empty( $pending['authorization_url'] ) ) {
			return null;
		}

		if ( (int) $pending['expires_at'] <= time() || ( time() - (int) $pending['created_at'] ) > 15 ) {
			return null;
		}

		if ( ! self::equals( (string) $pending['installation_uuid'], InstallationIdentity::get_installation_uuid() ) ) {
			return null;
		}

		$url = AuthorizationUrlValidator::validate( $pending['authorization_url'] );

		return is_wp_error( $url ) ? null : $url;
	}

	/**
	 * @param array<string, mixed> $payload Token response.
	 * @return array<string, mixed>
	 */
	private static function account_from_payload( array $payload ) {
		$view = ConnectionStatus::merge_account(
			array(
				'state'               => 'connected',
				'account_email'       => '',
				'connected_site_url'  => '',
				'plan'                => '',
				'subscription_status' => '',
				'credits'             => null,
				'connected_at'        => '',
			),
			$payload
		);

		if ( ! empty( $payload['connected_at'] ) ) {
			$view['connected_at'] = sanitize_text_field( (string) $payload['connected_at'] );
		}

		return $view;
	}

	/**
	 * @param mixed $code Authorization code.
	 * @return string
	 */
	private static function sanitize_code( $code ) {
		$code = trim( (string) $code );

		if ( strlen( $code ) < 16 || strlen( $code ) > 512 || 1 !== preg_match( '/^[A-Za-z0-9\-._~]+$/', $code ) ) {
			return '';
		}

		return $code;
	}

	/**
	 * @param mixed $state OAuth state.
	 * @return string
	 */
	private static function sanitize_state( $state ) {
		$state = strtolower( trim( (string) $state ) );

		if ( 1 !== preg_match( '/^[a-f0-9]{64}$/', $state ) ) {
			return '';
		}

		return $state;
	}

	/**
	 * @param string $known Expected value.
	 * @param string $given Provided value.
	 * @return bool
	 */
	private static function equals( $known, $given ) {
		if ( strlen( $known ) !== strlen( $given ) ) {
			return false;
		}

		return hash_equals( $known, $given );
	}
}
