<?php
/**
 * Fashinola API environment and base URL resolution.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Maps plugin API environments to service base URLs.
 */
class ApiEnvironment {

	const ENV_DEVELOPMENT = 'development';
	const ENV_STAGE       = 'stage';
	const ENV_PRODUCTION  = 'production';

	/**
	 * Default base URLs for each Fashinola API environment.
	 *
	 * The published plugin always uses the public API. Another host is used
	 * only when config.environment.php, or wp-config.php, defines
	 * FASHINOLA_API_BASE_URL. That file is omitted from the distribution zip.
	 *
	 * @return array<string, string>
	 */
	public static function base_urls() {
		$production = 'https://fashinola.com/api/v1';
		$urls       = array(
			self::ENV_DEVELOPMENT => $production,
			self::ENV_STAGE       => $production,
			self::ENV_PRODUCTION  => $production,
		);

		/**
		 * Filter default Fashinola API base URLs by environment.
		 *
		 * @param array<string, string> $urls Environment slug => base URL.
		 */
		return apply_filters( 'fashinola_api_environment_base_urls', $urls );
	}

	/**
	 * Resolve the active Fashinola API environment slug.
	 *
	 * Stores use production when no override is configured. Development and
	 * stage are selected only when FASHINOLA_API_ENVIRONMENT is defined.
	 *
	 * @return string
	 */
	public static function resolve() {
		$environment = self::environment_from_config();

		/**
		 * Filter the resolved Fashinola API environment slug.
		 *
		 * @param string $environment One of development, stage, or production.
		 */
		return (string) apply_filters( 'fashinola_api_environment', $environment );
	}

	/**
	 * Read the developer environment override.
	 *
	 * Constant wins over the environment variable. Any other value, including
	 * an empty one, stays on production.
	 *
	 * @return string
	 */
	private static function environment_from_config() {
		$configured = '';

		if ( defined( 'FASHINOLA_API_ENVIRONMENT' ) && is_string( FASHINOLA_API_ENVIRONMENT ) ) {
			$configured = strtolower( trim( FASHINOLA_API_ENVIRONMENT ) );
		}

		if ( '' === $configured ) {
			$env_value = getenv( 'FASHINOLA_API_ENVIRONMENT' );

			if ( is_string( $env_value ) ) {
				$configured = strtolower( trim( $env_value ) );
			}
		}

		$allowed = array(
			self::ENV_DEVELOPMENT,
			self::ENV_STAGE,
			self::ENV_PRODUCTION,
		);

		if ( in_array( $configured, $allowed, true ) ) {
			return $configured;
		}

		return self::ENV_PRODUCTION;
	}

	/**
	 * Base URL for the resolved API environment.
	 *
	 * Override order:
	 * 1. FASHINOLA_API_BASE_URL from config.environment.php or wp-config.php
	 * 2. FASHINOLA_API_BASE_URL environment variable (Docker)
	 * 3. Resolved environment map below
	 *
	 * @return string
	 */
	public static function get_base_url() {
		$override = self::get_configured_override_url();

		if ( '' !== $override ) {
			return $override;
		}

		$environment = self::resolve();
		$urls        = self::base_urls();

		if ( isset( $urls[ $environment ] ) && is_string( $urls[ $environment ] ) ) {
			return untrailingslashit( $urls[ $environment ] );
		}

		if ( isset( $urls[ self::ENV_PRODUCTION ] ) ) {
			return untrailingslashit( (string) $urls[ self::ENV_PRODUCTION ] );
		}

		return 'https://fashinola.com/api/v1';
	}

	/**
	 * Explicit API base URL override for Docker or custom infrastructure.
	 *
	 * @return string
	 */
	public static function get_configured_override_url() {
		if ( defined( 'FASHINOLA_API_BASE_URL' ) && is_string( FASHINOLA_API_BASE_URL ) && '' !== FASHINOLA_API_BASE_URL ) {
			return untrailingslashit( FASHINOLA_API_BASE_URL );
		}

		$env_url = getenv( 'FASHINOLA_API_BASE_URL' );

		if ( is_string( $env_url ) && '' !== trim( $env_url ) ) {
			return untrailingslashit( trim( $env_url ) );
		}

		return '';
	}

	/**
	 * Browser origin for account links when the API host is not that address.
	 *
	 * Set FASHINOLA_PUBLIC_BASE_URL in config.environment.php. Without that
	 * constant the service host is used. Customer installs leave it unset.
	 *
	 * Override order:
	 * 1. FASHINOLA_PUBLIC_BASE_URL from config.environment.php or wp-config.php
	 * 2. FASHINOLA_PUBLIC_BASE_URL environment variable
	 *
	 * @return string Empty when no public origin is configured.
	 */
	public static function get_public_base_url() {
		$override = '';

		if ( defined( 'FASHINOLA_PUBLIC_BASE_URL' ) && is_string( FASHINOLA_PUBLIC_BASE_URL ) ) {
			$override = trim( FASHINOLA_PUBLIC_BASE_URL );
		}

		if ( '' === $override ) {
			$env_url = getenv( 'FASHINOLA_PUBLIC_BASE_URL' );

			if ( is_string( $env_url ) ) {
				$override = trim( $env_url );
			}
		}

		if ( '' === $override ) {
			return '';
		}

		/**
		 * Filter the development URL opened in the browser.
		 *
		 * @param string $override Public origin, without a trailing slash.
		 */
		$override = apply_filters( 'fashinola_public_base_url', untrailingslashit( $override ) );

		return is_string( $override ) ? untrailingslashit( $override ) : '';
	}

