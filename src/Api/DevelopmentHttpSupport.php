<?php
/**
 * Allows outbound HTTP requests to the Fashinola development API from WordPress.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress blocks private hosts and non-standard ports by default. This class
 * allows the API host and port from FASHINOLA_API_BASE_URL.
 */
class DevelopmentHttpSupport {

	/**
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Register HTTP API filters.
	 *
	 * @return void
	 */
	public static function register() {
		if ( self::$registered ) {
			return;
		}

		self::$registered = true;

		add_filter( 'http_request_host_is_external', array( __CLASS__, 'allow_fashinola_api_host' ), 10, 3 );
		add_filter( 'http_allowed_safe_ports', array( __CLASS__, 'allow_fashinola_api_port' ), 10, 3 );
		add_filter( 'http_request_args', array( __CLASS__, 'allow_fashinola_api_request_args' ), 10, 2 );
	}

	/**
	 * Allow the configured API host when WordPress would otherwise block it.
	 *
	 * @param bool   $allow Whether the host is external.
	 * @param string $host  Request host.
	 * @param string $url   Request URL.
	 * @return bool
	 */
	public static function allow_fashinola_api_host( $allow, $host, $url ) {
		if ( $allow || ! self::is_fashinola_api_request( $url ) ) {
			return $allow;
		}

		return true;
	}

	/**
	 * Allow the port from the configured API base URL.
	 *
	 * @param int[]  $allowed_ports Allowed ports.
	 * @param string $host          Request host.
	 * @param string $url           Request URL.
	 * @return int[]
	 */
	public static function allow_fashinola_api_port( array $allowed_ports, $host, $url ) {
		if ( ! self::is_fashinola_api_request( $url ) ) {
			return $allowed_ports;
		}

		$port = self::get_api_port();

		if ( $port > 0 && ! in_array( $port, $allowed_ports, true ) ) {
			$allowed_ports[] = $port;
		}

		return $allowed_ports;
	}

	/**
	 * @param string $url Request URL.
	 * @return bool
	 */
	private static function is_fashinola_api_request( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return false;
		}

		$base_url = ApiEnvironment::get_base_url();

		if ( '' === $base_url ) {
			return false;
		}

		return 0 === strpos( untrailingslashit( $url ), untrailingslashit( $base_url ) );
	}

	/**
	 * @return int
	 */
	private static function get_api_port() {
		$parts = wp_parse_url( ApiEnvironment::get_base_url() );

		if ( ! is_array( $parts ) || empty( $parts['port'] ) ) {
			return 0;
		}

		return (int) $parts['port'];
	}

	/**
	 * Ensure WordPress can reach the configured development API host and port.
	 *
	 * @param array<string, mixed> $args Request arguments.
	 * @param string               $url  Request URL.
	 * @return array<string, mixed>
	 */
	public static function allow_fashinola_api_request_args( array $args, $url ) {
		if ( ! self::is_fashinola_api_request( $url ) ) {
			return $args;
		}

		if ( ApiEnvironment::should_verify_ssl() ) {
			return $args;
		}

		$args['reject_unsafe_urls'] = false;
		$args['sslverify']          = false;

		return $args;
	}
}
