<?php
/**
 * Generation lifecycle statuses.
 *
 * @package Fashinola
 */

namespace Fashinola\Generations;

defined( 'ABSPATH' ) || exit;

/**
 * Allowed generation status values.
 */
class GenerationStatus {

	const IDLE       = 'idle';
	const SUBMITTING = 'submitting';
	const PROCESSING = 'processing';
	const COMPLETED  = 'completed';
	const FAILED     = 'failed';
	const IMPORTED   = 'imported';

	/**
	 * Prefix for the indexed wp_posts.post_status value.
	 *
	 * The stored status must stay within the 20-character post_status column.
	 */
	const POST_STATUS_PREFIX = 'fashinola-';

	/**
	 * All valid statuses.
	 *
	 * @return string[]
	 */
	public static function all() {
		return array(
			self::IDLE,
			self::SUBMITTING,
			self::PROCESSING,
			self::COMPLETED,
			self::FAILED,
			self::IMPORTED,
		);
	}

	/**
	 * Terminal statuses that stop polling.
	 *
	 * @return string[]
	 */
	public static function terminal() {
		return array(
			self::FAILED,
			self::IMPORTED,
		);
	}

	/**
	 * Whether a status value is valid.
	 *
	 * @param mixed $status Candidate status.
	 * @return bool
	 */
	public static function is_valid( $status ) {
		return is_string( $status ) && in_array( $status, self::all(), true );
	}

	/**
	 * Whether polling should continue for this status.
	 *
	 * @param string $status Current status.
	 * @return bool
	 */
	public static function should_poll( $status ) {
		return in_array( $status, array( self::SUBMITTING, self::PROCESSING, self::COMPLETED ), true );
	}

	/**
	 * Indexed post_status values for every generation state.
	 *
	 * @return string[]
	 */
	public static function post_statuses() {
		$statuses = array();

		foreach ( self::all() as $status ) {
			$statuses[] = self::to_post_status( $status );
		}

		return $statuses;
	}

	/**
	 * Indexed post_status values that still need a remote refresh.
	 *
	 * @return string[]
	 */
	public static function poll_post_statuses() {
		$statuses = array();

		foreach ( array( self::SUBMITTING, self::PROCESSING, self::COMPLETED ) as $status ) {
			$statuses[] = self::to_post_status( $status );
		}

		return $statuses;
	}

	/**
	 * Map a generation status onto wp_posts.post_status.
	 *
	 * @param mixed $status Generation status.
	 * @return string Empty when the status is not recognized.
	 */
	public static function to_post_status( $status ) {
		if ( ! self::is_valid( $status ) ) {
			return '';
		}

		return self::POST_STATUS_PREFIX . $status;
	}

	/**
	 * Read a generation status back from wp_posts.post_status.
	 *
	 * @param mixed $post_status Stored post status.
	 * @return string Empty when the column does not hold a generation status.
	 */
	public static function from_post_status( $post_status ) {
		$post_status = (string) $post_status;
		$prefix      = self::POST_STATUS_PREFIX;

		if ( 0 !== strpos( $post_status, $prefix ) ) {
			return '';
		}

		$status = substr( $post_status, strlen( $prefix ) );

		return self::is_valid( $status ) ? $status : '';
	}
}
