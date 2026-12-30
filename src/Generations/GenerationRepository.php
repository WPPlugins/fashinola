<?php
/**
 * Persists generation records as a custom post type.
 *
 * @package Fashinola
 */

namespace Fashinola\Generations;

defined( 'ABSPATH' ) || exit;

/**
 * Stores and retrieves Virtual Try-On generation records.
 */
class GenerationRepository {

	/**
	 * Custom post type slug.
	 */
	const POST_TYPE = 'fashinola_generation';

	/**
	 * Option that records the indexed-column migration.
	 */
	const STORAGE_VERSION_OPTION = 'fashinola_generation_storage_version';

	/**
	 * Current indexed-column storage version.
	 */
	const STORAGE_VERSION = '1';

	/**
	 * Register post statuses, the post type, and the one-time column migration.
	 *
	 * @return void
	 */
	public function register() {
		$this->register_post_statuses();
		$this->register_post_type();
		$this->migrate_indexed_columns();
		\Fashinola\Rest\ServiceContainer::image_importer()->remove_duplicate_generation_results();
	}

	/**
	 * Register generation states as internal post statuses.
	 *
	 * Queries filter wp_posts.post_status, which is covered by the
	 * type_status_date index, instead of scanning post meta.
	 *
	 * @return void
	 */
	public function register_post_statuses() {
		foreach ( GenerationStatus::post_statuses() as $post_status ) {
			register_post_status(
				$post_status,
				array(
					'public'                    => false,
					'internal'                  => true,
					'exclude_from_search'       => true,
					'publicly_queryable'        => false,
					'show_in_admin_all_list'    => false,
					'show_in_admin_status_list' => false,
				)
			);
		}
	}

