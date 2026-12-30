<?php
/**
 * Virtual Try-On user guide content.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Provides rewritten guide copy and image references for the admin guide UI.
 */
class GuideContent {

	/**
	 * Guide section definitions for the listing page.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function sections() {
		return array(
			'getting-started' => array(
				'title'       => __( 'How to use the plugin', 'fashinola' ),
				'summary'     => __( 'Install Fashinola, connect the store, and understand credits, settings, and who can run a try-on.', 'fashinola' ),
				'icon'        => 'dashicons-welcome-learn-more',
				'time'        => __( '4 min read', 'fashinola' ),
			),
			'photo-shoot'   => array(
				'title'       => __( 'Product photo shoots', 'fashinola' ),
				'summary'     => __( 'Produce on-model catalog stills from photos you already have, then publish only the ones you want.', 'fashinola' ),
				'icon'        => 'dashicons-format-gallery',
				'time'        => __( '5 min read', 'fashinola' ),
			),
			'overview'      => array(
				'title'       => __( 'What is Virtual Try-On?', 'fashinola' ),
				'summary'     => __( 'See how model and product photos combine into a realistic try-on image for your store.', 'fashinola' ),
				'icon'        => 'dashicons-visibility',
				'time'        => __( '2 min read', 'fashinola' ),
			),
			'product-images' => array(
				'title'       => __( 'Product image guidelines', 'fashinola' ),
				'summary'     => __( 'Choose garment photos that give the service enough detail to work with.', 'fashinola' ),
				'icon'        => 'dashicons-products',
				'time'        => __( '3 min read', 'fashinola' ),
			),
			'model-images'  => array(
				'title'       => __( 'Model image guidelines', 'fashinola' ),
				'summary'     => __( 'Pick model photos from your library that fit the clothing you are showcasing.', 'fashinola' ),
				'icon'        => 'dashicons-admin-users',
				'time'        => __( '3 min read', 'fashinola' ),
			),
			'product-tryon' => array(
				'title'       => __( 'Try-On on a product', 'fashinola' ),
				'summary'     => __( 'Run Virtual Try-On from the WooCommerce product screen and add results to the gallery.', 'fashinola' ),
				'icon'        => 'dashicons-camera',
				'time'        => __( '4 min read', 'fashinola' ),
			),
			'tips'          => array(
				'title'       => __( 'Tips for better results', 'fashinola' ),
				'summary'     => __( 'Small choices in model and product photos can make a big difference in the final image.', 'fashinola' ),
				'icon'        => 'dashicons-lightbulb',
				'time'        => __( '4 min read', 'fashinola' ),
			),
		);
	}

	/**
	 * @param string $slug Section slug.
	 * @return bool
	 */
	public static function is_valid_section( $slug ) {
		return is_string( $slug ) && isset( self::sections()[ $slug ] );
	}

	/**
	 * Public URL for a bundled guide image.
	 *
	 * @param string $relative_path Path under assets/images/guide/.
	 * @return string
	 */
	public static function image_url( $relative_path ) {
		$relative_path = ltrim( (string) $relative_path, '/' );
		$file_path     = FASHINOLA_PATH . 'assets/images/guide/' . $relative_path;

		if ( ! file_exists( $file_path ) ) {
			return '';
		}

		return add_query_arg(
			'ver',
			(string) filemtime( $file_path ),
			FASHINOLA_URL . 'assets/images/guide/' . $relative_path
		);
	}

