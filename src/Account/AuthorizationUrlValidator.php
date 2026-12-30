<?php
/**
 * Validates authorization URLs before the browser is redirected.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

use Fashinola\Api\ApiEnvironment;

defined( 'ABSPATH' ) || exit;

/**
 * Allows only Fashinola account-connection URLs.
 */
class AuthorizationUrlValidator {

	/**
	 * @param string $url Candidate authorization URL.
	 * @return string|\WP_Error Sanitized URL.
	 */
	public static function validate( $url ) {
		return self::validate_path( $url, '/connect/authorize' );
	}

	/**
	 * @param string $url Candidate portal URL.
	 * @return string|\WP_Error
	 */
	public static function validate_portal( $url ) {
		return self::validate_path( $url, '/connect/portal' );
	}

	/**
	 * @param string $url  Candidate URL.
	 * @param string $path Required connect path.
	 * @return string|\WP_Error
	 */
	private static function validate_path( $url, $required_path ) {
		$url = self::rewrite_internal_host_for_browser( trim( (string) $url ), $required_path );

		if ( '' === $url || strlen( $url ) > 2048 ) {
			return self::rejected();
		}

		if ( preg_match( '/[\s\\\\@]/', $url ) ) {
			return self::rejected();
		}

		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) ) {
			return self::rejected();
		}

		if ( ! empty( $parts['fragment'] ) ) {
			return self::rejected();
		}

		$scheme   = strtolower( (string) $parts['scheme'] );
		$host     = strtolower( (string) $parts['host'] );
		$url_path = isset( $parts['path'] ) ? (string) $parts['path'] : '';

		if ( ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) {
			return self::rejected();
		}

		if ( $required_path !== untrailingslashit( $url_path ) ) {
			return self::rejected();
		}

		if ( ! self::scheme_is_allowed( $scheme, $host ) ) {
			return self::rejected();
		}

		if ( ! self::host_is_allowed( $host ) ) {
			return self::rejected();
		}

		if ( isset( $parts['port'] ) && ! self::port_is_allowed( $host, (int) $parts['port'], $scheme ) ) {
			return self::rejected();
		}

		$validated = esc_url_raw( $url );

		if ( '' === $validated ) {
			return self::rejected();
		}

		$checked = wp_parse_url( $validated );

		if ( ! is_array( $checked ) || empty( $checked['host'] ) || ! self::host_is_allowed( strtolower( (string) $checked['host'] ) ) ) {
			return self::rejected();
		}

		/**
		 * Filter whether an authorization URL may be used for the browser redirect.
		 *
		 * @param bool   $allowed Whether the URL passed validation.
		 * @param string $url     Sanitized URL.
		 */
		$allowed = apply_filters( 'fashinola_authorization_url_allowed', true, $validated );

		if ( ! $allowed ) {
			return self::rejected();
		}

		return $validated;
	}

	/**
	 * Replace the configured API host with the development browser address.
	 *
	 * The path and query from the API response are kept. The host comes from
	 * FASHINOLA_PUBLIC_BASE_URL, not from the remote payload.
	 *
	 * @param string $url Authorization URL returned by the API.
	 * @return string
	 */
	private static function rewrite_internal_host_for_browser( $url, $required_path ) {
		if ( ApiEnvironment::ENV_DEVELOPMENT !== ApiEnvironment::resolve() ) {
			return $url;
		}

		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) || ! empty( $parts['fragment'] ) ) {
			return $url;
		}

		$path = isset( $parts['path'] ) ? untrailingslashit( (string) $parts['path'] ) : '';

		if ( $required_path !== $path || ! self::is_configured_api_host( strtolower( (string) $parts['host'] ) ) ) {
			return $url;
		}

		$origin = self::public_origin();

		if ( '' === $origin ) {
			return $url;
		}

		$query = isset( $parts['query'] ) ? (string) $parts['query'] : '';
		$url   = $origin . $required_path;

		if ( '' !== $query ) {
			$url .= '?' . $query;
		}

		return $url;
	}

	/**
	 * Scheme, host, and port of the development browser address.
	 *
	 * @return string
	 */
	private static function public_origin() {
		$parts = wp_parse_url( ApiEnvironment::get_public_base_url() );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		$scheme = strtolower( (string) $parts['scheme'] );
		$host   = strtolower( (string) $parts['host'] );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) {
			return '';
		}

		$origin = $scheme . '://' . $host;

		if ( ! empty( $parts['port'] ) ) {
			$port = (int) $parts['port'];

			if ( $port < 1 || $port > 65535 ) {
				return '';
			}

			$origin .= ':' . $port;
		}

		return $origin;
	}

	/**
	 * @return \WP_Error
	 */
	private static function rejected() {
		return new \WP_Error(
			'fashinola_authorization_url_rejected',
			__( 'Fashinola returned an authorization address that cannot be used.', 'fashinola' ),
			array( 'status' => 502 )
		);
	}

	/**
	 * @param string $scheme URL scheme.
	 * @param string $host   URL host.
	 * @return bool
	 */
	private static function scheme_is_allowed( $scheme, $host ) {
		if ( 'https' === $scheme ) {
			return true;
		}

		if ( 'http' !== $scheme || ApiEnvironment::ENV_DEVELOPMENT !== ApiEnvironment::resolve() ) {
			return false;
		}

		return self::is_configured_api_host( $host ) || self::is_configured_public_host( $host );
	}

	/**
	 * Whether a browser may be sent to this host.
	 *
	 * @param string $host URL host.
	 * @return bool
	 */
	public static function allows_redirect_host( $host ) {
		$host = strtolower( trim( (string) $host ) );

		if ( '' === $host || 1 !== preg_match( '/^[a-z0-9.-]+$/', $host ) ) {
			return false;
		}

		return self::host_is_allowed( $host );
	}

	/**
	 * @param string $host URL host.
	 * @return bool
	 */
	private static function host_is_allowed( $host ) {
		return self::is_fashinola_host( $host )
			|| self::is_configured_api_host( $host )
			|| self::is_configured_public_host( $host );
	}

	/**
	 * @param string $host URL host.
	 * @return bool
	 */
	private static function is_configured_public_host( $host ) {
		if ( ApiEnvironment::ENV_DEVELOPMENT !== ApiEnvironment::resolve() ) {
			return false;
		}

		$public_host = wp_parse_url( ApiEnvironment::get_public_base_url(), PHP_URL_HOST );

		return is_string( $public_host ) && strtolower( $public_host ) === $host;
	}

	/**
	 * @param string $host URL host.
	 * @return bool
	 */
	private static function is_fashinola_host( $host ) {
		if ( 'fashinola.com' === $host || 'www.fashinola.com' === $host ) {
			return true;
		}

		$suffix = '.fashinola.com';
		$length = strlen( $suffix );

		return strlen( $host ) > $length && substr( $host, -$length ) === $suffix;
	}

	/**
	 * @param string $host URL host.
	 * @param int    $port URL port.
	 * @return bool
	 */
	private static function configured_public_port_matches( $host, $port ) {
		if ( ApiEnvironment::ENV_DEVELOPMENT !== ApiEnvironment::resolve() ) {
			return false;
		}

		$parts = wp_parse_url( ApiEnvironment::get_public_base_url() );

		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['port'] ) ) {
			return false;
		}

		return strtolower( (string) $parts['host'] ) === $host && (int) $parts['port'] === $port;
	}

	/**
	 * @param string $host URL host.
	 * @return bool
	 */
	private static function is_configured_api_host( $host ) {
		$api_host = wp_parse_url( ApiEnvironment::get_base_url(), PHP_URL_HOST );

		return is_string( $api_host ) && strtolower( $api_host ) === $host;
	}

	/**
	 * @param string $host   URL host.
	 * @param int    $port   URL port.
	 * @param string $scheme URL scheme.
	 * @return bool
	 */
	private static function port_is_allowed( $host, $port, $scheme ) {
		if ( $port < 1 || $port > 65535 ) {
			return false;
		}

		if ( 'https' === $scheme && 443 === $port ) {
			return true;
		}

		if ( 'http' === $scheme && 80 === $port ) {
			return true;
		}

		if ( self::configured_public_port_matches( $host, $port ) ) {
			return true;
		}

		$parts = wp_parse_url( ApiEnvironment::get_base_url() );

		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['port'] ) ) {
			return false;
		}

		return strtolower( (string) $parts['host'] ) === $host && (int) $parts['port'] === $port;
	}
}
