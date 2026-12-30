<?php
/**
 * HttpOnly browser binding for the account connection redirect.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

defined( 'ABSPATH' ) || exit;

/**
 * Ties the OAuth callback to the browser that started the connection.
 */
class BrowserBinding {

	const COOKIE = 'fashinola_connect_ctx';

	/**
	 * Create a random binding token.
	 *
	 * @return string
	 */
	public static function generate() {
		$binding = apply_filters( 'fashinola_connection_browser_binding', '' );

		if ( is_string( $binding ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $binding ) ) {
			return $binding;
		}

		return bin2hex( random_bytes( 16 ) );
	}

	/**
	 * Store the binding in an HttpOnly cookie. The verifier never leaves the server.
	 *
	 * @param string $binding Raw binding token.
	 * @return void
	 */
	public static function issue( $binding ) {
		if ( '' === $binding || headers_sent() || 'cli' === PHP_SAPI ) {
			return;
		}

		$options = array(
			'expires'  => time() + 600,
			'path'     => '/',
			'secure'   => function_exists( 'is_ssl' ) ? is_ssl() : false,
			'httponly' => true,
			'samesite' => 'Lax',
		);

		if ( defined( 'COOKIE_DOMAIN' ) && is_string( COOKIE_DOMAIN ) && '' !== COOKIE_DOMAIN ) {
			$options['domain'] = COOKIE_DOMAIN;
		}

		setcookie( self::COOKIE, $binding, $options );
	}

	/**
	 * Read the binding cookie.
	 *
	 * @return string
	 */
	public static function read() {
		if ( empty( $_COOKIE[ self::COOKIE ] ) || ! is_string( $_COOKIE[ self::COOKIE ] ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) );
	}

	/**
	 * Remove the binding cookie.
	 *
	 * @return void
	 */
	public static function clear() {
		if ( headers_sent() || 'cli' === PHP_SAPI ) {
			return;
		}

		setcookie(
			self::COOKIE,
			'',
			array(
				'expires'  => time() - 3600,
				'path'     => '/',
				'secure'   => function_exists( 'is_ssl' ) ? is_ssl() : false,
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * @param string $binding Raw binding token.
	 * @return string
	 */
	public static function hash( $binding ) {
		return hash( 'sha256', (string) $binding );
	}
}
