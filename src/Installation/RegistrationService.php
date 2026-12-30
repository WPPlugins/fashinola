<?php
/**
 * Registers this site with the API after the merchant clicks Connect Account.
 *
 * @package Fashinola
 */

namespace Fashinola\Installation;

use Fashinola\Account\SiteContext;
use Fashinola\Api\ApiEnvironment;
use Fashinola\Api\ApiException;
use Fashinola\Api\InstallationRegistrationClient;
use Fashinola\Api\SiteChallengeClient;
use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the site with the installation API token.
 *
 * Connect Account calls POST /api/v1/plugin/register. That response is the only
 * credential stored in api_token_key. Account connection and generations send
 * that token. POST /api/v1/register is a separate device flow and is not called here.
 */
class RegistrationService {

	/**
	 * Option flag set on activation until Connect Account finishes registration.
	 */
	const NEEDS_REGISTRATION_OPTION = 'fashinola_needs_api_registration';

	/**
	 * Transient key to avoid hammering the API after failures.
	 */
	const BACKOFF_TRANSIENT = 'fashinola_register_backoff';

	/**
	 * Backoff duration in seconds after a failed registration attempt.
	 */
	const BACKOFF_SECONDS = 900;

	/**
	 * Last registration error message for admin display (no secrets).
	 */
	const LAST_ERROR_OPTION = 'fashinola_register_last_error';

	/**
	 * Set after POST /api/v1/plugin/register succeeds for this installation UUID.
	 */
	const INSTALLATION_LINKED_OPTION = 'fashinola_plugin_installation_linked';

	/**
	 * Mark registration as required without contacting the API.
	 *
	 * @return void
	 */
	public static function prepare_for_registration_attempt() {
		delete_transient( self::BACKOFF_TRANSIENT );
		delete_option( self::LAST_ERROR_OPTION );
		update_option( self::NEEDS_REGISTRATION_OPTION, '1', false );
	}

	/**
	 * Register the installation when Connect Account runs and no token is stored,
	 * or when activation marked registration as pending.
	 *
	 * @return bool True when the installation token is stored after this call.
	 */
	public static function maybe_register() {
		$pending = '1' === get_option( self::NEEDS_REGISTRATION_OPTION, '0' );

		if ( Settings::has_api_token_key() && ! $pending ) {
			delete_option( self::LAST_ERROR_OPTION );
			return true;
		}

		if ( ! $pending && get_transient( self::BACKOFF_TRANSIENT ) ) {
			return false;
		}

		return self::perform_register();
	}

	/**
	 * POST /plugin/register and store the installation token it returns.
	 *
	 * @return bool
	 */
	private static function perform_register() {
		InstallationIdentity::ensure_identifiers();

		self::log_registration_attempt();

		try {
			self::sync_plugin_installation( Settings::get_api_token_key() );
		} catch ( ApiException $exception ) {
			$pending = '1' === get_option( self::NEEDS_REGISTRATION_OPTION, '0' );

			if ( ! $pending ) {
				set_transient( self::BACKOFF_TRANSIENT, '1', self::BACKOFF_SECONDS );
			}

			update_option( self::LAST_ERROR_OPTION, $exception->getMessage(), false );
			self::log_registration_failure( $exception );
			return false;
		}

		if ( Settings::has_api_token_key() ) {
			delete_option( self::NEEDS_REGISTRATION_OPTION );
			delete_option( self::LAST_ERROR_OPTION );
			delete_transient( self::BACKOFF_TRANSIENT );

			/**
			 * Fires after the plugin stored the installation token from POST /plugin/register.
			 *
			 * @param string $installation_uuid Installation UUID stored for this site.
			 */
			do_action( 'fashinola_after_api_registration', InstallationIdentity::get_installation_uuid() );
		}

		return Settings::has_api_token_key();
	}

	/**
	 * Link this site to a Fashinola installation record when that link is missing.
	 *
	 * The installation UUID is reused. The token returned by plugin registration
	 * is stored as api_token_key.
	 *
	 * @return bool
	 * @throws ApiException When the installation cannot be linked.
	 */
	public static function ensure_plugin_installation() {
		if ( self::is_plugin_installation_linked() ) {
			return true;
		}

		return self::sync_plugin_installation( Settings::get_api_token_key() );
	}

	/**
	 * Refresh the API installation record when a development store changes address.
	 *
	 * @return bool True when no sync was needed or the API accepted the update.
	 * @throws ApiException When registration fails.
	 */
	public static function sync_development_site_if_needed() {
		if ( ApiEnvironment::ENV_DEVELOPMENT !== ApiEnvironment::resolve() ) {
			return true;
		}

		if ( ! self::is_plugin_installation_linked() || ! Settings::has_api_token_key() ) {
			return true;
		}

		if ( ! SiteContext::registered_site_url_differs() ) {
			return true;
		}

		return self::sync_plugin_installation( Settings::get_api_token_key() );
	}

