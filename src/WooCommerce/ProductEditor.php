<?php
/**
 * WooCommerce product editor Virtual Try-On integration.
 *
 * @package Fashinola
 */

namespace Fashinola\WooCommerce;

use Fashinola\Admin\GenerationsPage;
use Fashinola\Admin\GuidePage;
use Fashinola\Admin\PluginBranding;
use Fashinola\Account\ConnectionStatus;
use Fashinola\Account\EmailConfirmationNoticePolicy;
use Fashinola\Account\PricingPortal;
use Fashinola\Api\Client;
use Fashinola\Generations\GenerationRepository;
use Fashinola\Generations\GenerationStatus;
use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Adds Virtual Try-On actions to the classic product editor.
 */
class ProductEditor {

	/**
	 * Register product editor hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_admin_after_product_gallery_item', array( $this, 'render_gallery_action' ), 10, 2 );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_footer', array( $this, 'render_modal' ) );
	}

	/**
	 * Register the product-scoped Virtual Try-On history meta box.
	 *
	 * @return void
	 */
	public function register_meta_box() {
		add_meta_box(
			'fashinola-product-tryon',
			__( 'Fashinola Try-On', 'fashinola' ),
			array( $this, 'render_generations_meta_box' ),
			'product',
			'normal',
			'default'
		);
	}

	/**
	 * Render Virtual Try-On action on gallery items.
	 *
	 * @param int $product_id    Product ID.
	 * @param int $attachment_id Attachment ID.
	 * @return void
	 */
	public function render_gallery_action( $product_id, $attachment_id ) {
		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			return;
		}

