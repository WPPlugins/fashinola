<?php
/**
 * Imports remote images into the WordPress Media Library.
 *
 * @package Fashinola
 */

namespace Fashinola\Media;

defined( 'ABSPATH' ) || exit;

/**
 * Securely sideloads images from URLs or generation results.
 */
class ImageImporter {

	/**
	 * Option that records the one-time duplicate result cleanup.
	 */
	const DEDUPE_VERSION_OPTION = 'fashinola_generation_result_dedupe_version';

	/**
	 * Current duplicate-result cleanup version.
	 */
	const DEDUPE_VERSION = '1';

	/** @var RemoteUrlValidator */
	private $url_validator;

	/** @var AttachmentValidator */
	private $attachment_validator;

	/**
	 * @param RemoteUrlValidator  $url_validator        URL validator.
	 * @param AttachmentValidator $attachment_validator Attachment validator.
	 */
	public function __construct( RemoteUrlValidator $url_validator, AttachmentValidator $attachment_validator ) {
		$this->url_validator        = $url_validator;
		$this->attachment_validator = $attachment_validator;
	}

	/**
	 * Import an image from a remote URL into the Media Library.
	 *
	 * @param string $url               Remote image URL.
	 * @param string $context           Optional context for the attachment title.
	 * @param bool   $generation_result Whether the URL is a generation result image.
	 * @return int|\WP_Error Attachment ID.
	 */
	public function import_from_url( $url, $context = '', $generation_result = false ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new \WP_Error(
				'fashinola_upload_forbidden',
				__( 'You do not have permission to import images.', 'fashinola' ),
				array( 'status' => 403 )
			);
		}

		$validated_url = $this->url_validator->validate( $url );

		if ( is_wp_error( $validated_url ) ) {
			return $validated_url;
		}

