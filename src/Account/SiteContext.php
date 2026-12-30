<?php
/**
 * Site values sent with Fashinola account connection requests.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

use Fashinola\Api\ApiEnvironment;
use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the public site URL, admin email, and OAuth callback URL.
 */
class SiteContext {

	/**
	 * Public site URL for the current request.
	 *
	 * @return string
	 */
	public static function site_url() {
		$url = untrailingslashit( home_url() );

		/**
		 * Filter the site URL sent to the Fashinola account connection API.
		 *
		 * @param string $url Untrailed home URL.
		 */
		$url = apply_filters( 'fashinola_connection_site_url', $url );

		return is_string( $url ) ? untrailingslashit( $url ) : '';
	}

	/**
	 * Site URL previously registered with Fashinola, falling back to the current home URL.
	 *
	 * @return string
	 */
	public static function registered_site_url() {
		$stored = Settings::get( 'registered_site_url' );

		if ( is_string( $stored ) && '' !== $stored ) {
			return untrailingslashit( $stored );
		}

		return self::site_url();
	}

	/**
	 * Site URL sent with account connection requests.
	 *
	 * Development may move between local hosts; production keeps the stored value.
	 *
	 * @return string
	 */
	public static function connection_site_url() {
		if ( ApiEnvironment::ENV_DEVELOPMENT === ApiEnvironment::resolve() ) {
			return self::site_url();
		}

		return self::registered_site_url();
	}

	/**
	 * Whether the live home URL differs from the address stored after registration.
	 *
	 * @return bool
	 */
	public static function registered_site_url_differs() {
		$current    = strtolower( self::site_url() );
		$registered = strtolower( self::registered_site_url() );

		return '' !== $current && '' !== $registered && $current !== $registered;
	}

	/**
	 * Administrator email sent during installation registration.
	 *
	 * @return string
	 */
	public static function admin_email() {
		$admin_email = get_option( 'admin_email' );

		if ( is_string( $admin_email ) ) {
			$email = sanitize_email( $admin_email );

			if ( is_email( $email ) ) {
				return $email;
			}
		}

		$stored = Settings::get( 'register_email' );

		if ( is_string( $stored ) && is_email( $stored ) ) {
			return $stored;
		}

		return '';
	}

	/**
	 * Exact WordPress callback URL for the authorization redirect.
	 *
	 * @return string
	 */
	public static function redirect_uri() {
		$uri = rest_url( 'fashinola/v1/oauth/callback' );

		/**
		 * Filter the OAuth callback URL registered with Fashinola.
		 *
		 * @param string $uri REST callback URL.
		 */
		$uri = apply_filters( 'fashinola_connection_redirect_uri', $uri );

		return is_string( $uri ) ? $uri : '';
	}

	/**
	 * Whether the callback URL uses the pretty REST route the API accepts.
	 *
	 * @param string $uri Callback URL.
	 * @return bool
	 */
	public static function redirect_uri_is_supported( $uri ) {
		$uri = (string) $uri;

		if ( '' === $uri || false !== strpos( $uri, 'rest_route=' ) ) {
			return false;
		}

		return false !== strpos( $uri, '/wp-json/fashinola/v1/oauth/callback' );
	}
}
