<?php
/**
 * Generation REST endpoints.
 *
 * @package Fashinola
 */

namespace Fashinola\Rest;

use Fashinola\Generations\GenerationRepository;
use Fashinola\Generations\GenerationService;
use Fashinola\Security\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * REST routes for Virtual Try-On generations.
 */
class GenerationController {

	const NAMESPACE = 'fashinola/v1';

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/generations',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create' ),
					'permission_callback' => array( $this, 'create_permissions_check' ),
					'args'                => $this->get_create_args(),
				),
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list' ),
					'permission_callback' => array( $this, 'list_permissions_check' ),
					'args'                => $this->get_list_args(),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/generations/(?P<id>\d+)',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get' ),
					'permission_callback' => array( $this, 'generation_permissions_check' ),
					'args'                => array(
						'id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/generations/(?P<id>\d+)/gallery',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_to_gallery' ),
					'permission_callback' => array( $this, 'generation_permissions_check' ),
					'args'                => array(
						'id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);
	}

	/**
	 * @return bool
	 */
	public function permissions_check() {
		return Capabilities::can_manage_generations();
	}

	/**
	 * Creating a generation requires access to the target product.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool|\WP_Error
	 */
	public function create_permissions_check( \WP_REST_Request $request ) {
		if ( ! Capabilities::can_manage_generations() ) {
			return false;
		}

		return Capabilities::require_product_access( (int) $request->get_param( 'product_id' ) );
	}

	/**
	 * Listing is limited to products the current user can edit.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool|\WP_Error
	 */
	public function list_permissions_check( \WP_REST_Request $request ) {
		if ( ! Capabilities::can_manage_generations() ) {
			return false;
		}

		$product_id = $request->get_param( 'product_id' );

		if ( null === $product_id || '' === $product_id ) {
			return true;
		}

		return Capabilities::require_product_access( (int) $product_id );
	}

	/**
	 * Single-record routes require access to the generation's product.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool|\WP_Error
	 */
	public function generation_permissions_check( \WP_REST_Request $request ) {
		if ( ! Capabilities::can_manage_generations() ) {
			return false;
		}

		$generation = ( new GenerationRepository() )->find( (int) $request['id'] );

		if ( ! $generation ) {
			return true;
		}

		return Capabilities::require_product_access( $generation->get_product_id() );
	}

	/**
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create( \WP_REST_Request $request ) {
		$result = $this->get_service()->create( $request->get_params() );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result->to_array() );
	}

	/**
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get( \WP_REST_Request $request ) {
		$result = $this->get_service()->refresh( (int) $request['id'] );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result->to_array() );
	}

	/**
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function list( \WP_REST_Request $request ) {
		$repository = new GenerationRepository();
		$product_id = $request->get_param( 'product_id' );
		$args       = array(
			'per_page' => $request->get_param( 'per_page' ),
			'page'     => $request->get_param( 'page' ),
		);

		if ( null !== $product_id && '' !== $product_id ) {
			$access = Capabilities::require_product_access( (int) $product_id );

			if ( is_wp_error( $access ) ) {
				return $access;
			}

			$args['product_id'] = (int) $product_id;
		} else {
			$product_ids = Capabilities::listable_product_ids();

			if ( is_array( $product_ids ) ) {
				$args['product_ids'] = $product_ids;
			}
		}

		$generations = Capabilities::filter_generations_for_current_user( $repository->list( $args ) );
		$items       = array_map(
			static function ( $generation ) {
				return $generation->to_array();
			},
			$generations
		);

		return rest_ensure_response( $items );
	}

	/**
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function add_to_gallery( \WP_REST_Request $request ) {
		$result = $this->get_service()->add_to_gallery( (int) $request['id'] );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function get_create_args() {
		return array(
			'product_id'            => array(
				'type'              => 'integer',
				'required'          => true,
				'sanitize_callback' => 'absint',
			),
			'model_attachment_id'   => array(
				'type'              => 'integer',
				'required'          => true,
				'sanitize_callback' => 'absint',
			),
			'garment_attachment_id' => array(
				'type'              => 'integer',
				'required'          => true,
				'sanitize_callback' => 'absint',
			),
			'category'              => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_key',
			),
			'garment_photo_type'    => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'num_images'            => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'num_samples'           => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'enable_safety_checker' => array(
				'type' => 'boolean',
			),
			'output_format'         => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_key',
			),
			'output_compression'    => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'background'            => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_key',
			),
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function get_list_args() {
		return array(
			'product_id' => array(
				'type'              => 'integer',
				'required'          => false,
				'sanitize_callback' => 'absint',
			),
			'per_page'   => array(
				'type'              => 'integer',
				'required'          => false,
				'sanitize_callback' => 'absint',
			),
			'page'       => array(
				'type'              => 'integer',
				'required'          => false,
				'sanitize_callback' => 'absint',
			),
		);
	}

	/**
	 * @return GenerationService
	 */
	private function get_service() {
		return ServiceContainer::generation_service();
	}
}
