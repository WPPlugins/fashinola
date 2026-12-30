<?php
/**
 * Account connection status, cached from the Fashinola API.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

use Fashinola\Api\ApiException;
use Fashinola\Api\ConnectionClient;
use Fashinola\Installation\InstallationIdentity;
use Fashinola\Installation\RegistrationService;
use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Reads connection, subscription, and credit state.
 *
 * The API remains authoritative. A failed request does not mark the account disconnected.
 */
class ConnectionStatus {

	const CACHE = 'fashinola_connection_status';

	const CACHE_TTL = 300;

	/**
	 * @param bool $force Skip the cache.
	 * @return array<string, mixed>
	 */
	public static function get( $force = false ) {
		$base = self::base_view();

		if ( ! RegistrationService::is_plugin_installation_linked() ) {
			$base['state'] = Settings::has_api_token_key() ? 'registered' : 'not_registered';
			return self::decorate( $base );
		}

		if ( ! $force ) {
			$cached = get_transient( self::CACHE );

			if ( is_array( $cached ) && isset( $cached['state'] ) ) {
				$cached = self::hydrate_live_credits( $cached );
				return self::decorate( $cached );
			}
		}

		try {
			$status = ( new ConnectionClient() )->status();
		} catch ( ApiException $exception ) {
			return self::failure_view( $base, $exception );
		}

		if ( empty( $status['connected'] ) ) {
			$was_connected = AccountStore::is_connected();
			AccountStore::clear();
			$base['state'] = $was_connected ? 'disconnected' : 'registered';
			self::remember( $base );

			return self::decorate( $base );
		}

		$base['state']              = 'connected';
		$base['account_email']      = self::email_from_account( isset( $status['account'] ) ? $status['account'] : null );
		$base['email_confirmed']    = self::email_confirmed_from_account( isset( $status['account'] ) ? $status['account'] : null );
		$base['connected_site_url'] = self::url_value( isset( $status['site_url'] ) ? $status['site_url'] : '' );
		$base['connected_at']       = self::text_value( isset( $status['connected_at'] ) ? $status['connected_at'] : '' );

		try {
			$base = self::merge_account( $base, ( new ConnectionClient() )->account() );
		} catch ( ApiException $exception ) {
			if ( self::is_unavailable( $exception ) ) {
				$base                = self::overlay_stored( $base );
				$base['state']       = 'api_unavailable';
				$base['preserved']   = true;

				return self::decorate( $base );
			}

			if ( 'fashinola_not_connected' === $exception->get_error_code() ) {
				AccountStore::clear();
				$base['state'] = 'disconnected';
				self::remember( $base );

				return self::decorate( $base );
			}
		}

		if ( self::is_subscription_inactive( $base ) ) {
			$base['state'] = 'subscription_inactive';
		}

		AccountStore::save( $base );
		self::remember( $base );

		return self::decorate( $base );
	}

	/**
	 * @return void
	 */
	public static function forget_cache() {
		delete_transient( self::CACHE );
	}

