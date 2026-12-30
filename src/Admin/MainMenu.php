<?php
/**
 * Top-level Fashinola entry in the WordPress admin menu.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\WooCommerce\SettingsRegistrar;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Fashinola admin menu above WooCommerce.
 */
class MainMenu {

	/**
	 * Settings submenu slug (redirects to WooCommerce → Settings → Fashinola).
	 */
	const SETTINGS_SLUG = 'fashinola-settings';

	/**
	 * Menu order: just above WooCommerce (55.6).
	 */
	const MENU_POSITION = 55.5;

	/**
	 * @var GenerationsPage
	 */
	private $generations_page;

	/**
	 * @var GuidePage
	 */
	private $guide_page;

	/**
	 * @param GenerationsPage|null $generations_page Generations screen.
	 * @param GuidePage|null       $guide_page       Guide screen.
	 */
	public function __construct( GenerationsPage $generations_page = null, GuidePage $guide_page = null ) {
		$this->generations_page = $generations_page ? $generations_page : new GenerationsPage();
		$this->guide_page       = $guide_page ? $guide_page : new GuidePage();
	}

	/**
	 * Register admin menu hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'register_menus' ), 54 );
		add_action( 'admin_menu', array( $this, 'rename_root_submenu' ), 999 );
		add_filter( 'parent_file', array( $this, 'highlight_menu_on_settings' ) );
		add_filter( 'submenu_file', array( $this, 'highlight_submenu_on_settings' ) );
	}

	/**
	 * @return void
	 */
	public function register_menus() {
		add_menu_page(
			__( 'Fashinola', 'fashinola' ),
			__( 'Fashinola', 'fashinola' ),
			'edit_products',
			GenerationsPage::SLUG,
			array( $this->generations_page, 'render' ),
			$this->get_menu_icon(),
			self::MENU_POSITION
		);

		add_submenu_page(
			GenerationsPage::SLUG,
			__( 'How it works', 'fashinola' ),
			__( 'Guide', 'fashinola' ),
			'edit_products',
			GuidePage::SLUG,
			array( $this->guide_page, 'render' )
		);

		add_submenu_page(
			GenerationsPage::SLUG,
			__( 'Fashinola settings', 'fashinola' ),
			__( 'Settings', 'fashinola' ),
			'manage_woocommerce',
			self::SETTINGS_SLUG,
			array( $this, 'redirect_to_woocommerce_settings' )
		);
	}

	/**
	 * Label the default submenu item "Generations" instead of duplicating "Fashinola".
	 *
	 * @return void
	 */
	public function rename_root_submenu() {
		global $submenu;

		if ( ! isset( $submenu[ GenerationsPage::SLUG ][0][0] ) ) {
			return;
		}

		$submenu[ GenerationsPage::SLUG ][0][0] = __( 'Generations', 'fashinola' );
	}

	/**
	 * Send merchants to WooCommerce → Settings → Fashinola.
	 *
	 * @return void
	 */
	public function redirect_to_woocommerce_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Fashinola settings.', 'fashinola' ) );
		}

		wp_safe_redirect( SettingsRegistrar::settings_url() );
		exit;
	}

	/**
	 * Admin URL for the Settings submenu (WooCommerce Fashinola tab).
	 *
	 * @return string
	 */
	public static function settings_menu_url() {
		return admin_url( 'admin.php?page=' . self::SETTINGS_SLUG );
	}

	/**
	 * Keep the Fashinola menu expanded on WooCommerce → Settings → Fashinola.
	 *
	 * @param string $parent_file Parent menu file.
	 * @return string
	 */
	public function highlight_menu_on_settings( $parent_file ) {
		if ( $this->is_woocommerce_fashinola_settings_screen() ) {
			return GenerationsPage::SLUG;
		}

		return $parent_file;
	}

	/**
	 * Mark the Settings submenu active on the WooCommerce Fashinola tab.
	 *
	 * @param string|null $submenu_file Submenu file.
	 * @return string|null
	 */
	public function highlight_submenu_on_settings( $submenu_file ) {
		if ( $this->is_woocommerce_fashinola_settings_screen() ) {
			return self::SETTINGS_SLUG;
		}

		return $submenu_file;
	}

	/**
	 * @return bool
	 */
	private function is_woocommerce_fashinola_settings_screen() {
		global $pagenow;

		if ( 'admin.php' !== $pagenow ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Menu highlight routing only.
		if ( ! isset( $_GET['page'] ) || SettingsRegistrar::PAGE_SLUG !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Menu highlight routing only.
		return isset( $_GET['tab'] ) && SettingsRegistrar::TAB_ID === sanitize_key( wp_unslash( $_GET['tab'] ) );
	}

	/**
	 * @return string Logo URL, or a Dashicon when the logo file is missing.
	 */
	private function get_menu_icon() {
		$icon_url = PluginBranding::icon_url( 20 );

		if ( is_string( $icon_url ) && '' !== $icon_url ) {
			return $icon_url;
		}

		return 'dashicons-camera';
	}
}
