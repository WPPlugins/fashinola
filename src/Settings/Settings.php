<?php
/**
 * Plugin settings storage.
 *
 * @package Fashinola
 */

namespace Fashinola\Settings;

use Fashinola\Api\ApiEnvironment;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes Fashinola settings from the WordPress options table.
 */
class Settings {

	/**
	 * Option name in wp_options.
	 */
	const OPTION_NAME = 'fashinola_settings';

	/**
	 * Default settings values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'api_token_key'          => '',
			'api_sid'                => '',
			'client_device_id'       => '',
			'vendor_id'              => '',
			'register_email'         => '',
			'installation_uuid'      => '',
			'registered_site_url'    => '',
			'api_environment'        => ApiEnvironment::ENV_PRODUCTION,
			'category'               => 'auto',
			'garment_photo_type'     => 'auto',
			'num_images'             => 1,
			'output_format'          => 'png',
			'output_compression'     => 80,
			'enable_safety_checker'  => true,
			'background'             => 'auto',
		);
	}

	/**
	 * Create default settings on first install only.
	 *
	 * Called from the activation hook when no saved settings exist yet.
	 *
	 * @return void
	 */
	public static function install_defaults() {
		if ( false !== get_option( self::OPTION_NAME, false ) ) {
			return;
		}

		add_option( self::OPTION_NAME, self::defaults(), '', false );
	}

	/**
	 * Remove saved settings during plugin deletion.
	 *
	 * @return void
	 */
	public static function delete_all() {
		delete_option( self::OPTION_NAME );
	}

	/**
	 * Return saved settings, or defaults before the first install save.
	 *
	 * @return array<string, mixed>
	 */
	public static function all() {
		$stored = get_option( self::OPTION_NAME, false );

		if ( false === $stored ) {
			return self::defaults();
		}

		if ( is_array( $stored ) && array_key_exists( 'api_license_key', $stored ) ) {
			unset( $stored['api_license_key'] );
			update_option( self::OPTION_NAME, $stored, false );
		}

		return self::normalize( $stored );
	}

	/**
	 * Normalize stored values against defaults and allowed options.
	 *
	 * @param mixed $stored Raw option value.
	 * @return array<string, mixed>
	 */
	public static function normalize( $stored ) {
		$settings = self::defaults();

		if ( ! is_array( $stored ) ) {
			return $settings;
		}

		if ( isset( $stored['api_token_key'] ) && is_string( $stored['api_token_key'] ) ) {
			$settings['api_token_key'] = trim( $stored['api_token_key'] );
		}

		if ( isset( $stored['api_sid'] ) && is_string( $stored['api_sid'] ) ) {
			$settings['api_sid'] = sanitize_text_field( $stored['api_sid'] );
		}

		if ( isset( $stored['client_device_id'] ) && is_string( $stored['client_device_id'] ) ) {
			$settings['client_device_id'] = sanitize_text_field( $stored['client_device_id'] );
		}

		if ( isset( $stored['vendor_id'] ) && is_string( $stored['vendor_id'] ) ) {
			$settings['vendor_id'] = sanitize_text_field( $stored['vendor_id'] );
		}

		if ( isset( $stored['register_email'] ) && is_string( $stored['register_email'] ) ) {
			$settings['register_email'] = sanitize_email( $stored['register_email'] );
		}

		if ( isset( $stored['installation_uuid'] ) && is_string( $stored['installation_uuid'] ) ) {
			$settings['installation_uuid'] = sanitize_text_field( $stored['installation_uuid'] );
		}

		if ( isset( $stored['registered_site_url'] ) && is_string( $stored['registered_site_url'] ) ) {
			$settings['registered_site_url'] = esc_url_raw( $stored['registered_site_url'] );
		}

		// The service environment is not a merchant setting. Older installs may
		// still have a saved value; it is not used to choose the API.
		$settings['api_environment'] = ApiEnvironment::ENV_PRODUCTION;

		if ( isset( $stored['category'] ) ) {
			$settings['category'] = self::normalize_category( $stored['category'] );
		}

		if ( isset( $stored['garment_photo_type'] ) && self::is_allowed_enum( $stored['garment_photo_type'], self::garment_photo_type_options() ) ) {
			$settings['garment_photo_type'] = $stored['garment_photo_type'];
		}

		if ( isset( $stored['num_images'] ) ) {
			$settings['num_images'] = self::normalize_num_images( $stored['num_images'] );
		} elseif ( isset( $stored['num_samples'] ) ) {
			$settings['num_images'] = self::normalize_num_images( $stored['num_samples'] );
		}

		if ( array_key_exists( 'enable_safety_checker', $stored ) ) {
			$settings['enable_safety_checker'] = self::normalize_boolean( $stored['enable_safety_checker'] );
		} elseif ( isset( $stored['moderation_level'] ) && is_string( $stored['moderation_level'] ) ) {
			$settings['enable_safety_checker'] = self::moderation_level_to_safety_checker( $stored['moderation_level'] );
		}

		if ( isset( $stored['output_format'] ) && self::is_allowed_enum( $stored['output_format'], self::output_format_options() ) ) {
			$settings['output_format'] = $stored['output_format'];
		}

		if ( isset( $stored['output_compression'] ) ) {
			$settings['output_compression'] = self::normalize_output_compression( $stored['output_compression'] );
		}

		if ( isset( $stored['background'] ) && self::is_allowed_enum( $stored['background'], self::background_options() ) ) {
			$settings['background'] = $stored['background'];
		}

		return $settings;
	}

