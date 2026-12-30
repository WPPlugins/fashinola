<?php
/**
 * Client facts sent with every Fashinola API call.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Fashinola\Installation\InstallationIdentity;

defined( 'ABSPATH' ) || exit;

/**
 * The API security log reads these headers. The connection IP stays the store
 * server. An administrator's browser and IP are sent only while that person
 * is making the WordPress request, and the API stores them separately.
 */
class ClientContext {

	/**
	 * @return array<string, string>
	 */
	public static function headers() {
		$headers = array(
			'User-Agent'      => InstallationIdentity::build_user_agent_header(),
			'Accept-Language' => self::accept_language(),
		);

		$timezone = self::timezone_name();
		if ( '' !== $timezone ) {
			$headers['X-Fashinola-Client-Timezone'] = $timezone;
		}

		$offset = self::timezone_offset_minutes();
		if ( null !== $offset ) {
			$headers['X-Fashinola-Client-Timezone-Offset'] = (string) $offset;
		}

		if ( ! self::is_browser_request() ) {
			return $headers;
		}

		$admin_ip = self::admin_ip();
		if ( '' !== $admin_ip ) {
			$headers['X-Fashinola-Admin-Ip'] = $admin_ip;
		}

		$admin_agent = self::admin_user_agent();
		if ( '' !== $admin_agent ) {
			$headers['X-Fashinola-Admin-User-Agent'] = $admin_agent;
		}

		return $headers;
	}

	/**
	 * @return string
	 */
	private static function accept_language() {
		if ( self::is_browser_request() && ! empty( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) && is_string( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
			$language = self::clean_text( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ), 255 );
			if ( '' !== $language ) {
				return $language;
			}
		}

		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$locale = str_replace( '_', '-', sanitize_text_field( (string) $locale ) );

		return '' !== $locale ? $locale : 'en';
	}

	/**
	 * @return string IANA timezone, or empty when WordPress only has an offset.
	 */
	private static function timezone_name() {
		if ( ! function_exists( 'wp_timezone_string' ) ) {
			return '';
		}

		$timezone = trim( (string) wp_timezone_string() );
		if ( '' === $timezone || strlen( $timezone ) > 64 ) {
			return '';
		}

		if ( 'UTC' !== $timezone && false === strpos( $timezone, '/' ) ) {
			return '';
		}

		return $timezone;
	}

	/**
	 * Browser-style offset: minutes behind UTC. Istanbul (UTC+3) is -180.
	 *
	 * @return int|null
	 */
	private static function timezone_offset_minutes() {
		if ( ! function_exists( 'wp_timezone' ) ) {
			return null;
		}

		try {
			$zone = wp_timezone();
			if ( ! $zone instanceof DateTimeZone ) {
				return null;
			}

			$seconds = $zone->getOffset( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) );
			$minutes = (int) round( - $seconds / 60 );
		} catch ( Exception $exception ) {
			return null;
		}

		if ( $minutes < -840 || $minutes > 840 ) {
			return null;
		}

		return $minutes;
	}

	/**
	 * Cron and WP-CLI calls are the store, not a person at the keyboard.
	 *
	 * @return bool
	 */
	private static function is_browser_request() {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return false;
		}

		if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
			return false;
		}

		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) && is_string( $_SERVER['HTTP_USER_AGENT'] )
			? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) )
			: '';

		return '' !== $agent && false !== stripos( $agent, 'mozilla' );
	}

	/**
	 * @return string
	 */
	private static function admin_ip() {
		$candidates = array();

		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && is_string( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$candidates[] = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
		}

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ) {
			$candidates[] = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		foreach ( $candidates as $candidate ) {
			$ip = self::first_ip( $candidate );
			if ( '' !== $ip ) {
				return $ip;
			}
		}

		return '';
	}

	/**
	 * @return string
	 */
	private static function admin_user_agent() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) || ! is_string( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return '';
		}

		return self::clean_text( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 512 );
	}

	/**
	 * @param string $value Raw address, possibly a forwarded list.
	 * @return string
	 */
	private static function first_ip( $value ) {
		$value = trim( (string) $value );
		if ( false !== strpos( $value, ',' ) ) {
			$value = trim( explode( ',', $value )[0] );
		}

		$valid = filter_var( $value, FILTER_VALIDATE_IP );

		return false === $valid ? '' : $valid;
	}

	/**
	 * @param string $value Raw header value.
	 * @param int    $limit Maximum length.
	 * @return string
	 */
	private static function clean_text( $value, $limit ) {
		$value = preg_replace( '/[\x00-\x1F\x7F]/', ' ', (string) $value );
		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = trim( preg_replace( '/\s+/', ' ', $value ) );
		if ( strlen( $value ) > $limit ) {
			$value = substr( $value, 0, $limit );
		}

		return $value;
	}
}
