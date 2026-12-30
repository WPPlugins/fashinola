<?php
/**
 * Virtual Try-On modal template.
 *
 * @package Fashinola
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\GuidePage;
use Fashinola\Admin\PluginBranding;
use Fashinola\Settings\Settings;

$fashinola_garment_category_info_path = FASHINOLA_PATH . 'assets/images/garment-categories-info.webp';
$fashinola_garment_category_info_url  = '';

if ( file_exists( $fashinola_garment_category_info_path ) ) {
	$fashinola_garment_category_info_url = add_query_arg(
		'ver',
		(string) filemtime( $fashinola_garment_category_info_path ),
		FASHINOLA_URL . 'assets/images/garment-categories-info.webp'
	);
}

$fashinola_modal_settings          = Settings::all();
$fashinola_show_output_compression = Settings::output_format_supports_compression(
	isset( $fashinola_modal_settings['output_format'] ) ? (string) $fashinola_modal_settings['output_format'] : 'png'
);
?>
<div id="fashinola-tryon-modal" class="fashinola-modal" hidden aria-hidden="true">
	<div class="fashinola-modal__backdrop" data-fashinola-close></div>
	<div class="fashinola-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="fashinola-tryon-title">
		<div class="fashinola-modal__header">
			<div class="fashinola-modal__header-main">
				<div class="fashinola-modal__title-wrap">
					<?php PluginBranding::render_inline_icon( 28 ); ?>
					<div>
						<h2 id="fashinola-tryon-title"><?php esc_html_e( 'Fashinola Try-On', 'fashinola' ); ?></h2>
						<p class="fashinola-modal__subtitle"><?php esc_html_e( 'Put this product on a model photo, then save the result to the gallery.', 'fashinola' ); ?></p>
					</div>
				</div>
				<a class="fashinola-modal__guide-link" href="<?php echo esc_url( GuidePage::url( 'product-tryon' ) ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'How it works', 'fashinola' ); ?>
				</a>
			</div>
			<button type="button" class="fashinola-modal__close" data-fashinola-close aria-label="<?php esc_attr_e( 'Close', 'fashinola' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>
		<div class="fashinola-modal__body">
			<div class="fashinola-notice fashinola-notice--warning" data-fashinola-not-configured hidden></div>
			<div class="fashinola-notice fashinola-notice--error" data-fashinola-error role="alert" hidden></div>
			<div class="fashinola-notice fashinola-notice--info" data-fashinola-status role="status" aria-live="polite" hidden></div>
			<p class="fashinola-billing-summary" data-fashinola-billing hidden></p>

			<ol class="fashinola-flow" data-fashinola-step="form" aria-label="<?php esc_attr_e( 'Try-on steps', 'fashinola' ); ?>">
				<li class="fashinola-flow__item is-active" data-fashinola-flow="images">
					<span class="fashinola-flow__index" aria-hidden="true">1</span>
					<span><?php esc_html_e( 'Choose images', 'fashinola' ); ?></span>
				</li>
				<li class="fashinola-flow__item" data-fashinola-flow="options">
					<span class="fashinola-flow__index" aria-hidden="true">2</span>
					<span><?php esc_html_e( 'Set the garment', 'fashinola' ); ?></span>
				</li>
				<li class="fashinola-flow__item" data-fashinola-flow="generate">
					<span class="fashinola-flow__index" aria-hidden="true">3</span>
					<span><?php esc_html_e( 'Generate', 'fashinola' ); ?></span>
				</li>
			</ol>

			<div class="fashinola-tryon-grid" data-fashinola-step="form">
				<section class="fashinola-panel" aria-labelledby="fashinola-model-heading">
					<header class="fashinola-panel__header">
						<p class="fashinola-panel__kicker"><?php esc_html_e( 'Model', 'fashinola' ); ?></p>
						<h3 id="fashinola-model-heading"><?php esc_html_e( 'Who wears it', 'fashinola' ); ?></h3>
						<p class="fashinola-panel__hint"><?php esc_html_e( 'Use a photo you own. One person, a simple pose, and a clear view of the body work best.', 'fashinola' ); ?></p>
					</header>
					<div class="fashinola-preview" data-fashinola-model-preview></div>
					<div class="fashinola-source">
						<button type="button" class="button" data-fashinola-model-library>
							<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
							<?php esc_html_e( 'Media Library', 'fashinola' ); ?>
						</button>
						<button type="button" class="button" data-fashinola-model-upload>
							<span class="dashicons dashicons-upload" aria-hidden="true"></span>
							<?php esc_html_e( 'Upload', 'fashinola' ); ?>
						</button>
						<button type="button" class="button" data-fashinola-reveal-url="model" aria-expanded="false">
							<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
							<?php esc_html_e( 'URL', 'fashinola' ); ?>
						</button>
					</div>
					<div class="fashinola-url-import" data-fashinola-url-import="model" hidden>
						<label class="screen-reader-text" for="fashinola-model-url"><?php esc_html_e( 'Import model image from URL', 'fashinola' ); ?></label>
						<input type="url" id="fashinola-model-url" class="regular-text" placeholder="<?php esc_attr_e( 'https://example.com/model.jpg', 'fashinola' ); ?>" />
						<button type="button" class="button" data-fashinola-model-import-url><?php esc_html_e( 'Import', 'fashinola' ); ?></button>
					</div>
				</section>

				<div class="fashinola-swap-control">
					<button
						type="button"
						class="fashinola-swap-images"
						data-fashinola-swap-images
						disabled
						title="<?php esc_attr_e( 'Swap model and garment images', 'fashinola' ); ?>"
						aria-label="<?php esc_attr_e( 'Swap model and garment images', 'fashinola' ); ?>"
					>
						<span class="dashicons dashicons-randomize" aria-hidden="true"></span>
						<span class="fashinola-swap-images__label"><?php esc_html_e( 'Swap', 'fashinola' ); ?></span>
					</button>
				</div>

				<section class="fashinola-panel" aria-labelledby="fashinola-garment-heading">
					<header class="fashinola-panel__header">
						<p class="fashinola-panel__kicker"><?php esc_html_e( 'Product', 'fashinola' ); ?></p>
						<h3 id="fashinola-garment-heading"><?php esc_html_e( 'What they wear', 'fashinola' ); ?></h3>
						<p class="fashinola-panel__hint"><?php esc_html_e( 'This is the garment photo. A clear product image, flat lay, or on-model shot works best.', 'fashinola' ); ?></p>
					</header>
					<div class="fashinola-preview" data-fashinola-garment-preview></div>
					<div class="fashinola-source">
						<button type="button" class="button" data-fashinola-garment-product aria-expanded="false">
							<span class="dashicons dashicons-images-alt2" aria-hidden="true"></span>
							<?php esc_html_e( 'Product images', 'fashinola' ); ?>
						</button>
						<button type="button" class="button" data-fashinola-garment-library>
							<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
							<?php esc_html_e( 'Media Library', 'fashinola' ); ?>
						</button>
						<button type="button" class="button" data-fashinola-garment-upload>
							<span class="dashicons dashicons-upload" aria-hidden="true"></span>
							<?php esc_html_e( 'Upload', 'fashinola' ); ?>
						</button>
						<button type="button" class="button" data-fashinola-reveal-url="garment" aria-expanded="false">
							<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
							<?php esc_html_e( 'URL', 'fashinola' ); ?>
						</button>
					</div>
					<div class="fashinola-url-import" data-fashinola-url-import="garment" hidden>
						<label class="screen-reader-text" for="fashinola-garment-url"><?php esc_html_e( 'Import garment image from URL', 'fashinola' ); ?></label>
						<input type="url" id="fashinola-garment-url" class="regular-text" placeholder="<?php esc_attr_e( 'https://example.com/garment.jpg', 'fashinola' ); ?>" />
						<button type="button" class="button" data-fashinola-garment-import-url><?php esc_html_e( 'Import', 'fashinola' ); ?></button>
					</div>
					<div class="fashinola-product-image-picker" data-fashinola-product-images hidden></div>
				</section>
			</div>

			<div class="fashinola-generation-category" data-fashinola-step="form">
				<div class="fashinola-generation-category__label-row">
					<span class="fashinola-generation-category__label fashinola-setting-label" id="fashinola-garment-category-label">
						<span><?php esc_html_e( 'Garment category', 'fashinola' ); ?></span>
						<?php echo wp_kses_post( Settings::render_help_tip( 'category' ) ); ?>
					</span>
					<?php if ( $fashinola_garment_category_info_url ) : ?>
					<button
						type="button"
						class="fashinola-category-info__trigger"
						data-fashinola-category-info-open
						title="<?php esc_attr_e( 'Garment category examples', 'fashinola' ); ?>"
						aria-label="<?php esc_attr_e( 'View garment category examples', 'fashinola' ); ?>"
					>
						<span class="dashicons dashicons-info" aria-hidden="true"></span>
					</button>
					<?php endif; ?>
				</div>
				<p class="fashinola-generation-category__hint"><?php esc_html_e( 'Tell Fashinola which part of the outfit to replace.', 'fashinola' ); ?></p>
				<div
					class="fashinola-choices"
					role="group"
					aria-labelledby="fashinola-garment-category-label"
					data-fashinola-category-cards
				></div>
				<select id="fashinola-garment-category" class="fashinola-choice-fallback" data-fashinola-setting="category" tabindex="-1" aria-hidden="true"></select>
			</div>

			<details class="fashinola-settings" data-fashinola-step="form">
				<summary><?php esc_html_e( 'Generation settings', 'fashinola' ); ?></summary>
				<p class="fashinola-settings__intro"><?php esc_html_e( 'These start from your Fashinola defaults. Change them only for this try-on.', 'fashinola' ); ?></p>
				<div class="fashinola-settings__grid">
					<label>
						<span class="fashinola-setting-label">
							<span><?php esc_html_e( 'Garment photo type', 'fashinola' ); ?></span>
							<?php echo wp_kses_post( Settings::render_help_tip( 'garment_photo_type' ) ); ?>
						</span>
						<select data-fashinola-setting="garment_photo_type"></select>
					</label>
					<label>
						<span class="fashinola-setting-label">
							<span><?php esc_html_e( 'Number of images', 'fashinola' ); ?></span>
							<?php echo wp_kses_post( Settings::render_help_tip( 'num_images' ) ); ?>
						</span>
						<input type="number" min="1" max="10" step="1" data-fashinola-setting="num_images" />
					</label>
					<label>
						<span class="fashinola-setting-label">
							<span><?php esc_html_e( 'Background', 'fashinola' ); ?></span>
							<?php echo wp_kses_post( Settings::render_help_tip( 'background' ) ); ?>
						</span>
						<select data-fashinola-setting="background"></select>
					</label>
					<label>
						<span class="fashinola-setting-label">
							<span><?php esc_html_e( 'Output format', 'fashinola' ); ?></span>
							<?php echo wp_kses_post( Settings::render_help_tip( 'output_format' ) ); ?>
						</span>
						<select data-fashinola-setting="output_format"></select>
					</label>
					<label data-fashinola-output-compression-row<?php echo $fashinola_show_output_compression ? '' : ' hidden'; ?>>
						<span class="fashinola-setting-label">
							<span><?php esc_html_e( 'Output compression', 'fashinola' ); ?></span>
							<?php echo wp_kses_post( Settings::render_help_tip( 'output_compression' ) ); ?>
						</span>
						<input type="number" min="0" max="100" step="1" data-fashinola-setting="output_compression" />
					</label>
					<label class="fashinola-settings__checkbox">
						<input type="checkbox" data-fashinola-setting="enable_safety_checker" />
						<span class="fashinola-setting-label">
							<span><?php esc_html_e( 'Safety checker', 'fashinola' ); ?></span>
							<?php echo wp_kses_post( Settings::render_help_tip( 'enable_safety_checker' ) ); ?>
						</span>
					</label>
				</div>
			</details>

			<div class="fashinola-result" data-fashinola-step="result" hidden>
				<div class="fashinola-result__media">
					<div class="fashinola-preview fashinola-preview--large" data-fashinola-result-preview></div>
					<p class="fashinola-result__zoom-hint"><?php esc_html_e( 'Click the result to view it at its original size.', 'fashinola' ); ?></p>
				</div>
				<aside class="fashinola-result__aside">
					<h3><?php esc_html_e( 'Preview', 'fashinola' ); ?></h3>
					<div class="fashinola-result-meta" data-fashinola-result-meta></div>
				</aside>
			</div>
		</div>
		<div class="fashinola-modal__footer">
			<p id="fashinola-readiness" class="fashinola-readiness" data-fashinola-readiness data-fashinola-step="form" aria-live="polite"></p>
			<div class="fashinola-modal__actions">
				<div data-fashinola-step="form">
					<button type="button" class="button button-primary" data-fashinola-generate aria-describedby="fashinola-readiness"><?php esc_html_e( 'Generate with Fashinola', 'fashinola' ); ?></button>
				</div>
				<div data-fashinola-step="result" hidden>
					<button type="button" class="button button-primary" data-fashinola-add-gallery><?php esc_html_e( 'Add to Product Gallery', 'fashinola' ); ?></button>
					<button type="button" class="button" data-fashinola-try-another><?php esc_html_e( 'Try Another Model', 'fashinola' ); ?></button>
					<button type="button" class="button" data-fashinola-generate-again><?php esc_html_e( 'Generate Again', 'fashinola' ); ?></button>
				</div>
				<button type="button" class="button" data-fashinola-close><?php esc_html_e( 'Close', 'fashinola' ); ?></button>
			</div>
		</div>
	</div>
</div>

<div
	id="fashinola-result-lightbox"
	class="fashinola-modal fashinola-result-lightbox"
	hidden
	aria-hidden="true"
>
	<div class="fashinola-modal__backdrop" data-fashinola-result-lightbox-close></div>
	<div
		class="fashinola-result-lightbox__dialog"
		role="dialog"
		aria-modal="true"
		aria-labelledby="fashinola-result-lightbox-title"
	>
		<div class="fashinola-result-lightbox__header">
			<h2 id="fashinola-result-lightbox-title"><?php esc_html_e( 'Try-on result', 'fashinola' ); ?></h2>
			<button
				type="button"
				class="fashinola-modal__close"
				data-fashinola-result-lightbox-close
				aria-label="<?php esc_attr_e( 'Close original size result', 'fashinola' ); ?>"
			>
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>
		<div class="fashinola-result-lightbox__stage">
			<div class="fashinola-result-lightbox__frame">
				<img
					data-fashinola-result-lightbox-image
					alt="<?php esc_attr_e( 'Try-on result at original size', 'fashinola' ); ?>"
				/>
			</div>
		</div>
	</div>
</div>

<?php if ( $fashinola_garment_category_info_url ) : ?>
<div
	id="fashinola-category-info-modal"
	class="fashinola-modal fashinola-category-info-modal"
	hidden
	aria-hidden="true"
>
	<div class="fashinola-modal__backdrop" data-fashinola-category-info-close></div>
	<div
		class="fashinola-modal__dialog fashinola-category-info-modal__dialog"
		role="dialog"
		aria-modal="true"
		aria-labelledby="fashinola-category-info-title"
	>
		<div class="fashinola-modal__header">
			<h2 id="fashinola-category-info-title"><?php esc_html_e( 'Garment category examples', 'fashinola' ); ?></h2>
			<button
				type="button"
				class="fashinola-modal__close"
				data-fashinola-category-info-close
				aria-label="<?php esc_attr_e( 'Close', 'fashinola' ); ?>"
			>
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>
		<div class="fashinola-category-info-modal__body">
			<p class="fashinola-category-info-modal__lead">
				<?php esc_html_e( 'Match the category to what you are trying on: tops, bottoms, one-piece dresses or jumpsuits, or auto when unsure.', 'fashinola' ); ?>
			</p>
			<figure class="fashinola-category-info-modal__figure">
				<img
					src="<?php echo esc_url( $fashinola_garment_category_info_url ); ?>"
					alt="<?php esc_attr_e( 'Examples of garment categories: top, bottom, and one-piece', 'fashinola' ); ?>"
					loading="lazy"
					decoding="async"
				/>
			</figure>
		</div>
		<div class="fashinola-modal__footer fashinola-category-info-modal__footer">
			<button type="button" class="button button-primary" data-fashinola-category-info-close>
				<?php esc_html_e( 'Got it', 'fashinola' ); ?>
			</button>
		</div>
	</div>
</div>
<?php endif; ?>
