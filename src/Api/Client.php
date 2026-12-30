<?php
/**
 * External Fashinola API client.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

use Fashinola\Generations\GenerationRequestBuilder;
use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Communicates with the external Virtual Try-On API.
 *
 * Expected external service contract (non-WordPress). Base URL ends with /api/v1;
 * request paths are appended relative to that base (no fashinola/v1 or wp-json prefix):
 * - POST {base}generations       — submit try-on request, returns { id, status }
 * - GET  {base}status/{id}       — poll status, returns { id, status, result_url?, error? }
 * - POST {base}generations/{id}/result-received — delete the temporary result image after import
 *
 * POST generations JSON body (WordPress resolves attachments before sending):
 * {
 *   "model_image": "https://merchant.example/model.jpg" | "<base64-encoded image bytes>",
 *   "garment_image": "https://merchant.example/garment.jpg" | "<base64-encoded image bytes>",
 *   "model_image_url": "https://merchant.example/wp-content/uploads/.../model.jpg",
 *   "garment_image_url": "https://merchant.example/wp-content/uploads/.../garment.jpg",
 *   "category": "auto",
 *   "garment_photo_type": "auto",
 *   "num_images": 1,
 *   "output_format": "png",
 *   "output_compression": 80,
 *   "enable_safety_checker": true,
 *   "background": "auto",
 *   "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
 *   "token": "<api token key from WooCommerce settings>"
 * }
 *
 * WordPress-only fields such as product_id or attachment IDs are never sent here.
 */
class Client {

	/**
	 * Request timeout in seconds.
	 */
	const TIMEOUT = 60;

	/**
	 * @return string
	 */
	public function get_base_url() {
		/**
		 * Filter the Fashinola API base URL.
		 *
		 * @param string $url Resolved API base URL for the active environment.
		 */
		$url = apply_filters( 'fashinola_api_base_url', ApiEnvironment::get_base_url() );
		$url = untrailingslashit( (string) $url );

		$this->assert_base_url_is_external_service( $url );

		return $url;
	}

	/**
	 * Ensure the API client is not pointed at WordPress REST by mistake.
	 *
	 * @param string $url API base URL.
	 * @return void
	 * @throws ApiException When the URL targets WordPress REST instead of the remote service.
	 */
	private function assert_base_url_is_external_service( $url ) {
		$lower_url = strtolower( $url );

		if ( false !== strpos( $lower_url, 'rest_route=' ) || false !== strpos( $lower_url, '/wp-json/' ) ) {
			throw new ApiException(
				esc_html__( 'The Fashinola service address is pointing at this WordPress site. It must be the external Fashinola API.', 'fashinola' ),
				'fashinola_api_base_url_is_wordpress_rest',
				500
			);
		}
	}

	/**
	 * Whether API credentials are configured.
	 *
	 * @return bool
	 */
	public function is_configured() {
		return Settings::has_api_token_key();
	}

	/**
	 * Submit a Virtual Try-On generation request.
	 *
	 * @param array<string, mixed> $payload Validated API payload.
	 * @param string               $idempotency_key Client UUID reused when this create is retried.
	 * @return array<string, mixed>
	 * @throws ApiException When the request fails.
	 */
	public function create_generation( array $payload, $idempotency_key = '' ) {
		$payload = GenerationRequestBuilder::finalize_external_payload( $payload );
		$idempotency_key = strtolower( trim( (string) $idempotency_key ) );
		if ( '' === $idempotency_key ) {
			$idempotency_key = wp_generate_uuid4();
		}
		$payload['idempotency_key'] = $idempotency_key;
		$payload = GenerationRequestBuilder::apply_generation_token( $payload );

		$this->assert_generation_payload_has_token( $payload );
		$this->assert_generation_payload_has_images( $payload );

		$response = $this->request( 'POST', 'generations', $payload );

		return $this->parse_generation_response( $response, true );
	}

	/**
	 * Fetch generation status from the external API.
	 *
	 * @param string $external_id External generation ID.
	 * @return array<string, mixed>
	 * @throws ApiException When the request fails.
	 */
	public function get_generation( $external_id ) {
		$external_id = sanitize_text_field( (string) $external_id );

		if ( '' === $external_id ) {
			throw new ApiException(
				esc_html__( 'The generation reference is missing.', 'fashinola' ),
				'fashinola_invalid_external_id',
				400
			);
		}

		$response = $this->request(
			'GET',
			'status/' . rawurlencode( $external_id )
		);

		return $this->parse_generation_response( $response, false );
	}