		printf(
			'<div class="fashinola-gallery-action"><button type="button" class="fashinola-open-tryon" data-product-id="%1$d" data-garment-attachment-id="%2$d" aria-label="%3$s"><span class="fashinola-open-tryon__mark" aria-hidden="true"></span><span class="fashinola-open-tryon__label">%4$s</span></button></div>',
			absint( $product_id ),
			absint( $attachment_id ),
			esc_attr__( 'Fashinola try-on for this image', 'fashinola' ),
			esc_html__( 'Try on', 'fashinola' )
		);
	}

	/**
	 * Render recent generations for the current product.
	 *
	 * @param \WP_Post $post Product post.
	 * @return void
	 */
	public function render_generations_meta_box( $post ) {
		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$product_id  = isset( $post->ID ) ? absint( $post->ID ) : 0;
		$post_status = isset( $post->post_status ) ? (string) $post->post_status : '';
		$can_start   = $product_id > 0 && 'auto-draft' !== $post_status;
		$generations = array();

		if ( $can_start ) {
			$access = \Fashinola\Security\Capabilities::require_product_access( $product_id );

			if ( is_wp_error( $access ) ) {
				return;
			}

			$generations = ( new GenerationRepository() )->list(
				array(
					'product_id' => $product_id,
					'per_page'   => 6,
				)
			);
		}

		echo '<div class="fashinola-studio">';

		$connection = ConnectionStatus::get( false );
		if ( EmailConfirmationNoticePolicy::should_show_notice( $connection ) ) {
			$dashboard = EmailConfirmationNoticePolicy::dashboard_url();
			echo '<div class="fashinola-callout fashinola-callout--warning">';
			echo '<p>';
			echo esc_html( EmailConfirmationNoticePolicy::notice_message() );
			echo ' ';
			printf(
				'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
				esc_url( $dashboard ),
				esc_html__( 'Confirm on Fashinola.com', 'fashinola' )
			);
			echo '</p></div>';
		}

		echo '<div class="fashinola-studio__hero">';
		echo '<div class="fashinola-studio__intro">';
		PluginBranding::render_inline_icon( 40 );
		echo '<div>';
		echo '<p class="fashinola-studio__lead">' . esc_html__( 'Dress this product on a model photo you own. Fashinola generates in the background, then you add the result to the product gallery.', 'fashinola' ) . '</p>';
		printf(
			'<p class="fashinola-studio__guide"><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
			esc_url( GuidePage::url( 'product-tryon' ) ),
			esc_html__( 'How Fashinola try-on works', 'fashinola' )
		);
		echo '</div></div>';

		echo '<div class="fashinola-studio__actions">';
		if ( $can_start ) {
			echo '<button type="button" class="button button-primary fashinola-open-tryon fashinola-open-tryon--studio">';
			echo esc_html__( 'New try-on', 'fashinola' );
			echo '</button>';
		} else {
			echo '<p class="fashinola-studio__note">' . esc_html__( 'Save this product before starting a try-on.', 'fashinola' ) . '</p>';
		}
		echo '</div></div>';

		if ( empty( $generations ) ) {
			echo '<ol class="fashinola-studio__steps">';
			echo '<li><span class="fashinola-studio__index" aria-hidden="true">1</span><div><strong>' . esc_html__( 'Pick a product image', 'fashinola' ) . '</strong><span>' . esc_html__( 'Use Try on under a gallery image, or Fashinola Try-On on the featured image.', 'fashinola' ) . '</span></div></li>';
			echo '<li><span class="fashinola-studio__index" aria-hidden="true">2</span><div><strong>' . esc_html__( 'Choose a model', 'fashinola' ) . '</strong><span>' . esc_html__( 'One person, a simple pose, and a clear view of the body. Use a photo you own.', 'fashinola' ) . '</span></div></li>';
			echo '<li><span class="fashinola-studio__index" aria-hidden="true">3</span><div><strong>' . esc_html__( 'Generate, then save', 'fashinola' ) . '</strong><span>' . esc_html__( 'Review the preview and add it to the gallery. The featured image stays in place.', 'fashinola' ) . '</span></div></li>';
			echo '</ol>';
		} else {
			echo '<h3 class="fashinola-studio__heading">' . esc_html__( 'Recent try-ons', 'fashinola' ) . '</h3>';
			echo '<ul class="fashinola-studio__results">';

			foreach ( $generations as $generation ) {
				$this->render_generation_card( $generation );
			}

			echo '</ul>';
		}

		if ( $can_start ) {
			echo '<div class="fashinola-studio__footer">';
			printf(
				'<a class="fashinola-studio__history" href="%1$s">%2$s</a>',
				esc_url( GenerationsPage::list_url( $product_id ) ),
				esc_html__( 'View Fashinola try-on history for this product', 'fashinola' )
			);
			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Render one recent try-on card.
	 *
	 * @param \Fashinola\Generations\Generation $generation Generation record.
	 * @return void
	 */
	private function render_generation_card( $generation ) {
		$data        = $generation->to_array();
		$preview_url = $data['result_preview_url'] ? $data['result_preview_url'] : $data['garment_preview_url'];
		$status      = $generation->get_status();
		$modifier    = $this->get_status_modifier( $status );
		$created     = $this->format_generation_time( $generation->get_created_at() );
		$result_link = '';

		if ( $generation->get_result_attachment_id() > 0 ) {
			$edit_link   = get_edit_post_link( $generation->get_result_attachment_id() );
			$result_link = is_string( $edit_link ) ? $edit_link : '';
		}

		echo '<li class="fashinola-studio-card">';
		echo '<div class="fashinola-studio-card__media">';

		if ( $preview_url ) {
			printf(
				'<img src="%1$s" alt="%2$s" />',
				esc_url( $preview_url ),
				esc_attr__( 'Try-on preview', 'fashinola' )
			);
		}

		printf(
			'<span class="fashinola-status fashinola-status--%1$s">%2$s</span>',
			esc_attr( $modifier ),
			esc_html( $this->get_status_label( $status ) )
		);
		echo '</div>';
		echo '<div class="fashinola-studio-card__meta">';

		if ( '' !== $created ) {
			echo '<span class="fashinola-studio-card__time">' . esc_html( $created ) . '</span>';
		}

		if ( '' !== $result_link ) {
			printf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $result_link ),
				esc_html__( 'View result', 'fashinola' )
			);
		}

		if ( GenerationStatus::FAILED === $status && '' !== $generation->get_error_message() ) {
			echo '<p class="fashinola-studio-card__error">' . esc_html( wp_html_excerpt( $generation->get_error_message(), 90, '…' ) ) . '</p>';
		}

		echo '</div></li>';
	}

	/**
	 * Merchant-facing label for a generation status.
	 *
	 * @param string $status Generation status.
	 * @return string
	 */
	private function get_status_label( $status ) {
		$labels = array(
			GenerationStatus::IDLE       => __( 'Not started', 'fashinola' ),
			GenerationStatus::SUBMITTING => __( 'Sending', 'fashinola' ),
			GenerationStatus::PROCESSING => __( 'Generating', 'fashinola' ),
			GenerationStatus::COMPLETED  => __( 'Ready', 'fashinola' ),
			GenerationStatus::FAILED     => __( 'Failed', 'fashinola' ),
			GenerationStatus::IMPORTED   => __( 'In gallery', 'fashinola' ),
		);

		return isset( $labels[ $status ] ) ? $labels[ $status ] : __( 'Unknown', 'fashinola' );
	}

	/**
	 * CSS modifier for a known generation status.
	 *
	 * @param string $status Generation status.
	 * @return string
	 */
	private function get_status_modifier( $status ) {
		return GenerationStatus::is_valid( $status ) ? (string) $status : 'unknown';
	}

	/**
	 * Relative time for a GMT generation timestamp.
	 *
	 * @param string $created_at GMT timestamp from the generation record.
	 * @return string
	 */
	private function format_generation_time( $created_at ) {
		$created_at = trim( (string) $created_at );

		if ( '' === $created_at ) {
			return '';
		}

		$timestamp = strtotime( $created_at . ' UTC' );

		if ( ! $timestamp ) {
			return '';
		}

		return sprintf(
			/* translators: %s: human-readable time difference, such as "3 hours". */
			__( '%s ago', 'fashinola' ),
			human_time_diff( $timestamp, time() )
		);
	}

	/**
	 * Enqueue product editor assets.
	 *
	 * @param string $hook_suffix Admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$style_path  = FASHINOLA_PATH . 'assets/css/product-editor.css';
		$script_path = FASHINOLA_PATH . 'assets/js/product-editor.js';

		wp_enqueue_media();

		wp_enqueue_style( 'dashicons' );

		wp_enqueue_style( 'woocommerce_admin_styles' );

		wp_enqueue_style(
			'fashinola-product-editor',
			FASHINOLA_URL . 'assets/css/product-editor.css',
			array( 'dashicons', 'woocommerce_admin_styles' ),
			file_exists( $style_path ) ? (string) filemtime( $style_path ) : FASHINOLA_VERSION
		);

		wp_enqueue_script(
			'fashinola-product-editor',
			FASHINOLA_URL . 'assets/js/product-editor.js',
			array( 'jquery', 'wp-util', 'woocommerce_admin' ),
			file_exists( $script_path ) ? (string) filemtime( $script_path ) : FASHINOLA_VERSION,
			true
		);

		$settings = Settings::all();

		wp_localize_script(
			'fashinola-product-editor',
			'fashinolaProductEditor',
			array(
				'restUrl'        => esc_url_raw( rest_url( 'fashinola/v1' ) ),
				'generationsUrl' => esc_url_raw(
					GenerationsPage::list_url(
						'post-new.php' === $hook_suffix ? 0 : (int) get_the_ID()
					)
				),
				'pricingUrl'  => PricingPortal::link_url(),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'productId'   => 'post-new.php' === $hook_suffix ? 0 : (int) get_the_ID(),
				'configured'  => ( new Client() )->is_configured(),
				'defaults'    => array(
					'category'              => $settings['category'],
					'garment_photo_type'    => $settings['garment_photo_type'],
					'num_images'            => (int) $settings['num_images'],
					'output_format'         => $settings['output_format'],
					'output_compression'    => (int) $settings['output_compression'],
					'enable_safety_checker' => (bool) $settings['enable_safety_checker'],
					'background'            => $settings['background'],
				),
				'options'     => array(
					'category'           => $this->format_select_options( Settings::category_options(), 'category' ),
					'garment_photo_type' => $this->format_select_options( Settings::garment_photo_type_options(), 'garment_photo_type' ),
					'background'         => $this->format_select_options( Settings::background_options(), 'background' ),
					'output_format'      => $this->format_select_options( Settings::output_format_options(), 'output_format' ),
				),
				'i18n'        => array(
					'modalTitle'           => __( 'Select an image for Fashinola', 'fashinola' ),
					'modelImage'           => __( 'Model Image', 'fashinola' ),
					'garmentImage'         => __( 'Product Image (Garment)', 'fashinola' ),
					'selectMediaLibrary'   => __( 'Select from Media Library', 'fashinola' ),
					'uploadNew'            => __( 'Upload New Photo', 'fashinola' ),
					'importUrl'            => __( 'Import from URL', 'fashinola' ),
					'importingFromUrl'     => __( 'Importing image from URL…', 'fashinola' ),
					'generate'             => __( 'Generate with Fashinola', 'fashinola' ),
					'processing'           => __( 'Generating with Fashinola…', 'fashinola' ),
					'backgroundProcessing' => __( 'Fashinola is still generating this try-on in the background. Status updates in the Fashinola Try-On box and on the Generations screen.', 'fashinola' ),
					'viewGenerations'      => __( 'View Fashinola try-on history', 'fashinola' ),
					'completed'            => __( 'Fashinola try-on complete', 'fashinola' ),
					'failed'               => __( 'Fashinola try-on failed', 'fashinola' ),
					'addToGallery'         => __( 'Add to Product Gallery', 'fashinola' ),
					'tryAnotherModel'      => __( 'Try Another Model', 'fashinola' ),
					'generateAgain'        => __( 'Generate Again', 'fashinola' ),
					'close'                => __( 'Close', 'fashinola' ),
					'notConfigured'        => __( 'Connect your Fashinola account under WooCommerce → Settings → Fashinola before generating.', 'fashinola' ),
					'selectModel'          => __( 'Select a model image to continue.', 'fashinola' ),
					'selectGarment'        => __( 'Select a garment image to continue.', 'fashinola' ),
					'urlPlaceholder'       => __( 'https://example.com/image.jpg', 'fashinola' ),
					'urlRequired'          => __( 'Enter an image URL to import.', 'fashinola' ),
					'import'               => __( 'Import', 'fashinola' ),
					'productImages'        => __( 'Product images', 'fashinola' ),
					'alreadyInGallery'     => __( 'This image is already in the product gallery.', 'fashinola' ),
					'addedToGallery'       => __( 'Added to product gallery.', 'fashinola' ),
					'settings'             => __( 'Generation settings', 'fashinola' ),
					'garmentCategory'      => __( 'Garment Category', 'fashinola' ),
					'garmentPhotoType'     => __( 'Garment photo type', 'fashinola' ),
					'numImages'            => __( 'Number of images', 'fashinola' ),
					'outputFormat'         => __( 'Output format', 'fashinola' ),
					'outputCompression'    => __( 'Output compression', 'fashinola' ),
					'safetyChecker'        => __( 'Safety checker', 'fashinola' ),
					'background'           => __( 'Background', 'fashinola' ),
					'virtualTryOnFeatured' => __( 'Fashinola Try-On', 'fashinola' ),
					'galleryTryOn'         => __( 'Try on', 'fashinola' ),
					'galleryTryOnLabel'    => __( 'Fashinola try-on for this image', 'fashinola' ),
					'swapImages'           => __( 'Swap model and garment images', 'fashinola' ),
					'selected'             => __( 'Selected', 'fashinola' ),
					'removeModel'          => __( 'Remove model image', 'fashinola' ),
					'removeGarment'        => __( 'Remove product image', 'fashinola' ),
					'modelEmptyTitle'      => __( 'Add a model', 'fashinola' ),
					'modelEmptyText'       => __( 'A photo you own, with one person and a simple standing pose.', 'fashinola' ),
					'garmentEmptyTitle'    => __( 'Add a product image', 'fashinola' ),
					'garmentEmptyText'     => __( 'Use a product photo, upload, or image URL.', 'fashinola' ),
					'readyToGenerate'      => __( 'Model and product image are set. Generate when you are ready.', 'fashinola' ),
					'checkingCredits'      => __( 'Checking your Fashinola credits…', 'fashinola' ),
					'saveProductFirst'     => __( 'Save this product before starting a try-on.', 'fashinola' ),
					'generating'           => __( 'Generating…', 'fashinola' ),
					'resultTitle'          => __( 'Preview', 'fashinola' ),
					'resultHint'           => __( 'Click the result to view it at its original size, then add it to the product gallery. The featured image stays as it is.', 'fashinola' ),
					'viewOriginalSize'     => __( 'View try-on result at original size', 'fashinola' ),
					'originalSize'         => __( 'Original size', 'fashinola' ),
					'noProductImages'      => __( 'This product has no images yet. Add one in the product gallery, or upload a photo here.', 'fashinola' ),
					'categoryHints'        => array(
						'auto'      => __( 'Let Fashinola detect the garment.', 'fashinola' ),
						'top'       => __( 'Shirts, jackets, and other tops.', 'fashinola' ),
						'bottom'    => __( 'Pants, skirts, and shorts.', 'fashinola' ),
						'one-piece' => __( 'Dresses and jumpsuits.', 'fashinola' ),
					),
					/* translators: %d: number of credits remaining. */
					'creditsRemaining'     => __( 'Total remaining: %d', 'fashinola' ),
					/* translators: %d: number of credits that can be spent now. */
					'creditsSpendable'     => __( 'Spendable now: %d', 'fashinola' ),
					/* translators: %d: number of credits used by one try-on. */
					'creditsPerGeneration' => __( 'This Fashinola try-on uses %d credit(s)', 'fashinola' ),
					/* translators: %d: number of credits currently reserved. */
					'creditsReserved'      => __( '%d reserved', 'fashinola' ),
					'insufficientCredits'  => __( 'You do not have enough Fashinola credits for this try-on.', 'fashinola' ),
					'buyCredits'           => __( 'View pricing and buy credits', 'fashinola' ),
					'billingUnavailable'   => __( 'Could not load Fashinola credit balance. Try again or check WooCommerce → Settings → Fashinola.', 'fashinola' ),
				),
			)
		);
	}

	/**
	 * Render the modal shell in the admin footer.
	 *
	 * @return void
	 */
	public function render_modal() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		include FASHINOLA_PATH . 'src/WooCommerce/views/modal-tryon.php';
	}

	/**
	 * @param string[] $values Option values.
	 * @param string   $group  Option group key.
	 * @return array<int, array<string, string>>
	 */
	private function format_select_options( array $values, $group ) {
		$options = array();

		foreach ( $values as $value ) {
			$options[] = array(
				'value' => $value,
				'label' => $this->get_option_label( $group, $value ),
			);
		}

		return $options;
	}

	/**
	 * @param string $group Option group.
	 * @param string $value Option value.
	 * @return string
	 */
	private function get_option_label( $group, $value ) {
		$labels = array(
			'category' => array(
				'auto'       => __( 'Auto', 'fashinola' ),
				'top'        => __( 'Top', 'fashinola' ),
				'bottom'     => __( 'Bottom', 'fashinola' ),
				'one-piece'  => __( 'One-piece', 'fashinola' ),
			),
			'garment_photo_type' => array(
				'auto'     => __( 'Auto', 'fashinola' ),
				'model'    => __( 'Model', 'fashinola' ),
				'flat-lay' => __( 'Flat lay', 'fashinola' ),
			),
			'output_format' => array(
				'png'  => __( 'PNG', 'fashinola' ),
				'jpeg' => __( 'JPEG', 'fashinola' ),
				'webp' => __( 'WebP', 'fashinola' ),
			),
			'background' => array(
				'auto'        => __( 'Auto', 'fashinola' ),
				'transparent' => __( 'Transparent', 'fashinola' ),
				'opaque'      => __( 'Opaque', 'fashinola' ),
			),
		);

		return isset( $labels[ $group ][ $value ] ) ? $labels[ $group ][ $value ] : $value;
	}
}
