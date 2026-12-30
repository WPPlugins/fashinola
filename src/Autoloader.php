<?php
/**
 * PSR-4 autoloader for the Fashinola namespace.
 *
 * @package Fashinola
 */

namespace Fashinola;

defined( 'ABSPATH' ) || exit;

/**
 * Loads Fashinola classes from the src directory.
 */
class Autoloader {

	/**
	 * Register the autoloader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a class file when it belongs to this plugin.
	 *
	 * @param string $class Fully qualified class name.
	 * @return void
	 */
	public static function load( $class ) {
		$prefix = __NAMESPACE__ . '\\';
		$length = strlen( $prefix );

		if ( strncmp( $prefix, $class, $length ) !== 0 ) {
			return;
		}

		$relative = substr( $class, $length );
		$path     = FASHINOLA_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
}
