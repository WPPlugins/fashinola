<?php
/**
 * Parses Fashinola API JSON error envelopes for merchant-safe messages.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Reads meta.errorMessage / meta.errorCode from standard API responses.
 */
class ApiErrorParser {

	/**
	 * @param string $body Raw HTTP body.
	 * @return array<string, mixed>|null
	 */
	/**
	 * Extract the payload from a successful Fashinola API JSON envelope.
	 *
	 * @param array<string, mixed> $decoded Parsed HTTP body.
	 * @return array<string, mixed>
	 */
	public static function unwrap_success_payload( array $decoded ) {
		if ( ! empty( $decoded['success'] ) && isset( $decoded['data'] ) && is_array( $decoded['data'] ) ) {
			return $decoded['data'];
		}

		unset( $decoded['success'], $decoded['meta'] );

		return $decoded;
	}

	public static function decode_body( $body ) {
		$body    = (string) $body;
		$decoded = json_decode( $body, true );

		if ( is_array( $decoded ) ) {
			return $decoded;
		}

		$start = strpos( $body, '{' );

		if ( false === $start ) {
			return null;
		}

		$length    = strlen( $body );
		$depth     = 0;
		$in_string = false;
		$escape    = false;

		for ( $i = $start; $i < $length; $i++ ) {
			$char = $body[ $i ];

			if ( $in_string ) {
				if ( $escape ) {
					$escape = false;
				} elseif ( '\\' === $char ) {
					$escape = true;
				} elseif ( '"' === $char ) {
					$in_string = false;
				}

				continue;
			}

			if ( '"' === $char ) {
				$in_string = true;
				continue;
			}

			if ( '{' === $char ) {
				++$depth;
			} elseif ( '}' === $char ) {
				--$depth;

				if ( 0 === $depth ) {
					$decoded = json_decode( substr( $body, $start, $i - $start + 1 ), true );

					return is_array( $decoded ) ? $decoded : null;
				}
			}
		}

		return null;
	}

	/**
	 * @param array<string, mixed>|null $decoded Parsed body.
	 * @return string
	 */
	public static function api_error_code( $decoded ) {
		if ( ! is_array( $decoded ) ) {
			return '';
		}

		if ( ! empty( $decoded['meta']['errorCode'] ) && is_string( $decoded['meta']['errorCode'] ) ) {
			return sanitize_key( $decoded['meta']['errorCode'] );
		}

		if ( ! empty( $decoded['error'] ) && is_string( $decoded['error'] ) ) {
			return sanitize_key( $decoded['error'] );
		}

		return '';
	}

	/**
	 * Merchant-safe message from the API envelope when present.
	 *
	 * @param array<string, mixed>|null $decoded Parsed body.
	 * @return string
	 */
	public static function api_error_message( $decoded ) {
		if ( ! is_array( $decoded ) ) {
			return '';
		}

		if ( ! empty( $decoded['meta']['errorMessage'] ) && is_string( $decoded['meta']['errorMessage'] ) ) {
			return sanitize_text_field( $decoded['meta']['errorMessage'] );
		}

		if ( ! empty( $decoded['message'] ) && is_string( $decoded['message'] ) ) {
			return sanitize_text_field( $decoded['message'] );
		}

		return '';
	}

	/**
	 * @param array<string, mixed>|null $decoded     Parsed body.
	 * @param int                         $status_code HTTP status.
	 * @param array<string, mixed>        $options     fallback_message, fallback_code, code_map, message_map, unavailable_message.
	 * @return array{message: string, code: string, status: int}
	 */
	public static function resolve_http_error( $decoded, $status_code, array $options ) {
		$status = $status_code >= 400 && $status_code < 600 ? $status_code : 502;

		$unavailable_message = isset( $options['unavailable_message'] ) && is_string( $options['unavailable_message'] )
			? $options['unavailable_message']
			: __( 'The Fashinola service is temporarily unavailable. Please try again later.', 'fashinola' );

		if ( $status_code >= 500 ) {
			return array(
				'message' => $unavailable_message,
				'code'    => 'fashinola_api_unavailable',
				'status'  => $status_code,
			);
		}

		$api_code    = self::api_error_code( $decoded );
		$api_message = self::api_error_message( $decoded );

		/** @var array<string, string> $code_map */
		$code_map = isset( $options['code_map'] ) && is_array( $options['code_map'] ) ? $options['code_map'] : array();

		/** @var array<string, string> $message_map */
		$message_map = isset( $options['message_map'] ) && is_array( $options['message_map'] ) ? $options['message_map'] : array();

		$fallback_code = isset( $options['fallback_code'] ) && is_string( $options['fallback_code'] )
			? $options['fallback_code']
			: 'fashinola_api_http_error';

		$fallback_message = isset( $options['fallback_message'] ) && is_string( $options['fallback_message'] )
			? $options['fallback_message']
			: __( 'The Fashinola service rejected the request.', 'fashinola' );

		$plugin_code = ( '' !== $api_code && isset( $code_map[ $api_code ] ) ) ? $code_map[ $api_code ] : $fallback_code;

		if ( '' !== $api_code && ! isset( $code_map[ $api_code ] ) && 'fashinola_api_http_error' === $fallback_code ) {
			$plugin_code = 'fashinola_api_' . $api_code;
		}

		if ( '' !== $api_message ) {
			$message = $api_message;
		} elseif ( isset( $message_map[ $plugin_code ] ) && is_string( $message_map[ $plugin_code ] ) ) {
			$message = $message_map[ $plugin_code ];
		} else {
			$message = $fallback_message;
		}

		return array(
			'message' => $message,
			'code'    => $plugin_code,
			'status'  => $status,
		);
	}

	/**
	 * @return array<string, string>
	 */
	public static function generation_code_map() {
		return array(
			'not_connected'          => 'fashinola_not_connected',
			'invalid_token'          => 'fashinola_token_invalid',
			'missing_credentials'    => 'fashinola_token_invalid',
			'installation_inactive'  => 'fashinola_installation_revoked',
			'insufficient_credits'   => 'fashinola_insufficient_credits',
			'account_inactive'       => 'fashinola_account_inactive',
			'authentication_failed'  => 'fashinola_api_authentication_failed',
		);
	}

	/**
	 * @return array<string, string>
	 */
	public static function generation_message_map() {
		return array(
			'fashinola_not_connected' => __( 'Connect your Fashinola account in WooCommerce → Settings → Fashinola before generating try-ons.', 'fashinola' ),
			'fashinola_token_invalid' => __( 'Fashinola rejected the installation credentials. Try connecting again from the Fashinola settings screen.', 'fashinola' ),
			'fashinola_insufficient_credits' => __( 'You do not have enough Fashinola credits for this try-on.', 'fashinola' ),
		);
	}
}
