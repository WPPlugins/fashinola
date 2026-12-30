<?php
/**
 * Shared navigation for Fashinola admin screens.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\Api\ApiEnvironment;

defined( 'ABSPATH' ) || exit;

/**
 * Renders navigation for Fashinola admin screens.
 */
class FashinolaAdminNav {

	/**
	 * Links below the Fashinola generations list heading.
	 *
	 * @return void
	 */
	public static function render_generations_links() {
		echo '<p class="fashinola-listing-links">';
		printf(
			'<a href="%1$s">%2$s</a>',
			esc_url( GuidePage::url() ),
			esc_html__( 'How it works', 'fashinola' )
		);
		echo ' | ';
		printf(
			'<a href="%1$s">%2$s</a>',
			esc_url( GuidePage::url( 'product-tryon' ) ),
			esc_html__( 'Try-On on a product', 'fashinola' )
		);
		echo '</p>';
	}

	/**
	 * Link back to the Fashinola generations list from the guide.
	 *
	 * @return void
	 */
	public static function render_guide_links() {
		echo '<p class="fashinola-listing-links">';
		printf(
			'<a href="%1$s">%2$s</a>',
			esc_url( GenerationsPage::list_url() ),
			esc_html__( 'Back to Fashinola', 'fashinola' )
		);
		echo '</p>';
	}

	/**
	 * Link to the public documentation. The markup is escaped.
	 *
	 * @return string
	 */
	public static function documentation_link() {
		$url = ApiEnvironment::get_docs_url();

		if ( '' === $url ) {
			return esc_html__( 'Fashinola documentation', 'fashinola' );
		}

		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">'
			. esc_html__( 'Fashinola documentation', 'fashinola' )
			. '<span class="screen-reader-text"> '
			. esc_html__( '(opens in a new tab)', 'fashinola' )
			. '</span></a>';
	}

	/**
	 * Enqueue shared Fashinola admin navigation styles.
	 *
	 * @return void
	 */
	public static function enqueue_styles() {
		wp_enqueue_style(
			'fashinola-admin-nav',
			FASHINOLA_URL . 'assets/css/admin-nav.css',
			array(),
			FASHINOLA_VERSION
		);
	}
}
