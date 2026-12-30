<?php
/**
 * Plugin Name:       Fashinola – Virtual Try-On
 * Plugin URI:        https://fashinola.com/woocommerce
 * Description:       AI virtual try-on for WooCommerce. Turn product photos into realistic model photos with images of models you choose.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Fashinola
 * Author URI:        https://fashinola.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fashinola
 * Domain Path:       /languages
 * WC requires at least: 8.2
 * WC tested up to:   11.3
 *
 * @package Fashinola
 */

defined( 'ABSPATH' ) || exit;

define( 'FASHINOLA_VERSION', '1.0.0' );
define( 'FASHINOLA_FILE', __FILE__ );
define( 'FASHINOLA_PATH', plugin_dir_path( __FILE__ ) );
define( 'FASHINOLA_URL', plugin_dir_url( __FILE__ ) );

/*
 * Optional local override. The published zip does not include this file.
 * A store without it uses https://fashinola.com/api/v1.
 */
$fashinola_environment_file = FASHINOLA_PATH . 'config.environment.php';

if ( is_readable( $fashinola_environment_file ) ) {
	require_once $fashinola_environment_file;
}

unset( $fashinola_environment_file );

require_once FASHINOLA_PATH . 'src/Autoloader.php';

Fashinola\Autoloader::register();
Fashinola\Plugin::register_hooks();
