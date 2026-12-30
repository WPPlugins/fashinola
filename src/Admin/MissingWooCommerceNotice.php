<?php
/**
 * Admin notice shown when WooCommerce is missing.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\Requirements;

defined( 'ABSPATH' ) || exit;

/**
 * Explains that Fashinola cannot run without WooCommerce.
 */
class MissingWooCommerceNotice {

	/**
	 * Register the admin notice.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Render the notice for users who can manage plugins.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( Requirements::is_woocommerce_active() ) {
			return;
		}

		if ( Requirements::is_woocommerce_installed() ) {
			$message = __( 'Fashinola requires WooCommerce. Activate WooCommerce to try garments on your model photos.', 'fashinola' );
		} else {
			$message = __( 'Fashinola requires WooCommerce. Install and activate WooCommerce to try garments on your model photos.', 'fashinola' );
		}

		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			esc_html( $message )
		);
	}
}
