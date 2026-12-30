<?php
/**
 * Orchestrates Virtual Try-On generation lifecycle.
 *
 * @package Fashinola
 */

namespace Fashinola\Generations;

use Fashinola\Api\ApiException;
use Fashinola\Api\Client;
use Fashinola\Media\AttachmentValidator;
use Fashinola\Media\ImageImporter;
use Fashinola\Security\Capabilities;
use Fashinola\WooCommerce\ProductGalleryService;

defined( 'ABSPATH' ) || exit;

/**
 * Creates, polls, imports, and manages generation records.
 */
class GenerationService {

	/** @var GenerationRepository */
	private $repository;

	/** @var Client */
	private $api_client;

	/** @var AttachmentValidator */
	private $attachment_validator;

	/** @var ImageImporter */
	private $image_importer;

	/** @var ProductGalleryService */
	private $gallery_service;

	/**
	 * @param GenerationRepository  $repository           Generation storage.
	 * @param Client                $api_client           External API client.
	 * @param AttachmentValidator   $attachment_validator Attachment validator.
	 * @param ImageImporter         $image_importer       Image importer.
	 * @param ProductGalleryService $gallery_service      Gallery integration.
	 */
	public function __construct(
		GenerationRepository $repository,
		Client $api_client,
		AttachmentValidator $attachment_validator,
		ImageImporter $image_importer,
		ProductGalleryService $gallery_service
	) {
		$this->repository           = $repository;
		$this->api_client           = $api_client;
		$this->attachment_validator = $attachment_validator;
		$this->image_importer       = $image_importer;
		$this->gallery_service      = $gallery_service;
	}

