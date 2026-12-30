<?php
/**
 * When to prompt merchants to confirm their Fashinola email for welcome credits.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

use Fashinola\Api\ApiEnvironment;

defined( 'ABSPATH' ) || exit;

/**
 * Connected accounts must confirm email on Fashinola.com before one-time welcome credits apply.
 */
class EmailConfirmationNoticePolicy {

	/**
	 * @param array<string, mixed> $view Connection view from ConnectionStatus.
	 * @return bool
	 */
	public static function should_show_notice( array $view ) {
		$state = isset( $view['state'] ) ? (string) $view['state'] : '';

		if ( ! in_array( $state, array( 'connected', 'subscription_inactive' ), true ) ) {
			return false;
		}

		return array_key_exists( 'email_confirmed', $view ) && false === $view['email_confirmed'];
	}

	/**
	 * @return string
	 */
	public static function dashboard_url() {
		return ApiEnvironment::get_dashboard_url();
	}

	/**
	 * @return string
	 */
	public static function notice_message() {
		return __(
			'Confirm your email on Fashinola.com to receive one-time welcome credits and try virtual try-on in WooCommerce.',
			'fashinola'
		);
	}
}