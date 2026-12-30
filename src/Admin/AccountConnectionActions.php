<?php
/**
 * Admin actions for connecting and disconnecting a Fashinola account.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\Account\AuthorizationUrlValidator;
use Fashinola\Account\ConnectionService;
use Fashinola\Api\ApiException;
use Fashinola\WooCommerce\SettingsRegistrar;

defined( 'ABSPATH' ) || exit;

/**
 * Handles privileged account connection actions from the settings screen.
 */
class AccountConnectionActions {

	/**
	 * Register admin post handlers.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_fashinola_connect_account', array( $this, 'connect' ) );
		add_action( 'admin_post_fashinola_disconnect_account', array( $this, 'disconnect' ) );
		add_action( 'admin_post_fashinola_refresh_account', array( $this, 'refresh' ) );
	}

	/**
	 * @return void
	 */
	public function connect() {
		$this->authorize();

		try {
			$url = ConnectionService::begin();
		} catch ( ApiException $exception ) {
			$this->redirect_settings( AccountNotices::notice_for_error_code( $exception->get_error_code() ) );
		}

		$this->redirect_external( $url );
	}

	/**
	 * @return void
	 */
	public function disconnect() {
		$this->authorize();

		try {
			ConnectionService::disconnect();
		} catch ( ApiException $exception ) {
			$this->redirect_settings( AccountNotices::notice_for_error_code( $exception->get_error_code() ) );
		}

		$this->redirect_settings( 'disconnected' );
	}

	/**
	 * @return void
	 */
	public function refresh() {
		$this->authorize();

		$view = ConnectionService::refresh();
		$code = ( isset( $view['state'] ) && 'api_unavailable' === $view['state'] ) ? 'api_unavailable' : 'refreshed';

		$this->redirect_settings( $code );
	}

	/**
	 * Settings URL that carries a safe notice code.
	 *
	 * @param string $notice Notice code.
	 * @return string
	 */
	public static function settings_redirect_url( $notice ) {
		return add_query_arg(
			array(
				'fashinola_account_notice' => sanitize_key( $notice ),
			),
			SettingsRegistrar::settings_url()
		);
	}

	/**
	 * @return void
	 */
	private function authorize() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Fashinola.', 'fashinola' ), 403 );
		}

		check_admin_referer( 'fashinola_account_connection', 'fashinola_account_nonce' );
	}

	/**
	 * @param string $notice Notice code.
	 * @return void
	 */
	private function redirect_settings( $notice ) {
		wp_safe_redirect( self::settings_redirect_url( $notice ) );
		exit;
	}

	/**
	 * @param string $url Validated Fashinola authorization URL.
	 * @return void
	 */
	private function redirect_external( $url ) {
		$validated = AuthorizationUrlValidator::validate( $url );

		if ( is_wp_error( $validated ) ) {
			$this->redirect_settings( 'authorization_url_rejected' );
		}

		$host = wp_parse_url( $validated, PHP_URL_HOST );

		if ( ! is_string( $host ) || '' === $host ) {
			$this->redirect_settings( 'authorization_url_rejected' );
		}

		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) use ( $host ) {
				$hosts[] = $host;

				return $hosts;
			}
		);

		wp_safe_redirect( $validated );
		exit;
	}
}
