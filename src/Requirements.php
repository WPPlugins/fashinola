<?php
/**
 * WooCommerce requirement checks.
 *
 * @package Fashinola
 */

namespace Fashinola;

defined( 'ABSPATH' ) || exit;

/**
 * Detects whether WooCommerce is installed and active.
 */
class Requirements {

	/**
	 * WooCommerce plugin basename.
	 */
	const WOOCOMMERCE_BASENAME = 'woocommerce/woocommerce.php';

	/**
	 * Whether the WooCommerce plugin is active for this site.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_active() {
		if ( class_exists( 'WooCommerce' ) ) {
			return true;
		}

		return in_array( self::WOOCOMMERCE_BASENAME, self::active_plugins(), true );
	}

	/**
	 * Whether WooCommerce files are present in the plugins directory.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_installed() {
		return is_readable( WP_PLUGIN_DIR . '/' . self::WOOCOMMERCE_BASENAME );
	}

	/**
	 * Active plugin basenames, including network-activated plugins.
	 *
	 * @return string[]
	 */
	private static function active_plugins() {
		$plugins = (array) get_option( 'active_plugins', array() );

		if ( is_multisite() ) {
			$network = (array) get_site_option( 'active_sitewide_plugins', array() );
			$plugins = array_merge( $plugins, array_keys( $network ) );
		}

		return $plugins;
	}
}
