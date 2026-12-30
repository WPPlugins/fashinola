<?php
/**
 * Product helper REST endpoints.
 *
 * @package Fashinola
 */

namespace Fashinola\Rest;

use Fashinola\Security\Capabilities;
use Fashinola\WooCommerce\ProductGalleryService;

defined( 'ABSPATH' ) || exit;

/**
 * REST routes for product image discovery.
 */
class ProductController {

	const NAMESPACE = 'fashinola/v1';

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/products/(?P<id>\d+)/images',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_images' ),
					'permission_callback' => array( $this, 'permissions_check' ),
					'args'                => array(
						'id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);
	}

	/**
	 * Product image discovery requires access to that product.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool|\WP_Error
	 */
	public function permissions_check( \WP_REST_Request $request ) {
		if ( ! Capabilities::can_manage_generations() ) {
			return false;
		}

		return Capabilities::require_product_access( (int) $request['id'] );
	}

	/**
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_images( \WP_REST_Request $request ) {
		$product_id = (int) $request['id'];
		$access     = Capabilities::require_product_access( $product_id );

		if ( is_wp_error( $access ) ) {
			return $access;
		}

		$images = ( new ProductGalleryService() )->get_product_images( $product_id );

		if ( is_wp_error( $images ) ) {
			return $images;
		}

		return rest_ensure_response( $images );
	}
}
