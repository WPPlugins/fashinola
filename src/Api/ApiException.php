<?php
/**
 * External API error.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Represents a Fashinola API failure.
 */
class ApiException extends \Exception {

	/** @var int */
	private $status_code;

	/** @var string */
	private $error_code;

	/**
	 * Store a merchant-safe, plain-text failure.
	 *
	 * Call sites pass the message through an escaping function so remote text
	 * is checked before it is thrown. The stored message is decoded back to
	 * plain text because REST, logs, and admin notices escape it again.
	 *
	 * @param string $message     Merchant-safe message.
	 * @param string $error_code  Plugin error code.
	 * @param int    $status_code HTTP status code.
	 */
	public function __construct( $message, $error_code = 'fashinola_api_error', $status_code = 502 ) {
		parent::__construct( wp_specialchars_decode( (string) $message, ENT_QUOTES ) );

		$error_code = sanitize_key( (string) $error_code );

		$this->error_code  = '' !== $error_code ? $error_code : 'fashinola_api_error';
		$this->status_code = absint( $status_code );

		if ( $this->status_code < 400 || $this->status_code > 599 ) {
			$this->status_code = 502;
		}
	}

	/**
	 * @return int
	 */
	public function get_status_code() {
		return $this->status_code;
	}

	/**
	 * @return string
	 */
	public function get_error_code() {
		return $this->error_code;
	}

	/**
	 * Convert to WP_Error for REST responses.
	 *
	 * @return \WP_Error
	 */
	public function to_wp_error() {
		return new \WP_Error(
			$this->error_code,
			$this->getMessage(),
			array( 'status' => $this->status_code )
		);
	}
}
