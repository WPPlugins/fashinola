<?php
/**
 * Validates remote image URLs before import.
 *
 * @package Fashinola
 */

namespace Fashinola\Media;

defined( 'ABSPATH' ) || exit;

/**
 * Prevents unsafe remote image imports (SSRF, invalid schemes, etc.).
 */
class RemoteUrlValidator {

	/**
	 * Maximum download size in bytes (10 MB).
	 */
	const MAX_BYTES = 10485760;

	/**
	 * Validate a remote image URL.
	 *
	 * @param string $url Remote URL.
	 * @return string|\WP_Error Sanitized URL.
	 */
	public function validate( $url ) {
		$url = esc_url_raw( trim( (string) $url ) );

		if ( '' === $url ) {
			return new \WP_Error(
				'fashinola_invalid_url',
				__( 'Enter a valid image URL.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return new \WP_Error(
				'fashinola_invalid_url',
				__( 'Enter a valid image URL.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		if ( ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return new \WP_Error(
				'fashinola_unsafe_url_scheme',
				__( 'Only HTTP and HTTPS image URLs are supported.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$validated = wp_http_validate_url( $url );

		if ( false === $validated ) {
			return new \WP_Error(
				'fashinola_unsafe_url',
				__( 'That image URL is not allowed.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		if ( $this->is_private_host( $parts['host'] ) ) {
			return new \WP_Error(
				'fashinola_unsafe_url_host',
				__( 'That image URL is not allowed.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		return $validated;
	}

	/**
	 * Validate response headers from a remote image HEAD request.
	 *
	 * @param array<string, mixed> $headers Response headers.
	 * @return true|\WP_Error
	 */
	public function validate_response_headers( array $headers ) {
		$content_type = '';

		if ( ! empty( $headers['content-type'] ) ) {
			$content_type = is_array( $headers['content-type'] ) ? $headers['content-type'][0] : $headers['content-type'];
		}

		if ( is_string( $content_type ) && '' !== $content_type ) {
			$content_type = strtolower( trim( explode( ';', $content_type )[0] ) );

			if ( 0 !== strpos( $content_type, 'image/' ) ) {
				return new \WP_Error(
					'fashinola_remote_not_image',
					__( 'The URL does not point to a supported image.', 'fashinola' ),
					array( 'status' => 400 )
				);
			}
		}

		$content_length = 0;

		if ( ! empty( $headers['content-length'] ) ) {
			$content_length = (int) ( is_array( $headers['content-length'] ) ? $headers['content-length'][0] : $headers['content-length'] );
		}

		if ( $content_length > self::MAX_BYTES ) {
			return new \WP_Error(
				'fashinola_remote_too_large',
				__( 'The remote image is too large to import.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		return true;
	}

	/**
	 * @param string $host URL host.
	 * @return bool
	 */
	private function is_private_host( $host ) {
		$host = strtolower( $host );

		if ( in_array( $host, array( 'localhost', '127.0.0.1', '0.0.0.0', '::1' ), true ) ) {
			return true;
		}

		if ( false !== filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return ! filter_var(
				$host,
				FILTER_VALIDATE_IP,
				FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
			);
		}

		return false;
	}
}
