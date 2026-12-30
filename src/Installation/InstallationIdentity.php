<?php
/**
 * Stable identifiers for a Fashinola plugin installation on a WordPress site.
 *
 * @package Fashinola
 */

namespace Fashinola\Installation;

use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Generates and persists client_device_id and vendor_id for the register API flow.
 *
 * client_device_id — unique per plugin install; maps to the anonymous API user/device.
 * vendor_id        — stable per WordPress site (store), similar to a mobile IDFV.
 */
class InstallationIdentity {

	/**
	 * API bundle identifier (must match Applications.bundle_id in the Fashinola API).
	 */
	const BUNDLE_ID = 'com.fashinola';

	/**
	 * OS slug sent to the register endpoint (uppercased server-side to WEB-WP).
	 */
	const OS_SLUG = 'web-wp';

	/**
	 * Ensure installation identifiers exist in plugin settings.
	 *
	 * @return void
	 */
	public static function ensure_identifiers() {
		$settings = Settings::all();
		$changed  = false;

		if ( ! self::is_valid_identifier( isset( $settings['client_device_id'] ) ? $settings['client_device_id'] : '' ) ) {
			$settings['client_device_id'] = self::generate_identifier();
			$changed                        = true;
		}

		if ( ! self::is_valid_identifier( isset( $settings['vendor_id'] ) ? $settings['vendor_id'] : '' ) ) {
			$settings['vendor_id'] = self::generate_identifier();
			$changed               = true;
		}

		if ( ! self::is_valid_uuid( isset( $settings['installation_uuid'] ) ? $settings['installation_uuid'] : '' ) ) {
			$settings['installation_uuid'] = self::generate_uuid();
			$changed                       = true;
		}

		if ( $changed ) {
			Settings::update( $settings );
		}
	}

	/**
	 * Installation UUID sent to the Fashinola account-connection API.
	 *
	 * Creates one UUID when the site does not already have a valid value.
	 *
	 * @return string
	 */
	public static function get_installation_uuid() {
		self::ensure_identifiers();

		$uuid = Settings::get( 'installation_uuid' );

		return is_string( $uuid ) ? trim( $uuid ) : '';
	}

	/**
	 * Whether a valid installation UUID is already stored.
	 *
	 * Does not generate a new UUID.
	 *
	 * @return bool
	 */
	public static function has_installation_uuid() {
		$settings = Settings::all();
		$uuid     = isset( $settings['installation_uuid'] ) ? $settings['installation_uuid'] : '';

		return self::is_valid_uuid( $uuid );
	}

	/**
	 * Build JSON body for POST /api/v1/register.
	 *
	 * @return array<string, mixed>
	 */
	public static function build_register_payload() {
		self::ensure_identifiers();

		$settings = Settings::all();
		$locale   = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$lang     = self::locale_to_language_code( $locale );

		$payload = array(
			'timezone'           => self::resolve_timezone(),
			'device_name'        => self::resolve_device_name(),
			'device_agent'       => self::build_device_agent(),
			'email'              => self::resolve_register_email(),
			'vendor_id'          => (string) $settings['vendor_id'],
			'client_device_id'   => (string) $settings['client_device_id'],
			'device_language'    => $lang,
			'bundle_id'          => self::BUNDLE_ID,
			'app_version'        => (string) FASHINOLA_VERSION,
			'os'                 => self::OS_SLUG,
			'country'            => self::resolve_country(),
			'os_version'         => self::resolve_os_version(),
		);

		/**
		 * Filter the register request payload before it is sent to the Fashinola API.
		 *
		 * @param array<string, mixed> $payload Register JSON body.
		 */
		return apply_filters( 'fashinola_register_payload', $payload );
	}

	/**
	 * Store the email of the user who activated the plugin (for later register retries).
	 *
	 * @return void
	 */
	public static function capture_activation_email() {
		$email = self::resolve_register_email_from_context();

		if ( '' === $email ) {
			return;
		}

		$settings                  = Settings::all();
		$settings['register_email'] = $email;
		Settings::update( $settings );
	}

