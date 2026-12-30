<?php
/**
 * Guide section: tips.
 *
 * @package Fashinola
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\GuideContent;
?>
<section class="fashinola-guide-section">
	<p class="fashinola-guide-intro">
		<?php esc_html_e( 'Image quality on both sides matters. These practical tips help you match the model to the garment you are trying on.', 'fashinola' ); ?>
	</p>

	<div class="fashinola-guide-tip">
		<h2><?php esc_html_e( 'Tops: use a half-body model when you can', 'fashinola' ); ?></h2>
		<p><?php esc_html_e( 'For shirts, blouses, and jackets, a half-body model photo often gives sharper results and keeps logos readable.', 'fashinola' ); ?></p>
		<div class="fashinola-guide-compare fashinola-guide-compare--cards">
			<?php
			echo wp_kses_post( GuideContent::render_figure( 'tips/woman-top-suite-model-sample-1.webp', __( 'Half-body model', 'fashinola' ), 'good', 'product-card' ) );
			echo wp_kses_post( GuideContent::render_figure( 'tips/avoid-stand-model-small-area.webp', __( 'Full-length with small top area', 'fashinola' ), 'bad', 'product-card' ) );
			?>
		</div>
	</div>

	<div class="fashinola-guide-tip">
		<h2><?php esc_html_e( 'Tops: match sleeve length and garment type', 'fashinola' ); ?></h2>
		<p><?php esc_html_e( 'If the product is a short-sleeve top, start with a model wearing a similar short-sleeve item. Avoid models in long coats or dresses when you are only swapping a top — sleeve length mismatches are a common source of odd results.', 'fashinola' ); ?></p>
	</div>

	<div class="fashinola-guide-tip">
		<h2><?php esc_html_e( 'Tops: match the fit on the model', 'fashinola' ); ?></h2>
		<p><?php esc_html_e( 'A fitted tank top replaces more cleanly when the model already wears slim clothing. Loose cardigans or heavy layers on the model can hide the body shape you need for a tight garment.', 'fashinola' ); ?></p>
	</div>

	<div class="fashinola-guide-tip">
		<h2><?php esc_html_e( 'Dresses and long pieces: keep the model standing', 'fashinola' ); ?></h2>
		<p><?php esc_html_e( 'Long garments need a clear view of the legs and hem. Standing poses work better than seated or folded positions.', 'fashinola' ); ?></p>
		<div class="fashinola-guide-compare fashinola-guide-compare--cards">
			<?php
			echo wp_kses_post( GuideContent::render_figure( 'tips/woman-full-body-sample-2.webp', __( 'Standing pose', 'fashinola' ), 'good', 'product-card' ) );
			echo wp_kses_post( GuideContent::render_figure( 'product/seated-pose-model.webp', __( 'Seated pose', 'fashinola' ), 'bad', 'product-card' ) );
			?>
		</div>
	</div>

	<div class="fashinola-guide-tip">
		<h2><?php esc_html_e( 'Bottoms: show enough of the lower body', 'fashinola' ); ?></h2>
		<p><?php esc_html_e( 'Use a full-body or lower-half model photo. A longer top on the model helps. Avoid boots or long dresses that block where trousers or skirts should sit.', 'fashinola' ); ?></p>
	</div>

	<div class="fashinola-guide-note">
		<h2><?php esc_html_e( 'A note on fine details', 'fashinola' ); ?></h2>
		<p><?php esc_html_e( 'Very small text, tiny logos, or garments that fill only a small part of the frame may not reproduce perfectly. That is normal for virtual try-on. Use high-resolution source files and check the preview before publishing to the gallery.', 'fashinola' ); ?></p>
	</div>
</section>
