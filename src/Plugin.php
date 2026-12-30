<?php
/**
 * Plugin bootstrap.
 *
 * @package Fashinola
 */

namespace Fashinola;

use Fashinola\Admin\AccountPortalActions;
use Fashinola\Admin\GenerationsPage;
use Fashinola\Admin\GuidePage;
use Fashinola\Admin\MainMenu;
use Fashinola\Admin\MissingWooCommerceNotice;
use Fashinola\Admin\PluginActionLinks;
use Fashinola\Admin\PluginBranding;
use Fashinola\Api\DevelopmentHttpSupport;
use Fashinola\Generations\GenerationBackgroundSync;
use Fashinola\Generations\GenerationRepository;
use Fashinola\Installation\InstallationIdentity;
use Fashinola\Installation\RegistrationService;
use Fashinola\Rest\RestRegistrar;
use Fashinola\Settings\Settings;
use Fashinola\WooCommerce\Compatibility;
use Fashinola\WooCommerce\ProductEditor;
use Fashinola\WooCommerce\SettingsRegistrar;

defined( 'ABSPATH' ) || exit;

/**
 * Wires hooks and refuses to run without WooCommerce.
 */
class Plugin {

	/**
	 * Whether WooCommerce features have already booted.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Register plugin hooks from the main file.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		register_activation_hook( FASHINOLA_FILE, array( __CLASS__, 'activate' ) );
		register_deactivation_hook( FASHINOLA_FILE, array( __CLASS__, 'deactivate' ) );

		add_action( 'plugins_loaded', array( DevelopmentHttpSupport::class, 'register' ), 5 );
		add_action( 'before_woocommerce_init', array( Compatibility::class, 'declare_features' ) );
		add_action( 'plugins_loaded', array( __CLASS__, 'register_admin' ) );
		add_action( 'plugins_loaded', array( __CLASS__, 'ensure_woocommerce_boot' ), 20 );
		add_action( 'woocommerce_loaded', array( __CLASS__, 'boot' ) );
		add_action( 'admin_init', array( __CLASS__, 'guard_woocommerce' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_registration_admin_notice' ) );
	}

	/**
	 * Boot when WooCommerce loaded before this plugin could hook woocommerce_loaded.
	 *
	 * @return void
	 */
	public static function ensure_woocommerce_boot() {
		if ( ! Requirements::is_woocommerce_active() ) {
			return;
		}

		if ( did_action( 'woocommerce_loaded' ) ) {
			self::boot();
		}
	}

	/**
	 * Register admin integrations available outside WooCommerce boot.
	 *
	 * @return void
	 */
	public static function register_admin() {
		if ( ! is_admin() ) {
			return;
		}

		( new PluginActionLinks() )->register();
		( new PluginBranding() )->register();
	}

	/**
	 * Start WooCommerce features after WooCommerce has loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}

		self::$booted = true;

		InstallationIdentity::ensure_identifiers();
		( new SettingsRegistrar() )->register();
		( new RestRegistrar() )->register();
		( new AccountPortalActions() )->register();
		( new GenerationBackgroundSync() )->register();
		( new ProductEditor() )->register();
		$generations_page = new GenerationsPage();
		$guide_page       = new GuidePage();
		( new MainMenu( $generations_page, $guide_page ) )->register();
		$generations_page->register();
		$guide_page->register();

		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
	}

	/**
	 * Register plugin post types.
	 *
	 * @return void
	 */
	public static function register_post_types() {
		( new GenerationRepository() )->register();
	}

	/**
	 * Stop the plugin when WooCommerce is not active.
	 *
	 * @return void
	 */
	public static function guard_woocommerce() {
		if ( Requirements::is_woocommerce_active() ) {
			return;
		}

		( new MissingWooCommerceNotice() )->register();

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		deactivate_plugins( plugin_basename( FASHINOLA_FILE ) );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Removes the core activation flag after a failed dependency check.
		if ( isset( $_GET['activate'] ) ) {
			unset( $_GET['activate'] );
		}
	}

	/**
	 * Store local defaults only. Site registration waits for Connect Account.
	 *
	 * @return void
	 */
	public static function activate() {
		Settings::install_defaults();
		InstallationIdentity::ensure_identifiers();
		InstallationIdentity::capture_activation_email();
		RegistrationService::prepare_for_registration_attempt();

		if ( Requirements::is_woocommerce_active() ) {
			return;
		}

		deactivate_plugins( plugin_basename( FASHINOLA_FILE ) );

		wp_die(
			esc_html__( 'Fashinola requires WooCommerce. Install and activate WooCommerce, then activate Fashinola.', 'fashinola' ),
			esc_html__( 'Fashinola requires WooCommerce', 'fashinola' ),
			array( 'back_link' => true )
		);
	}

	/**
	 * Keep saved settings in the database when the plugin is deactivated.
	 *
	 * @return void
	 */
	public static function deactivate() {
		GenerationBackgroundSync::deactivation_cleanup();
	}

	/**
	 * Surface registration failures to store administrators.
	 *
	 * @return void
	 */
	public static function render_registration_admin_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( Settings::has_api_token_key() ) {
			return;
		}

		if ( ! self::is_fashinola_notice_screen() ) {
			return;
		}

		$message = get_option( RegistrationService::LAST_ERROR_OPTION, '' );

		if ( ! is_string( $message ) || '' === $message ) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p><strong>%s</strong> %s</p></div>',
			esc_html__( 'Fashinola:', 'fashinola' ),
			esc_html( $message )
		);
	}

	/**
	 * Registration failures belong on Fashinola screens, not every admin page.
	 *
	 * @return bool
	 */
	private static function is_fashinola_notice_screen() {
		if ( ! is_admin() ) {
			return false;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Screen routing only. No data is saved.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( SettingsRegistrar::PAGE_SLUG === $page && SettingsRegistrar::TAB_ID === $tab ) {
			return true;
		}

		return in_array(
			$page,
			array(
				GenerationsPage::SLUG,
				GuidePage::SLUG,
				MainMenu::SETTINGS_SLUG,
			),
			true
		);
	}
}