	/**
	 * @return string
	 */
	public static function build_device_agent() {
		return 'fashinola/' . (string) FASHINOLA_VERSION;
	}

	/**
	 * User-Agent header value (must include fashinola/x.y.z for API validation).
	 *
	 * @return string
	 */
	public static function build_user_agent_header() {
		return 'Fashinola/' . (string) FASHINOLA_VERSION . ' WordPress/' . get_bloginfo( 'version' );
	}

	/**
	 * @param string $value Candidate identifier.
	 * @return bool
	 */
	private static function is_valid_identifier( $value ) {
		$value = trim( (string) $value );

		return strlen( $value ) >= 16 && strlen( $value ) <= 64;
	}

	/**
	 * @return string
	 */
	private static function generate_identifier() {
		if ( function_exists( 'wp_generate_uuid4' ) ) {
			return strtoupper( str_replace( '-', '', wp_generate_uuid4() ) );
		}

		return strtoupper( wp_generate_password( 32, false, false ) );
	}

	/**
	 * @return string
	 */
	private static function generate_uuid() {
		if ( function_exists( 'wp_generate_uuid4' ) ) {
			return strtolower( wp_generate_uuid4() );
		}

		$bytes    = random_bytes( 16 );
		$bytes[6] = chr( ord( $bytes[6] ) & 0x0f | 0x40 );
		$bytes[8] = chr( ord( $bytes[8] ) & 0x3f | 0x80 );
		$hex      = bin2hex( $bytes );

		return sprintf(
			'%s-%s-%s-%s-%s',
			substr( $hex, 0, 8 ),
			substr( $hex, 8, 4 ),
			substr( $hex, 12, 4 ),
			substr( $hex, 16, 4 ),
			substr( $hex, 20, 12 )
		);
	}

	/**
	 * @param mixed $value Candidate UUID.
	 * @return bool
	 */
	private static function is_valid_uuid( $value ) {
		$value = trim( (string) $value );

		return 1 === preg_match(
			'/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
			$value
		);
	}

	/**
	 * @return string
	 */
	/**
	 * Email sent on POST /api/v1/register (required by the API DeviceForm).
	 *
	 * @return string
	 */
	private static function resolve_register_email() {
		$settings = Settings::all();

		if ( isset( $settings['register_email'] ) && is_string( $settings['register_email'] ) ) {
			$stored = sanitize_email( $settings['register_email'] );

			if ( is_email( $stored ) ) {
				return $stored;
			}
		}

		$email = self::resolve_register_email_from_context();

		/**
		 * Filter the email address sent on plugin registration.
		 *
		 * @param string $email Sanitized email.
		 */
		return (string) apply_filters( 'fashinola_register_email', $email );
	}

	/**
	 * WordPress user who triggered the request, else site admin email.
	 *
	 * @return string
	 */
	private static function resolve_register_email_from_context() {
		if ( function_exists( 'wp_get_current_user' ) ) {
			$user = wp_get_current_user();

			if ( is_object( $user ) && ! empty( $user->ID ) ) {
				$email = sanitize_email( (string) $user->user_email );

				if ( is_email( $email ) ) {
					return $email;
				}
			}
		}

		$admin_email = get_option( 'admin_email' );

		if ( is_string( $admin_email ) ) {
			$email = sanitize_email( $admin_email );

			if ( is_email( $email ) ) {
				return $email;
			}
		}

		return '';
	}

	private static function resolve_timezone() {
		if ( function_exists( 'wp_timezone_string' ) ) {
			$tz = wp_timezone_string();
			if ( is_string( $tz ) && '' !== $tz ) {
				return $tz;
			}
		}

		return 'UTC';
	}