	/**
	 * POST /plugin/register and store the installation token from the response.
	 *
	 * A stored token is signed and sent so a repeat call keeps that credential.
	 * A missing or rejected token is replaced only after this site publishes a
	 * one-time challenge and the API reads it back.
	 *
	 * @param string $current_token Installation token already stored on this site.
	 * @return bool
	 * @throws ApiException When the installation cannot be linked.
	 */
	private static function sync_plugin_installation( $current_token ) {
		InstallationIdentity::ensure_identifiers();

		$uuid = InstallationIdentity::get_installation_uuid();

		if ( '' === $uuid ) {
			throw new ApiException(
				esc_html__( 'This site does not have a Fashinola installation identifier yet.', 'fashinola' ),
				'fashinola_not_registered',
				400
			);
		}

		$current_token = trim( (string) $current_token );
		$result        = null;

		if ( '' !== $current_token ) {
			try {
				$result = ( new InstallationRegistrationClient() )->register( self::registration_payload( $current_token ) );
			} catch ( ApiException $exception ) {
				if ( ! self::should_recover_with_site_proof( $exception ) ) {
					throw $exception;
				}
				$result = null;
			}
		}

		if ( ! is_array( $result ) ) {
			$result = self::register_with_site_proof();
		}

		self::store_registration_result( $result );

		return true;
	}

	/**
	 * @param string $current_token Token already stored on this site. Empty when proving the site.
	 * @param string $challenge_id  Challenge id from POST /plugin/register-challenge.
	 * @return array<string, mixed>
	 */
	private static function registration_payload( $current_token, $challenge_id = '' ) {
		$device_id = Settings::get( 'client_device_id' );
		$device_id = is_string( $device_id ) ? trim( $device_id ) : '';
		$site_url  = SiteContext::site_url();
		$payload   = array(
			'installation_uuid'   => InstallationIdentity::get_installation_uuid(),
			'site_url'            => $site_url,
			'home_url'            => $site_url,
			'admin_email'         => SiteContext::admin_email(),
			'plugin_version'      => (string) FASHINOLA_VERSION,
			'environment'         => ApiEnvironment::resolve(),
			'woocommerce_version' => defined( 'WC_VERSION' ) ? (string) WC_VERSION : '',
			'client_device_id'    => $device_id,
		);

		$current_token = trim( (string) $current_token );
		if ( '' !== $current_token ) {
			$payload['api_token'] = $current_token;
		}

		$challenge_id = trim( (string) $challenge_id );
		if ( '' !== $challenge_id ) {
			$payload['challenge_id'] = $challenge_id;
		}

		return $payload;
	}

	/**
	 * Publish a challenge on this site, then ask the API to read it.
	 *
	 * @return array{installation_uuid: string, api_token: string, token_aligned: bool}
	 * @throws ApiException When the site cannot be verified.
	 */
	private static function register_with_site_proof() {
		$site_url  = SiteContext::site_url();
		$issued    = ( new SiteChallengeClient() )->request( $site_url );
		SiteProof::store( $issued['challenge'] );

		try {
			return ( new InstallationRegistrationClient() )->register(
				self::registration_payload( '', $issued['challenge_id'] )
			);
		} finally {
			SiteProof::clear();
		}
	}

	/**
	 * A rejected token can be replaced by proving this site still controls the URL.
	 *
	 * @param ApiException $exception Registration failure.
	 * @return bool
	 */
	private static function should_recover_with_site_proof( ApiException $exception ) {
		return in_array(
			$exception->get_error_code(),
			array(
				'site_proof_required',
				'invalid_token',
				'invalid_signature',
			),
			true
		);
	}

	/**
	 * @param array{installation_uuid: string, api_token: string, token_aligned: bool} $result Registration response.
	 * @return void
	 */
	private static function store_registration_result( array $result ) {
		$settings                        = Settings::all();
		$settings['installation_uuid']   = $result['installation_uuid'];
		$settings['registered_site_url'] = SiteContext::site_url();
		$settings['api_token_key']       = $result['api_token'];
		Settings::update( $settings );
		update_option( self::INSTALLATION_LINKED_OPTION, '1', false );
	}

	/**
	 * Whether this site has already completed installation registration.
	 *
	 * @return bool
	 */
	public static function is_plugin_installation_linked() {
		return '1' === (string) get_option( self::INSTALLATION_LINKED_OPTION, '0' )
			&& InstallationIdentity::has_installation_uuid()
			&& Settings::has_api_token_key();
	}

	/**
	 * Log that a register request is about to be sent (no secrets).
	 *
	 * @return void
	 */
	private static function log_registration_attempt() {
		if ( ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		$enabled = (bool) apply_filters(
			'fashinola_log_registration_attempts',
			ApiEnvironment::ENV_DEVELOPMENT === ApiEnvironment::resolve()
			|| ( defined( 'WP_DEBUG' ) && WP_DEBUG )
		);

		if ( ! $enabled ) {
			return;
		}

		wc_get_logger()->info(
			'Sending Fashinola API register request.',
			array(
				'source'   => 'fashinola',
				'base_url' => ApiEnvironment::get_base_url(),
			)
		);
	}

	/**
	 * @param ApiException $exception Registration failure.
	 * @return void
	 */
	private static function log_registration_failure( ApiException $exception ) {
		if ( ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		/**
		 * Filter whether registration failures are logged.
		 *
		 * @param bool $enabled Default follows WP_DEBUG.
		 */
		$enabled = (bool) apply_filters(
			'fashinola_log_registration_failures',
			ApiEnvironment::ENV_DEVELOPMENT === ApiEnvironment::resolve()
			|| ( defined( 'WP_DEBUG' ) && WP_DEBUG )
		);

		if ( ! $enabled ) {
			return;
		}

		wc_get_logger()->warning(
			'Fashinola API registration failed.',
			array(
				'source' => 'fashinola',
				'code'   => $exception->get_error_code(),
				'error'  => $exception->getMessage(),
			)
		);
	}
}
