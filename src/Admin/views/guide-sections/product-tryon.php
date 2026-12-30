<?php
/**
 * Guide section: product try-on workflow.
 *
 * @package Fashinola
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\GuideContent;
use Fashinola\Admin\GuidePage;
use Fashinola\WooCommerce\SettingsRegistrar;
?>
<section class="fashinola-guide-section fashinola-guide-section--product-tryon">
	<p class="fashinola-guide-intro">
		<?php esc_html_e( 'Fashinola Try-On runs from the product edit screen. You stay in WooCommerce the whole time — Fashinola handles the request in the background.', 'fashinola' ); ?>
	</p>

	<ol class="fashinola-guide-steps">
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Connect Fashinola', 'fashinola' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: settings URL */
						esc_html__( 'Open %s and click Connect Account. Fashinola registers this site only after that click.', 'fashinola' ),
						'<a href="' . esc_url( SettingsRegistrar::settings_url() ) . '">' . esc_html__( 'WooCommerce → Settings → Fashinola', 'fashinola' ) . '</a>'
					);
					?>
				</p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Open a product', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'Edit any WooCommerce product that has at least one product image. In the product gallery, click Try on under the garment you want to use. On the featured image, click Fashinola Try-On. You can also start from the Fashinola Try-On panel on the product screen.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Choose model and product images', 'fashinola' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: 1: model guide link, 2: product guide link */
						esc_html__( 'On the left, pick a %1$s. On the right, confirm the %2$s from the product. Use the swap button if you need to switch them quickly.', 'fashinola' ),
						'<a href="' . esc_url( GuidePage::url( 'model-images' ) ) . '">' . esc_html__( 'model photo', 'fashinola' ) . '</a>',
						'<a href="' . esc_url( GuidePage::url( 'product-images' ) ) . '">' . esc_html__( 'product image (garment)', 'fashinola' ) . '</a>'
					);
					?>
				</p>
				<p><?php esc_html_e( 'For the model, use Media Library, Upload, or URL. For the garment, use Product images, Media Library, Upload, or URL. A ghost mannequin photo can be the model side. Keep approved model photos in the Media Library and reuse them.', 'fashinola' ); ?></p>
				<?php echo wp_kses_post( GuideContent::render_tryon_example_inputs() ); ?>
				<p class="fashinola-guide-step-note">
					<?php esc_html_e( 'Tip: Match the model pose to the product photo—back view with a back-facing garment shot, or a front-facing model with a clear hanger, flat-lay, or on-model product image.', 'fashinola' ); ?>
				</p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Set garment category and options', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'Choose the garment category (top, bottom, one-piece, or auto). Open generation settings if you need to adjust photo type, number of images, output format, or safety checker.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Generate and wait for the result', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'Click Generate with Fashinola. You can close the window. The job keeps running. The Fashinola Try-On box on the product, and Fashinola → Generations, show whether it is still running, finished, or failed. How long it takes depends on the queue.', 'fashinola' ); ?></p>
				<p><?php esc_html_e( 'When it finishes, the new file is saved in the Media Library. Open the preview and click it to see the original size before you publish it.', 'fashinola' ); ?></p>
				<?php echo wp_kses_post( GuideContent::render_tryon_example_results() ); ?>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Add to the product gallery', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'Click Add to Product Gallery only when you want shoppers to see that still. The featured image stays as it is. A file that is already the featured image, or already in the gallery, is not added again. Closing the window does not publish the image.', 'fashinola' ); ?></p>
				<p><?php esc_html_e( 'If the preview is not the one you want, use Try Another Model or Generate Again. Past try-ons for the product stay in the Fashinola Try-On box and under Fashinola → Generations, where you can add a finished result to the gallery later.', 'fashinola' ); ?></p>
			</div>
		</li>
	</ol>
</section>