	/**
	 * @param array<string, mixed> $base    Status fields.
	 * @param array<string, mixed> $account Account payload.
	 * @return array<string, mixed>
	 */
	public static function merge_account( array $base, array $account ) {
		$email = self::email_from_account( isset( $account['account'] ) ? $account['account'] : null );

		if ( '' !== $email ) {
			$base['account_email'] = $email;
		}

		if ( isset( $account['account'] ) && is_array( $account['account'] ) ) {
			$confirmed = self::email_confirmed_from_account( $account['account'] );
			if ( null !== $confirmed ) {
				$base['email_confirmed'] = $confirmed;
			}
		}

		if ( isset( $account['site'] ) && is_array( $account['site'] ) ) {
			if ( ! empty( $account['site']['url'] ) ) {
				$base['connected_site_url'] = self::url_value( $account['site']['url'] );
			}

			if ( isset( $account['site']['status'] ) && 'revoked' === sanitize_key( (string) $account['site']['status'] ) ) {
				$base['state'] = 'revoked';
			}
		}

		if ( isset( $account['subscription'] ) && is_array( $account['subscription'] ) ) {
			$base['plan']                  = self::text_value( isset( $account['subscription']['plan'] ) ? $account['subscription']['plan'] : '' );
			$base['subscription_status']   = sanitize_key( isset( $account['subscription']['status'] ) ? (string) $account['subscription']['status'] : '' );
		}

		if ( isset( $account['credits'] ) && is_array( $account['credits'] ) ) {
			$resolved = self::resolve_credit_balance( $account['credits'] );
			if ( null !== $resolved ) {
				$base['credits'] = $resolved;
			}
		}

		return $base;
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function base_view() {
		return array(
			'state'                 => 'registered',
			'account_email'         => '',
			'email_confirmed'       => null,
			'connected_site_url'    => '',
			'plan'                  => '',
			'subscription_status'   => '',
			'credits'               => null,
			'connected_at'          => '',
			'preserved'             => false,
		);
	}

	/**
	 * @param array<string, mixed> $view Remote or local fields.
	 * @return array<string, mixed>
	 */
	private static function decorate( array $view ) {
		$state = isset( $view['state'] ) ? (string) $view['state'] : 'registered';

		$view['state']               = $state;
		$view['site_url']            = SiteContext::site_url();
		$view['admin_email']         = SiteContext::admin_email();
		$view['registration_status'] = ( Settings::has_api_token_key() || RegistrationService::is_plugin_installation_linked() ) ? 'registered' : 'not_registered';
		$view['show_connect']        = in_array( $state, array( 'not_registered', 'registered', 'disconnected', 'revoked', 'token_invalid' ), true );
		$view['show_disconnect']     = in_array( $state, array( 'connected', 'subscription_inactive' ), true ) || ( 'api_unavailable' === $state && AccountStore::is_connected() );
		$view['show_retry']          = in_array( $state, array( 'api_unavailable', 'token_invalid' ), true );
		$view['installation_uuid']   = InstallationIdentity::has_installation_uuid() ? InstallationIdentity::get_installation_uuid() : '';

		return $view;
	}

	/**
	 * @param array<string, mixed> $base       Local view.
	 * @param ApiException         $exception  API failure.
	 * @return array<string, mixed>
	 */
	private static function failure_view( array $base, ApiException $exception ) {
		$code = $exception->get_error_code();

		if ( 'fashinola_token_invalid' === $code || 'fashinola_missing_token' === $code ) {
			$base['state'] = 'token_invalid';
		} elseif ( 'fashinola_installation_revoked' === $code ) {
			$base['state'] = 'revoked';
		} else {
			$base['state']     = 'api_unavailable';
			$base['preserved'] = true;
		}

		$base = self::overlay_stored( $base );

		if ( 'api_unavailable' === $base['state'] ) {
			self::remember( $base, 60 );
		}

		return self::decorate( $base );
	}

	/**
	 * @param array<string, mixed> $base View fields.
	 * @return array<string, mixed>
	 */
	private static function overlay_stored( array $base ) {
		$stored = AccountStore::get();

		foreach ( array( 'account_email', 'email_confirmed', 'connected_site_url', 'plan', 'subscription_status', 'credits', 'connected_at' ) as $key ) {
			if ( ( ! isset( $base[ $key ] ) || '' === $base[ $key ] || null === $base[ $key ] ) && isset( $stored[ $key ] ) && '' !== $stored[ $key ] && null !== $stored[ $key ] ) {
				$base[ $key ] = $stored[ $key ];
			}
		}

		return $base;
	}

	/**
	 * @param array<string, mixed> $view View fields.
	 * @param int                  $ttl  Cache lifetime in seconds.
	 * @return void
	 */
	private static function remember( array $view, $ttl = self::CACHE_TTL ) {
		set_transient( self::CACHE, $view, $ttl );
	}

	/**
	 * @param ApiException $exception API failure.
	 * @return bool
	 */
	private static function is_unavailable( ApiException $exception ) {
		return 'fashinola_api_unavailable' === $exception->get_error_code() || $exception->get_status_code() >= 500;
	}

	/**
	 * @param array<string, mixed> $view View fields.
	 * @return bool
	 */
	private static function is_subscription_inactive( array $view ) {
		if ( isset( $view['state'] ) && 'revoked' === $view['state'] ) {
			return false;
		}

		$status = isset( $view['subscription_status'] ) ? (string) $view['subscription_status'] : '';

		if ( '' === $status || in_array( $status, array( 'active', 'trialing', 'trial' ), true ) ) {
			return false;
		}

		return true;
	}

	/**
	 * @param mixed $account Account object from the API.
	 * @return string
	 */
	/**
	 * Credit balance can change on Fashinola.com without WordPress knowing (email confirm, purchase).
	 * Never serve a stale credits figure from the 5-minute status cache.
	 *
	 * @param array<string, mixed> $view Cached or partial view.
	 * @return array<string, mixed>
	 */
	private static function hydrate_live_credits( array $view ) {
		$state = isset( $view['state'] ) ? (string) $view['state'] : '';

		if ( ! in_array( $state, array( 'connected', 'subscription_inactive', 'api_unavailable' ), true ) ) {
			return $view;
		}

		try {
			$payload = ( new ConnectionClient() )->credits();
			$view    = self::merge_account( $view, is_array( $payload ) ? $payload : array() );
			self::remember( $view, 60 );
			AccountStore::save( $view );
		} catch ( ApiException $exception ) {
			// Keep cached credits when the API is unreachable.
		}

		return $view;
	}

	/**
	 * @param array<string, mixed> $credits Credit object from the API.
	 * @return int|null
	 */
	private static function resolve_credit_balance( array $credits ) {
		if ( isset( $credits['spendable'] ) && is_numeric( $credits['spendable'] ) ) {
			return max( 0, (int) $credits['spendable'] );
		}

		if ( isset( $credits['available'] ) && is_numeric( $credits['available'] ) ) {
			return max( 0, (int) $credits['available'] );
		}

		if ( isset( $credits['remaining'] ) && is_numeric( $credits['remaining'] ) ) {
			$remaining = max( 0, (int) $credits['remaining'] );
			$reserved  = isset( $credits['reserved'] ) && is_numeric( $credits['reserved'] )
				? max( 0, (int) $credits['reserved'] )
				: 0;

			return max( 0, $remaining - $reserved );
		}

		return null;
	}

	/**
	 * @param mixed $account Account object from the API.
	 * @return string
	 */
	private static function email_from_account( $account ) {
		if ( ! is_array( $account ) || empty( $account['email'] ) || ! is_string( $account['email'] ) ) {
			return '';
		}

		$email = sanitize_email( $account['email'] );

		return is_email( $email ) ? $email : '';
	}

	/**
	 * @param mixed $account Account object from the API.
	 * @return bool|null Null when the API does not expose confirmation state.
	 */
	private static function email_confirmed_from_account( $account ) {
		if ( ! is_array( $account ) || ! array_key_exists( 'email_confirmed', $account ) ) {
			return null;
		}

		return ! empty( $account['email_confirmed'] );
	}

	/**
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function text_value( $value ) {
		$value = sanitize_text_field( (string) $value );

		if ( strlen( $value ) > 80 ) {
			return substr( $value, 0, 80 );
		}

		return $value;
	}

	/**
	 * @param mixed $value Raw URL.
	 * @return string
	 */
	private static function url_value( $value ) {
		$url = esc_url_raw( (string) $value );

		return is_string( $url ) ? untrailingslashit( $url ) : '';
	}
}
