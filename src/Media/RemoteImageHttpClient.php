<?php
/**
 * HTTP client profile for merchant-supplied / third-party image URL imports only.
 *
 * Used from the product Try-On modal (REST media/import-url) and similar Media
 * Library sideloads. Outbound Fashinola API traffic (generations, auth, status)
 * is unchanged: Client, ConnectionClient, and RegistrationClient keep
 * InstallationIdentity headers and API tokens—this class is never involved there.
 *
 * @package Fashinola
 */

namespace Fashinola\Media;

use Fashinola\Api\ApiEnvironment;

defined( 'ABSPATH' ) || exit;

/**
 * Applies a short-lived, browser-like HTTP profile during remote image import.
 */
class RemoteImageHttpClient {

	/**
	 * Generic desktop browser User-Agent (no site URL, no plugin name).
	 */
	const DEFAULT_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

	/**
	 * @var int Active scoped import depth.
	 */
	private static $scope_depth = 0;

	/**
	 * Run HTTP callbacks with the remote-image request profile.
	 *
	 * @param string   $url      Validated image URL being imported.
	 * @param callable $callback Callable that performs wp_remote_* / download_url.
	 * @return mixed Callback return value.
	 */
	public static function with_image_request_profile( $url, callable $callback ) {
		++self::$scope_depth;

		if ( 1 === self::$scope_depth ) {
			add_filter( 'http_request_args', array( __CLASS__, 'filter_http_request_args' ), 20, 2 );
		}

		try {
			return call_user_func( $callback );
		} finally {
			--self::$scope_depth;

			if ( self::$scope_depth <= 0 ) {
				self::$scope_depth = 0;
				remove_filter( 'http_request_args', array( __CLASS__, 'filter_http_request_args' ), 20 );
			}
		}
	}

	/**
	 * Build wp_remote_* / download_url arguments for a single image URL.
	 *
	 * @param string               $url       Validated image URL.
	 * @param array<string, mixed> $overrides Optional overrides (timeout, redirection, etc.).
	 * @return array<string, mixed>
	 */
	public static function build_request_args( $url, array $overrides = array() ) {
		$origin = self::origin_from_url( $url );

		$headers = array(
			'Accept'          => 'image/avif,image/webp,image/apng,image/svg+xml,image/*,*/*;q=0.8',
			'Accept-Language' => 'en-US,en;q=0.9',
			'User-Agent'      => self::user_agent_for_url( $url ),
		);

		$referer = self::referer_for_url( $url, $origin );

		if ( '' !== $referer ) {
			$headers['Referer'] = $referer;
		}

		$args = array(
			'headers'     => $headers,
			'redirection' => 5,
		);

		$args = array_merge( $args, $overrides );

		/**
		 * Filters HTTP arguments for third-party image import requests.
		 *
		 * @param array<string, mixed> $args Request arguments.
		 * @param string               $url  Image URL.
		 */
		return apply_filters( 'fashinola_remote_image_http_request_args', $args, $url );
	}

	/**
	 * HEAD request using the remote image profile.
	 *
	 * @param string $url Validated image URL.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function head( $url ) {
		return self::with_image_request_profile(
			$url,
			function () use ( $url ) {
				return wp_safe_remote_head(
					$url,
					self::build_request_args(
						$url,
						array(
							'timeout' => 15,
						)
					)
				);
			}
		);
	}

	/**
	 * Download to a temp file (download_url wrapper with the same profile).
	 *
	 * @param string $url     Validated image URL.
	 * @param int    $timeout Seconds.
	 * @return string|\WP_Error Temp file path.
	 */
	public static function download_to_temp( $url, $timeout = 30 ) {
		return self::with_image_request_profile(
			$url,
			function () use ( $url, $timeout ) {
				return download_url( $url, $timeout );
			}
		);
	}

	/**
	 * @param array<string, mixed> $args Request args.
	 * @param string               $url  Request URL.
	 * @return array<string, mixed>
	 */
	public static function filter_http_request_args( array $args, $url ) {
		if ( self::$scope_depth < 1 || self::is_fashinola_api_url( $url ) ) {
			return $args;
		}

		$profile = self::build_request_args( $url );

		if ( ! empty( $profile['headers'] ) && is_array( $profile['headers'] ) ) {
			if ( empty( $args['headers'] ) || ! is_array( $args['headers'] ) ) {
				$args['headers'] = array();
			}

			foreach ( $profile['headers'] as $name => $value ) {
				if ( '' === $value ) {
					continue;
				}

				$args['headers'][ $name ] = $value;
			}
		}

		if ( isset( $profile['redirection'] ) ) {
			$args['redirection'] = $profile['redirection'];
		}

		return $args;
	}

	/**
	 * @param string $url Image URL.
	 * @return string
	 */
	private static function user_agent_for_url( $url ) {
		/**
		 * Filters the User-Agent for third-party image import HTTP requests.
		 *
		 * @param string $user_agent Default neutral browser User-Agent.
		 * @param string $url        Image URL.
		 */
		return (string) apply_filters( 'fashinola_remote_image_user_agent', self::DEFAULT_USER_AGENT, $url );
	}

	/**
	 * Referer sent only to the image host's own origin—not the WordPress store URL.
	 *
	 * @param string $url    Image URL.
	 * @param string $origin scheme://host for the image URL.
	 * @return string Empty string omits the header.
	 */
	private static function referer_for_url( $url, $origin ) {
		$default = '' !== $origin ? trailingslashit( $origin ) : '';

		/**
		 * Filters the Referer header for third-party image imports.
		 *
		 * Return an empty string to omit Referer. Default is the image URL origin only.
		 *
		 * @param string $referer  Default same-origin referer.
		 * @param string $url      Image URL.
		 * @param string $origin   Parsed origin of the image URL.
		 */
		return (string) apply_filters( 'fashinola_remote_image_referer', $default, $url, $origin );
	}

	/**
	 * @param string $url Valid URL.
	 * @return string scheme://host or empty.
	 */
	public static function origin_from_url( $url ) {
		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		return strtolower( $parts['scheme'] ) . '://' . strtolower( $parts['host'] );
	}

	/**
	 * Never apply the third-party image profile to Fashinola API endpoints.
	 *
	 * @param string $url Request URL.
	 * @return bool
	 */
	private static function is_fashinola_api_url( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return false;
		}

		$base = ApiEnvironment::get_base_url();

		if ( '' === $base ) {
			return false;
		}

		return 0 === strpos( untrailingslashit( $url ), untrailingslashit( $base ) );
	}
}