	/**
	 * Product try-on guide workflow examples (inputs + result per scenario).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function product_tryon_examples() {
		return array(
			array(
				'title'   => __( 'Back view · shirt', 'fashinola' ),
				'model'   => array(
					'path'  => 'result/model-man-backside-sample-1.webp',
					'label' => __( 'Model from library', 'fashinola' ),
					'alt'   => __( 'Back-view model photo selected from the model library', 'fashinola' ),
				),
				'garment' => array(
					'path'  => 'result/model-man-backside-garment-sample-1.webp',
					'label' => __( 'Product image', 'fashinola' ),
					'alt'   => __( 'Back-facing product photo of the shirt from the WooCommerce product', 'fashinola' ),
				),
				'result'  => array(
					'path'    => 'result/model-man-backside-result-sample-1.webp',
					'caption' => __( 'Back-view try-on result in the modal preview', 'fashinola' ),
					'alt'     => __( 'Generated try-on: model from behind wearing the tropical print shirt and shorts', 'fashinola' ),
				),
			),
			array(
				'title'   => __( 'Front view · logo polo', 'fashinola' ),
				'model'   => array(
					'path'  => 'result/white-tshirt-man-front-model.webp',
					'label' => __( 'Model from library', 'fashinola' ),
					'alt'   => __( 'Front-facing studio model in a plain white t-shirt from the model library', 'fashinola' ),
				),
				'garment' => array(
					'path'  => 'result/polo-tshirt-from-hanger.webp',
					'label' => __( 'Product image', 'fashinola' ),
					'alt'   => __( 'Burgundy logo polo on a hanger from the WooCommerce product', 'fashinola' ),
				),
				'result'  => array(
					'path'    => 'result/logo-polo-tshirt-on-man-model-result.webp',
					'caption' => __( 'Front-view try-on result in the modal preview', 'fashinola' ),
					'alt'     => __( 'Generated try-on: studio model wearing the burgundy logo polo with light trousers', 'fashinola' ),
				),
			),
		);
	}

	/**
	 * Render all try-on input pairs for the workflow guide.
	 *
	 * @return string
	 */
	public static function render_tryon_example_inputs() {
		$examples = self::product_tryon_examples();

		if ( empty( $examples ) ) {
			return '';
		}

		ob_start();
		?>
		<div class="fashinola-guide-tryon-examples">
			<?php foreach ( $examples as $example ) : ?>
				<?php
				if ( empty( $example['model']['path'] ) || empty( $example['garment']['path'] ) ) {
					continue;
				}
				$model   = $example['model'];
				$garment = $example['garment'];
				?>
				<div class="fashinola-guide-tryon-example">
					<?php if ( ! empty( $example['title'] ) ) : ?>
						<h3 class="fashinola-guide-tryon-example__title"><?php echo esc_html( $example['title'] ); ?></h3>
					<?php endif; ?>
					<div class="fashinola-guide-tryon-pair" role="group" aria-label="<?php esc_attr_e( 'Model and product images selected for try-on', 'fashinola' ); ?>">
						<div class="fashinola-guide-tryon-pair__item">
							<span class="fashinola-guide-tryon-pair__role"><?php echo esc_html( $model['label'] ); ?></span>
							<?php
							echo wp_kses_post(
								self::render_figure(
									$model['path'],
									'',
									'',
									'tryon-input',
									$model['alt']
								)
							);
							?>
						</div>
						<span class="fashinola-guide-tryon-pair__symbol" aria-hidden="true">+</span>
						<div class="fashinola-guide-tryon-pair__item">
							<span class="fashinola-guide-tryon-pair__role"><?php echo esc_html( $garment['label'] ); ?></span>
							<?php
							echo wp_kses_post(
								self::render_figure(
									$garment['path'],
									'',
									'',
									'tryon-input',
									$garment['alt']
								)
							);
							?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render try-on result previews for the workflow guide.
	 *
	 * @return string
	 */
	public static function render_tryon_example_results() {
		$examples = self::product_tryon_examples();

		if ( empty( $examples ) ) {
			return '';
		}

		ob_start();
		?>
		<div class="fashinola-guide-tryon-results">
			<?php foreach ( $examples as $example ) : ?>
				<?php
				if ( empty( $example['result']['path'] ) ) {
					continue;
				}
				$result = $example['result'];
				?>
				<div class="fashinola-guide-tryon-result">
					<?php if ( ! empty( $example['title'] ) ) : ?>
						<h3 class="fashinola-guide-tryon-example__title"><?php echo esc_html( $example['title'] ); ?></h3>
					<?php endif; ?>
					<span class="fashinola-guide-tryon-pair__role"><?php esc_html_e( 'Preview', 'fashinola' ); ?></span>
					<?php
					echo wp_kses_post(
						self::render_figure(
							$result['path'],
							isset( $result['caption'] ) ? $result['caption'] : '',
							'',
							'tryon-result',
							isset( $result['alt'] ) ? $result['alt'] : ''
						)
					);
					?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Product image guideline examples for the admin guide.
	 *
	 * @return array<string, array<int, array<string, string>>>
	 */
	public static function product_image_examples() {
		return array(
			'recommended' => array(
				array(
					'path'    => 'product/good-single.webp',
					'caption' => __( 'One garment in the frame', 'fashinola' ),
					'alt'     => __( 'Light blue knit twin set on a mannequin against a plain studio background', 'fashinola' ),
				),
				array(
					'path'    => 'product/good-flatlay.webp',
					'caption' => __( 'Plain background flat lay', 'fashinola' ),
					'alt'     => __( 'Beige short-sleeve shirt laid flat on a solid dark background', 'fashinola' ),
				),
				array(
					'path'    => 'product/good-detail.webp',
					'caption' => __( 'Clear fabric and shape', 'fashinola' ),
					'alt'     => __( 'Gray tank top showing neckline, armholes, and hem on a neutral background', 'fashinola' ),
				),
				array(
					'path'    => 'product/upper_kids_sweetshirt.webp',
					'caption' => __( 'Upper-body garment, flat lay', 'fashinola' ),
					'alt'     => __( 'Striped children\'s polo shirt laid flat and centered on a gray background', 'fashinola' ),
				),
				array(
					'path'    => 'product/upper_man_jacket.webp',
					'caption' => __( 'Outerwear, front view', 'fashinola' ),
					'alt'     => __( 'Light green blazer shown from the front on a plain off-white background', 'fashinola' ),
				),
			),
			'avoid'       => array(
				array(
					'path'    => 'product/seated-pose-model.webp',
					'caption' => __( 'Seated model, not a product shot', 'fashinola' ),
					'alt'     => __( 'Model sitting in a chair wearing a blazer and jeans in a styled interior with props', 'fashinola' ),
				),
				array(
					'path'    => 'product/bad-multiple.webp',
					'caption' => __( 'Several items in one photo', 'fashinola' ),
					'alt'     => __( 'Flat-lay collage with dresses, handbags, and shoes in the same image', 'fashinola' ),
				),
				array(
					'path'    => 'product/bad-multiple-combine.webp',
					'caption' => __( 'Full outfit collage', 'fashinola' ),
					'alt'     => __( 'Styled flat lay with coat, jeans, boots, bag, and accessories in one frame', 'fashinola' ),
				),
				array(
					'path'    => 'product/bad-complex-bg.webp',
					'caption' => __( 'Lifestyle scene, not an isolated product', 'fashinola' ),
					'alt'     => __( 'Model wearing a dress in a busy outdoor café setting with props and signage', 'fashinola' ),
				),
				array(
					'path'    => 'product/bad-pattern.webp',
					'caption' => __( 'Busy print and styled model shot', 'fashinola' ),
					'alt'     => __( 'Off-shoulder mini dress with dense floral and checker print on a model', 'fashinola' ),
				),
			),
		);
	}

	/**
	 * Render recommended or avoid product-image figures for the guide.
	 *
	 * @param string $variant recommended|avoid
	 * @return string
	 */
	public static function render_product_image_examples( $variant ) {
		$groups = self::product_image_examples();

		if ( empty( $groups[ $variant ] ) || ! is_array( $groups[ $variant ] ) ) {
			return '';
		}

		$badge = 'recommended' === $variant ? 'good' : 'bad';

		ob_start();

		foreach ( $groups[ $variant ] as $example ) {
			echo wp_kses_post(
				self::render_figure(
					$example['path'],
					isset( $example['caption'] ) ? $example['caption'] : '',
					$badge,
					'product-card',
					isset( $example['alt'] ) ? $example['alt'] : ''
				)
			);
		}

		return (string) ob_get_clean();
	}

	/**
	 * Overview strip examples (model + product → result composites).
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function overview_examples() {
		return array(
			array(
				'path'    => 'overview/2.webp',
				'caption' => __( 'Logo polo from a hanger onto a studio model', 'fashinola' ),
				'alt'     => __( 'Model in a white t-shirt, burgundy polo on a hanger, and the same model wearing the polo', 'fashinola' ),
				'featured' => '1',
			),
			array(
				'path'    => 'overview/3.webp',
				'caption' => __( 'Evening gown from another model photo', 'fashinola' ),
				'alt'     => __( 'Model in a beige jumpsuit, coral gown on another model, and the first model wearing the gown', 'fashinola' ),
			),
			array(
				'path'    => 'overview/4.webp',
				'caption' => __( 'Striped shirt from a flat product shot', 'fashinola' ),
				'alt'     => __( 'Male model, striped shirt on hanger, and try-on result', 'fashinola' ),
			),
			array(
				'path'    => 'overview/5.webp',
				'caption' => __( 'Bomber jacket over casual layers', 'fashinola' ),
				'alt'     => __( 'Male model, black bomber jacket product, and try-on result', 'fashinola' ),
			),
			array(
				'path'    => 'overview/1.webp',
				'caption' => __( 'Back-view styling for catalog angles', 'fashinola' ),
				'alt'     => __( 'Three back-view model photos showing shirt styles', 'fashinola' ),
			),
		);
	}

	/**
	 * Render a guide image figure.
	 *
	 * @param string $relative_path Image path under guide/.
	 * @param string $caption       Optional caption.
	 * @param string $badge         Optional badge class suffix: good|bad.
	 * @param string $modifier      Optional layout modifier: strip|feature.
	 * @param string $alt           Accessible alt text; falls back to caption.
	 * @return string
	 */
	public static function render_figure( $relative_path, $caption = '', $badge = '', $modifier = '', $alt = '' ) {
		$url = self::image_url( $relative_path );

		if ( '' === $url ) {
			return '';
		}

		$classes = 'fashinola-guide-figure';

		if ( '' !== $badge ) {
			$classes .= ' fashinola-guide-figure--' . sanitize_html_class( $badge );
		}

		if ( '' !== $modifier ) {
			$classes .= ' fashinola-guide-figure--' . sanitize_html_class( $modifier );
		}

		if ( '' === $alt && '' !== $caption ) {
			$alt = $caption;
		}

		ob_start();
		?>
		<figure class="<?php echo esc_attr( $classes ); ?>">
			<?php if ( 'good' === $badge ) : ?>
				<span class="fashinola-guide-badge fashinola-guide-badge--good"><?php esc_html_e( 'Recommended', 'fashinola' ); ?></span>
			<?php elseif ( 'bad' === $badge ) : ?>
				<span class="fashinola-guide-badge fashinola-guide-badge--bad"><?php esc_html_e( 'Avoid', 'fashinola' ); ?></span>
			<?php endif; ?>
			<?php if ( 'product-card' === $modifier ) : ?>
				<div class="fashinola-guide-figure__media">
			<?php endif; ?>
			<img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $alt ); ?>" loading="lazy" decoding="async" />
			<?php if ( 'product-card' === $modifier ) : ?>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $caption ) : ?>
				<figcaption><?php echo esc_html( $caption ); ?></figcaption>
			<?php endif; ?>
		</figure>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render checklist markup.
	 *
	 * @param string[] $items   List items.
	 * @param string   $variant good|bad
	 * @return string
	 */
	public static function render_checklist( array $items, $variant ) {
		if ( empty( $items ) ) {
			return '';
		}

		$class = 'good' === $variant ? 'fashinola-guide-checklist--good' : 'fashinola-guide-checklist--bad';

		ob_start();
		echo '<ul class="fashinola-guide-checklist ' . esc_attr( $class ) . '">';
		foreach ( $items as $item ) {
			echo '<li>' . esc_html( $item ) . '</li>';
		}
		echo '</ul>';

		return (string) ob_get_clean();
	}
}
