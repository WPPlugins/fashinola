<?php
/**
 * Renders secret key fields with show/hide controls.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Shared secret field markup for WooCommerce settings rows.
 */
class SecretFieldRenderer {

	/**
	 * Render a WooCommerce settings table row for a secret field.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @return void
	 */
	public static function render_wc_field( array $field ) {
		$setting_key   = isset( $field['setting_key'] ) ? (string) $field['setting_key'] : '';
		$field_id      = isset( $field['id'] ) ? (string) $field['id'] : '';
		$title         = isset( $field['title'] ) ? (string) $field['title'] : '';
		$description   = isset( $field['desc'] ) ? (string) $field['desc'] : '';
		$placeholder   = isset( $field['placeholder'] ) ? (string) $field['placeholder'] : '';
		$saved_message = isset( $field['saved_message'] ) ? (string) $field['saved_message'] : '';
		$row_class     = isset( $field['row_class'] ) ? (string) $field['row_class'] : '';
		$desc_id       = $field_id . '_description';

		if ( '' !== $row_class && substr( $row_class, 0, 16 ) !== 'wc-settings-row-' ) {
			$row_class = 'wc-settings-row-' . $row_class;
		}

		echo '<tr class="fashinola-secret-field-row ' . esc_attr( $row_class ) . '">';
		echo '<th scope="row" class="titledesc">';
		echo '<label for="' . esc_attr( $field_id ) . '">' . esc_html( $title ) . '</label>';
		echo '</th>';
		echo '<td class="forminp forminp-fashinola-secret">';

		self::render_control( $setting_key, $field_id, $placeholder, $desc_id );

		echo '<p class="description" id="' . esc_attr( $desc_id ) . '">';
		echo esc_html( $description );

		if ( '' !== $setting_key && self::has_saved_value( $setting_key ) ) {
			echo ' ';
			echo esc_html( $saved_message );
		}

		echo '</p>';
		echo '</td>';
		echo '</tr>';
	}

	/**
	 * Render the secret field control.
	 *
	 * @param string $setting_key Setting array key.
	 * @param string $field_id    Input element ID.
	 * @param string $placeholder Empty field placeholder.
	 * @param string $desc_id     Description element ID.
	 * @return void
	 */
	public static function render_control( $setting_key, $field_id, $placeholder, $desc_id ) {
		$value   = Settings::get( $setting_key );
		$value   = is_string( $value ) ? $value : '';
		$has_key = '' !== trim( $value );
		$name    = Settings::OPTION_NAME . '[' . $setting_key . ']';
		$masked  = Settings::mask_secret( $value );

		echo '<div class="fashinola-secret-field" data-has-value="' . esc_attr( $has_key ? '1' : '0' ) . '">';
		echo '<div class="fashinola-secret-field__input-wrap">';

		printf(
			'<span class="fashinola-secret-field__masked" id="%1$s_masked"%2$s>%3$s</span>',
			esc_attr( $field_id ),
			$has_key ? '' : ' hidden',
			esc_html( $masked )
		);

		printf(
			'<input type="%1$s" class="fashinola-secret-field__input" id="%2$s" name="%3$s" value="%4$s" autocomplete="off" placeholder="%5$s" aria-describedby="%6$s" spellcheck="false"%7$s />',
			$has_key ? 'hidden' : 'password',
			esc_attr( $field_id ),
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( $placeholder ),
			esc_attr( $desc_id ),
			$has_key ? ' hidden' : ''
		);

		printf(
			'<button type="button" class="fashinola-secret-field__toggle" aria-controls="%1$s" aria-describedby="%2$s" aria-pressed="false" aria-label="%3$s" data-show-label="%3$s" data-hide-label="%4$s" title="%3$s"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button>',
			esc_attr( $field_id ),
			esc_attr( $desc_id ),
			esc_attr__( 'Show key', 'fashinola' ),
			esc_attr__( 'Hide key', 'fashinola' )
		);

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Whether a secret setting currently has a stored value.
	 *
	 * @param string $setting_key Setting array key.
	 * @return bool
	 */
	private static function has_saved_value( $setting_key ) {
		if ( 'api_token_key' === $setting_key ) {
			return Settings::has_api_token_key();
		}

		$value = Settings::get( $setting_key );

		return is_string( $value ) && '' !== trim( $value );
	}
}
