<?php
/**
 * Declares compatibility with WooCommerce features.
 *
 * @package Fashinola
 */

namespace Fashinola\WooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Feature compatibility declarations.
 */
class Compatibility {

	/**
	 * Declare compatibility with WooCommerce features this plugin does not block.
	 *
	 * Must run on before_woocommerce_init.
	 *
	 * @return void
	 */
	public static function declare_features() {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			FASHINOLA_FILE,
			true
		);

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'cart_checkout_blocks',
			FASHINOLA_FILE,
			true
		);
	}
}