	/**
	 * Tell Fashinola the result image is in the Media Library.
	 *
	 * Call this only for a temporary file hosted by the Fashinola API.
	 * A failure here must not undo a successful import.
	 *
	 * @param string $external_id External generation ID.
	 * @return void
	 * @throws ApiException When the request fails.
	 */
	public function release_generation_result( $external_id ) {
		$external_id = sanitize_text_field( (string) $external_id );

		if ( '' === $external_id ) {
			return;
		}

		$this->request(
			'POST',
			'generations/' . rawurlencode( $external_id ) . '/result-received'
		);
	}

	/**
	 * Whether result_url points at a temporary file on the Fashinola API host.
	 *
	 * @param string $result_url Result URL from the API.
	 * @return bool
	 */
	public static function is_temporary_result_url( $result_url ) {
		$path = wp_parse_url( (string) $result_url, PHP_URL_PATH );

		return is_string( $path ) && (bool) preg_match(
			'#/generations/[a-zA-Z0-9_-]+\.(?:png|jpe?g|webp)$#',
			$path
		);
	}

	/**
	 * Temporary API-hosted result files must use the configured Fashinola API host.
	 *
	 * @param string $result_url Result URL from the API.
	 * @return bool
	 */
	public static function is_trusted_temporary_result_url( $result_url ) {
		if ( ! self::is_temporary_result_url( $result_url ) ) {
			return false;
		}

		$parts = wp_parse_url( (string) $result_url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return false;
		}
		if ( ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) ) {
			return false;
		}

		try {
			$base = wp_parse_url( ( new self() )->get_base_url() );
		} catch ( ApiException $exception ) {
			return false;
		}
		if ( ! is_array( $base ) || empty( $base['host'] ) || empty( $base['scheme'] ) ) {
			return false;
		}

		$url_scheme  = strtolower( (string) $parts['scheme'] );
		$base_scheme = strtolower( (string) $base['scheme'] );
		if ( $url_scheme !== $base_scheme ) {
			return false;
		}

		if ( strtolower( (string) $parts['host'] ) !== strtolower( (string) $base['host'] ) ) {
			return false;
		}

