<?php
/**
 * Fashinola guide shell template.
 *
 * @package Fashinola
 *
 * @var string $section Active section slug or empty for listing.
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\FashinolaAdminNav;
use Fashinola\Admin\GuideContent;
use Fashinola\Admin\GuidePage;
use Fashinola\Admin\PluginBranding;

$fashinola_sections = GuideContent::sections();
$fashinola_is_list  = '' === $section;
?>
<div class="wrap fashinola-guide-wrap">
	<?php PluginBranding::render_page_heading( __( 'Fashinola', 'fashinola' ) ); ?>

	<?php FashinolaAdminNav::render_guide_links(); ?>

	<header class="fashinola-guide-hero">
		<div class="fashinola-guide-hero__text">
			<h2 class="fashinola-guide-hero__title"><?php echo $fashinola_is_list ? esc_html__( 'How it works', 'fashinola' ) : esc_html( $fashinola_sections[ $section ]['title'] ); ?></h2>
			<p class="fashinola-guide-hero__lead">
				<?php
				if ( $fashinola_is_list ) {
					esc_html_e( 'Connect the store, run a catalog photo shoot from a product, and publish only the stills you want in the gallery.', 'fashinola' );
				} else {
					echo esc_html( $fashinola_sections[ $section ]['summary'] );
				}
				?>
			</p>
			<?php if ( $fashinola_is_list ) : ?>
				<p class="fashinola-guide-hero__docs">
					<?php
					echo wp_kses_post(
						sprintf(
							/* translators: %s: link to the Fashinola documentation */
							esc_html__( 'The topics below are the short version. Setup, settings, and photo guidance are written up in the %s.', 'fashinola' ),
							FashinolaAdminNav::documentation_link()
						)
					);
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php if ( ! $fashinola_is_list ) : ?>
			<div class="fashinola-guide-hero__actions">
				<a class="button" href="<?php echo esc_url( GuidePage::url() ); ?>">
					<?php esc_html_e( 'All topics', 'fashinola' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</header>

	<?php if ( $fashinola_is_list ) : ?>
		<div class="fashinola-guide-grid">
			<?php foreach ( $fashinola_sections as $fashinola_slug => $fashinola_meta ) : ?>
				<a class="fashinola-guide-card" href="<?php echo esc_url( GuidePage::url( $fashinola_slug ) ); ?>">
					<span class="fashinola-guide-card__icon dashicons <?php echo esc_attr( $fashinola_meta['icon'] ); ?>" aria-hidden="true"></span>
					<h2 class="fashinola-guide-card__title"><?php echo esc_html( $fashinola_meta['title'] ); ?></h2>
					<p class="fashinola-guide-card__summary"><?php echo esc_html( $fashinola_meta['summary'] ); ?></p>
					<span class="fashinola-guide-card__meta"><?php echo esc_html( $fashinola_meta['time'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<nav class="fashinola-guide-subnav" aria-label="<?php esc_attr_e( 'Guide topics', 'fashinola' ); ?>">
			<ul>
				<?php foreach ( $fashinola_sections as $fashinola_slug => $fashinola_meta ) : ?>
					<li>
						<a <?php echo $fashinola_slug === $section ? 'class="is-active" aria-current="page"' : ''; ?> href="<?php echo esc_url( GuidePage::url( $fashinola_slug ) ); ?>">
							<?php echo esc_html( $fashinola_meta['title'] ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<article class="fashinola-guide-article">
			<?php
			$fashinola_section_file = FASHINOLA_PATH . 'src/Admin/views/guide-sections/' . $section . '.php';

			if ( file_exists( $fashinola_section_file ) ) {
				include $fashinola_section_file;
			}
			?>
		</article>
	<?php endif; ?>
</div>
