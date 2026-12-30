<?php
/**
 * Browser redirects to the Fashinola pricing portal.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\Account\AuthorizationUrlValidator;
use Fashinola\Account\PricingPortal;
use Fashinola\Api\ApiEnvironment;

defined( 'ABSPATH' ) || exit;

/**
 * Privileged admin-post handler for authenticated pricing links.
 */
class AccountPortalActions {

	/**
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_' . PricingPortal::ACTION, array( $this, 'open_pricing_portal' ) );
	}

	/**
	 * @return void
	 */
	public function open_pricing_portal() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to open Fashinola pricing.', 'fashinola' ) );
		}

		check_admin_referer( PricingPortal::NONCE );

		$url = PricingPortal::resolve_browser_url();

		if ( is_wp_error( $url ) ) {
			wp_die( esc_html( $url->get_error_message() ) );
		}

		$this->redirect_external( $url );
	}

	/**
	 * Send the browser to a Fashinola host that passed the portal allowlist.
	 *
	 * @param string $url Candidate portal or pricing URL.
	 * @return void
	 */
	private function redirect_external( $url ) {
		$validated = esc_url_raw( (string) $url );

		if ( '' === $validated ) {
			$validated = esc_url_raw( ApiEnvironment::get_pricing_url() );
		}

		$host = wp_parse_url( $validated, PHP_URL_HOST );

		if ( ! is_string( $host ) || ! AuthorizationUrlValidator::allows_redirect_host( $host ) ) {
			wp_die( esc_html__( 'Fashinola did not return a usable pricing address.', 'fashinola' ) );
		}

		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) use ( $host ) {
				if ( ! is_array( $hosts ) ) {
					$hosts = array();
				}

				$hosts[] = $host;

				return $hosts;
			}
		);

		wp_safe_redirect( $validated, 302, 'Fashinola' );
		exit;
	}
}