	/**
	 * Return one setting value.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$settings = self::all();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : null;
	}

	/**
	 * Persist settings to the database.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return bool
	 */
	public static function update( array $settings ) {
		return update_option( self::OPTION_NAME, self::normalize( $settings ) );
	}

	/**
	 * Whether an API token key is configured.
	 *
	 * @return bool
	 */
	public static function has_api_token_key() {
		return '' !== self::get_api_token_key();
	}

	/**
	 * Return the configured API token for outbound service requests.
	 *
	 * @return string
	 */
	public static function get_api_token_key() {
		$key = self::get( 'api_token_key' );

		return is_string( $key ) ? trim( $key ) : '';
	}

	/**
	 * Mask a secret for display, keeping the start and end visible.
	 *
	 * Example: asd24........X^4sd?
	 *
	 * @param string $value Secret value.
	 * @return string
	 */
	public static function mask_secret( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		$length = strlen( $value );

		if ( $length <= 4 ) {
			return str_repeat( '.', $length );
		}

		if ( $length <= 10 ) {
			$start = substr( $value, 0, 2 );
			$end   = substr( $value, -2 );

			return $start . str_repeat( '.', max( 4, $length - 4 ) ) . $end;
		}

		return substr( $value, 0, 5 ) . '........' . substr( $value, -5 );
	}

	/**
	 * Resolved Fashinola API base URL for the active environment.
	 *
	 * @return string
	 */
	public static function get_api_base_url() {
		return ApiEnvironment::get_base_url();
	}

	/**
	 * Help descriptions for generation settings fields.
	 *
	 * @return array<string, string>
	 */
	public static function field_descriptions() {
		return array(
			'category'           => __( "Category of the garment to try-on. 'Auto' will attempt to automatically detect the category of the garment.", 'fashinola' ),
			'garment_photo_type'    => __( "Specifies the type of garment photo to optimize internal parameters for better performance. 'Model' is for photos of garments on a model, 'Flat lay' is for flat-lay or ghost mannequin images, and 'Auto' attempts to automatically detect the photo type.", 'fashinola' ),
			'num_images'            => __( 'Number of images to generate in a single run. Image generation has a random element in it, so trying multiple images at once increases the chances of getting a good result.', 'fashinola' ),
			'output_format'         => __( "Output format of the generated images. 'PNG' is highest quality. 'JPEG' and 'WebP' support compression and are often smaller or faster.", 'fashinola' ),
			'output_compression'    => __( 'Compression quality for JPEG or WebP output (0–100). Higher values usually mean better quality and larger files. Ignored when output format is PNG.', 'fashinola' ),
			'enable_safety_checker' => __( 'When enabled, garment images are checked for unsafe content before generation.', 'fashinola' ),
			'background'            => __( "Background for the generated image. 'Auto' lets the service decide, 'Transparent' requests a transparent background, and 'Opaque' requests a solid background.", 'fashinola' ),
		);
	}

