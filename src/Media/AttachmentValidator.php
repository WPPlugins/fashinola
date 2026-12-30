<?php
/**
 * Validates WordPress image attachments.
 *
 * @package Fashinola
 */

namespace Fashinola\Media;

defined( 'ABSPATH' ) || exit;

/**
 * Ensures attachment IDs refer to accessible images.
 */
class AttachmentValidator {

	/**
	 * Validate an attachment ID for use in generation flows.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return true|\WP_Error
	 */
	public function validate_image_attachment( $attachment_id ) {
		$attachment_id = absint( $attachment_id );

		if ( $attachment_id <= 0 ) {
			return new \WP_Error(
				'fashinola_invalid_attachment',
				__( 'A valid image attachment is required.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$post = get_post( $attachment_id );

		if ( ! $post instanceof \WP_Post || 'attachment' !== $post->post_type ) {
			return new \WP_Error(
				'fashinola_attachment_not_found',
				__( 'The selected image could not be found.', 'fashinola' ),
				array( 'status' => 404 )
			);
		}

		if ( ! current_user_can( 'read_post', $attachment_id ) ) {
			return new \WP_Error(
				'fashinola_attachment_forbidden',
				__( 'You do not have permission to use the selected image.', 'fashinola' ),
				array( 'status' => 403 )
			);
		}

		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			return new \WP_Error(
				'fashinola_attachment_not_image',
				__( 'The selected file is not a supported image.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		return true;
	}
}
