<?php
/**
 * Resolves attachment data for external API image parameters.
 *
 * @package Fashinola
 */

namespace Fashinola\Media;

use Fashinola\Api\ApiEnvironment;

defined( 'ABSPATH' ) || exit;

/**
 * Builds model_image and garment_image API values as URLs or base64 payloads.
 */
class AttachmentPayloadResolver {

	/**
	 * Default maximum attachment size when encoding base64 for local development.
	 */
	const DEFAULT_MAX_BASE64_BYTES = 10485760;

	/**
	 * Whether the site is running in local development mode.
	 *
	 * @return bool
	 */
	public static function is_local_development() {
		$is_local = ApiEnvironment::uses_base64_images();

		/**
		 * Filter whether Fashinola should send base64 image payloads to the API.
		 *
		 * When true, model_image and garment_image are sent as base64-encoded strings.
		 * When false, they are sent as publicly accessible image URLs.
		 *
		 * @param bool $is_local Whether local development mode is active.
		 */
		return (bool) apply_filters( 'fashinola_is_local_development', $is_local );
	}

	/**
	 * Resolve an attachment for the external API model_image / garment_image fields.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|\WP_Error Public image URL or raw base64-encoded image bytes as a string.
	 */
	public static function resolve_for_api( $attachment_id ) {
		if ( self::is_local_development() ) {
			return self::resolve_base64_payload( $attachment_id );
		}

		$url = self::resolve_url_payload( $attachment_id );

		if ( is_wp_error( $url ) ) {
			return $url;
		}

		if ( self::is_non_public_url( $url ) ) {
			return self::resolve_base64_payload( $attachment_id );
		}

		return $url;
	}

	/**
	 * Resolve a publicly accessible attachment URL.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|\WP_Error
	 */
	public static function resolve_url_payload( $attachment_id ) {
		$attachment_id = absint( $attachment_id );

		if ( $attachment_id <= 0 ) {
			return new \WP_Error(
				'fashinola_invalid_attachment',
				__( 'A valid image attachment is required.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$url = wp_get_attachment_url( $attachment_id );

		if ( ! is_string( $url ) || '' === $url ) {
			return new \WP_Error(
				'fashinola_attachment_url_missing',
				__( 'The selected image could not be resolved.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$sanitized_url = esc_url_raw( $url );

		if ( '' === $sanitized_url ) {
			return new \WP_Error(
				'fashinola_attachment_url_missing',
				__( 'The selected image could not be resolved.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		return $sanitized_url;
	}

	/**
	 * Whether a URL is not reachable by an external API service.
	 *
	 * @param string $url Image URL.
	 * @return bool
	 */
	public static function is_non_public_url( $url ) {
		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return true;
		}

		$host = strtolower( (string) $parts['host'] );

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

	/**
	 * Resolve a base64 payload from a local attachment file.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|\WP_Error
	 */
	public static function resolve_base64_payload( $attachment_id ) {
		$attachment_id = absint( $attachment_id );

		if ( $attachment_id <= 0 ) {
			return new \WP_Error(
				'fashinola_invalid_attachment',
				__( 'A valid image attachment is required.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		if ( function_exists( 'wp_attachment_is_image' ) && ! wp_attachment_is_image( $attachment_id ) ) {
			return new \WP_Error(
				'fashinola_attachment_not_image',
				__( 'The selected file is not a supported image.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$path = get_attached_file( $attachment_id );

		if ( ! is_string( $path ) || '' === $path || ! is_readable( $path ) ) {
			return new \WP_Error(
				'fashinola_attachment_file_missing',
				__( 'The selected image file could not be read.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$filetype = wp_check_filetype( $path );

		if ( empty( $filetype['type'] ) || 0 !== strpos( $filetype['type'], 'image/' ) ) {
			return new \WP_Error(
				'fashinola_attachment_not_image',
				__( 'The selected file is not a supported image.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$file_size = filesize( $path );

		if ( false === $file_size ) {
			return new \WP_Error(
				'fashinola_attachment_file_missing',
				__( 'The selected image file could not be read.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$max_bytes = (int) apply_filters(
			'fashinola_max_base64_image_bytes',
			self::DEFAULT_MAX_BASE64_BYTES
		);

		if ( $max_bytes > 0 && $file_size > $max_bytes ) {
			return new \WP_Error(
				'fashinola_attachment_too_large',
				__( 'The selected image is too large to send in a local development request.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$contents = file_get_contents( $path );

		if ( false === $contents ) {
			return new \WP_Error(
				'fashinola_attachment_file_missing',
				__( 'The selected image file could not be read.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		return base64_encode( $contents );
	}
}
