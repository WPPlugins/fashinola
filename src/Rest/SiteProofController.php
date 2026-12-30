<?php
/**
 * Public proof that this WordPress site holds the Fashinola registration challenge.
 *
 * @package Fashinola
 */

namespace Fashinola\Rest;

use Fashinola\Installation\SiteProof;

defined( 'ABSPATH' ) || exit;

/**
 * GET /wp-json/fashinola/v1/site-proof
 *
 * The Fashinola API reads this while the merchant connects the store. The
 * response exists only while a challenge is pending, and it is not a credential
 * for later API calls.
 */
class SiteProofController {

	const NAMESPACE = 'fashinola/v1';

	/**
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/site-proof',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'show' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function show() {
		$challenge = SiteProof::current();

		if ( '' === $challenge ) {
			return new \WP_Error(
				'fashinola_site_proof_missing',
				__( 'No Fashinola site verification is pending.', 'fashinola' ),
				array( 'status' => 404 )
			);
		}

		return rest_ensure_response(
			array(
				'challenge' => $challenge,
			)
		);
	}
}
