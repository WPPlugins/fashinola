<?php
/**
 * Fashinola logo and admin branding helpers.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Serves the Fashinola logo across admin screens.
 */
class PluginBranding {

	/**
	 * Plugin basename for the plugins list row selector.
	 */
	const PLUGIN_BASENAME = 'fashinola/fashinola.php';

	/**
	 * Display size for the Installed Plugins list icon.
	 */
	const PLUGINS_LIST_ICON_SIZE = 128;

	/**
	 * Register branding hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'all_plugins', array( $this, 'add_plugins_list_icon' ) );
	}

	/**
	 * URL for the Fashinola logo.
	 *
	 * One resolution-independent asset is used at every display size.
	 * The $size argument is kept so existing callers stay compatible.
	 *
	 * @param int $size Display size in pixels. Unused for file selection.
	 * @return string
	 */
	public static function icon_url( $size = 32 ) {
		unset( $size );

		$path = FASHINOLA_PATH . 'assets/images/fashinola-logo.webp';

		if ( ! file_exists( $path ) ) {
			return '';
		}

		return add_query_arg(
			'ver',
			(string) filemtime( $path ),
			FASHINOLA_URL . 'assets/images/fashinola-logo.webp'
		);
	}

	/**
	 * Render a branded admin page heading.
	 *
	 * @param string $title Visible page title.
	 * @return void
	 */
	public static function render_page_heading( $title ) {
		$icon_url = self::icon_url( 32 );

		echo '<h1 class="fashinola-page-heading">';

		if ( '' !== $icon_url ) {
			printf(
				'<img src="%1$s" class="fashinola-page-heading__icon" alt="" width="32" height="32" decoding="async" />',
				esc_url( $icon_url )
			);
		}

		printf( '<span class="fashinola-page-heading__title">%s</span>', esc_html( $title ) );
		echo '</h1>';
	}

	/**
	 * Markup for the Installed Plugins list icon.
	 *
	 * @return string
	 */
	public static function plugins_list_icon_markup() {
		$icon_url = self::icon_url( 256 );

		if ( '' === $icon_url ) {
			return '';
		}

		return sprintf(
			'<img src="%1$s" class="plugin-icon fashinola-plugin-icon" alt="" width="%2$d" height="%2$d" decoding="async" /> ',
			esc_url( $icon_url ),
			self::PLUGINS_LIST_ICON_SIZE
		);
	}

	/**
	 * Prepend the plugin icon on the Plugins screen only.
	 *
	 * @param array<string, array<string, mixed>> $plugins Installed plugins.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_plugins_list_icon( $plugins ) {
		global $pagenow;

		if ( ! is_admin() || 'plugins.php' !== $pagenow || ! isset( $plugins[ self::PLUGIN_BASENAME ] ) ) {
			return $plugins;
		}

		$name = isset( $plugins[ self::PLUGIN_BASENAME ]['Name'] )
			? (string) $plugins[ self::PLUGIN_BASENAME ]['Name']
			: '';

		if ( '' === $name || false !== strpos( $name, 'fashinola-plugin-icon' ) ) {
			return $plugins;
		}

		$plugins[ self::PLUGIN_BASENAME ]['Name'] = self::plugins_list_icon_markup() . $name;

		return $plugins;
	}

	/**
	 * Render a compact logo mark for inline UI (for example modal headers).
	 *
	 * @param int $size Icon edge length in pixels.
	 * @return void
	 */
	public static function render_inline_icon( $size = 24 ) {
		$icon_url = self::icon_url( $size );

		if ( '' === $icon_url ) {
			return;
		}

		printf(
			'<img src="%1$s" class="fashinola-inline-icon" alt="" width="%2$d" height="%2$d" decoding="async" />',
			esc_url( $icon_url ),
			absint( $size )
		);
	}

	/**
	 * Enqueue branding styles on every admin screen.
	 *
	 * The admin menu icon is visible outside Fashinola pages, so the stylesheet
	 * is not limited to plugin screens.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		unset( $hook_suffix );

		$path = FASHINOLA_PATH . 'assets/css/branding.css';

		wp_enqueue_style(
			'fashinola-branding',
			FASHINOLA_URL . 'assets/css/branding.css',
			array(),
			file_exists( $path ) ? (string) filemtime( $path ) : FASHINOLA_VERSION
		);

		$icon_url = self::icon_url();

		if ( '' === $icon_url ) {
			return;
		}

		wp_add_inline_style(
			'fashinola-branding',
			sprintf(
				':root { --fashinola-brand-icon: url("%s"); }',
				esc_url( $icon_url )
			)
		);
	}
}
