<?php
/**
 * Guide section: overview.
 *
 * @package Fashinola
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\GuideContent;

$fashinola_overview_examples = GuideContent::overview_examples();
$fashinola_featured          = null;
$fashinola_more_examples     = array();

foreach ( $fashinola_overview_examples as $fashinola_example ) {
	if ( ! empty( $fashinola_example['featured'] ) && null === $fashinola_featured ) {
		$fashinola_featured = $fashinola_example;
		continue;
	}

	$fashinola_more_examples[] = $fashinola_example;
}

if ( null === $fashinola_featured && ! empty( $fashinola_overview_examples ) ) {
	$fashinola_featured      = $fashinola_overview_examples[0];
	$fashinola_more_examples = array_slice( $fashinola_overview_examples, 1 );
}
?>
<section class="fashinola-guide-section fashinola-guide-section--overview">
	<p class="fashinola-guide-intro">
		<?php esc_html_e( 'Virtual Try-On lets you place a product garment onto a model photo without a new photoshoot. You pick a model from your library, choose the product image, and Fashinola sends both to the generation service. When processing finishes, you can preview the result and add it to the product gallery.', 'fashinola' ); ?>
	</p>

	<h2><?php esc_html_e( 'How it works', 'fashinola' ); ?></h2>
	<p class="fashinola-guide-overview-lead">
		<?php esc_html_e( 'Each generation combines two inputs: a model photograph from your library and a garment image from the product. The service returns a new on-model photo you can add to the gallery.', 'fashinola' ); ?>
	</p>

	<?php if ( is_array( $fashinola_featured ) ) : ?>
		<div class="fashinola-guide-overview-formula" role="group" aria-label="<?php esc_attr_e( 'Virtual Try-On inputs and output', 'fashinola' ); ?>">
			<div class="fashinola-guide-overview-formula__steps" aria-hidden="true">
				<span class="fashinola-guide-overview-formula__step"><?php esc_html_e( 'Model', 'fashinola' ); ?></span>
				<span class="fashinola-guide-overview-formula__symbol" aria-hidden="true">+</span>
				<span class="fashinola-guide-overview-formula__step"><?php esc_html_e( 'Product', 'fashinola' ); ?></span>
				<span class="fashinola-guide-overview-formula__symbol" aria-hidden="true">=</span>
				<span class="fashinola-guide-overview-formula__step"><?php esc_html_e( 'Try-On result', 'fashinola' ); ?></span>
			</div>
			<?php
			echo wp_kses_post(
				GuideContent::render_figure(
					$fashinola_featured['path'],
					isset( $fashinola_featured['caption'] ) ? $fashinola_featured['caption'] : '',
					'',
					'strip',
					isset( $fashinola_featured['alt'] ) ? $fashinola_featured['alt'] : ''
				)
			);
			?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $fashinola_more_examples ) ) : ?>
		<h2><?php esc_html_e( 'More examples', 'fashinola' ); ?></h2>
		<p class="fashinola-guide-overview-lead">
			<?php esc_html_e( 'Different models, garments, and poses—the same workflow every time.', 'fashinola' ); ?>
		</p>
		<div class="fashinola-guide-gallery fashinola-guide-gallery--overview-strips">
			<?php foreach ( $fashinola_more_examples as $fashinola_example ) : ?>
				<?php
				echo wp_kses_post(
					GuideContent::render_figure(
						$fashinola_example['path'],
						isset( $fashinola_example['caption'] ) ? $fashinola_example['caption'] : '',
						'',
						'strip',
						isset( $fashinola_example['alt'] ) ? $fashinola_example['alt'] : ''
					)
				);
				?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<h2><?php esc_html_e( 'What you can do with it', 'fashinola' ); ?></h2>
	<div class="fashinola-guide-columns">
		<div class="fashinola-guide-callout">
			<h3><?php esc_html_e( 'Show products on real models', 'fashinola' ); ?></h3>
			<p><?php esc_html_e( 'Turn flat product shots or mannequin photos into on-model images for your catalog. Patterns, colours, and garment shape are preserved when your source photos are clear.', 'fashinola' ); ?></p>
		</div>
		<div class="fashinola-guide-callout">
			<h3><?php esc_html_e( 'Work from the product screen', 'fashinola' ); ?></h3>
			<p><?php esc_html_e( 'Everything runs inside WooCommerce. Open a product, launch Virtual Try-On, and keep the generated image in your Media Library and product gallery.', 'fashinola' ); ?></p>
		</div>
		<div class="fashinola-guide-callout">
			<h3><?php esc_html_e( 'Reuse model photos', 'fashinola' ); ?></h3>
			<p><?php esc_html_e( 'Keep approved model and ghost mannequin photos in the Media Library and pair them with different garments. That replaces booking a new shoot for every product.', 'fashinola' ); ?></p>
		</div>
	</div>
</section>