	/**
	 * Whether image payloads should prefer base64 for the active environment.
	 *
	 * @return bool
	 */
	public static function uses_base64_images() {
		return self::ENV_DEVELOPMENT === self::resolve();
	}

	/**
	 * Public pricing page URL for the active API environment.
	 *
	 * @return string
	 */
	public static function get_pricing_url() {
		$url = self::public_page_url( 'pricing', 'https://fashinola.com/pricing' );

		/**
		 * Filter the Fashinola pricing page URL shown in the plugin UI.
		 *
		 * @param string $url Pricing page URL.
		 */
		return esc_url_raw( (string) apply_filters( 'fashinola_pricing_url', $url ) );
	}

	/**
	 * Public documentation URL for the active API environment.
	 *
	 * FASHINOLA_PUBLIC_BASE_URL is used when it is set. Otherwise the public
	 * site that matches the API host is used, falling back to fashinola.com.
	 *
	 * @return string
	 */
	public static function get_docs_url() {
		$url = self::public_page_url( 'docs', 'https://fashinola.com/docs' );

		/**
		 * Filter the Fashinola documentation URL shown in the plugin UI.
		 *
		 * @param string $url Documentation URL.
		 */
		return esc_url_raw( (string) apply_filters( 'fashinola_docs_url', $url ) );
	}

	/**
	 * Public account dashboard URL for the active API environment.
	 *
	 * @return string
	 */
	public static function get_dashboard_url() {
		$url = self::public_page_url( 'dashboard', 'https://fashinola.com/dashboard' );

		/**
		 * Filter the Fashinola dashboard URL shown in the plugin UI.
		 *
		 * @param string $url Dashboard URL.
		 */
		return esc_url_raw( (string) apply_filters( 'fashinola_dashboard_url', $url ) );
	}

	/**
	 * Public merchant registration URL for the active API environment.
	 *
	 * @return string
	 */
	public static function get_register_url() {
		$url = self::public_page_url( 'account/register', 'https://fashinola.com/account/register' );

		/**
		 * Filter the Fashinola registration URL shown in the plugin UI.
		 *
		 * @param string $url Registration URL.
		 */
		return esc_url_raw( (string) apply_filters( 'fashinola_register_url', $url ) );
	}

	/**
	 * Public Fashinola site page for the active environment.
	 *
	 * @param string $path    Path segment, without a leading slash.
	 * @param string $default URL used when the API host is not an official Fashinola host.
	 * @return string
	 */
	private static function public_page_url( $path, $default ) {
		$path   = '/' . ltrim( (string) $path, '/' );
		$public = self::get_public_base_url();

		if ( '' !== $public ) {
			return untrailingslashit( $public ) . $path;
		}

		$base  = self::get_base_url();
		$parts = wp_parse_url( $base );

		if ( is_array( $parts ) && ! empty( $parts['host'] ) ) {
			$host = strtolower( (string) $parts['host'] );

			if ( self::is_official_host( $host ) ) {
				$scheme = ! empty( $parts['scheme'] ) ? $parts['scheme'] : 'https';

				return $scheme . '://' . $parts['host'] . $path;
			}
		}

		return $default;
	}

	/**
	 * Whether outbound calls to the resolved API host must verify TLS certificates.
	 *
	 * fashinola.com always verifies. Any other host verifies unless
	 * FASHINOLA_API_SSLVERIFY is set to false outside the plugin.
	 *
	 * @return bool
	 */
	public static function should_verify_ssl() {
		$parts = wp_parse_url( self::get_base_url() );
		$host  = ( is_array( $parts ) && ! empty( $parts['host'] ) ) ? strtolower( (string) $parts['host'] ) : '';

		if ( '' === $host || self::is_official_host( $host ) ) {
			return true;
		}

		return ! self::ssl_verification_disabled();
	}

	/**
	 * Whether local configuration turns TLS verification off.
	 *
	 * @return bool
	 */
	private static function ssl_verification_disabled() {
		if ( defined( 'FASHINOLA_API_SSLVERIFY' ) ) {
			return ! self::is_truthy_flag( FASHINOLA_API_SSLVERIFY );
		}

		$env_value = getenv( 'FASHINOLA_API_SSLVERIFY' );

		if ( ! is_string( $env_value ) || '' === trim( $env_value ) ) {
			return false;
		}

		return ! self::is_truthy_flag( $env_value );
	}

	/**
	 * @param mixed $value Config flag.
	 * @return bool
	 */
	private static function is_truthy_flag( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_int( $value ) ) {
			return 1 === $value;
		}

		return in_array( strtolower( trim( (string) $value ) ), array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * @param string $host URL host.
	 * @return bool
	 */
	private static function is_official_host( $host ) {
		if ( 'fashinola.com' === $host || 'www.fashinola.com' === $host ) {
			return true;
		}

		$suffix = '.fashinola.com';
		$length = strlen( $suffix );

		return strlen( $host ) > $length && substr( $host, -$length ) === $suffix;
	}

}
