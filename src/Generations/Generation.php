<?php
/**
 * Generation record value object.
 *
 * @package Fashinola
 */

namespace Fashinola\Generations;

defined( 'ABSPATH' ) || exit;

/**
 * Represents a Virtual Try-On generation stored in WordPress.
 */
class Generation {

	/** @var int */
	private $id;

	/** @var int */
	private $product_id;

	/** @var int */
	private $model_attachment_id;

	/** @var int */
	private $garment_attachment_id;

	/** @var string */
	private $category;

	/** @var string */
	private $garment_photo_type;

	/** @var int */
	private $num_images;

	/** @var string */
	private $output_format;

	/** @var int */
	private $output_compression;

	/** @var bool */
	private $enable_safety_checker;

	/** @var string */
	private $background;

	/** @var string */
	private $external_id;

	/** @var string */
	private $status;

	/** @var int */
	private $result_attachment_id;

	/** @var string */
	private $error_message;

	/** @var string */
	private $created_at;

	/** @var string */
	private $updated_at;

	/**
	 * @param array<string, mixed> $data Generation data.
	 */
	public function __construct( array $data ) {
		$this->id                    = isset( $data['id'] ) ? absint( $data['id'] ) : 0;
		$this->product_id            = isset( $data['product_id'] ) ? absint( $data['product_id'] ) : 0;
		$this->model_attachment_id   = isset( $data['model_attachment_id'] ) ? absint( $data['model_attachment_id'] ) : 0;
		$this->garment_attachment_id = isset( $data['garment_attachment_id'] ) ? absint( $data['garment_attachment_id'] ) : 0;
		$this->category              = isset( $data['category'] ) ? (string) $data['category'] : 'auto';
		$this->garment_photo_type    = isset( $data['garment_photo_type'] ) ? (string) $data['garment_photo_type'] : 'auto';
		$this->num_images            = isset( $data['num_images'] ) ? absint( $data['num_images'] ) : 1;
		$this->output_format         = isset( $data['output_format'] ) ? (string) $data['output_format'] : 'png';
		$this->output_compression    = isset( $data['output_compression'] ) ? absint( $data['output_compression'] ) : 80;
		$this->enable_safety_checker = ! empty( $data['enable_safety_checker'] );
		$this->background = isset( $data['background'] ) ? (string) $data['background'] : 'auto';

		if ( ! in_array( $this->background, array( 'auto', 'transparent', 'opaque' ), true ) ) {
			$this->background = 'auto';
		}
		$this->external_id           = isset( $data['external_id'] ) ? (string) $data['external_id'] : '';
		$this->status                = isset( $data['status'] ) ? (string) $data['status'] : GenerationStatus::IDLE;
		$this->result_attachment_id  = isset( $data['result_attachment_id'] ) ? absint( $data['result_attachment_id'] ) : 0;
		$this->error_message         = isset( $data['error_message'] ) ? (string) $data['error_message'] : '';
		$this->created_at            = isset( $data['created_at'] ) ? (string) $data['created_at'] : '';
		$this->updated_at            = isset( $data['updated_at'] ) ? (string) $data['updated_at'] : '';
	}

	/**
	 * @return int
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * @return int
	 */
	public function get_product_id() {
		return $this->product_id;
	}

	/**
	 * @return int
	 */
	public function get_model_attachment_id() {
		return $this->model_attachment_id;
	}

	/**
	 * @return int
	 */
	public function get_garment_attachment_id() {
		return $this->garment_attachment_id;
	}

	/**
	 * @return string
	 */
	public function get_category() {
		return $this->category;
	}

	/**
	 * @return string
	 */
	public function get_garment_photo_type() {
		return $this->garment_photo_type;
	}

	/**
	 * @return int
	 */
	public function get_num_images() {
		return $this->num_images;
	}

	/**
	 * @return string
	 */
	public function get_output_format() {
		return $this->output_format;
	}

	/**
	 * @return int
	 */
	public function get_output_compression() {
		return $this->output_compression;
	}

	/**
	 * @return bool
	 */
	public function get_enable_safety_checker() {
		return $this->enable_safety_checker;
	}

	/**
	 * @return string
	 */
	public function get_background() {
		return $this->background;
	}

	/**
	 * @return string
	 */
	public function get_external_id() {
		return $this->external_id;
	}

	/**
	 * @return string
	 */
	public function get_status() {
		return $this->status;
	}

	/**
	 * @return int
	 */
	public function get_result_attachment_id() {
		return $this->result_attachment_id;
	}

	/**
	 * @return string
	 */
	public function get_error_message() {
		return $this->error_message;
	}

	/**
	 * @return string
	 */
	public function get_created_at() {
		return $this->created_at;
	}

	/**
	 * @return string
	 */
	public function get_updated_at() {
		return $this->updated_at;
	}

	/**
	 * Convert to array for REST responses.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array() {
		return array(
			'id'                    => $this->id,
			'product_id'            => $this->product_id,
			'model_attachment_id'   => $this->model_attachment_id,
			'garment_attachment_id' => $this->garment_attachment_id,
			'category'              => $this->category,
			'garment_photo_type'    => $this->garment_photo_type,
			'num_images'            => $this->num_images,
			'output_format'         => $this->output_format,
			'output_compression'    => $this->output_compression,
			'enable_safety_checker' => $this->enable_safety_checker,
			'background'            => $this->background,
			'external_id'           => $this->external_id,
			'status'                => $this->status,
			'result_attachment_id'  => $this->result_attachment_id,
			'error_message'         => $this->error_message,
			'created_at'            => $this->created_at,
			'updated_at'            => $this->updated_at,
			'model_preview_url'     => $this->get_attachment_preview_url( $this->model_attachment_id ),
			'garment_preview_url'   => $this->get_attachment_preview_url( $this->garment_attachment_id ),
			'result_preview_url'    => $this->get_attachment_preview_url( $this->result_attachment_id ),
			'result_full_url'       => $this->get_attachment_original_url( $this->result_attachment_id ),
		);
	}

	/**
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	private function get_attachment_preview_url( $attachment_id ) {
		if ( $attachment_id <= 0 ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'medium' );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * Original result file URL, before any WordPress scaled copy.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	private function get_attachment_original_url( $attachment_id ) {
		if ( $attachment_id <= 0 ) {
			return '';
		}

		$url = '';

		if ( function_exists( 'wp_get_original_image_url' ) ) {
			$original = wp_get_original_image_url( $attachment_id );
			$url      = is_string( $original ) ? $original : '';
		}

		if ( '' === $url ) {
			$fallback = wp_get_attachment_url( $attachment_id );
			$url      = is_string( $fallback ) ? $fallback : '';
		}

		return $url;
	}
}
