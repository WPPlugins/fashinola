<?php
/**
 * Asks the API for a one-time site-control challenge.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Calls POST /api/v1/plugin/register-challenge.
 *
 * This call has no API token. The challenge is published on this site, then
 * registration asks the API to read it back.
 */
class SiteChallengeClient {

	const TIMEOUT = 30;

	/**
	 * @param string $site_url Store URL the API will read the proof from.
	 * @return array{challenge_id: string, challenge: string, proof_path: string}
	 * @throws ApiException When the challenge cannot be issued.
	 */
	public function request( $site_url ) {
		$payload = array(
			'site_url' => (string) $site_url,
		);
		$encoded = wp_json_encode( $payload );

		if ( false === $encoded ) {
			throw new ApiException(
				esc_html__( 'Could not encode the site verification request.', 'fashinola' ),
				'fashinola_register_encode_failed',
				500
			);
		}

		$url  = untrailingslashit( ApiEnvironment::get_base_url() ) . '/plugin/register-challenge';
		$args = array(
			'method'      => 'POST',
			'timeout'     => self::TIMEOUT,
			'redirection' => 0,
			'headers'     => array_merge(
				ClientContext::headers(),
				array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
				)
			),
			'body'        => $encoded,
		);

		if ( ! ApiEnvironment::should_verify_ssl() ) {
			$args['sslverify'] = false;
		}

		$response = wp_remote_post( $url, $args );

		if ( is_wp_error( $response ) ) {
			throw new ApiException(
				esc_html__( 'Could not reach the Fashinola service to verify this site. Try again in a few minutes.', 'fashinola' ),
				'fashinola_api_unavailable',
				502
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$decoded     = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $decoded ) || ( array_key_exists( 'success', $decoded ) && empty( $decoded['success'] ) ) ) {
			throw new ApiException(
				esc_html__( 'Fashinola could not start site verification. Try again from the Fashinola settings screen.', 'fashinola' ),
				'fashinola_register_rejected',
				absint( $status_code >= 400 && $status_code < 600 ? $status_code : 502 )
			);
		}

		$data         = isset( $decoded['data'] ) && is_array( $decoded['data'] ) ? $decoded['data'] : $decoded;
		$challenge_id = isset( $data['challenge_id'] ) ? trim( (string) $data['challenge_id'] ) : '';
		$challenge    = isset( $data['challenge'] ) ? trim( (string) $data['challenge'] ) : '';

		if ( ! preg_match( '/^[a-f0-9]{32}$/', $challenge_id ) || ! preg_match( '/^[a-f0-9]{64}$/', $challenge ) ) {
			throw new ApiException(
				esc_html__( 'Fashinola returned an unexpected site verification response.', 'fashinola' ),
				'fashinola_api_invalid_response',
				502
			);
		}

		return array(
			'challenge_id' => $challenge_id,
			'challenge'    => $challenge,
			'proof_path'   => isset( $data['proof_path'] ) ? (string) $data['proof_path'] : '/wp-json/fashinola/v1/site-proof',
		);
	}
}