		$url_port  = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $url_scheme ? 443 : 80 );
		$base_port = isset( $base['port'] ) ? (int) $base['port'] : ( 'https' === $base_scheme ? 443 : 80 );

		return $url_port === $base_port;
	}

	/**
	 * Provider result URLs are accepted only as https addresses with a host.
	 *
	 * @param string $result_url Result URL from the API.
	 * @return bool
	 */
	public static function is_trusted_provider_result_url( $result_url ) {
		$parts = wp_parse_url( (string) $result_url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return false;
		}
		if ( 'https' !== strtolower( (string) $parts['scheme'] ) ) {
			return false;
		}
		if ( ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) ) {
			return false;
		}

		return ! self::is_temporary_result_url( $result_url );
	}

	/**
	 * @param array<string, mixed> $payload Outbound generation payload.
	 * @return void
	 * @throws ApiException When the API token is missing.
	 */
	private function assert_generation_payload_has_token( array $payload ) {
		$token = isset( $payload['token'] ) ? (string) $payload['token'] : '';

		if ( '' === trim( $token ) ) {
			throw new ApiException(
				esc_html__( 'This store is not registered with Fashinola yet. Open WooCommerce → Settings → Fashinola and connect your account.', 'fashinola' ),
				'fashinola_api_missing_token',
				400
			);
		}
	}

	/**
	 * @param array<string, mixed> $payload Outbound generation payload.
	 * @return void
	 * @throws ApiException When required image fields are missing.
	 */
	private function assert_generation_payload_has_images( array $payload ) {
		if ( ! $this->payload_has_image_value( isset( $payload['model_image'] ) ? $payload['model_image'] : null ) ) {
			throw new ApiException(
				esc_html__( 'The generation request is missing the model image payload.', 'fashinola' ),
				'fashinola_api_payload_missing_model_image',
				500
			);
		}

		if ( ! $this->payload_has_image_value( isset( $payload['garment_image'] ) ? $payload['garment_image'] : null ) ) {
			throw new ApiException(
				esc_html__( 'The generation request is missing the garment image payload.', 'fashinola' ),
				'fashinola_api_payload_missing_garment_image',
				500
			);
		}
	}

	/**
	 * @param mixed $value model_image or garment_image value.
	 * @return bool
	 */
	private function payload_has_image_value( $value ) {
		return is_string( $value ) && '' !== trim( $value );
	}

	/**
	 * Build HTTP headers for outbound API requests.
	 *
	 * @return array<string, string>
	 */
	private function build_request_headers() {
		$headers = array_merge(
			ClientContext::headers(),
			array(
				'Accept'                     => 'application/json',
				'Content-Type'               => 'application/json',
				'X-Fashinola-Token'          => Settings::get_api_token_key(),
				'X-Fashinola-Client-Version' => (string) FASHINOLA_VERSION,
			)
		);

		return $headers;
	}

	/**
	 * @param string               $method        HTTP method.
	 * @param string               $relative_path Path relative to the v1 base URL (e.g. generations, status/abc).
	 * @param array<string, mixed> $body          Optional JSON body.
	 * @return array<string, mixed>
	 * @throws ApiException When the request fails.
	 */
	private function request( $method, $relative_path, array $body = array() ) {
		if ( ! $this->is_configured() ) {
			throw new ApiException(
				esc_html__( 'This store is not registered with Fashinola yet. Open WooCommerce → Settings → Fashinola and connect your account.', 'fashinola' ),
				'fashinola_api_not_configured',
				400
			);
		}

		$url = $this->build_request_url( $relative_path );

		$args = array(
			'method'  => $method,
			'timeout' => self::TIMEOUT,
			'headers' => $this->build_request_headers(),
		);

		if ( ! ApiEnvironment::should_verify_ssl() ) {
			$args['sslverify'] = false;
		}

		if ( ! empty( $body ) ) {
			$body = GenerationRequestBuilder::apply_generation_token( $body );

			$encoded = wp_json_encode( $body );

			if ( false === $encoded ) {
				throw new ApiException(
					esc_html__( 'Could not encode the generation request.', 'fashinola' ),
					'fashinola_request_encode_failed',
					500
				);
			}

			$args['body'] = $encoded;
		}

		/**
		 * Filter outbound HTTP arguments before calling the Fashinola API.
		 *
		 * @param array<string, mixed> $args   wp_remote_request arguments.
		 * @param string               $method        HTTP method.
		 * @param string               $relative_path Path relative to the v1 base URL.
		 */
		$args = apply_filters( 'fashinola_api_request_args', $args, $method, $relative_path );
		$args = $this->ensure_json_body_includes_api_token( $args );
		$signed_body = isset( $args['body'] ) && is_string( $args['body'] ) ? $args['body'] : '';
		$args['headers'] = array_merge(
			isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : array(),
			RequestSigner::headers( Settings::get_api_token_key(), $method, $url, $signed_body )
		);

		$this->log_api_debug(
			sprintf( 'Sending %s request to external Fashinola API.', strtoupper( (string) $method ) ),
			array(
				'url'  => $url,
				'path' => $relative_path,
			)
		);

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			$this->log_api_debug(
				'External Fashinola API request failed before a response was received.',
				array(
					'url'           => $url,
					'error_code'    => $response->get_error_code(),
					'error_message' => $response->get_error_message(),
				)
			);

			throw new ApiException(
				esc_html__( 'Could not reach the Fashinola service. Check your connection and try again.', 'fashinola' ),
				'fashinola_api_connection_failed',
				502
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = wp_remote_retrieve_body( $response );
		$decoded     = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$parsed = ApiErrorParser::resolve_http_error(
				is_array( $decoded ) ? $decoded : ApiErrorParser::decode_body( $raw_body ),
				$status_code,
				array(
					'fallback_message'    => __( 'The Fashinola service rejected the request.', 'fashinola' ),
					'fallback_code'       => 'fashinola_api_http_error',
					'unavailable_message' => __( 'The Fashinola service is temporarily unavailable. Please try again later.', 'fashinola' ),
					'code_map'            => ApiErrorParser::generation_code_map(),
					'message_map'         => ApiErrorParser::generation_message_map(),
				)
			);

			throw new ApiException(
				esc_html( $parsed['message'] ),
				sanitize_key( $parsed['code'] ),
				absint( $parsed['status'] )
			);
		}

		if ( ! is_array( $decoded ) ) {
			throw new ApiException(
				esc_html__( 'Received an unexpected response from the Fashinola service.', 'fashinola' ),
				'fashinola_api_invalid_response',
				502
			);
		}

		if ( array_key_exists( 'success', $decoded ) && empty( $decoded['success'] ) ) {
			$parsed = ApiErrorParser::resolve_http_error(
				$decoded,
				$status_code >= 400 ? $status_code : 502,
				array(
					'fallback_message'    => __( 'The Fashinola service rejected the request.', 'fashinola' ),
					'fallback_code'       => 'fashinola_api_http_error',
					'unavailable_message' => __( 'The Fashinola service is temporarily unavailable. Please try again later.', 'fashinola' ),
					'code_map'            => ApiErrorParser::generation_code_map(),
					'message_map'         => ApiErrorParser::generation_message_map(),
				)
			);

			throw new ApiException(
				esc_html( $parsed['message'] ),
				sanitize_key( $parsed['code'] ),
				absint( $parsed['status'] )
			);
		}

		if ( ! empty( $decoded['success'] ) && $status_code >= 200 && $status_code < 300 ) {
			return ApiErrorParser::unwrap_success_payload( $decoded );
		}

		return ApiErrorParser::unwrap_success_payload( $decoded );
	}

	/**
	 * Ensure JSON request bodies always include the server-side API token.
	 *
	 * Runs after {@see fashinola_api_request_args} so filters cannot drop the token.
	 *
	 * @param array<string, mixed> $args HTTP request arguments.
	 * @return array<string, mixed>
	 */
	private function ensure_json_body_includes_api_token( array $args ) {
		if ( empty( $args['body'] ) ) {
			return $args;
		}

		$decoded = null;

		if ( is_string( $args['body'] ) ) {
			$decoded = json_decode( $args['body'], true );
		} elseif ( is_array( $args['body'] ) ) {
			$decoded = $args['body'];
		}

		if ( ! is_array( $decoded ) ) {
			return $args;
		}

		$decoded = GenerationRequestBuilder::apply_generation_token( $decoded );
		$encoded = wp_json_encode( $decoded );

		if ( false !== $encoded ) {
			$args['body'] = $encoded;
		}

		return $args;
	}

	/**
	 * Join the configured v1 base URL with a relative API path.
	 *
	 * Base URL example: https://fashinola.com/api/v1
	 * Relative path example: generations → https://fashinola.com/api/v1/generations
	 *
	 * @param string $relative_path Path segment after the v1 base (no leading slash required).
	 * @return string
	 */
	private function build_request_url( $relative_path ) {
		$relative_path = ltrim( (string) $relative_path, '/' );

		// Guard against accidental WordPress REST or duplicate version prefixes.
		$relative_path = preg_replace( '#^(?:api/v1/|fashinola/v1/)+#', '', $relative_path );

		return $this->get_base_url() . '/' . $relative_path;
	}

	/**
	 * @param array<string, mixed> $response Parsed API response.
	 * @param bool                 $require_id Whether an external ID is required.
	 * @return array<string, mixed>
	 * @throws ApiException When the response is invalid.
	 */
	private function parse_generation_response( array $response, $require_id ) {
		$id     = isset( $response['id'] ) ? sanitize_text_field( (string) $response['id'] ) : '';
		$status = isset( $response['status'] ) ? sanitize_key( (string) $response['status'] ) : '';

		if ( $require_id && '' === $id ) {
			throw new ApiException(
				esc_html__( 'The Fashinola service did not return a generation reference.', 'fashinola' ),
				'fashinola_api_missing_id',
				502
			);
		}

		if ( '' === $status ) {
			throw new ApiException(
				esc_html__( 'The Fashinola service did not return a generation status.', 'fashinola' ),
				'fashinola_api_missing_status',
				502
			);
		}

		$result = array(
			'id'     => $id,
			'status' => $this->map_external_status( $status ),
		);

		if ( ! empty( $response['result_url'] ) && is_string( $response['result_url'] ) ) {
			$candidate = esc_url_raw( $response['result_url'] );
			if ( self::is_temporary_result_url( $candidate ) ) {
				if ( self::is_trusted_temporary_result_url( $candidate ) ) {
					$result['result_url'] = $candidate;
				}
			} elseif ( self::is_trusted_provider_result_url( $candidate ) ) {
				$result['result_url'] = $candidate;
			}
		}

		if ( ! empty( $response['error'] ) && is_string( $response['error'] ) ) {
			$result['error'] = sanitize_text_field( $response['error'] );
		}

		return $result;
	}

	/**
	 * Map external API statuses to plugin statuses.
	 *
	 * @param string $status External status slug.
	 * @return string
	 */
	private function map_external_status( $status ) {
		$map = array(
			'queued'     => 'processing',
			'pending'    => 'processing',
			'processing' => 'processing',
			'running'    => 'processing',
			'completed'  => 'completed',
			'succeeded'  => 'completed',
			'success'    => 'completed',
			'failed'     => 'failed',
			'error'      => 'failed',
		);

		return isset( $map[ $status ] ) ? $map[ $status ] : $status;
	}

	/**
	 * Write sanitized API debug lines to the WooCommerce logger.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Additional context without secrets.
	 * @return void
	 */
	private function log_api_debug( $message, array $context = array() ) {
		/**
		 * Filter whether Fashinola should write API debug logs.
		 *
		 * @param bool $enabled Default follows WP_DEBUG.
		 */
		$enabled = (bool) apply_filters(
			'fashinola_enable_api_debug_log',
			( defined( 'WP_DEBUG' ) && WP_DEBUG ) || ApiEnvironment::ENV_DEVELOPMENT === ApiEnvironment::resolve()
		);

		if ( ! $enabled || ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		wc_get_logger()->debug(
			$message,
			array_merge(
				array( 'source' => 'fashinola' ),
				$context
			)
		);
	}
}
