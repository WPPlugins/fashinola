<?php
/**
 * Sanitizes Fashinola settings before storage.
 *
 * @package Fashinola
 */

namespace Fashinola\Settings;

use Fashinola\Api\ApiEnvironment;

defined( 'ABSPATH' ) || exit;

/**
 * Validates and sanitizes settings submitted from the admin screen.
 */
class Sanitizer {

	/**
	 * Sanitize the full settings array.
	 *
	 * @param mixed $input Raw submitted settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		if ( ! is_array( $input ) ) {
			return Settings::all();
		}

		$defaults = Settings::defaults();
		$current  = Settings::all();
		$raw      = $defaults;

		// Installation token is issued on plugin registration; merchants connect via OAuth only.
		$raw['api_token_key'] = is_string( $current['api_token_key'] ) ? $current['api_token_key'] : '';

		$raw['api_environment'] = ApiEnvironment::ENV_PRODUCTION;

		if ( isset( $input['category'] ) ) {
			$raw['category'] = Settings::normalize_category( $input['category'] );
		} else {
			$raw['category'] = $current['category'];
		}

		$raw['garment_photo_type'] = self::sanitize_submitted_enum(
			isset( $input['garment_photo_type'] ) ? $input['garment_photo_type'] : null,
			Settings::garment_photo_type_options(),
			$current['garment_photo_type'],
			$defaults['garment_photo_type']
		);

		if ( isset( $input['num_images'] ) ) {
			$raw['num_images'] = $input['num_images'];
		} elseif ( isset( $input['num_samples'] ) ) {
			$raw['num_images'] = $input['num_samples'];
		} else {
			$raw['num_images'] = $current['num_images'];
		}

		$raw['enable_safety_checker'] = isset( $input['enable_safety_checker'] );

		$raw['background'] = self::sanitize_submitted_enum(
			isset( $input['background'] ) ? $input['background'] : null,
			Settings::background_options(),
			$current['background'],
			$defaults['background']
		);

		$raw['output_format'] = self::sanitize_submitted_enum(
			isset( $input['output_format'] ) ? $input['output_format'] : null,
			Settings::output_format_options(),
			$current['output_format'],
			$defaults['output_format']
		);

		if ( isset( $input['output_compression'] ) ) {
			$raw['output_compression'] = $input['output_compression'];
		} else {
			$raw['output_compression'] = $current['output_compression'];
		}

		$raw['api_sid']             = $current['api_sid'];
		$raw['client_device_id']    = $current['client_device_id'];
		$raw['vendor_id']           = $current['vendor_id'];
		$raw['register_email']      = $current['register_email'];
		$raw['installation_uuid']   = $current['installation_uuid'];
		$raw['registered_site_url'] = $current['registered_site_url'];

		return Settings::normalize( $raw );
	}

	/**
	 * Sanitize a submitted enum value.
	 *
	 * @param mixed  $value         Submitted value.
	 * @param array  $allowed       Allowed values.
	 * @param string $current_value Current stored value.
	 * @param string $default_value Plugin default value.
	 * @return string
	 */
	private static function sanitize_submitted_enum( $value, array $allowed, $current_value, $default_value ) {
		if ( is_string( $value ) && in_array( $value, $allowed, true ) ) {
			return $value;
		}

		if ( is_string( $current_value ) && in_array( $current_value, $allowed, true ) ) {
			return $current_value;
		}

		return in_array( $default_value, $allowed, true ) ? $default_value : $allowed[0];
	}
}
