<?php
/**
 * Guide section: model images.
 *
 * @package Fashinola
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\GuideContent;
?>
<section class="fashinola-guide-section fashinola-guide-section--model-images">
	<p class="fashinola-guide-intro">
		<?php esc_html_e( 'The model side is a photograph you already own. Choose it from the Media Library, upload a new file, or import from a URL. A person or a ghost mannequin both work. Fashinola does not create a person. The body where the garment will sit should be easy to see.', 'fashinola' ); ?>
	</p>

	<h2><?php esc_html_e( 'Recommended', 'fashinola' ); ?></h2>
	<div class="fashinola-guide-gallery fashinola-guide-gallery--3">
		<?php
		echo wp_kses_post( GuideContent::render_figure( 'model/good-single.webp', __( 'One person only', 'fashinola' ), 'good' ) );
		echo wp_kses_post( GuideContent::render_figure( 'model/good-fullbody.webp', __( 'Full or half body', 'fashinola' ), 'good' ) );
		echo wp_kses_post( GuideContent::render_figure( 'model/good-simple.webp', __( 'Simple standing pose', 'fashinola' ), 'good' ) );
		?>
	</div>
	<?php
	echo wp_kses_post(
		GuideContent::render_checklist(
			array(
				__( 'Single person in the photo', 'fashinola' ),
				__( 'Full-body or half-body framing', 'fashinola' ),
				__( 'Straightforward pose — standing works best', 'fashinola' ),
				__( 'Simple, fitted clothing on the model already', 'fashinola' ),
				__( 'Face and torso visible where the garment will go', 'fashinola' ),
			),
			'good'
		)
	);
	?>

	<h2><?php esc_html_e( 'Avoid', 'fashinola' ); ?></h2>
	<div class="fashinola-guide-gallery fashinola-guide-gallery--3">
		<?php
		echo wp_kses_post( GuideContent::render_figure( 'model/bad-group.webp', __( 'Group photo', 'fashinola' ), 'bad' ) );
		echo wp_kses_post( GuideContent::render_figure( 'model/bad-seated.webp', __( 'Leaning or seated pose', 'fashinola' ), 'bad' ) );
		echo wp_kses_post( GuideContent::render_figure( 'model/bad-bulky.webp', __( 'Bulky outer layers', 'fashinola' ), 'bad' ) );
		?>
	</div>
	<?php
	echo wp_kses_post(
		GuideContent::render_checklist(
			array(
				__( 'Group shots or cropped limbs', 'fashinola' ),
				__( 'Hands, hair, or props covering the chest or waist', 'fashinola' ),
				__( 'Exaggerated poses or twisted body angles', 'fashinola' ),
				__( 'Thick jackets or layers that hide the body shape', 'fashinola' ),
			),
			'bad'
		)
	);
	?>
</section>
