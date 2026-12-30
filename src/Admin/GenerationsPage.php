<?php
/**
 * Admin generations history page.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\Generations\GenerationRepository;
use Fashinola\Rest\ServiceContainer;
use Fashinola\Security\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Lists Virtual Try-On generation history.
 */
class GenerationsPage {

	/**
	 * Menu slug.
	 */
	const SLUG = 'fashinola-generations';

	/**
	 * Default rows on the generations list.
	 */
	const DEFAULT_PER_PAGE = 100;

	/**
	 * Register admin handlers (menu is registered by MainMenu).
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_fashinola_add_generation_to_gallery', array( $this, 'handle_add_to_gallery' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Allowed list lengths for the generations screen.
	 *
	 * @return int[]
	 */
	public static function per_page_options() {
		return array( 25, 50, 100, 200 );
	}

	/**
	 * Read the requested page size from the list query.
	 *
	 * Read-only paging. Callers that change data must verify a nonce first.
	 *
	 * @return int
	 */
	private static function requested_per_page() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['per_page'] ) ) {
			return self::DEFAULT_PER_PAGE;
		}

		$per_page = absint( wp_unslash( $_GET['per_page'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return self::sanitize_per_page( $per_page );
	}

	/**
	 * Keep the per-page value on the allowed list.
	 *
	 * @param mixed $value Requested page size.
	 * @return int
	 */
	public static function sanitize_per_page( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return self::DEFAULT_PER_PAGE;
		}

		$value = absint( $value );

		if ( ! in_array( $value, self::per_page_options(), true ) ) {
			return self::DEFAULT_PER_PAGE;
		}

		return $value;
	}

	/**
	 * Admin URL for one page of the generations list.
	 *
	 * @param int $page       Page number. Page 1 omits the query arg.
	 * @param int $per_page   Rows per page. The default omits the query arg.
	 * @param int $product_id Optional product filter.
	 * @return string
	 */
	public static function page_url( $page, $per_page, $product_id = 0 ) {
		$args = array(
			'page' => self::SLUG,
		);

		$page       = max( 1, absint( $page ) );
		$per_page   = self::sanitize_per_page( $per_page );
		$product_id = absint( $product_id );

		if ( $product_id > 0 ) {
			$args['product_id'] = $product_id;
		}

		if ( self::DEFAULT_PER_PAGE !== $per_page ) {
			$args['per_page'] = $per_page;
		}

		if ( $page > 1 ) {
			$args['paged'] = $page;
		}

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Enqueue styles for the generations list.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( (string) $hook_suffix, self::SLUG ) ) {
			return;
		}

		$style_path  = FASHINOLA_PATH . 'assets/css/generations.css';
		$script_path = FASHINOLA_PATH . 'assets/js/generations.js';

		wp_enqueue_style(
			'fashinola-generations',
			FASHINOLA_URL . 'assets/css/generations.css',
			array(),
			file_exists( $style_path ) ? (string) filemtime( $style_path ) : FASHINOLA_VERSION
		);

		wp_enqueue_script(
			'fashinola-generations',
			FASHINOLA_URL . 'assets/js/generations.js',
			array(),
			file_exists( $script_path ) ? (string) filemtime( $script_path ) : FASHINOLA_VERSION,
			true
		);
	}

	/**
	 * Admin URL for the generations list.
	 *
	 * @param int $product_id Optional product filter.
	 * @return string
	 */
	public static function list_url( $product_id = 0 ) {
		$url = admin_url( 'admin.php?page=' . self::SLUG );

		if ( $product_id > 0 ) {
			$url = add_query_arg( 'product_id', absint( $product_id ), $url );
		}

		return $url;
	}

	/**
	 * Render generations list table.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! Capabilities::can_manage_generations() ) {
			wp_die( esc_html__( 'You do not have permission to view generations.', 'fashinola' ) );
		}

		$product_id = isset( $_GET['product_id'] ) ? absint( wp_unslash( $_GET['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $product_id > 0 ) {
			$access = Capabilities::require_product_access( $product_id );

			if ( is_wp_error( $access ) ) {
				wp_die( esc_html( $access->get_error_message() ) );
			}
		}

		$repository = new GenerationRepository();
		$per_page   = self::requested_per_page();
		$page       = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page       = max( 1, $page );
		$list_args  = array(
			'per_page' => $per_page,
			'page'     => $page,
		);
		$product    = null;

		if ( $product_id > 0 ) {
			$list_args['product_id'] = $product_id;
			$product                 = wc_get_product( $product_id );
		} else {
			$product_ids = Capabilities::listable_product_ids();

			if ( is_array( $product_ids ) ) {
				$list_args['product_ids'] = $product_ids;
			}
		}

		$pagination = $repository->paginate( $list_args );

		if ( $pagination['total_pages'] > 0 && $page > $pagination['total_pages'] ) {
			$page              = $pagination['total_pages'];
			$list_args['page'] = $page;
			$pagination        = $repository->paginate( $list_args );
		}

		$generations = Capabilities::filter_generations_for_current_user( $pagination['items'] );

		include FASHINOLA_PATH . 'src/Admin/views/generations-page.php';
	}

	/**
	 * Render the list toolbar and page links.
	 *
	 * The per-page control is shown once, above the table. Page links repeat below
	 * the table when more than one page exists.
	 *
	 * @param string               $which      top|bottom.
	 * @param array<string, mixed> $pagination Pagination state from the repository.
	 * @param int                  $product_id Optional product filter.
	 * @return void
	 */
	public static function render_list_navigation( $which, array $pagination, $product_id = 0 ) {
		$total       = isset( $pagination['total'] ) ? absint( $pagination['total'] ) : 0;
		$page        = isset( $pagination['page'] ) ? max( 1, absint( $pagination['page'] ) ) : 1;
		$per_page    = self::sanitize_per_page( isset( $pagination['per_page'] ) ? $pagination['per_page'] : self::DEFAULT_PER_PAGE );
		$total_pages = isset( $pagination['total_pages'] ) ? absint( $pagination['total_pages'] ) : 0;
		$product_id  = absint( $product_id );
		$is_top      = 'top' === $which;

		if ( ! $is_top && $total_pages < 2 ) {
			return;
		}

		echo '<div class="tablenav fashinola-generations-tablenav ' . esc_attr( $is_top ? 'top' : 'bottom' ) . '">';

		if ( $is_top ) {
			echo '<form method="get" class="fashinola-generations-per-page" action="' . esc_url( admin_url( 'admin.php' ) ) . '">';
			echo '<input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '" />';

			if ( $product_id > 0 ) {
				echo '<input type="hidden" name="product_id" value="' . esc_attr( (string) $product_id ) . '" />';
			}

			echo '<label for="fashinola-generations-per-page">';
			esc_html_e( 'Records per page', 'fashinola' );
			echo ' <select name="per_page" id="fashinola-generations-per-page">';

			foreach ( self::per_page_options() as $option ) {
				printf(
					'<option value="%1$s"%2$s>%3$s</option>',
					esc_attr( (string) $option ),
					selected( $per_page, $option, false ),
					esc_html( (string) $option )
				);
			}

			echo '</select></label> ';
			echo '<button type="submit" class="button">' . esc_html__( 'Apply', 'fashinola' ) . '</button>';
			echo '</form>';
		}

		echo '<nav class="tablenav-pages" aria-label="' . esc_attr__( 'Generations pages', 'fashinola' ) . '">';
		printf(
			'<span class="displaying-num">%s</span>',
			esc_html(
				sprintf(
					/* translators: %s: number of generation records. */
					_n( '%s item', '%s items', $total, 'fashinola' ),
					number_format_i18n( $total )
				)
			)
		);

		if ( $total_pages > 1 ) {
			echo '<span class="pagination-links">';
			self::render_page_step( $page > 1, self::page_url( 1, $per_page, $product_id ), 'first-page', __( 'First page', 'fashinola' ), '«' );
			self::render_page_step( $page > 1, self::page_url( $page - 1, $per_page, $product_id ), 'prev-page', __( 'Previous page', 'fashinola' ), '‹' );
			printf(
				'<span class="paging-input"><span class="tablenav-paging-text">%s</span></span>',
				sprintf(
					/* translators: 1: current page number, 2: total number of pages. */
					esc_html__( '%1$s of %2$s', 'fashinola' ),
					esc_html( number_format_i18n( $page ) ),
					esc_html( number_format_i18n( $total_pages ) )
				)
			);
			self::render_page_step( $page < $total_pages, self::page_url( $page + 1, $per_page, $product_id ), 'next-page', __( 'Next page', 'fashinola' ), '›' );
			self::render_page_step( $page < $total_pages, self::page_url( $total_pages, $per_page, $product_id ), 'last-page', __( 'Last page', 'fashinola' ), '»' );
			echo '</span>';
		}

		echo '</nav>';
		echo '<br class="clear" />';
		echo '</div>';
	}

	/**
	 * Render one first, previous, next, or last control.
	 *
	 * @param bool   $enabled Whether the control links to another page.
	 * @param string $url     Destination URL.
	 * @param string $class   Button class.
	 * @param string $label   Screen reader label.
	 * @param string $symbol  Visible paging symbol.
	 * @return void
	 */
	private static function render_page_step( $enabled, $url, $class, $label, $symbol ) {
		if ( ! $enabled ) {
			printf(
				'<span class="tablenav-pages-navspan button disabled" aria-hidden="true">%s</span>',
				esc_html( $symbol )
			);
			return;
		}

		printf(
			'<a class="%1$s button" href="%2$s"><span class="screen-reader-text">%3$s</span><span aria-hidden="true">%4$s</span></a>',
			esc_attr( $class ),
			esc_url( $url ),
			esc_html( $label ),
			esc_html( $symbol )
		);
	}

	/**
	 * Handle add-to-gallery action from the generations list.
	 *
	 * @return void
	 */
	public function handle_add_to_gallery() {
		if ( ! Capabilities::can_manage_generations() ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'fashinola' ) );
		}

		check_admin_referer( 'fashinola_add_generation_to_gallery' );

		$generation_id = isset( $_GET['generation_id'] ) ? absint( wp_unslash( $_GET['generation_id'] ) ) : 0;
		$product_id    = isset( $_GET['product_id'] ) ? absint( wp_unslash( $_GET['product_id'] ) ) : 0;
		$paged         = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1;
		$per_page      = self::requested_per_page();
		$result        = ServiceContainer::generation_service()->add_to_gallery( $generation_id );

		if ( $product_id <= 0 ) {
			$generation = ( new GenerationRepository() )->find( $generation_id );

			if ( $generation ) {
				$product_id = $generation->get_product_id();
			}
		}

		$redirect_args = array(
			'message' => is_wp_error( $result ) ? 'error' : 'gallery_added',
		);

		if ( $paged > 1 ) {
			$redirect_args['paged'] = $paged;
		}

		if ( self::DEFAULT_PER_PAGE !== $per_page ) {
			$redirect_args['per_page'] = $per_page;
		}

		$redirect = add_query_arg( $redirect_args, self::list_url( $product_id ) );

		wp_safe_redirect( $redirect );
		exit;
	}
}
