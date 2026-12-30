<?php
/**
 * Merchant-facing account connection notices.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\WooCommerce\SettingsRegistrar;

defined( 'ABSPATH' ) || exit;

/**
 * Maps connection results to safe admin notices.
 */
class AccountNotices {

	/**
	 * @param string $code Notice code.
	 * @return string
	 */
	public static function message( $code ) {
		$messages = array(
			'connected'                 => __( 'Your Fashinola account is connected.', 'fashinola' ),
			'disconnected'              => __( 'The Fashinola account was disconnected. This WordPress installation stays registered.', 'fashinola' ),
			'refreshed'                 => __( 'Fashinola account details were refreshed.', 'fashinola' ),
			'not_registered'            => __( 'This site is not registered with Fashinola yet. Try again in a few minutes.', 'fashinola' ),
			'register_rejected'         => __( 'Fashinola could not register this WordPress site. Try again from the Fashinola settings screen.', 'fashinola' ),
			'missing_token'             => __( 'This site is not registered with Fashinola yet. Try again in a few minutes.', 'fashinola' ),
			'api_unavailable'           => __( 'The Fashinola service is temporarily unavailable. Your connection was not changed.', 'fashinola' ),
			'authorization_cancelled'   => __( 'The Fashinola account connection was cancelled.', 'fashinola' ),
			'authorization_expired'     => __( 'The connection request expired. Start it again.', 'fashinola' ),
			'invalid_state'             => __( 'The connection attempt could not be verified. Start it again.', 'fashinola' ),
			'invalid_code'              => __( 'The authorization code was rejected. Start the connection again.', 'fashinola' ),
			'pkce_failed'               => __( 'Fashinola could not verify the connection request. Start it again.', 'fashinola' ),
			'authorization_replayed'    => __( 'This connection link was already used. Start the connection again.', 'fashinola' ),
			'already_connected'         => __( 'This website is already connected to a Fashinola account.', 'fashinola' ),
			'other_account'             => __( 'This website is already connected to another Fashinola account. Disconnect it there before connecting a different account.', 'fashinola' ),
			'https_required'            => __( 'Account connection needs an HTTPS address for this WordPress site.', 'fashinola' ),
			'permalinks_required'       => __( 'Account connection needs pretty permalinks so WordPress can receive the Fashinola callback.', 'fashinola' ),
			'authorization_url_rejected'=> __( 'Fashinola returned an authorization address that cannot be used.', 'fashinola' ),
			'token_invalid'             => __( 'Fashinola rejected the installation credentials. Try connecting again.', 'fashinola' ),
			'installation_revoked'      => __( 'This WordPress installation was revoked in Fashinola.', 'fashinola' ),
			'site_mismatch'             => __( 'The site address does not match the Fashinola installation for this plugin.', 'fashinola' ),
			'api_rejected'              => __( 'The Fashinola service could not complete the account request. Please try again.', 'fashinola' ),
		);

		return isset( $messages[ $code ] ) ? $messages[ $code ] : '';
	}

	/**
	 * @param string $error_code Plugin or API error code.
	 * @return string
	 */
	public static function notice_for_error_code( $error_code ) {
		$code = (string) $error_code;

		if ( 0 === strpos( $code, 'fashinola_' ) ) {
			$code = substr( $code, strlen( 'fashinola_' ) );
		}

		if ( '' === self::message( $code ) ) {
			return 'api_rejected';
		}

		return $code;
	}

	/**
	 * Render a flash notice on the Fashinola settings screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! is_admin() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice code after a nonce-checked redirect. No data is saved here.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$code = isset( $_GET['fashinola_account_notice'] ) ? sanitize_key( wp_unslash( $_GET['fashinola_account_notice'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( 'wc-settings' !== $page || SettingsRegistrar::TAB_ID !== $tab || '' === $code ) {
			return;
		}

		$message = self::message( $code );

		if ( '' === $message ) {
			return;
		}

		$class = in_array( $code, array( 'connected', 'disconnected', 'refreshed' ), true ) ? 'notice-success' : 'notice-warning';

		printf(
			'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $class ),
			esc_html( $message )
		);
	}
}
