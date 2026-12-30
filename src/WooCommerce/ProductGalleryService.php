<?php
/**
 * WooCommerce product gallery integration.
 *
 * @package Fashinola
 */

namespace Fashinola\WooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Adds generated images to product galleries using public CRUD APIs.
 */
class ProductGalleryService {

	/**
	 * Add an attachment to a product gallery without duplicating entries.
	 *
	 * @param int $product_id    Product ID.
	 * @param int $attachment_id Attachment ID.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function add_to_gallery( $product_id, $attachment_id ) {
		$product_id    = absint( $product_id );
		$attachment_id = absint( $attachment_id );

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return new \WP_Error(
				'fashinola_invalid_product',
				__( 'A valid WooCommerce product is required.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$featured_id = (int) $product->get_image_id();
		$gallery_ids = array_map( 'absint', $product->get_gallery_image_ids() );

		if ( $featured_id === $attachment_id || in_array( $attachment_id, $gallery_ids, true ) ) {
			return array(
				'added'       => false,
				'already_present' => true,
				'gallery_ids' => $gallery_ids,
				'message'     => __( 'This image is already in the product gallery.', 'fashinola' ),
			);
		}

		$gallery_ids[] = $attachment_id;
		$product->set_gallery_image_ids( $gallery_ids );
		$product->save();

		return array(
			'added'           => true,
			'already_present' => false,
			'gallery_ids'     => array_map( 'absint', $product->get_gallery_image_ids() ),
			'message'         => __( 'Added to product gallery.', 'fashinola' ),
		);
	}

	/**
	 * List image attachment IDs for a product (featured + gallery).
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array<string, mixed>>|\WP_Error
	 */
	public function get_product_images( $product_id ) {
		$product = wc_get_product( absint( $product_id ) );

		if ( ! $product ) {
			return new \WP_Error(
				'fashinola_invalid_product',
				__( 'A valid WooCommerce product is required.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$images   = array();
		$seen     = array();
		$featured = (int) $product->get_image_id();

		if ( $featured > 0 ) {
			$images[]       = $this->format_image_item( $featured, true );
			$seen[ $featured ] = true;
		}

		foreach ( $product->get_gallery_image_ids() as $attachment_id ) {
			$attachment_id = absint( $attachment_id );

			if ( $attachment_id <= 0 || isset( $seen[ $attachment_id ] ) ) {
				continue;
			}

			$images[] = $this->format_image_item( $attachment_id, false );
			$seen[ $attachment_id ] = true;
		}

		return $images;
	}

	/**
	 * @param int  $attachment_id Attachment ID.
	 * @param bool $is_featured   Whether this is the featured image.
	 * @return array<string, mixed>
	 */
	private function format_image_item( $attachment_id, $is_featured ) {
		$original  = wp_get_attachment_url( $attachment_id );
		$thumbnail = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
		$original  = is_string( $original ) ? $original : '';
		$thumbnail = is_string( $thumbnail ) ? $thumbnail : '';

		if ( '' === $original ) {
			$original = $thumbnail;
		}

		if ( '' === $thumbnail ) {
			$thumbnail = $original;
		}

		return array(
			'id'          => $attachment_id,
			'url'         => $original,
			'thumbnail'   => $thumbnail,
			'is_featured' => $is_featured,
			'label'       => $is_featured
				? __( 'Featured product image', 'fashinola' )
				: __( 'Product gallery image', 'fashinola' ),
		);
	}
}
