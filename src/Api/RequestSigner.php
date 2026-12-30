<?php
/**
 * Signs outbound Fashinola API calls with the installation token.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

defined( 'ABSPATH' ) || exit;

/**
 * HMAC-SHA256 over timestamp, method, path, and the raw body.
 *
 * The installation API token is the key. The API rejects a missing or stale signature.
 */
class RequestSigner {

	const HEADER_TIMESTAMP = 'X-Fashinola-Timestamp';

	const HEADER_SIGNATURE = 'X-Fashinola-Signature';

	/**
	 * @param string $token  Installation API token.
	 * @param string $method HTTP method.
	 * @param string $url    Absolute request URL.
	 * @param string $body   Raw body that will be sent. Empty for GET.
	 * @return array<string, string>
	 */
	public static function headers( $token, $method, $url, $body ) {
		$token = trim( (string) $token );
		if ( '' === $token ) {
			return array();
		}

		$timestamp = (string) time();
		$signature = self::sign( $token, $timestamp, (string) $method, self::path_from_url( (string) $url ), (string) $body );

		return array(
			self::HEADER_TIMESTAMP => $timestamp,
			self::HEADER_SIGNATURE => $signature,
		);
	}

	/**
	 * @param string $token     Installation API token.
	 * @param string $timestamp Unix seconds.
	 * @param string $method    HTTP method.
	 * @param string $path      Path and query.
	 * @param string $body      Raw body.
	 * @return string
	 */
	public static function sign( $token, $timestamp, $method, $path, $body ) {
		$canonical = $timestamp . "\n" . strtoupper( (string) $method ) . "\n" . $path . "\n" . hash( 'sha256', (string) $body );

		return hash_hmac( 'sha256', $canonical, (string) $token );
	}

	/**
	 * @param string $url Absolute URL.
	 * @return string
	 */
	public static function path_from_url( $url ) {
		$parts = wp_parse_url( (string) $url );
		$path  = '/';

		if ( is_array( $parts ) && ! empty( $parts['path'] ) ) {
			$path = (string) $parts['path'];
		}

		if ( '' === $path || '/' !== $path[0] ) {
			$path = '/' . ltrim( $path, '/' );
		}

		if ( 0 === strpos( $path, '/index.php/' ) ) {
			$path = substr( $path, strlen( '/index.php' ) );
		}

		if ( is_array( $parts ) && ! empty( $parts['query'] ) ) {
			$path .= '?' . $parts['query'];
		}

		return $path;
	}
}
