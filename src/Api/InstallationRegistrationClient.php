<?php
/**
 * Links a WordPress site to a Fashinola installation record.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Calls POST /api/v1/plugin/register.
 *
 * This does not replace the existing device registration client.
 */
class InstallationRegistrationClient {

	const TIMEOUT = 30;

	/**
	 * @param array<string, mixed> $payload Installation registration body.
	 * @return array{installation_uuid: string, api_token: string, token_aligned: bool}
	 * @throws ApiException When the request fails or the response is invalid.
	 */
	public function register( array $payload ) {
		$payload = array_filter(
			$payload,
			static function ( $value ) {
				return ! ( is_string( $value ) && '' === $value );
			}
		);

		$url     = untrailingslashit( ApiEnvironment::get_base_url() ) . '/plugin/register';
		$encoded = wp_json_encode( $payload );

		if ( false === $encoded ) {
			throw new ApiException(
				esc_html__( 'Could not encode the installation registration request.', 'fashinola' ),
				'fashinola_register_encode_failed',
				500
			);
		}

		$headers = array_merge(
			ClientContext::headers(),
			array(
				'Accept'       => 'application/json',
				'Content-Type' => 'application/json',
			)
		);
		$token = isset( $payload['api_token'] ) ? trim( (string) $payload['api_token'] ) : '';
		if ( '' !== $token ) {
			$headers['X-Fashinola-Token'] = $token;
		}

		$args = array(
			'method'      => 'POST',
			'timeout'     => self::TIMEOUT,
			'redirection' => 0,
			'headers'     => $headers,
			'body'        => $encoded,
		);

		if ( ! ApiEnvironment::should_verify_ssl() ) {
			$args['sslverify'] = false;
		}

		/**
		 * Filter HTTP arguments for installation registration.
		 *
		 * @param array<string, mixed> $args    wp_remote_post arguments.
		 * @param array<string, mixed> $payload JSON body.
		 */
		$args = apply_filters( 'fashinola_installation_register_request_args', $args, $payload );
		if ( '' !== $token ) {
			$signed_body     = isset( $args['body'] ) && is_string( $args['body'] ) ? $args['body'] : $encoded;
			$args['headers'] = array_merge(
				isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : array(),
				RequestSigner::headers( $token, 'POST', $url, $signed_body )
			);
		}
		$response = wp_remote_post( $url, $args );

		if ( is_wp_error( $response ) ) {
			throw new ApiException(
				esc_html__( 'Could not reach the Fashinola service to complete registration. Try again in a few minutes.', 'fashinola' ),
				'fashinola_api_unavailable',
				502
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$decoded     = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $decoded ) || ( array_key_exists( 'success', $decoded ) && empty( $decoded['success'] ) ) ) {
			$rejected = $status_code >= 400 && $status_code < 500;
			$code     = self::api_error_code( $decoded );

			throw new ApiException(
				esc_html( $this->extract_error_message( $decoded ) ),
				$rejected ? esc_html( $code ) : 'fashinola_api_unavailable',
				absint( $status_code >= 400 && $status_code < 600 ? $status_code : 502 )
			);
		}

		$data  = isset( $decoded['data'] ) && is_array( $decoded['data'] ) ? $decoded['data'] : $decoded;
		$uuid  = isset( $data['installation_uuid'] ) ? trim( (string) $data['installation_uuid'] ) : '';
		$token = isset( $data['api_token'] ) ? trim( (string) $data['api_token'] ) : '';

		if ( ! self::is_uuid( $uuid ) || '' === $token || strlen( $token ) > 255 || preg_match( '/\s/', $token ) ) {
			throw new ApiException(
				esc_html__( 'Fashinola returned an unexpected registration response.', 'fashinola' ),
				'fashinola_api_invalid_response',
				502
			);
		}

		return array(
			'installation_uuid' => $uuid,
			'api_token'         => $token,
			'token_aligned'     => ! empty( $data['token_aligned'] ),
		);
	}

	/**
	 * @param mixed $decoded Parsed response body.
	 * @return string
	 */
	/**
	 * @param mixed $decoded Parsed response body.
	 * @return string
	 */
	private static function api_error_code( $decoded ) {
		if ( is_array( $decoded ) && ! empty( $decoded['meta']['errorCode'] ) && is_string( $decoded['meta']['errorCode'] ) ) {
			$code = sanitize_key( $decoded['meta']['errorCode'] );
			if ( '' !== $code ) {
				return $code;
			}
		}

		return 'fashinola_register_rejected';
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

		return __( 'Fashinola could not register this WordPress site. Try again from the Fashinola settings screen.', 'fashinola' );
	}

	/**
	 * @param string $value Candidate UUID.
	 * @return bool
	 */
	private static function is_uuid( $value ) {
		return 1 === preg_match(
			'/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
			$value
		);
	}
}