		if ( $generation_result && ! $this->is_allowed_generation_result_url( $validated_url ) ) {
			return new \WP_Error(
				'fashinola_untrusted_result_url',
				__( 'The generated image address is not a trusted Fashinola result URL.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$head = RemoteImageHttpClient::head( $validated_url );

		// HEAD is advisory: some hosts block or mishandle HEAD while GET still works.
		if ( ! is_wp_error( $head ) ) {
			$head_code = (int) wp_remote_retrieve_response_code( $head );

			if ( $head_code >= 200 && $head_code < 300 ) {
				$header_check = $this->url_validator->validate_response_headers(
					array(
						'content-type'   => wp_remote_retrieve_header( $head, 'content-type' ),
						'content-length' => wp_remote_retrieve_header( $head, 'content-length' ),
					)
				);

				if ( is_wp_error( $header_check ) ) {
					return $header_check;
				}
			}
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = $generation_result
			? $this->download_generation_result( $validated_url )
			: RemoteImageHttpClient::download_to_temp( $validated_url, 30 );

		if ( is_wp_error( $tmp ) ) {
			return RemoteImportErrors::from_download_url_error( $tmp );
		}

		if ( filesize( $tmp ) > RemoteUrlValidator::MAX_BYTES ) {
			wp_delete_file( $tmp );

			return new \WP_Error(
				'fashinola_remote_too_large',
				__( 'The remote image is too large to import.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$file = array(
			'name'     => basename( wp_parse_url( $validated_url, PHP_URL_PATH ) ),
			'tmp_name' => $tmp,
		);

		if ( empty( $file['name'] ) || false === strpos( $file['name'], '.' ) ) {
			$file['name'] = 'fashinola-import.png';
		}

		$attachment_id = media_handle_sideload(
			$file,
			0,
			'' !== $context ? $context : __( 'Imported image', 'fashinola' )
		);

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $tmp );

			return new \WP_Error(
				'fashinola_import_failed',
				__( 'Could not import the image into the Media Library.', 'fashinola' ),
				array( 'status' => 500 )
			);
		}

		return (int) $attachment_id;
	}

	/**
	 * Import a generation result image into the Media Library.
	 *
	 * @param string $result_url  Authorized result URL from the API.
	 * @param int    $product_id  Related product ID.
	 * @param int    $generation_id Generation record ID.
	 * @return int|\WP_Error Attachment ID.
	 */
	public function import_generation_result( $result_url, $product_id, $generation_id ) {
		$title = sprintf(
			/* translators: 1: product ID, 2: generation ID */
			__( 'Virtual Try-On result for product #%1$d (generation #%2$d)', 'fashinola' ),
			absint( $product_id ),
			absint( $generation_id )
		);

		// Keep the API result at its original pixel size. WordPress otherwise
		// replaces files above the big-image threshold with a scaled copy.
		add_filter( 'big_image_size_threshold', '__return_false' );

		try {
			$attachment_id = $this->import_from_url( $result_url, $title, true );
		} finally {
			remove_filter( 'big_image_size_threshold', '__return_false' );
		}

		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		update_post_meta( $attachment_id, '_fashinola_generation_id', absint( $generation_id ) );
		update_post_meta( $attachment_id, '_fashinola_product_id', absint( $product_id ) );

		return $attachment_id;
	}

	/**
	 * Download a generation result image.
	 *
	 * WordPress download_url() keeps a file only when the host returns HTTP 200.
	 * The OpenAI result URL can return the finished image with HTTP 404. Accept
	 * that body only for a temporary result URL on the configured API host, and
	 * only when the bytes are a PNG, JPEG, or WebP image.
	 *
	 * @param string $url Validated result URL.
	 * @return string|\WP_Error Temp file path.
	 */
	private function download_generation_result( $url ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';

		$filename = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$tmp      = wp_tempnam( '' !== $filename ? $filename : 'fashinola-result.png' );

		if ( ! $tmp ) {
			return new \WP_Error(
				'fashinola_remote_download_failed',
				__( 'Could not download the image from that URL. If the image opens in your browser, the host may block server-side imports—upload it to the Media Library instead.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$response = RemoteImageHttpClient::with_image_request_profile(
			$url,
			function () use ( $url, $tmp ) {
				return wp_safe_remote_get(
					$url,
					array(
						'timeout'  => 30,
						'stream'   => true,
						'filename' => $tmp,
					)
				);
			}
		);

		if ( is_wp_error( $response ) ) {
			wp_delete_file( $tmp );

			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 === $code ) {
			return $tmp;
		}

		if (
			404 === $code
			&& $this->is_configured_api_temporary_result_url( $url )
			&& $this->downloaded_file_is_image( $tmp, wp_remote_retrieve_header( $response, 'content-type' ) )
		) {
			return $tmp;
		}

		wp_delete_file( $tmp );

		return new \WP_Error(
			'http_404',
			(string) wp_remote_retrieve_response_message( $response ),
			array( 'code' => $code )
		);
	}

	/**
	 * Whether the URL is a temporary result image on the configured API host.
	 *
	 * @param string $url Result URL.
	 * @return bool
	 */
	private function is_configured_api_temporary_result_url( $url ) {
		return \Fashinola\Api\Client::is_trusted_temporary_result_url( $url );
	}

	/**
	 * Temporary API files must match the configured API host.
	 * Provider files use the separate https provider path.
	 *
	 * @param string $url Result URL.
	 * @return bool
	 */
	private function is_allowed_generation_result_url( $url ) {
		if ( \Fashinola\Api\Client::is_temporary_result_url( $url ) ) {
			return \Fashinola\Api\Client::is_trusted_temporary_result_url( $url );
		}

		return \Fashinola\Api\Client::is_trusted_provider_result_url( $url );
	}

	/**
	 * Whether a downloaded file is a PNG, JPEG, or WebP image.
	 *
	 * @param string       $path         Temp file path.
	 * @param string|array $content_type Response Content-Type.
	 * @return bool
	 */
	private function downloaded_file_is_image( $path, $content_type ) {
		if ( ! is_string( $path ) || ! is_readable( $path ) ) {
			return false;
		}

		$size = filesize( $path );

		if ( false === $size || $size < 12 ) {
			return false;
		}

		if ( is_array( $content_type ) ) {
			$content_type = isset( $content_type[0] ) ? $content_type[0] : '';
		}

		$content_type = strtolower( trim( explode( ';', (string) $content_type )[0] ) );

		if ( '' !== $content_type && 0 !== strpos( $content_type, 'image/' ) ) {
			return false;
		}

		$handle = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen

		if ( false === $handle ) {
			return false;
		}

		$header = fread( $handle, 12 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		if ( ! is_string( $header ) || strlen( $header ) < 12 ) {
			return false;
		}

		if ( 0 === strncmp( $header, "\x89PNG\r\n\x1a\n", 8 ) ) {
			return true;
		}

		if ( 0 === strncmp( $header, "\xff\xd8\xff", 3 ) ) {
			return true;
		}

		return 'RIFF' === substr( $header, 0, 4 ) && 'WEBP' === substr( $header, 8, 4 );
	}

	/**
	 * Attachment IDs already imported for a generation.
	 *
	 * @param int $generation_id Local generation post ID.
	 * @return int[]
	 */
	public function find_generation_attachment_ids( $generation_id ) {
		global $wpdb;

		$generation_id = absint( $generation_id );

		if ( $generation_id <= 0 ) {
			return array();
		}

		$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT pm.post_id
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				AND pm.meta_value = %s
				AND p.post_type = 'attachment'
				ORDER BY pm.post_id ASC",
				'_fashinola_generation_id',
				(string) $generation_id
			)
		);

		if ( ! is_array( $ids ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'absint', $ids ) ) );
	}

	/**
	 * Choose the attachment to keep when a generation has more than one result.
	 *
	 * @param int[] $attachment_ids Candidate attachment IDs.
	 * @param int   $preferred_id   Attachment already stored on the generation.
	 * @return int
	 */
	public static function choose_kept_attachment( array $attachment_ids, $preferred_id ) {
		$ids = array();

		foreach ( $attachment_ids as $attachment_id ) {
			$attachment_id = absint( $attachment_id );

			if ( $attachment_id > 0 ) {
				$ids[ $attachment_id ] = $attachment_id;
			}
		}

		$ids = array_values( $ids );
		sort( $ids, SORT_NUMERIC );

		$preferred_id = absint( $preferred_id );

		if ( $preferred_id > 0 && in_array( $preferred_id, $ids, true ) ) {
			return $preferred_id;
		}

		return isset( $ids[0] ) ? (int) $ids[0] : 0;
	}

	/**
	 * Delete extra Media Library copies of one generation result.
	 *
	 * @param int $generation_id Local generation post ID.
	 * @param int $keep_id       Attachment ID to keep.
	 * @return int Number of attachments removed.
	 */
	public function delete_extra_generation_attachments( $generation_id, $keep_id ) {
		$keep_id = absint( $keep_id );
		$removed = 0;

		if ( $keep_id <= 0 ) {
			return 0;
		}

		foreach ( $this->find_generation_attachment_ids( $generation_id ) as $attachment_id ) {
			if ( $attachment_id === $keep_id ) {
				continue;
			}

			if ( $this->attachment_is_featured_image( $attachment_id ) ) {
				continue;
			}

			if ( wp_delete_attachment( $attachment_id, true ) ) {
				++$removed;
			}
		}

		return $removed;
	}

	/**
	 * Remove previously saved duplicate try-on results from the Media Library.
	 *
	 * @return void
	 */
	public function remove_duplicate_generation_results() {
		if ( self::DEDUPE_VERSION === get_option( self::DEDUPE_VERSION_OPTION ) ) {
			return;
		}

		global $wpdb;

		$passes = 0;

		while ( $passes < 20 ) {
			++$passes;

			$groups = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT pm.meta_value AS generation_id
					FROM {$wpdb->postmeta} pm
					INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					WHERE pm.meta_key = %s
					AND p.post_type = 'attachment'
					GROUP BY pm.meta_value
					HAVING COUNT(*) > 1
					LIMIT %d",
					'_fashinola_generation_id',
					50
				)
			);

			if ( empty( $groups ) ) {
				break;
			}

			$removed_any = false;

			foreach ( $groups as $group ) {
				$generation_id = isset( $group->generation_id ) ? absint( $group->generation_id ) : 0;

				if ( $generation_id <= 0 ) {
					continue;
				}

				$ids     = $this->find_generation_attachment_ids( $generation_id );
				$stored  = (int) get_post_meta( $generation_id, '_fashinola_result_attachment_id', true );
				$keep_id = self::choose_kept_attachment( $ids, $stored );

				if ( $keep_id <= 0 ) {
					continue;
				}

				if ( $this->delete_extra_generation_attachments( $generation_id, $keep_id ) > 0 ) {
					$removed_any = true;
				}

				if ( $stored !== $keep_id && get_post_type( $generation_id ) === 'fashinola_generation' ) {
					update_post_meta( $generation_id, '_fashinola_result_attachment_id', $keep_id );
				}
			}

			if ( ! $removed_any ) {
				break;
			}
		}

		update_option( self::DEDUPE_VERSION_OPTION, self::DEDUPE_VERSION, false );
	}

	/**
	 * Whether an attachment is the featured image of a post or product.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	private function attachment_is_featured_image( $attachment_id ) {
		global $wpdb;

		$attachment_id = absint( $attachment_id );

		if ( $attachment_id <= 0 ) {
			return false;
		}

		$owner = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s LIMIT 1",
				'_thumbnail_id',
				(string) $attachment_id
			)
		);

		return ! empty( $owner );
	}
}
