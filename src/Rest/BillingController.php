<?php
/**
 * Billing quote REST endpoints.
 *
 * @package Fashinola
 */

namespace Fashinola\Rest;

use Fashinola\Account\BillingQuoteService;
use Fashinola\Security\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Exposes spendable credits and generation cost to the product editor.
 */
class BillingController {

	const NAMESPACE = 'fashinola/v1';

	/**
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/billing/quote',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'quote' ),
				'permission_callback' => array( $this, 'permissions_check' ),
			)
		);
	}

	/**
	 * @return bool|\WP_Error
	 */
	public function permissions_check() {
		return Capabilities::can_manage_generations();
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function quote() {
		$result = BillingQuoteService::get_quote();

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}
}
