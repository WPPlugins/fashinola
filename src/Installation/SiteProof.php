<?php
/**
 * Publishes the one-time site-control challenge for the Fashinola API to read.
 *
 * @package Fashinola
 */

namespace Fashinola\Installation;

defined( 'ABSPATH' ) || exit;

/**
 * Stores the challenge in a short-lived transient.
 *
 * The public REST route reads it. The value is not an API token.
 */
class SiteProof {

	const TRANSIENT = 'fashinola_site_proof_challenge';

	const TTL = 600;

	/**
	 * @param string $challenge Challenge value returned by the API.
	 * @return void
	 */
	public static function store( $challenge ) {
		$challenge = trim( (string) $challenge );
		if ( '' === $challenge ) {
			delete_transient( self::TRANSIENT );
			return;
		}

		set_transient( self::TRANSIENT, $challenge, self::TTL );
	}

	/**
	 * @return string
	 */
	public static function current() {
		$value = get_transient( self::TRANSIENT );

		return is_string( $value ) ? trim( $value ) : '';
	}

	/**
	 * @return void
	 */
	public static function clear() {
		delete_transient( self::TRANSIENT );
	}
}
