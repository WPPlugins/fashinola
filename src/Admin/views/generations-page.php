<?php
/**
 * Generations admin list view.
 *
 * @package Fashinola
 *
 * @var \Fashinola\Generations\Generation[] $generations
 * @var int|null                              $product_id
 * @var \WC_Product|null                      $product
 * @var array<string, mixed>                  $pagination
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\FashinolaAdminNav;
use Fashinola\Admin\GenerationsPage;
use Fashinola\Admin\PluginBranding;
use Fashinola\Generations\GenerationStatus;

$fashinola_product_id      = isset( $product_id ) ? absint( $product_id ) : 0;
$fashinola_pagination      = isset( $pagination ) && is_array( $pagination ) ? $pagination : array();
$fashinola_page            = isset( $fashinola_pagination['page'] ) ? max( 1, absint( $fashinola_pagination['page'] ) ) : 1;
$fashinola_per_page        = GenerationsPage::sanitize_per_page(
	isset( $fashinola_pagination['per_page'] ) ? $fashinola_pagination['per_page'] : GenerationsPage::DEFAULT_PER_PAGE
);
$fashinola_has_in_progress = false;

foreach ( $generations as $fashinola_generation ) {
	if ( GenerationStatus::should_poll( $fashinola_generation->get_status() ) ) {
		$fashinola_has_in_progress = true;
		break;
	}
}
?>
<div class="wrap">
	<?php PluginBranding::render_page_heading( __( 'Fashinola', 'fashinola' ) ); ?>

	<?php FashinolaAdminNav::render_generations_links(); ?>

	<?php if ( $product && $fashinola_product_id > 0 ) : ?>
		<h2 class="fashinola-admin-subtitle">
			<?php
			printf(
				/* translators: %s: product name */
				esc_html__( 'Generations for %s', 'fashinola' ),
				esc_html( $product->get_name() )
			);
			?>
		</h2>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'Virtual Try-On generation history across your catalog.', 'fashinola' ); ?></p>
	<?php endif; ?>

	<?php if ( $fashinola_product_id > 0 ) : ?>
		<p>
			<a href="<?php echo esc_url( get_edit_post_link( $fashinola_product_id ) ); ?>">
				<?php esc_html_e( 'Back to product', 'fashinola' ); ?>
			</a>
			|
			<a href="<?php echo esc_url( GenerationsPage::page_url( 1, $fashinola_per_page, 0 ) ); ?>">
				<?php esc_html_e( 'View all products', 'fashinola' ); ?>
			</a>
		</p>
	<?php endif; ?>

	<?php
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status after a nonce-checked redirect. No data is saved.
	$fashinola_message = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : '';
	?>
	<?php if ( 'gallery_added' === $fashinola_message ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Added to product gallery.', 'fashinola' ); ?></p>
		</div>
	<?php endif; ?>

	<?php GenerationsPage::render_list_navigation( 'top', $fashinola_pagination, $fashinola_product_id ); ?>

	<table class="widefat striped fashinola-generations-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Preview', 'fashinola' ); ?></th>
				<th><?php esc_html_e( 'Product', 'fashinola' ); ?></th>
				<th><?php esc_html_e( 'Model', 'fashinola' ); ?></th>
				<th><?php esc_html_e( 'Garment', 'fashinola' ); ?></th>
				<th><?php esc_html_e( 'Status', 'fashinola' ); ?></th>
				<th><?php esc_html_e( 'Created', 'fashinola' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'fashinola' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $generations ) ) : ?>
				<tr>
					<td colspan="7"><?php esc_html_e( 'No generations yet.', 'fashinola' ); ?></td>
				</tr>
			<?php else : ?>
				<?php foreach ( $generations as $fashinola_generation ) : ?>
					<?php
					$fashinola_data         = $fashinola_generation->to_array();
					$fashinola_row_product  = wc_get_product( $fashinola_generation->get_product_id() );
					$fashinola_preview_url  = $fashinola_data['result_preview_url'] ? $fashinola_data['result_preview_url'] : $fashinola_data['garment_preview_url'];
					$fashinola_gallery_args = array(
						'action'        => 'fashinola_add_generation_to_gallery',
						'generation_id' => $fashinola_generation->get_id(),
						'product_id'    => $fashinola_generation->get_product_id(),
					);

					if ( $fashinola_page > 1 ) {
						$fashinola_gallery_args['paged'] = $fashinola_page;
					}

					if ( GenerationsPage::DEFAULT_PER_PAGE !== $fashinola_per_page ) {
						$fashinola_gallery_args['per_page'] = $fashinola_per_page;
					}

					$fashinola_gallery_url = wp_nonce_url(
						add_query_arg( $fashinola_gallery_args, admin_url( 'admin-post.php' ) ),
						'fashinola_add_generation_to_gallery'
					);
					?>
					<tr>
						<td>
							<?php if ( $fashinola_preview_url ) : ?>
								<img src="<?php echo esc_url( $fashinola_preview_url ); ?>" alt="" />
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $fashinola_row_product ) : ?>
								<a href="<?php echo esc_url( get_edit_post_link( $fashinola_generation->get_product_id() ) ); ?>">
									<?php echo esc_html( $fashinola_row_product->get_name() ); ?>
								</a>
							<?php else : ?>
								<?php echo esc_html( '#' . $fashinola_generation->get_product_id() ); ?>
							<?php endif; ?>
						</td>
						<td>#<?php echo esc_html( (string) $fashinola_generation->get_model_attachment_id() ); ?></td>
						<td>#<?php echo esc_html( (string) $fashinola_generation->get_garment_attachment_id() ); ?></td>
						<td><?php echo esc_html( $fashinola_generation->get_status() ); ?></td>
						<td><?php echo esc_html( get_date_from_gmt( $fashinola_generation->get_created_at() ) ); ?></td>
						<td>
							<?php if ( $fashinola_generation->get_result_attachment_id() > 0 ) : ?>
								<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $fashinola_generation->get_result_attachment_id() . '&action=edit' ) ); ?>">
									<?php esc_html_e( 'View result', 'fashinola' ); ?>
								</a>
								|
								<a href="<?php echo esc_url( $fashinola_gallery_url ); ?>">
									<?php esc_html_e( 'Add to Product Gallery', 'fashinola' ); ?>
								</a>
							<?php endif; ?>
							<?php if ( $fashinola_row_product ) : ?>
								| <a href="<?php echo esc_url( get_edit_post_link( $fashinola_generation->get_product_id() ) ); ?>"><?php esc_html_e( 'View Product', 'fashinola' ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<?php GenerationsPage::render_list_navigation( 'bottom', $fashinola_pagination, $fashinola_product_id ); ?>

	<?php if ( $fashinola_has_in_progress ) : ?>
		<p class="description" id="fashinola-generations-refresh-notice">
			<?php esc_html_e( 'In-progress generations refresh automatically while this page is open.', 'fashinola' ); ?>
		</p>
	<?php endif; ?>
</div>