	/**
	 * Return the help description for one generation setting field.
	 *
	 * @param string $key Setting field key.
	 * @return string
	 */
	public static function get_field_description( $key ) {
		$descriptions = self::field_descriptions();

		return isset( $descriptions[ $key ] ) ? $descriptions[ $key ] : '';
	}

	/**
	 * Render a WooCommerce help tip for a generation setting field.
	 *
	 * @param string $key Setting field key.
	 * @return string
	 */
	public static function render_help_tip( $key ) {
		if ( ! function_exists( 'wc_help_tip' ) ) {
			return '';
		}

		$description = self::get_field_description( $key );

		if ( '' === $description ) {
			return '';
		}

		return wc_help_tip( $description );
	}

	/**
	 * Allowed values for garment category (API parameter: category).
	 *
	 * @return string[]
	 */
	public static function category_options() {
		$options = array( 'auto', 'top', 'bottom', 'one-piece' );

		/**
		 * Filter allowed garment category values for Virtual Try-On.
		 *
		 * @param string[] $options Allowed category slugs.
		 */
		return apply_filters( 'fashinola_garment_category_options', $options );
	}

	/**
	 * Normalize a garment category value for the external API category parameter.
	 *
	 * @param mixed $value Raw category value.
	 * @return string
	 */
	public static function normalize_category( $value ) {
		$defaults = self::defaults();
		$allowed  = self::category_options();

		if ( ! is_string( $value ) ) {
			return $defaults['category'];
		}

		$legacy_map = array(
			'tops'        => 'top',
			'bottoms'     => 'bottom',
			'one-pieces'  => 'one-piece',
		);

		if ( isset( $legacy_map[ $value ] ) ) {
			$value = $legacy_map[ $value ];
		}

		if ( self::is_allowed_enum( $value, $allowed ) ) {
			return $value;
		}

		return $defaults['category'];
	}

	/**
	 * Allowed values for garment photo type.
	 *
	 * @return string[]
	 */
	public static function garment_photo_type_options() {
		return array( 'auto', 'model', 'flat-lay' );
	}

	/**
	 * Allowed values for output format.
	 *
	 * @return string[]
	 */
	public static function output_format_options() {
		return array( 'png', 'jpeg', 'webp' );
	}

	/**
	 * Allowed values for generated image background (API parameter: background).
	 *
	 * @return string[]
	 */
	public static function background_options() {
		return array( 'auto', 'transparent', 'opaque' );
	}

	/**
	 * Whether output compression applies to the selected output format.
	 *
	 * @param string $output_format Output format slug.
	 * @return bool
	 */
	public static function output_format_supports_compression( $output_format ) {
		return in_array( (string) $output_format, array( 'jpeg', 'webp' ), true );
	}

	/**
	 * Check whether a value is in an allow list.
	 *
	 * @param mixed $value   Candidate value.
	 * @param array $allowed Allowed values.
	 * @return bool
	 */
	private static function is_allowed_enum( $value, array $allowed ) {
		return is_string( $value ) && in_array( $value, $allowed, true );
	}

	/**
	 * Normalize the number of images to generate.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function normalize_num_images( $value ) {
		$value = absint( $value );

		if ( $value < 1 ) {
			return 1;
		}

		if ( $value > 10 ) {
			return 10;
		}

		return $value;
	}

	/**
	 * Normalize output compression (0–100).
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function normalize_output_compression( $value ) {
		$value = absint( $value );

		if ( $value > 100 ) {
			return 100;
		}

		return $value;
	}

	/**
	 * Map a legacy moderation level to the safety checker flag.
	 *
	 * @param string $moderation_level Legacy moderation level.
	 * @return bool
	 */
	private static function moderation_level_to_safety_checker( $moderation_level ) {
		return 'none' !== $moderation_level;
	}

	/**
	 * Normalize a boolean setting value.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	private static function normalize_boolean( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_string( $value ) ) {
			$value = strtolower( $value );

			if ( in_array( $value, array( '1', 'true', 'yes', 'on' ), true ) ) {
				return true;
			}

			if ( in_array( $value, array( '0', 'false', 'no', 'off', '' ), true ) ) {
				return false;
			}
		}

		return (bool) $value;
	}
}
