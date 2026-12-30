<?php
/**
 * Anonymous device registration against the Fashinola API.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

use Fashinola\Installation\InstallationIdentity;

defined( 'ABSPATH' ) || exit;

/**
 * Calls POST /api/v1/register without an existing API token.
 */
class RegistrationClient {

	/**
	 * Request timeout in seconds.
	 */
	const TIMEOUT = 30;

	/**
	 * Register this WordPress installation and return token + sid on success.
	 *
	 * @return array{token: string, sid: string}
	 * @throws ApiException When the request fails or the response is invalid.
	 */
	public function register() {
		$payload = InstallationIdentity::build_register_payload();
		$url     = untrailingslashit( ApiEnvironment::get_base_url() ) . '/register';

		$encoded = wp_json_encode( $payload );

		if ( false === $encoded ) {
			throw new ApiException(
				esc_html__( 'Could not encode the registration request.', 'fashinola' ),
				'fashinola_register_encode_failed',
				500
			);
		}

		$args = array(
			'method'  => 'POST',
			'timeout' => self::TIMEOUT,
			'headers' => array_merge(
				ClientContext::headers(),
				array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
				)
			),
			'body'    => $encoded,
		);

		if ( ! ApiEnvironment::should_verify_ssl() ) {
			$args['sslverify'] = false;
		}

		/**
		 * Filter HTTP arguments for the register request.
		 *
		 * @param array<string, mixed> $args    wp_remote_post arguments.
		 * @param array<string, mixed> $payload Register JSON body.
		 */
		$args = apply_filters( 'fashinola_register_request_args', $args, $payload );

		$response = wp_remote_post( $url, $args );

		if ( is_wp_error( $response ) ) {
			throw new ApiException(
				esc_html__( 'Could not reach the Fashinola service to complete registration. Try again in a few minutes.', 'fashinola' ),
				'fashinola_register_connection_failed',
				502
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = wp_remote_retrieve_body( $response );
		$decoded     = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			throw new ApiException(
				esc_html( $this->extract_error_message( $decoded ) ),
				'fashinola_register_http_error',
				absint( $status_code >= 400 && $status_code < 600 ? $status_code : 502 )
			);
		}

		if ( ! is_array( $decoded ) || empty( $decoded['success'] ) ) {
			throw new ApiException(
				esc_html__( 'Registration with the Fashinola service was not successful.', 'fashinola' ),
				'fashinola_register_unsuccessful',
				502
			);
		}

		$data  = isset( $decoded['data'] ) && is_array( $decoded['data'] ) ? $decoded['data'] : array();
		$token = isset( $data['token'] ) ? trim( (string) $data['token'] ) : '';
		$sid   = isset( $data['sid'] ) ? trim( (string) $data['sid'] ) : '';

		if ( '' === $token ) {
			throw new ApiException(
				esc_html__( 'The Fashinola service did not return an API token.', 'fashinola' ),
				'fashinola_register_missing_token',
				502
			);
		}

		return array(
			'token' => sanitize_text_field( $token ),
			'sid'   => sanitize_text_field( $sid ),
		);
	}

	/**
	 * @param mixed $decoded Parsed response body.
	 * @return string
	 */
	private function extract_error_message( $decoded ) {
		if ( is_array( $decoded ) ) {
			if ( ! empty( $decoded['meta']['errorMessage'] ) && is_string( $decoded['meta']['errorMessage'] ) ) {
				return sanitize_text_field( $decoded['meta']['errorMessage'] );
			}

			if ( ! empty( $decoded['message'] ) && is_string( $decoded['message'] ) ) {
				return sanitize_text_field( $decoded['message'] );
			}
		}

		return __( 'The Fashinola service rejected the registration request.', 'fashinola' );
	}
}
