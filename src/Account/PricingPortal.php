<?php
/**
 * Signed-in pricing portal links for connected WordPress stores.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

use Fashinola\Api\ApiEnvironment;
use Fashinola\Api\ApiException;
use Fashinola\Api\Client;
use Fashinola\Api\ConnectionClient;
use Fashinola\Installation\RegistrationService;
use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Builds merchant URLs that open Fashinola pricing after browser sign-in.
 */
class PricingPortal {

	const ACTION = 'fashinola_open_pricing_portal';

	const NONCE = 'fashinola_open_pricing_portal';

	/**
	 * Whether the store can use the authenticated portal handshake.
	 *
	 * @return bool
	 */
	public static function can_use_portal() {
		return AccountStore::is_connected()
			&& RegistrationService::is_plugin_installation_linked()
			&& Settings::has_api_token_key()
			&& ( new Client() )->is_configured();
	}

	/**
	 * Link for settings UI, product modal, and notices.
	 *
	 * Connected stores use a privileged WordPress redirect that mints a one-time Fashinola portal URL.
	 *
	 * @return string
	 */
	public static function link_url() {
		if ( ! self::can_use_portal() || ! current_user_can( 'manage_woocommerce' ) ) {
			return ApiEnvironment::get_pricing_url();
		}

		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION ),
			self::NONCE
		);
	}

	/**
	 * Resolve the browser destination after validating the portal URL from the API.
	 *
	 * @return string|\WP_Error
	 */
	public static function resolve_browser_url() {
		if ( ! self::can_use_portal() ) {
			return new \WP_Error(
				'fashinola_portal_unavailable',
				__( 'Connect your Fashinola account before opening pricing.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		try {
			$response = ( new ConnectionClient() )->portal( 'pricing' );
		} catch ( ApiException $exception ) {
			return $exception->to_wp_error();
		}

		$portal_url = isset( $response['portal_url'] ) ? trim( (string) $response['portal_url'] ) : '';

		if ( '' === $portal_url ) {
			return new \WP_Error(
				'fashinola_portal_invalid',
				__( 'Fashinola did not return a portal address.', 'fashinola' ),
				array( 'status' => 502 )
			);
		}

		$validated = AuthorizationUrlValidator::validate_portal( $portal_url );

		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		return $validated;
	}
}
