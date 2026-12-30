<?php
/**
 * Prevents concurrent imports of the same generation result.
 *
 * @package Fashinola
 */

namespace Fashinola\Generations;

defined( 'ABSPATH' ) || exit;

/**
 * Per-generation lock stored as a non-autoloaded option.
 *
 * add_option() fails when the option already exists, so only one request
 * can own the import for a generation at a time.
 */
class GenerationImportLock {

	/**
	 * Seconds after which an abandoned lock may be replaced.
	 */
	const TTL = 300;

	/**
	 * Tokens owned by this request, keyed by generation ID.
	 *
	 * @var array<int, string>
	 */
	private static $tokens = array();

	/**
	 * Try to own the import for a generation.
	 *
	 * @param int $generation_id Local generation post ID.
	 * @return bool
	 */
	public static function acquire( $generation_id ) {
		$generation_id = absint( $generation_id );

		if ( $generation_id <= 0 ) {
			return false;
		}

		$key      = self::key( $generation_id );
		$existing = get_option( $key, false );

		if ( false !== $existing && ! self::is_stale( $existing ) ) {
			return false;
		}

		if ( false !== $existing && self::is_stale( $existing ) ) {
			delete_option( $key );
		}

		$token = self::token();
		$value = time() . '|' . $token;

		if ( ! add_option( $key, $value, '', 'no' ) ) {
			return false;
		}

		self::$tokens[ $generation_id ] = $token;

		return true;
	}

	/**
	 * Release a lock owned by this request.
	 *
	 * @param int $generation_id Local generation post ID.
	 * @return void
	 */
	public static function release( $generation_id ) {
		$generation_id = absint( $generation_id );

		if ( $generation_id <= 0 || empty( self::$tokens[ $generation_id ] ) ) {
			return;
		}

		$key      = self::key( $generation_id );
		$existing = get_option( $key, false );
		$token    = self::$tokens[ $generation_id ];

		unset( self::$tokens[ $generation_id ] );

		if ( ! is_string( $existing ) ) {
			return;
		}

		$parts = explode( '|', $existing, 2 );

		if ( isset( $parts[1] ) && hash_equals( $token, $parts[1] ) ) {
			delete_option( $key );
		}
	}

	/**
	 * Whether another request currently owns the import.
	 *
	 * @param int $generation_id Local generation post ID.
	 * @return bool
	 */
	public static function is_held( $generation_id ) {
		$generation_id = absint( $generation_id );

		if ( $generation_id <= 0 ) {
			return false;
		}

		$existing = get_option( self::key( $generation_id ), false );

		return false !== $existing && ! self::is_stale( $existing );
	}

	/**
	 * @param int $generation_id Local generation post ID.
	 * @return string
	 */
	private static function key( $generation_id ) {
		return 'fashinola_import_lock_' . absint( $generation_id );
	}

	/**
	 * @param mixed $value Stored lock value.
	 * @return bool
	 */
	private static function is_stale( $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return true;
		}

		$parts     = explode( '|', $value, 2 );
		$created   = isset( $parts[0] ) ? (int) $parts[0] : 0;
		$age       = time() - $created;

		return $created <= 0 || $age > self::TTL;
	}

	/**
	 * @return string
	 */
	private static function token() {
		if ( function_exists( 'wp_generate_uuid4' ) ) {
			return wp_generate_uuid4();
		}

		return wp_generate_password( 16, false, false );
	}
}