	/**
	 * Start a new Virtual Try-On generation.
	 *
	 * @param array<string, mixed> $input Request input.
	 * @return Generation|\WP_Error
	 */
	public function create( array $input ) {
		$product_id            = isset( $input['product_id'] ) ? absint( $input['product_id'] ) : 0;
		$model_attachment_id   = isset( $input['model_attachment_id'] ) ? absint( $input['model_attachment_id'] ) : 0;
		$garment_attachment_id = isset( $input['garment_attachment_id'] ) ? absint( $input['garment_attachment_id'] ) : 0;

		$access = Capabilities::require_product_access( $product_id );

		if ( is_wp_error( $access ) ) {
			return $access;
		}

		foreach ( array( $model_attachment_id, $garment_attachment_id ) as $attachment_id ) {
			$valid = $this->attachment_validator->validate_image_attachment( $attachment_id );

			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
		}

		$settings = GenerationRequestBuilder::build_settings( $input );

		if ( is_wp_error( $settings ) ) {
			return $settings;
		}

		if ( ! $this->api_client->is_configured() ) {
			return new \WP_Error(
				'fashinola_api_not_configured',
				__( 'This store is not registered with Fashinola yet. Open WooCommerce → Settings → Fashinola and connect your account.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		try {
			$this->api_client->get_base_url();
		} catch ( ApiException $exception ) {
			return $exception->to_wp_error();
		}

		$payload = GenerationRequestBuilder::build_api_payload(
			$model_attachment_id,
			$garment_attachment_id,
			$settings
		);

		if ( is_wp_error( $payload ) ) {
			return $payload;
		}

		/**
		 * Filter the outbound Virtual Try-On API payload.
		 *
		 * @param array<string, mixed> $payload       External API payload including model_image and garment_image.
		 * @param int                  $generation_id Local generation record ID (0 before the record is created).
		 * @param array<string, mixed> $input         Original REST request input.
		 */
		$payload = apply_filters(
			'fashinola_api_generation_payload',
			$payload,
			0,
			$input
		);

		$payload = GenerationRequestBuilder::finalize_external_payload( $payload );

		$idempotency_key = wp_generate_uuid4();

		$generation = $this->repository->create(
			array_merge(
				$settings,
				array(
					'product_id'            => $product_id,
					'model_attachment_id'   => $model_attachment_id,
					'garment_attachment_id' => $garment_attachment_id,
					'status'                => GenerationStatus::SUBMITTING,
					'idempotency_key'       => $idempotency_key,
				)
			)
		);

		if ( is_wp_error( $generation ) ) {
			return $generation;
		}

		try {
			$response = $this->api_client->create_generation( $payload, $idempotency_key );
		} catch ( ApiException $exception ) {
			$this->repository->update(
				$generation->get_id(),
				array(
					'status'        => GenerationStatus::FAILED,
					'error_message' => $exception->getMessage(),
				)
			);

			return $exception->to_wp_error();
		}

		$updated = $this->repository->update(
			$generation->get_id(),
			array(
				'external_id' => $response['id'],
				'status'      => $this->normalize_status( $response['status'], GenerationStatus::PROCESSING ),
			)
		);

		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		if ( GenerationStatus::COMPLETED === $updated->get_status() && ! empty( $response['result_url'] ) ) {
			return $this->import_result( $updated, $response['result_url'] );
		}

		$final = $this->maybe_import_result( $updated );

		if ( ! is_wp_error( $final ) && GenerationStatus::should_poll( $final->get_status() ) ) {
			( new GenerationBackgroundSync() )->schedule( $final->get_id() );
		}

		return $final;
	}

	/**
	 * Refresh generation status from the external API and import when ready.
	 *
	 * @param int $generation_id Generation record ID.
	 * @return Generation|\WP_Error
	 */
	public function refresh( $generation_id ) {
		$generation = $this->repository->find( $generation_id );

		if ( ! $generation ) {
			return new \WP_Error(
				'fashinola_generation_not_found',
				__( 'Generation not found.', 'fashinola' ),
				array( 'status' => 404 )
			);
		}

		$access = Capabilities::require_product_access( $generation->get_product_id() );

		if ( is_wp_error( $access ) ) {
			return $access;
		}

		return $this->refresh_without_auth( $generation_id );
	}

	/**
	 * Refresh a generation without a logged-in user (Action Scheduler / WP-Cron).
	 *
	 * @param int $generation_id Generation record ID.
	 * @return Generation|\WP_Error
	 */
	public function refresh_without_auth( $generation_id ) {
		$generation = $this->repository->find( $generation_id );

		if ( ! $generation ) {
			return new \WP_Error(
				'fashinola_generation_not_found',
				__( 'Generation not found.', 'fashinola' ),
				array( 'status' => 404 )
			);
		}

		if ( GenerationStatus::IMPORTED === $generation->get_status() ) {
			return $generation;
		}

		if ( GenerationStatus::FAILED === $generation->get_status() ) {
			return $generation;
		}

		if ( '' === $generation->get_external_id() ) {
			if ( in_array( $generation->get_status(), array( GenerationStatus::SUBMITTING, GenerationStatus::PROCESSING ), true ) ) {
				$updated = $this->repository->update(
					$generation->get_id(),
					array(
						'status'        => GenerationStatus::FAILED,
						'error_message' => __( 'The generation reference from Fashinola is missing. Try generating again.', 'fashinola' ),
					)
				);

				return is_wp_error( $updated ) ? $updated : $updated;
			}

			return $generation;
		}

		try {
			$response = $this->api_client->get_generation( $generation->get_external_id() );
		} catch ( ApiException $exception ) {
			return $exception->to_wp_error();
		}

		$update_data = array(
			'status' => $this->normalize_status( $response['status'], $generation->get_status() ),
		);

		if ( ! empty( $response['error'] ) ) {
			$update_data['error_message'] = $response['error'];
		}

		if ( GenerationStatus::FAILED === $update_data['status'] && empty( $update_data['error_message'] ) ) {
			$update_data['error_message'] = __( 'Virtual Try-On generation failed.', 'fashinola' );
		}

		$updated = $this->repository->update( $generation->get_id(), $update_data );

		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		if ( GenerationStatus::COMPLETED === $updated->get_status() && ! empty( $response['result_url'] ) ) {
			return $this->import_result( $updated, $response['result_url'] );
		}

		return $updated;
	}

	/**
	 * Add a generation result to the product gallery.
	 *
	 * @param int $generation_id Generation record ID.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function add_to_gallery( $generation_id ) {
		$generation = $this->repository->find( $generation_id );

		if ( ! $generation ) {
			return new \WP_Error(
				'fashinola_generation_not_found',
				__( 'Generation not found.', 'fashinola' ),
				array( 'status' => 404 )
			);
		}

		$access = Capabilities::require_product_access( $generation->get_product_id() );

		if ( is_wp_error( $access ) ) {
			return $access;
		}

		if ( $generation->get_result_attachment_id() <= 0 ) {
			return new \WP_Error(
				'fashinola_result_missing',
				__( 'Import the generated result before adding it to the gallery.', 'fashinola' ),
				array( 'status' => 400 )
			);
		}

		$valid = $this->attachment_validator->validate_image_attachment( $generation->get_result_attachment_id() );

		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		return $this->gallery_service->add_to_gallery(
			$generation->get_product_id(),
			$generation->get_result_attachment_id()
		);
	}

	/**
	 * @param Generation $generation Generation record.
	 * @return Generation|\WP_Error
	 */
	private function maybe_import_result( Generation $generation ) {
		if ( GenerationStatus::COMPLETED !== $generation->get_status() ) {
			if ( GenerationStatus::should_poll( $generation->get_status() ) ) {
				return $this->refresh( $generation->get_id() );
			}

			return $generation;
		}

		return $generation;
	}

	/**
	 * @param Generation $generation  Generation record.
	 * @param string     $result_url  Result image URL.
	 * @return Generation|\WP_Error
	 */
	private function import_result( Generation $generation, $result_url ) {
		$generation_id = $generation->get_id();
		$attempts      = 0;

		while ( $attempts < 3 ) {
			++$attempts;

			$current = $this->repository->find( $generation_id );

			if ( ! $current ) {
				return $generation;
			}

			$existing = $this->reuse_existing_result( $current, $result_url );

			if ( null !== $existing ) {
				return $existing;
			}

			if ( ! GenerationImportLock::acquire( $generation_id ) ) {
				$waited = $this->wait_for_import( $generation_id );

				if ( $waited instanceof Generation && $waited->get_result_attachment_id() > 0 ) {
					$reused = $this->reuse_existing_result( $waited, $result_url );

					return null !== $reused ? $reused : $waited;
				}

				if ( $waited instanceof Generation && GenerationStatus::FAILED === $waited->get_status() ) {
					return $waited;
				}

				continue;
			}

			try {
				$current = $this->repository->find( $generation_id );

				if ( $current ) {
					$existing = $this->reuse_existing_result( $current, $result_url );

					if ( null !== $existing ) {
						return $existing;
					}

					$generation = $current;
				}

				$attachment_id = $this->image_importer->import_generation_result(
					$result_url,
					$generation->get_product_id(),
					$generation_id
				);

				if ( is_wp_error( $attachment_id ) ) {
					$stored = $this->repository->find( $generation_id );

					if ( $stored && $stored->get_result_attachment_id() > 0 ) {
						$reused = $this->reuse_existing_result( $stored, $result_url );

						return null !== $reused ? $reused : $stored;
					}

					$this->repository->update(
						$generation_id,
						array(
							'status'        => GenerationStatus::FAILED,
							'error_message' => $attachment_id->get_error_message(),
						)
					);

					return $attachment_id;
				}

				$stored = $this->repository->find( $generation_id );

				if ( $stored && $stored->get_result_attachment_id() > 0 && $stored->get_result_attachment_id() !== (int) $attachment_id ) {
					$this->image_importer->delete_extra_generation_attachments(
						$generation_id,
						$stored->get_result_attachment_id()
					);

					$reused = $this->reuse_existing_result( $stored, $result_url );

					return null !== $reused ? $reused : $stored;
				}

				$updated = $this->repository->update(
					$generation_id,
					array(
						'result_attachment_id' => $attachment_id,
						'status'               => GenerationStatus::IMPORTED,
					)
				);

				$this->image_importer->delete_extra_generation_attachments( $generation_id, (int) $attachment_id );

				if ( ! is_wp_error( $updated ) ) {
					$this->release_temporary_provider_image( $generation, $result_url );
				}

				return $updated;
			} finally {
				GenerationImportLock::release( $generation_id );
			}
		}

		$latest = $this->repository->find( $generation_id );

		return $latest ? $latest : $generation;
	}

	/**
	 * Reuse a result that is already in the Media Library.
	 *
	 * @param Generation $generation Generation record.
	 * @param string     $result_url Result image URL.
	 * @return Generation|\WP_Error|null Null when the result still needs importing.
	 */
	private function reuse_existing_result( Generation $generation, $result_url ) {
		$keep_id = $generation->get_result_attachment_id();
		$ids     = $this->image_importer->find_generation_attachment_ids( $generation->get_id() );

		if ( $keep_id > 0 ) {
			$post = get_post( $keep_id );

			if ( $post instanceof \WP_Post && 'attachment' === $post->post_type ) {
				$this->image_importer->delete_extra_generation_attachments( $generation->get_id(), $keep_id );

				if ( GenerationStatus::IMPORTED === $generation->get_status() ) {
					return $generation;
				}

				$this->release_temporary_provider_image( $generation, $result_url );

				$updated = $this->repository->update(
					$generation->get_id(),
					array( 'status' => GenerationStatus::IMPORTED )
				);

				return is_wp_error( $updated ) ? $updated : $updated;
			}
		}

		if ( empty( $ids ) ) {
			return null;
		}

		$keep_id = ImageImporter::choose_kept_attachment( $ids, $keep_id );

		if ( $keep_id <= 0 ) {
			return null;
		}

		$this->image_importer->delete_extra_generation_attachments( $generation->get_id(), $keep_id );

		$updated = $this->repository->update(
			$generation->get_id(),
			array(
				'result_attachment_id' => $keep_id,
				'status'               => GenerationStatus::IMPORTED,
			)
		);

		if ( ! is_wp_error( $updated ) ) {
			$this->release_temporary_provider_image( $generation, $result_url );
		}

		return $updated;
	}

	/**
	 * Wait until the request that owns the import finishes.
	 *
	 * @param int $generation_id Local generation post ID.
	 * @return Generation|null
	 */
	private function wait_for_import( $generation_id ) {
		$deadline = time() + GenerationImportLock::TTL;

		while ( time() < $deadline ) {
			$current = $this->repository->find( $generation_id );

			if ( ! $current ) {
				return null;
			}

			if ( $current->get_result_attachment_id() > 0 ) {
				return $current;
			}

			if ( GenerationStatus::FAILED === $current->get_status() ) {
				return $current;
			}

			if ( ! GenerationImportLock::is_held( $generation_id ) ) {
				return $current;
			}

			sleep( 1 );
		}

		return $this->repository->find( $generation_id );
	}

	/**
	 * Ask Fashinola to delete its temporary result file after WordPress has the image.
	 * Results that are not temporary API files are left as they are.
	 *
	 * @param Generation $generation Generation record.
	 * @param string     $result_url Result image URL.
	 * @return void
	 */
	private function release_temporary_provider_image( Generation $generation, $result_url ) {
		if ( ! Client::is_trusted_temporary_result_url( $result_url ) || '' === $generation->get_external_id() ) {
			return;
		}

		try {
			$this->api_client->release_generation_result( $generation->get_external_id() );
		} catch ( ApiException $exception ) {
			// The Media Library already has the file. The API removes leftovers on its own.
		}
	}

	/**
	 * @param string $status         External or stored status.
	 * @param string $fallback       Fallback status.
	 * @return string
	 */
	private function normalize_status( $status, $fallback ) {
		$status = sanitize_key( (string) $status );

		return GenerationStatus::is_valid( $status ) ? $status : $fallback;
	}
}
