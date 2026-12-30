<?php
/**
 * Guide section: product images.
 *
 * @package Fashinola
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\GuideContent;
?>
<section class="fashinola-guide-section fashinola-guide-section--product-images">
	<p class="fashinola-guide-intro">
		<?php esc_html_e( 'The product image is the garment you want on the model — usually the featured image or a gallery photo from the WooCommerce product. Use isolated product shots on a plain background; tops, dresses, and flat lays all work when the item is easy to see.', 'fashinola' ); ?>
	</p>

	<h2><?php esc_html_e( 'Recommended', 'fashinola' ); ?></h2>
	<p class="fashinola-guide-product-lead">
		<?php esc_html_e( 'Pick a single SKU, keep the background simple, and show the full garment — mannequin, ghost, or flat lay are all fine.', 'fashinola' ); ?>
	</p>
	<div class="fashinola-guide-gallery fashinola-guide-gallery--product-cards">
		<?php echo wp_kses_post( GuideContent::render_product_image_examples( 'recommended' ) ); ?>
	</div>
	<?php
	echo wp_kses_post(
		GuideContent::render_checklist(
			array(
				__( 'One garment (or one product set) per image', 'fashinola' ),
				__( 'Plain or simple background', 'fashinola' ),
				__( 'Garment fully visible, not folded or cropped', 'fashinola' ),
				__( 'Sharp focus on fabric, seams, and colour', 'fashinola' ),
				__( 'Upper-body and full-length items when the garment is clearly shown', 'fashinola' ),
			),
			'good'
		)
	);
	?>

	<h2><?php esc_html_e( 'Avoid', 'fashinola' ); ?></h2>
	<p class="fashinola-guide-product-lead">
		<?php esc_html_e( 'Do not use campaign or lifestyle photos as the garment source — the service needs a clear view of the product itself.', 'fashinola' ); ?>
	</p>
	<div class="fashinola-guide-gallery fashinola-guide-gallery--product-cards">
		<?php echo wp_kses_post( GuideContent::render_product_image_examples( 'avoid' ) ); ?>
	</div>
	<?php
	echo wp_kses_post(
		GuideContent::render_checklist(
			array(
				__( 'Multiple garments or accessories in a single image', 'fashinola' ),
				__( 'On-model lifestyle or location shots instead of an isolated product', 'fashinola' ),
				__( 'Cluttered scenes that hide the garment', 'fashinola' ),
				__( 'Very busy all-over prints where details are hard to read', 'fashinola' ),
			),
			'bad'
		)
	);
	?>
</section>