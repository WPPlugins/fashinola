<?php
/**
 * Registers the Fashinola WooCommerce settings tab.
 *
 * @package Fashinola
 */

namespace Fashinola\WooCommerce;

use Fashinola\Admin\AccountConnectionActions;
use Fashinola\Admin\AccountConnectionField;
use Fashinola\Admin\AccountNotices;
use Fashinola\Admin\SecretFieldRenderer;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks Fashinola into WooCommerce settings.
 */
class SettingsRegistrar {

	/**
	 * WooCommerce settings page slug.
	 */
	const PAGE_SLUG = 'wc-settings';

	/**
	 * Fashinola settings tab ID.
	 */
	const TAB_ID = 'fashinola';

	/**
	 * Register WooCommerce settings integrations.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'register_settings_page' ) );
		add_action( 'woocommerce_admin_field_fashinola_secret', array( SecretFieldRenderer::class, 'render_wc_field' ) );
		add_action( 'woocommerce_admin_field_fashinola_account', array( AccountConnectionField::class, 'render' ) );
		add_action( 'admin_notices', array( AccountNotices::class, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'redirect_legacy_settings_page' ) );
		( new AccountConnectionActions() )->register();
	}

	/**
	 * Add the Fashinola settings tab.
	 *
	 * @param array<int, \WC_Settings_Page> $pages Registered settings pages.
	 * @return array<int, \WC_Settings_Page>
	 */
	public function register_settings_page( $pages ) {
		if ( ! class_exists( '\WC_Settings_Page', false ) ) {
			return $pages;
		}

		$pages[] = new SettingsPage();

		return $pages;
	}

	/**
	 * Load settings assets on the Fashinola tab.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'woocommerce_page_wc-settings' !== $hook_suffix ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab routing only. No data is saved.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		if ( self::TAB_ID !== $tab ) {
			return;
		}

		$style_path = FASHINOLA_PATH . 'assets/css/admin-settings.css';
		$script_path = FASHINOLA_PATH . 'assets/js/admin-settings.js';

		wp_enqueue_style( 'dashicons' );

		wp_enqueue_style(
			'fashinola-admin-settings',
			FASHINOLA_URL . 'assets/css/admin-settings.css',
			array( 'dashicons' ),
			file_exists( $style_path ) ? (string) filemtime( $style_path ) : FASHINOLA_VERSION
		);

		wp_enqueue_script(
			'fashinola-admin-settings',
			FASHINOLA_URL . 'assets/js/admin-settings.js',
			array(),
			file_exists( $script_path ) ? (string) filemtime( $script_path ) : FASHINOLA_VERSION,
			true
		);
	}

	/**
	 * Redirect the old standalone settings page to WooCommerce settings.
	 *
	 * @return void
	 */
	public function redirect_legacy_settings_page() {
		global $pagenow;

		if ( 'admin.php' !== $pagenow ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Legacy admin page slug. This redirect does not change stored data.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( 'fashinola' === $page || \Fashinola\Admin\MainMenu::SETTINGS_SLUG === $page ) {
			wp_safe_redirect( self::settings_url() );
			exit;
		}
	}

	/**
	 * Build the WooCommerce settings URL for the Fashinola tab.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=' . self::TAB_ID );
	}
}
