<?php
/**
 * Media import REST endpoints.
 *
 * @package Fashinola
 */

namespace Fashinola\Rest;

use Fashinola\Security\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * REST routes for importing remote images.
 */
class MediaController {

	const NAMESPACE = 'fashinola/v1';

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/media/import-url',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'import_url' ),
					'permission_callback' => array( $this, 'permissions_check' ),
					'args'                => array(
						'url' => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'esc_url_raw',
						),
						'context' => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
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
		return Capabilities::can_manage_generations() && current_user_can( 'upload_files' );
	}

	/**
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function import_url( \WP_REST_Request $request ) {
		$url     = (string) $request->get_param( 'url' );
		$context = (string) $request->get_param( 'context' );

		$attachment_id = ServiceContainer::image_importer()->import_from_url( $url, $context );

		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		return rest_ensure_response(
			array(
				'attachment_id' => $attachment_id,
				'preview_url'   => (string) wp_get_attachment_image_url( $attachment_id, 'medium' ),
			)
		);
	}
}
