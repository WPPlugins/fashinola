<?php
/**
 * Builds validated generation API payloads.
 *
 * @package Fashinola
 */

namespace Fashinola\Generations;

use Fashinola\Media\AttachmentPayloadResolver;
use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Validates generation settings and resolves image URLs for API requests.
 */
class GenerationRequestBuilder {

	/**
	 * Build validated generation settings from defaults and optional overrides.
	 *
	 * @param array<string, mixed> $overrides Per-generation overrides from REST.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function build_settings( array $overrides = array() ) {
		$defaults = Settings::all();
		$settings = array(
			'category'              => $defaults['category'],
			'garment_photo_type'    => $defaults['garment_photo_type'],
			'num_images'            => $defaults['num_images'],
			'output_format'         => $defaults['output_format'],
			'output_compression'    => $defaults['output_compression'],
			'enable_safety_checker' => $defaults['enable_safety_checker'],
			'background'            => $defaults['background'],
		);

		if ( isset( $overrides['category'] ) ) {
			$settings['category'] = Settings::normalize_category( $overrides['category'] );
		}

		if ( isset( $overrides['garment_photo_type'] ) && self::is_allowed_enum( $overrides['garment_photo_type'], Settings::garment_photo_type_options() ) ) {
			$settings['garment_photo_type'] = $overrides['garment_photo_type'];
		}

		if ( isset( $overrides['num_images'] ) ) {
			$settings['num_images'] = Settings::normalize( array( 'num_images' => $overrides['num_images'] ) )['num_images'];
		} elseif ( isset( $overrides['num_samples'] ) ) {
			$settings['num_images'] = Settings::normalize( array( 'num_images' => $overrides['num_samples'] ) )['num_images'];
		}

		if ( array_key_exists( 'enable_safety_checker', $overrides ) ) {
			$settings['enable_safety_checker'] = Settings::normalize(
				array( 'enable_safety_checker' => $overrides['enable_safety_checker'] )
			)['enable_safety_checker'];
		} elseif ( isset( $overrides['moderation_level'] ) && is_string( $overrides['moderation_level'] ) ) {
			$settings['enable_safety_checker'] = 'none' !== $overrides['moderation_level'];
		}

		if ( isset( $overrides['output_format'] ) && self::is_allowed_enum( $overrides['output_format'], Settings::output_format_options() ) ) {
			$settings['output_format'] = $overrides['output_format'];
		}

		if ( isset( $overrides['output_compression'] ) ) {
			$settings['output_compression'] = Settings::normalize(
				array( 'output_compression' => $overrides['output_compression'] )
			)['output_compression'];
		}

		if ( isset( $overrides['background'] ) && self::is_allowed_enum( $overrides['background'], Settings::background_options() ) ) {
			$settings['background'] = $overrides['background'];
		}

		return $settings;
	}

	/**
	 * Allowed keys for the external (non-WordPress) Fashinola service API.
	 *
	 * @return string[]
	 */
	public static function external_payload_keys() {
		return array(
			'model_image',
			'garment_image',
			'model_image_url',
			'garment_image_url',
			'category',
			'garment_photo_type',
			'num_images',
			'output_format',
			'output_compression',
			'enable_safety_checker',
			'background',
		);
	}

	/**
	 * Keep only fields expected by the external Fashinola service API.
	 *
	 * WordPress-only values such as product_id or attachment IDs must never
	 * be forwarded to the remote service.
	 *
	 * @param array<string, mixed> $payload Candidate outbound payload.
	 * @return array<string, mixed>
	 */
	public static function finalize_external_payload( array $payload ) {
		unset( $payload['token'] );

		$final = array();

		foreach ( self::external_payload_keys() as $key ) {
			if ( ! array_key_exists( $key, $payload ) ) {
				continue;
			}

			if ( 'output_compression' === $key ) {
				$format = isset( $payload['output_format'] ) ? (string) $payload['output_format'] : '';

				if ( ! Settings::output_format_supports_compression( $format ) ) {
					continue;
				}
			}

			$final[ $key ] = $payload[ $key ];
		}

		return $final;
	}

	/**
	 * Append the configured API token to an outbound generation request body.
	 *
	 * The token is read from plugin settings on the server and must never be
	 * accepted from REST or browser input.
	 *
	 * @param array<string, mixed> $payload Sanitized external generation payload.
	 * @return array<string, mixed>
	 */
	public static function apply_generation_token( array $payload ) {
		unset( $payload['token'] );

		$token = Settings::get_api_token_key();

		if ( '' === $token ) {
			return $payload;
		}

		return array_merge(
			array(
				'token' => $token,
			),
			$payload
		);
	}

	/**
	 * Build the external Fashinola service API request body.
	 *
	 * Resolves WordPress attachment IDs into model_image and garment_image
	 * before the payload leaves WordPress.
	 *
	 * @param int                  $model_attachment_id   Model attachment ID.
	 * @param int                  $garment_attachment_id Garment attachment ID.
	 * @param array<string, mixed> $settings              Validated settings.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function build_api_payload( $model_attachment_id, $garment_attachment_id, array $settings ) {
		$model_image   = AttachmentPayloadResolver::resolve_for_api( $model_attachment_id );
		$garment_image = AttachmentPayloadResolver::resolve_for_api( $garment_attachment_id );

		if ( is_wp_error( $model_image ) ) {
			return $model_image;
		}

		if ( is_wp_error( $garment_image ) ) {
			return $garment_image;
		}

		$model_image_url   = AttachmentPayloadResolver::resolve_url_payload( $model_attachment_id );
		$garment_image_url = AttachmentPayloadResolver::resolve_url_payload( $garment_attachment_id );

		if ( is_wp_error( $model_image_url ) ) {
			return $model_image_url;
		}

		if ( is_wp_error( $garment_image_url ) ) {
			return $garment_image_url;
		}

		$output_format = isset( $settings['output_format'] ) ? (string) $settings['output_format'] : 'png';

		$payload = array(
			'model_image'           => $model_image,
			'garment_image'         => $garment_image,
			'model_image_url'       => $model_image_url,
			'garment_image_url'     => $garment_image_url,
			'category'              => $settings['category'],
			'garment_photo_type'    => $settings['garment_photo_type'],
			'num_images'            => (int) $settings['num_images'],
			'output_format'         => $output_format,
			'enable_safety_checker' => (bool) $settings['enable_safety_checker'],
			'background'            => $settings['background'],
		);

		if ( Settings::output_format_supports_compression( $output_format ) ) {
			$payload['output_compression'] = (int) $settings['output_compression'];
		}

		return $payload;
	}

	/**
	 * Resolve a publicly accessible attachment URL.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|\WP_Error
	 */
	public static function get_attachment_url( $attachment_id ) {
		return AttachmentPayloadResolver::resolve_url_payload( $attachment_id );
	}

	/**
	 * @param mixed $value   Candidate value.
	 * @param array $allowed Allowed values.
	 * @return bool
	 */
	private static function is_allowed_enum( $value, array $allowed ) {
		return is_string( $value ) && in_array( $value, $allowed, true );
	}
}
