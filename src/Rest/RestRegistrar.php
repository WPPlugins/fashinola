<?php
/**
 * Registers Fashinola REST routes.
 *
 * @package Fashinola
 */

namespace Fashinola\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Boots REST API controllers.
 */
class RestRegistrar {

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * @return void
	 */
	public function register_routes() {
		( new BillingController() )->register_routes();
		( new GenerationController() )->register_routes();
		( new MediaController() )->register_routes();
		( new ProductController() )->register_routes();
		( new OAuthCallbackController() )->register_routes();
		( new SiteProofController() )->register_routes();
	}
}
