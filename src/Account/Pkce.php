<?php
/**
 * PKCE S256 values for the account connection redirect.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

defined( 'ABSPATH' ) || exit;

/**
 * Generates a code verifier and S256 code challenge.
 */
class Pkce {

	/**
	 * @return array{code_verifier: string, code_challenge: string, code_challenge_method: string}
	 */
	public static function generate() {
		$verifier = rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' );

		return array(
			'code_verifier'         => $verifier,
			'code_challenge'        => self::challenge( $verifier ),
			'code_challenge_method' => 'S256',
		);
	}

	/**
	 * @param string $code_verifier PKCE code verifier.
	 * @return string
	 */
	public static function challenge( $code_verifier ) {
		return rtrim(
			strtr( base64_encode( hash( 'sha256', (string) $code_verifier, true ) ), '+/', '-_' ),
			'='
		);
	}
}
