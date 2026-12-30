<?php
/**
 * Authorization helpers.
 *
 * @package Fashinola
 */

namespace Fashinola\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Centralizes capability checks for Fashinola operations.
 */
class Capabilities {

	/**
	 * Whether the current user can manage Virtual Try-On operations.
	 *
	 * @return bool
	 */
	public static function can_manage_generations() {
		return current_user_can( 'edit_products' );
	}

	/**
	 * Whether the current user can edit products created by other users.
	 *
	 * @return bool
	 */
	public static function can_edit_others_products() {
		return current_user_can( 'edit_others_products' )
			&& current_user_can( 'edit_published_products' )
			&& current_user_can( 'edit_private_products' );
	}

	/**
	 * Whether the current user can edit a product.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public static function can_edit_product( $product_id ) {
		$product_id = absint( $product_id );

		if ( $product_id <= 0 ) {
			return false;
		}

		return current_user_can( 'edit_post', $product_id );
	}

	/**
	 * Validate product access for generation operations.
	 *
	 * @param int $product_id Product ID.
	 * @return true|\WP_Error
	 */
	public static function require_product_access( $product_id ) {
		if ( ! self::can_manage_generations() ) {
			return new \WP_Error(
				'fashinola_forbidden',
				__( 'You do not have permission to perform Virtual Try-On.', 'fashinola' ),
				array( 'status' => 403 )
			);
		}

		$product_id = absint( $product_id );

		if ( $product_id <= 0 || 'product' !== get_post_type( $product_id ) ) {
			return new \WP_Error(
				'fashinola_invalid_product',
				__( 'A valid WooCommerce product is required.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		if ( ! self::can_edit_product( $product_id ) ) {
			return new \WP_Error(
				'fashinola_product_forbidden',
				__( 'You do not have permission to edit this product.', 'fashinola' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Product IDs whose generations the current user may list.
	 *
	 * Null means the user can edit other users' products, so no product filter is applied.
	 *
	 * @return int[]|null
	 */
	public static function listable_product_ids() {
		if ( self::can_edit_others_products() ) {
			return null;
		}

		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		if ( $user_id <= 0 ) {
			return array();
		}

		$ids = get_posts(
			array(
				'post_type'              => 'product',
				'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'author'                 => $user_id,
				'posts_per_page'         => 500,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		if ( ! is_array( $ids ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'absint', $ids ) ) );
	}

	/**
	 * Keep generation records the current user is allowed to edit.
	 *
	 * @param \Fashinola\Generations\Generation[] $generations Generation records.
	 * @return \Fashinola\Generations\Generation[]
	 */
	public static function filter_generations_for_current_user( array $generations ) {
		$visible = array();

		foreach ( $generations as $generation ) {
			if ( ! $generation instanceof \Fashinola\Generations\Generation ) {
				continue;
			}

			if ( self::can_edit_product( $generation->get_product_id() ) ) {
				$visible[] = $generation;
			}
		}

		return $visible;
	}
}