	/**
	 * Register the generation post type.
	 *
	 * @return void
	 */
	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Generations', 'fashinola' ),
					'singular_name' => __( 'Generation', 'fashinola' ),
				),
				'public'              => false,
				'randomable'          => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'capability_type'     => 'product',
				'map_meta_cap'        => true,
				'supports'            => array( 'title' ),
				'delete_with_user'    => false,
				'exclude_from_search' => true,
			)
		);
	}

	/**
	 * Create a generation record.
	 *
	 * @param array<string, mixed> $data Generation data.
	 * @return Generation|\WP_Error
	 */
	public function create( array $data ) {
		$product_id  = isset( $data['product_id'] ) ? absint( $data['product_id'] ) : 0;
		$post_status = GenerationStatus::to_post_status(
			isset( $data['status'] ) ? $data['status'] : GenerationStatus::IDLE
		);

		if ( '' === $post_status ) {
			$post_status = GenerationStatus::to_post_status( GenerationStatus::IDLE );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => $post_status,
				'post_parent' => $product_id,
				'post_title'  => sprintf(
					/* translators: %d: WooCommerce product ID */
					__( 'Virtual Try-On for product #%d', 'fashinola' ),
					$product_id
				),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$this->persist_meta( $post_id, $data );

		$generation = $this->find( $post_id );

		if ( null === $generation ) {
			return new \WP_Error(
				'fashinola_generation_create_failed',
				__( 'Could not create the generation record.', 'fashinola' ),
				array( 'status' => 500 )
			);
		}

		return $generation;
	}

	/**
	 * Update a generation record.
	 *
	 * @param int                  $id   Generation post ID.
	 * @param array<string, mixed> $data Fields to update.
	 * @return Generation|\WP_Error
	 */
	public function update( $id, array $data ) {
		$id = absint( $id );

		if ( $id <= 0 || self::POST_TYPE !== get_post_type( $id ) ) {
			return new \WP_Error(
				'fashinola_generation_not_found',
				__( 'Generation not found.', 'fashinola' ),
				array( 'status' => 404 )
			);
		}

		$this->persist_meta( $id, $data );

		$post_update = array(
			'ID' => $id,
		);

		if ( array_key_exists( 'product_id', $data ) ) {
			$post_update['post_parent'] = absint( $data['product_id'] );
		}

		if ( array_key_exists( 'status', $data ) ) {
			$post_status = GenerationStatus::to_post_status( $data['status'] );

			if ( '' !== $post_status ) {
				$post_update['post_status'] = $post_status;
			}
		}

		wp_update_post( $post_update );

		return $this->find( $id );
	}

	/**
	 * Find a generation by ID.
	 *
	 * @param int $id Generation post ID.
	 * @return Generation|null
	 */
	public function find( $id ) {
		$id = absint( $id );

		if ( $id <= 0 || self::POST_TYPE !== get_post_type( $id ) ) {
			return null;
		}

		$post = get_post( $id );

		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		return $this->map_post( $post );
	}

	/**
	 * List generations with optional filters.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return Generation[]
	 */
	public function list( array $args = array() ) {
		$page = $this->paginate( $args );

		return $page['items'];
	}

	/**
	 * List one page of generations and the totals needed for pagination.
	 *
	 * @param array<string, mixed> $args Query args. Supports per_page, page, and product_id.
	 * @return array{items: Generation[], total: int, page: int, per_page: int, total_pages: int}
	 */
	public function paginate( array $args = array() ) {
		$per_page = isset( $args['per_page'] ) ? absint( $args['per_page'] ) : 20;
		$page     = isset( $args['page'] ) ? max( 1, absint( $args['page'] ) ) : 1;

		$query_args = array(
			'post_type'              => self::POST_TYPE,
			'post_status'            => GenerationStatus::post_statuses(),
			'posts_per_page'         => $per_page,
			'paged'                  => $page,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'update_post_term_cache' => false,
		);

		if ( ! empty( $args['product_id'] ) ) {
			$query_args['post_parent'] = absint( $args['product_id'] );
		} elseif ( isset( $args['product_ids'] ) && is_array( $args['product_ids'] ) ) {
			$product_ids = array_values( array_filter( array_map( 'absint', $args['product_ids'] ) ) );

			if ( empty( $product_ids ) ) {
				return array(
					'items'       => array(),
					'total'       => 0,
					'page'        => $page,
					'per_page'    => $per_page,
					'total_pages' => 0,
				);
			}

			$query_args['post_parent__in'] = $product_ids;
		}

		$query = new \WP_Query( $query_args );
		$items = array();

		foreach ( $query->posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$items[] = $this->map_post( $post );
			}
		}

		return array(
			'items'       => $items,
			'total'       => (int) $query->found_posts,
			'page'        => $page,
			'per_page'    => $per_page,
			'total_pages' => (int) $query->max_num_pages,
		);
	}

	/**
	 * List generations that still need remote status sync.
	 *
	 * @return Generation[]
	 */
	public function list_in_progress() {
		$query = new \WP_Query(
			array(
				'post_type'              => self::POST_TYPE,
				'post_status'            => GenerationStatus::poll_post_statuses(),
				'posts_per_page'         => 100,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		$items = array();

		foreach ( $query->posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$items[] = $this->map_post( $post );
			}
		}

		return $items;
	}

	/**
	 * Delete all generation records during uninstall.
	 *
	 * @return void
	 */
	public static function delete_all() {
		$passes = 0;

		do {
			++$passes;

			$query = new \WP_Query(
				array(
					'post_type'              => self::POST_TYPE,
					'post_status'            => array_merge(
						GenerationStatus::post_statuses(),
						array( 'publish', 'draft', 'pending', 'private', 'trash' )
					),
					'posts_per_page'         => 100,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			if ( empty( $query->posts ) ) {
				break;
			}

			foreach ( $query->posts as $post_id ) {
				wp_delete_post( (int) $post_id, true );
			}
		} while ( $passes < 100 );
	}

	/**
	 * @param int                  $post_id Post ID.
	 * @param array<string, mixed> $data    Data to persist.
	 * @return void
	 */
	private function persist_meta( $post_id, array $data ) {
		$map = array(
			'product_id'            => '_fashinola_product_id',
			'model_attachment_id'   => '_fashinola_model_attachment_id',
			'garment_attachment_id' => '_fashinola_garment_attachment_id',
			'category'              => '_fashinola_category',
			'garment_photo_type'    => '_fashinola_garment_photo_type',
			'num_images'            => '_fashinola_num_images',
			'output_format'         => '_fashinola_output_format',
			'output_compression'    => '_fashinola_output_compression',
			'enable_safety_checker' => '_fashinola_enable_safety_checker',
			'background'            => '_fashinola_background',
			'external_id'           => '_fashinola_external_id',
			'status'                => '_fashinola_status',
			'result_attachment_id'  => '_fashinola_result_attachment_id',
			'error_message'         => '_fashinola_error_message',
			'idempotency_key'       => '_fashinola_idempotency_key',
		);

		foreach ( $map as $key => $meta_key ) {
			if ( ! array_key_exists( $key, $data ) ) {
				continue;
			}

			update_post_meta( $post_id, $meta_key, $data[ $key ] );
		}
	}

	/**
	 * @param \WP_Post $post Generation post.
	 * @return Generation
	 */
	private function map_post( \WP_Post $post ) {
		return new Generation(
			array(
				'id'                    => (int) $post->ID,
				'product_id'            => self::read_product_id( $post ),
				'model_attachment_id'   => (int) get_post_meta( $post->ID, '_fashinola_model_attachment_id', true ),
				'garment_attachment_id' => (int) get_post_meta( $post->ID, '_fashinola_garment_attachment_id', true ),
				'category'              => (string) get_post_meta( $post->ID, '_fashinola_category', true ),
				'garment_photo_type'    => (string) get_post_meta( $post->ID, '_fashinola_garment_photo_type', true ),
				'num_images'            => self::read_num_images_meta( $post->ID ),
				'output_format'         => (string) get_post_meta( $post->ID, '_fashinola_output_format', true ),
				'output_compression'    => self::read_output_compression_meta( $post->ID ),
				'enable_safety_checker' => self::read_enable_safety_checker_meta( $post->ID ),
				'background'            => (string) get_post_meta( $post->ID, '_fashinola_background', true ),
				'external_id'           => (string) get_post_meta( $post->ID, '_fashinola_external_id', true ),
				'status'                => self::read_status( $post ),
				'result_attachment_id'  => (int) get_post_meta( $post->ID, '_fashinola_result_attachment_id', true ),
				'error_message'         => (string) get_post_meta( $post->ID, '_fashinola_error_message', true ),
				'created_at'            => $post->post_date_gmt,
				'updated_at'            => $post->post_modified_gmt,
			)
		);
	}

	/**
	 * Copy legacy meta onto indexed post columns once.
	 *
	 * Existing rows were saved as publish with the product id and status in
	 * post meta. Later reads use post_parent and post_status.
	 *
	 * @return void
	 */
	public function migrate_indexed_columns() {
		if ( self::STORAGE_VERSION === get_option( self::STORAGE_VERSION_OPTION ) ) {
			return;
		}

		$passes = 0;

		while ( $passes < 20 ) {
			++$passes;

			$ids = get_posts(
				array(
					'post_type'              => self::POST_TYPE,
					'post_status'            => 'publish',
					'posts_per_page'         => 100,
					'fields'                 => 'ids',
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			if ( empty( $ids ) ) {
				update_option( self::STORAGE_VERSION_OPTION, self::STORAGE_VERSION );
				return;
			}

			foreach ( $ids as $post_id ) {
				$this->migrate_post_columns( (int) $post_id );
			}
		}
	}

	/**
	 * @param int $post_id Generation post ID.
	 * @return void
	 */
	private function migrate_post_columns( $post_id ) {
		global $wpdb;

		$product_id = (int) get_post_meta( $post_id, '_fashinola_product_id', true );
		$status     = GenerationStatus::to_post_status( get_post_meta( $post_id, '_fashinola_status', true ) );

		if ( '' === $status ) {
			$status = GenerationStatus::to_post_status( GenerationStatus::IDLE );
		}

		// wp_update_post() would rewrite post_modified and fire save hooks for every legacy row.
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->posts,
			array(
				'post_parent' => $product_id,
				'post_status' => $status,
			),
			array(
				'ID'          => $post_id,
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
			),
			array( '%d', '%s' ),
			array( '%d', '%s', '%s' )
		);

		clean_post_cache( $post_id );
	}

	/**
	 * @param \WP_Post $post Generation post.
	 * @return int
	 */
	private static function read_product_id( \WP_Post $post ) {
		if ( (int) $post->post_parent > 0 ) {
			return (int) $post->post_parent;
		}

		return (int) get_post_meta( $post->ID, '_fashinola_product_id', true );
	}

	/**
	 * @param \WP_Post $post Generation post.
	 * @return string
	 */
	private static function read_status( \WP_Post $post ) {
		$status = GenerationStatus::from_post_status( $post->post_status );

		if ( '' !== $status ) {
			return $status;
		}

		return (string) get_post_meta( $post->ID, '_fashinola_status', true );
	}

	/**
	 * @param int $post_id Generation post ID.
	 * @return int
	 */
	private static function read_num_images_meta( $post_id ) {
		$num_images = (int) get_post_meta( $post_id, '_fashinola_num_images', true );

		if ( $num_images > 0 ) {
			return $num_images;
		}

		$legacy = (int) get_post_meta( $post_id, '_fashinola_num_samples', true );

		return $legacy > 0 ? $legacy : 1;
	}

	/**
	 * @param int $post_id Generation post ID.
	 * @return int
	 */
	private static function read_output_compression_meta( $post_id ) {
		$value = get_post_meta( $post_id, '_fashinola_output_compression', true );

		if ( '' !== $value && false !== $value ) {
			return \Fashinola\Settings\Settings::normalize_output_compression( $value );
		}

		return 80;
	}

	/**
	 * @param int $post_id Generation post ID.
	 * @return bool
	 */
	private static function read_enable_safety_checker_meta( $post_id ) {
		$value = get_post_meta( $post_id, '_fashinola_enable_safety_checker', true );

		if ( '' !== $value && false !== $value ) {
			return (bool) $value;
		}

		$legacy = (string) get_post_meta( $post_id, '_fashinola_moderation_level', true );

		if ( '' !== $legacy ) {
			return 'none' !== $legacy;
		}

		return true;
	}
}
