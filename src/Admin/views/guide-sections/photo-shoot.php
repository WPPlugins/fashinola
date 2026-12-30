<?php
/**
 * Guide section: using Fashinola as a product photo shoot.
 *
 * Catalog workflow for store owners. Image rules stay in the other guide sections.
 *
 * @package Fashinola
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\GuidePage;
use Fashinola\WooCommerce\SettingsRegistrar;
?>
<section class="fashinola-guide-section fashinola-guide-section--photo-shoot">
	<p class="fashinola-guide-intro">
		<?php esc_html_e( 'A Fashinola photo shoot is a pass over products you already sell. You reuse a small set of model or ghost mannequin photos, pair each one with a clear garment photo, and keep only the stills that look right. Nothing is published until you add it to the gallery.', 'fashinola' ); ?>
	</p>

	<h2><?php esc_html_e( 'Before the shoot', 'fashinola' ); ?></h2>
	<?php
	echo wp_kses_post(
		\Fashinola\Admin\GuideContent::render_checklist(
			array(
				__( 'The store is connected under WooCommerce → Settings → Fashinola, and the account has credits', 'fashinola' ),
				__( 'Model and ghost mannequin photos are in the Media Library, ready to reuse', 'fashinola' ),
				__( 'Each product already has a garment photo: one item, fully visible, on a plain background', 'fashinola' ),
				__( 'Store defaults are set if you want the same file type and background for the whole catalog', 'fashinola' ),
			),
			'good'
		)
	);
	?>
	<p>
		<?php
		printf(
			/* translators: 1: model guide URL, 2: product image guide URL, 3: settings URL */
			esc_html__( 'Use the %1$s and %2$s before you generate a large batch. Defaults live in %3$s.', 'fashinola' ),
			'<a href="' . esc_url( GuidePage::url( 'model-images' ) ) . '">' . esc_html__( 'model photo guide', 'fashinola' ) . '</a>',
			'<a href="' . esc_url( GuidePage::url( 'product-images' ) ) . '">' . esc_html__( 'product image guide', 'fashinola' ) . '</a>',
			'<a href="' . esc_url( SettingsRegistrar::settings_url() ) . '">' . esc_html__( 'WooCommerce → Settings → Fashinola', 'fashinola' ) . '</a>'
		);
		?>
	</p>

	<h2><?php esc_html_e( 'Build a small model set', 'fashinola' ); ?></h2>
	<p><?php esc_html_e( 'Upload the photos once. The same person can wear many products, which keeps a collection looking like one shoot. Include a front view and a back view when you sell both angles. A ghost mannequin can be the model side if that is how the catalog is shot.', 'fashinola' ); ?></p>
	<div class="fashinola-guide-columns">
		<div class="fashinola-guide-callout">
			<h3><?php esc_html_e( 'Tops', 'fashinola' ); ?></h3>
			<p><?php esc_html_e( 'A half-body model keeps shirts, polos, and jackets larger in the frame, which helps logos and fabric. Match sleeve length when you can: a short-sleeve product starts from a model already in a short sleeve.', 'fashinola' ); ?></p>
		</div>
		<div class="fashinola-guide-callout">
			<h3><?php esc_html_e( 'Dresses, coats, jumpsuits', 'fashinola' ); ?></h3>
			<p><?php esc_html_e( 'Use a standing full-length photo. Seated poses hide the hem. Set the category to One-piece for dresses and jumpsuits.', 'fashinola' ); ?></p>
		</div>
		<div class="fashinola-guide-callout">
			<h3><?php esc_html_e( 'Trousers and skirts', 'fashinola' ); ?></h3>
			<p><?php esc_html_e( 'Show enough of the legs. A longer top on the model helps. Boots and long dresses that cover the waist make a poor start. Set the category to Bottom.', 'fashinola' ); ?></p>
		</div>
	</div>
	<p>
		<a href="<?php echo esc_url( GuidePage::url( 'tips' ) ); ?>"><?php esc_html_e( 'More pose and framing tips', 'fashinola' ); ?></a>
	</p>

	<h2><?php esc_html_e( 'Prepare the garment photos', 'fashinola' ); ?></h2>
	<p><?php esc_html_e( 'Put the garment photo on the WooCommerce product before you start. A flat lay, a hanger, a ghost mannequin, or a clean product shot is the right source. A campaign photo with several items and a busy location is a poor source. Match the angle: a back-facing shirt belongs with a back-view model, and a front product shot belongs with a front-facing model.', 'fashinola' ); ?></p>
	<p><?php esc_html_e( 'On the try-on, set Garment photo type to Flat lay for hanger, flat, and ghost product shots. Use Model when the garment photo is already on a person. Save a new product before the first try-on.', 'fashinola' ); ?></p>

	<h2><?php esc_html_e( 'Shoot one product', 'fashinola' ); ?></h2>
	<ol class="fashinola-guide-steps">
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Open the product', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'In the product gallery, click Try on under the garment photo. On the featured image, click Fashinola Try-On. You can also click New try-on in the Fashinola Try-On box.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Choose who wears it, then what they wear', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'The left side is the model: Media Library, Upload, or URL. The right side is the garment: Product images, Media Library, Upload, or URL. Use Swap if the two sides are the wrong way around. Set the garment category to Top, Bottom, One-piece, or Auto.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Generate, then keep working', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'Click Generate with Fashinola. Read the cost and the balance in the window before you start. You can close the window and edit the next product. Status stays in the Fashinola Try-On box and under Fashinola → Generations.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Review at original size', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'When the job finishes, the still is already in the Media Library. Click the preview to see it at original size. Check logos, seams, sleeve length, and the hem. Small text and tiny logos do not always survive, especially when the garment is only a small part of the frame.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Publish only the keepers', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'Click Add to Product Gallery for the stills that belong on the product. The featured image is not replaced. If this preview is not the one you want, click Try Another Model or Generate Again. Closing the window leaves the product gallery unchanged.', 'fashinola' ); ?></p>
			</div>
		</li>
	</ol>
	<p>
		<a href="<?php echo esc_url( GuidePage::url( 'product-tryon' ) ); ?>"><?php esc_html_e( 'Screen-by-screen try-on steps', 'fashinola' ); ?></a>
	</p>

	<h2><?php esc_html_e( 'Work through the catalog', 'fashinola' ); ?></h2>
	<p><?php esc_html_e( 'Repeat the same model across a collection when you want the products to look like one shoot. Run a second try-on for the back view when you have a back-facing garment photo and a back-view model. Front and back are two jobs, not one.', 'fashinola' ); ?></p>
	<p><?php esc_html_e( 'Fashinola → Generations is the contact sheet for the whole catalog. On a product, "View Fashinola try-on history for this product" shows only that item. From either list you can open the result in the Media Library or add a finished still to the gallery later. The Fashinola Try-On box keeps the recent try-ons next to the product you are editing.', 'fashinola' ); ?></p>

	<div class="fashinola-guide-note">
		<h2><?php esc_html_e( 'What this shoot does not do', 'fashinola' ); ?></h2>
		<p><?php esc_html_e( 'Fashinola does not invent a model or a face. It does not replace the featured image on its own. It does not add a live try-on for shoppers, and it does not make video. Prices, stock, and orders stay as they are. A folded, cropped, or busy source photo will show up in the result, so check the preview before you publish.', 'fashinola' ); ?></p>
	</div>
</section>
