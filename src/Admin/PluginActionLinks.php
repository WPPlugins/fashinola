<?php
/**
 * Plugin list action links.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\Admin\GenerationsPage;
use Fashinola\Admin\GuidePage;
use Fashinola\WooCommerce\SettingsRegistrar;

defined( 'ABSPATH' ) || exit;

/**
 * Adds links on the Plugins screen.
 */
class PluginActionLinks {

	/**
	 * Register the plugin list link filters.
	 *
	 * @return void
	 */
	public function register() {
		add_filter(
			'plugin_action_links_' . plugin_basename( FASHINOLA_FILE ),
			array( $this, 'add_settings_link' )
		);
		add_filter( 'plugin_row_meta', array( $this, 'add_docs_link' ), 10, 2 );
	}

	/**
	 * Append the Settings link for users who can manage WooCommerce.
	 *
	 * @param string[] $links Existing plugin action links.
	 * @return string[]
	 */
	public function add_settings_link( array $links ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return $links;
		}

		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( SettingsRegistrar::settings_url() ),
			esc_html__( 'Settings', 'fashinola' )
		);

		array_unshift( $links, $settings_link );

		if ( current_user_can( 'edit_products' ) ) {
			$links[] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( GenerationsPage::list_url() ),
				esc_html__( 'Generations', 'fashinola' )
			);
			$links[] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( GuidePage::url() ),
				esc_html__( 'How it works', 'fashinola' )
			);
		}

		return $links;
	}

	/**
	 * Add the public documentation link beside the version and author.
	 *
	 * WordPress replaces "Visit plugin site" with "View details" after the
	 * plugin is listed on WordPress.org. This link stays in either case.
	 *
	 * @param string[] $plugin_meta Existing plugin row meta.
	 * @param string   $plugin_file Plugin basename.
	 * @return string[]
	 */
	public function add_docs_link( array $plugin_meta, string $plugin_file ) {
		if ( plugin_basename( FASHINOLA_FILE ) !== $plugin_file ) {
			return $plugin_meta;
		}

		$plugin_meta[] = FashinolaAdminNav::documentation_link();

		return $plugin_meta;
	}
}