	/**
	 * Client browser / device label for the register payload (max 255 chars).
	 *
	 * Registration runs when the merchant clicks Connect Account, so we use that
	 * request's User-Agent—not the WordPress site title.
	 *
	 * @return string
	 */
	private static function resolve_device_name() {
		$user_agent = self::get_request_user_agent();
		$name       = '';

		if ( '' !== $user_agent ) {
			$name = self::summarize_user_agent( $user_agent );

			if ( '' === $name ) {
				$name = $user_agent;
			}
		}

		if ( '' === $name ) {
			$host = wp_parse_url( home_url(), PHP_URL_HOST );
			$name = is_string( $host ) && '' !== $host
				? sprintf( 'WordPress (%s)', $host )
				: 'WordPress';
		}

		$name = sanitize_text_field( $name );

		/**
		 * Filter device_name sent to POST /api/v1/register.
		 *
		 * @param string $name       Resolved device label.
		 * @param string $user_agent Raw HTTP User-Agent when available.
		 */
		$name = apply_filters( 'fashinola_register_device_name', $name, $user_agent );

		return self::truncate_string( $name, 255 );
	}

	/**
	 * @return string
	 */
	private static function get_request_user_agent() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) || ! is_string( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return '';
		}

		return trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) );
	}

	/**
	 * Short human-readable label from a User-Agent string.
	 *
	 * @param string $user_agent HTTP User-Agent.
	 * @return string
	 */
	private static function summarize_user_agent( $user_agent ) {
		$user_agent = (string) $user_agent;

		if ( '' === $user_agent ) {
			return '';
		}

		$browser = '';

		if ( preg_match( '/Edg\//i', $user_agent ) ) {
			$browser = 'Edge';
		} elseif ( preg_match( '/OPR\//i', $user_agent ) || preg_match( '/Opera/i', $user_agent ) ) {
			$browser = 'Opera';
		} elseif ( preg_match( '/Chrome\//i', $user_agent ) ) {
			$browser = 'Chrome';
		} elseif ( preg_match( '/Firefox\//i', $user_agent ) ) {
			$browser = 'Firefox';
		} elseif ( preg_match( '/Safari\//i', $user_agent ) ) {
			$browser = 'Safari';
		}

		$platform = '';

		if ( preg_match( '/iPhone/i', $user_agent ) ) {
			$platform = 'iPhone';
		} elseif ( preg_match( '/iPad/i', $user_agent ) ) {
			$platform = 'iPad';
		} elseif ( preg_match( '/Android/i', $user_agent ) ) {
			$platform = 'Android';
		} elseif ( preg_match( '/Windows NT/i', $user_agent ) ) {
			$platform = 'Windows';
		} elseif ( preg_match( '/Mac OS X/i', $user_agent ) ) {
			$platform = 'macOS';
		} elseif ( preg_match( '/Linux/i', $user_agent ) ) {
			$platform = 'Linux';
		}

		if ( '' !== $browser && '' !== $platform ) {
			return $browser . ' on ' . $platform;
		}

		if ( '' !== $browser ) {
			return $browser;
		}

		return '';
	}

	/**
	 * @param string $value   Input string.
	 * @param int    $max_len Maximum length.
	 * @return string
	 */
	private static function truncate_string( $value, $max_len ) {
		$value = (string) $value;

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, $max_len );
		}

		return substr( $value, 0, $max_len );
	}

	/**
	 * @param string $locale WordPress locale.
	 * @return string
	 */
	private static function locale_to_language_code( $locale ) {
		$locale = sanitize_text_field( (string) $locale );
		$parts  = explode( '_', $locale );

		return sanitize_key( $parts[0] );
	}

	/**
	 * @return string Two-letter country code or empty string.
	 */
	private static function resolve_country() {
		if ( function_exists( 'WC' ) ) {
			$wc = WC();

			if ( is_object( $wc ) && isset( $wc->countries ) && is_object( $wc->countries ) && method_exists( $wc->countries, 'get_base_country' ) ) {
				$country = $wc->countries->get_base_country();

				if ( is_string( $country ) && 2 === strlen( $country ) ) {
					return strtoupper( $country );
				}
			}
		}

		return '';
	}

	/**
	 * @return string
	 */
	private static function resolve_os_version() {
		$wp_version = get_bloginfo( 'version' );

		return is_string( $wp_version ) ? sanitize_text_field( $wp_version ) : '';
	}
}
