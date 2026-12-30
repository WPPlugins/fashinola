<?php
/**
 * Virtual Try-On user guide admin pages.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\Security\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the Fashinola how-to guide in wp-admin.
 */
class GuidePage {

	const SLUG = 'fashinola-guide';

	/**
	 * Register hooks (menu is registered by MainMenu).
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Guide page URL.
	 *
	 * @param string $section Optional section slug.
	 * @return string
	 */
	public static function url( $section = '' ) {
		$url = admin_url( 'admin.php?page=' . self::SLUG );

		if ( is_string( $section ) && '' !== $section && GuideContent::is_valid_section( $section ) ) {
			$url = add_query_arg( 'section', $section, $url );
		}

		return $url;
	}

	/**
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( (string) $hook_suffix, self::SLUG ) ) {
			return;
		}

		$guide_style_path = FASHINOLA_PATH . 'assets/css/guide.css';

		wp_enqueue_style(
			'fashinola-guide',
			FASHINOLA_URL . 'assets/css/guide.css',
			array(),
			file_exists( $guide_style_path ) ? (string) filemtime( $guide_style_path ) : FASHINOLA_VERSION
		);
	}

	/**
	 * @return void
	 */
	public function render() {
		if ( ! Capabilities::can_manage_generations() ) {
			wp_die( esc_html__( 'You do not have permission to view this guide.', 'fashinola' ) );
		}

		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' !== $section && ! GuideContent::is_valid_section( $section ) ) {
			$section = '';
		}

		include FASHINOLA_PATH . 'src/Admin/views/guide-page.php';
	}
}
