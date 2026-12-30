<?php
/**
 * Authenticated Fashinola account-connection API client.
 *
 * @package Fashinola
 */

namespace Fashinola\Api;

use Fashinola\Installation\InstallationIdentity;
use Fashinola\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Calls the plugin connection endpoints with the existing installation API token.
 *
 * Live routes are under /api/v1/plugin-connection/. Responses use the standard
 * Fashinola envelope: { success, data, meta }.
 */
class ConnectionClient {

	const TIMEOUT = 20;

	/**
	 * @param array<string, mixed> $body Authorization request.
	 * @return array{authorization_url: string, expires_in: int}
	 * @throws ApiException When the request fails.
	 */
	public function authorize( array $body ) {
		$decoded = $this->request( 'POST', 'authorize', $body );
		$url     = isset( $decoded['authorization_url'] ) ? trim( (string) $decoded['authorization_url'] ) : '';

		if ( '' === $url ) {
			throw new ApiException(
				esc_html__( 'Fashinola did not return an authorization address.', 'fashinola' ),
				'fashinola_api_invalid_response',
				502
			);
		}

		$expires = isset( $decoded['expires_in'] ) ? (int) $decoded['expires_in'] : 600;

		if ( $expires < 60 ) {
			$expires = 60;
		}

		if ( $expires > 600 ) {
			$expires = 600;
		}

		return array(
			'authorization_url' => $url,
			'expires_in'        => $expires,
		);
	}

	/**
	 * @param array<string, mixed> $body Token exchange request.
	 * @return array<string, mixed>
	 * @throws ApiException When the request fails.
	 */
	public function exchange( array $body ) {
		$decoded = $this->request( 'POST', 'token', $body );

		if ( empty( $decoded['connected'] ) ) {
			throw new ApiException(
				esc_html__( 'Fashinola did not confirm the account connection.', 'fashinola' ),
				'fashinola_api_invalid_response',
				502
			);
		}

		return $decoded;
	}

	/**
	 * @return array<string, mixed>
	 * @throws ApiException When the request fails.
	 */
	public function status() {
		return $this->request( 'POST', 'status', array() );
	}

	/**
	 * @return array<string, mixed>
	 * @throws ApiException When the request fails.
	 */
	public function account() {
		return $this->request( 'POST', 'account', array() );
	}

	/**
	 * @return array<string, mixed>
	 * @throws ApiException When the request fails.
	 */
	public function credits() {
		return $this->request( 'POST', 'credits', array() );
	}

	/**
	 * @return void
	 * @throws ApiException When the request fails for a reason other than an already disconnected site.
	 */
	public function disconnect() {
		$this->request( 'POST', 'disconnect', array() );
	}

	/**
	 * @param string $intent Portal intent (for example pricing).
	 * @return array{portal_url: string, expires_in: int}
	 * @throws ApiException When the request fails.
	 */
	public function portal( $intent = 'pricing' ) {
		$decoded = $this->request(
			'POST',
			'portal',
			array(
				'intent' => sanitize_key( (string) $intent ),
			)
		);
		$url     = isset( $decoded['portal_url'] ) ? trim( (string) $decoded['portal_url'] ) : '';

		if ( '' === $url ) {
			throw new ApiException(
				esc_html__( 'Fashinola did not return a portal address.', 'fashinola' ),
				'fashinola_api_invalid_response',
				502
			);
		}

		$expires = isset( $decoded['expires_in'] ) ? (int) $decoded['expires_in'] : 300;

		return array(
			'portal_url' => $url,
			'expires_in' => max( 60, min( 600, $expires ) ),
		);
	}

	/**
	 * @param string               $method HTTP method.
	 * @param string               $route  Connection route key.
	 * @param array<string, mixed> $body   Optional JSON body.
	 * @return array<string, mixed>
	 * @throws ApiException When the request fails.
	 */
	private function request( $method, $route, array $body = array() ) {
		$token = Settings::get_api_token_key();

		if ( '' === $token ) {
			throw new ApiException(
				esc_html__( 'This site is not registered with Fashinola yet.', 'fashinola' ),
				'fashinola_missing_token',
				400
			);
		}

		$path = self::path( $route );
		$url  = untrailingslashit( ApiEnvironment::get_base_url() ) . '/' . $path;

		if ( 'POST' === $method ) {
			$body = array_merge( self::identity_payload(), $body );
		}

		$site_url = isset( $body['site_url'] ) ? (string) $body['site_url'] : self::site_url();
		$uuid     = InstallationIdentity::get_installation_uuid();

		$args = array(
			'method'      => $method,
			'timeout'     => self::TIMEOUT,
			'redirection' => 0,
			'headers'     => array_merge(
				ClientContext::headers(),
				array(
					'Accept'                        => 'application/json',
					'Content-Type'                  => 'application/json',
					'Authorization'                 => 'Bearer ' . $token,
					'X-Fashinola-Token'             => $token,
					'X-Fashinola-Site-Url'          => $site_url,
					'X-Fashinola-Installation-Uuid' => $uuid,
					'X-Fashinola-Client-Version'    => (string) FASHINOLA_VERSION,
				)
			),
		);

		if ( ! ApiEnvironment::should_verify_ssl() ) {
			$args['sslverify'] = false;
		}

		if ( 'POST' === $method ) {
			$encoded = wp_json_encode( $body );

			if ( false === $encoded ) {
				throw new ApiException(
					esc_html__( 'Could not encode the account connection request.', 'fashinola' ),
					'fashinola_request_encode_failed',
					500
				);
			}

			$args['body'] = $encoded;
		}

		/**
		 * Filter outbound account-connection HTTP arguments.
		 *
		 * @param array<string, mixed> $args   Request arguments.
		 * @param string               $method HTTP method.
		 * @param string               $path   Relative API path.
		 */
		$args        = apply_filters( 'fashinola_connection_request_args', $args, $method, $path );
		$signed_body = isset( $args['body'] ) && is_string( $args['body'] ) ? $args['body'] : '';
		$args['headers'] = array_merge(
			isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : array(),
			RequestSigner::headers( $token, $method, $url, $signed_body )
		);
		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			$this->log_failure( $path, 'fashinola_api_unavailable' );

			throw new ApiException(
				esc_html__( 'Could not reach the Fashinola service. Check your connection and try again.', 'fashinola' ),
				'fashinola_api_unavailable',
				502
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$decoded     = self::decode_body( wp_remote_retrieve_body( $response ) );

		if ( is_array( $decoded ) && ! empty( $decoded['success'] ) && ( 0 === $status_code || ( $status_code >= 200 && $status_code < 300 ) ) ) {
			if ( isset( $decoded['data'] ) && is_array( $decoded['data'] ) ) {
				return $decoded['data'];
			}

			unset( $decoded['success'], $decoded['meta'] );

			return $decoded;
		}

		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $decoded ) || ( array_key_exists( 'success', $decoded ) && empty( $decoded['success'] ) ) ) {
			$error = self::map_error( $decoded, $status_code );
			$this->log_failure( $path, $error['code'] );

			throw new ApiException(
				esc_html( $error['message'] ),
				sanitize_key( $error['code'] ),
				absint( $error['status'] )
			);
		}

		unset( $decoded['success'], $decoded['meta'] );

		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * @return array<string, string>
	 */
	private static function identity_payload() {
		return array(
			'installation_uuid' => InstallationIdentity::get_installation_uuid(),
			'site_url'          => self::site_url(),
		);
	}

	/**
	 * @return string
	 */
	private static function site_url() {
		if ( class_exists( '\Fashinola\Account\SiteContext' ) ) {
			return \Fashinola\Account\SiteContext::connection_site_url();
		}

		return '';
	}

	/**
	 * @param string $route Route key.
	 * @return string
	 */
	private static function path( $route ) {
		$paths = array(
			'authorize'  => 'plugin-connection/authorize',
			'token'      => 'plugin-connection/token',
			'status'     => 'plugin-connection/status',
			'disconnect' => 'plugin-connection/disconnect',
			'account'    => 'plugin-connection/account',
			'credits'    => 'plugin-connection/credits',
			'portal'     => 'plugin-connection/portal',
		);

		/**
		 * Filter relative account-connection API paths.
		 *
		 * @param array<string, string> $paths Route key to relative path.
		 */
		$paths = apply_filters( 'fashinola_connection_api_paths', $paths );

		if ( ! is_array( $paths ) || empty( $paths[ $route ] ) || ! is_string( $paths[ $route ] ) ) {
			return 'plugin-connection/' . $route;
		}

		return ltrim( $paths[ $route ], '/' );
	}

	/**
	 * Decode a Fashinola envelope.
	 *
	 * Local API responses can include a PHP notice before the JSON object.
	 * The object itself remains the response.
	 *
	 * @param string $body Raw HTTP body.
	 * @return array<string, mixed>|null
	 */
	private static function decode_body( $body ) {
		$body = (string) $body;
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
	 * @param array<string, mixed>|null $decoded     Parsed response.
	 * @param int                         $status_code HTTP status.
	 * @return array{message: string, code: string, status: int}
	 */
	private static function map_error( $decoded, $status_code ) {
		if ( $status_code > 0 && $status_code < 400 ) {
			return array(
				'message' => __( 'Fashinola did not confirm the account connection.', 'fashinola' ),
				'code'    => 'fashinola_api_invalid_response',
				'status'  => 502,
			);
		}

		$code_map = array(
			'invalid_token'              => 'fashinola_token_invalid',
			'missing_credentials'        => 'fashinola_token_invalid',
			'installation_inactive'      => 'fashinola_installation_revoked',
			'installation_uuid_mismatch' => 'fashinola_invalid_state',
			'site_url_mismatch'          => 'fashinola_site_mismatch',
			'redirect_host_mismatch'     => 'fashinola_site_mismatch',
			'invalid_redirect_uri'       => 'fashinola_site_mismatch',
			'https_required'             => 'fashinola_https_required',
			'invalid_state'              => 'fashinola_invalid_state',
			'invalid_code'               => 'fashinola_invalid_code',
			'code_expired'               => 'fashinola_authorization_expired',
			'authorization_expired'      => 'fashinola_authorization_expired',
			'code_already_used'          => 'fashinola_authorization_replayed',
			'invalid_code_verifier'      => 'fashinola_pkce_failed',
			'invalid_code_challenge'     => 'fashinola_pkce_failed',
			'not_connected'              => 'fashinola_not_connected',
			'account_transfer_required'  => 'fashinola_other_account',
			'already_connected'          => 'fashinola_already_connected',
		);

		$message_map = array();
		foreach ( $code_map as $api_code => $plugin_code ) {
			$message_map[ $plugin_code ] = self::message_for( $plugin_code );
		}

		$resolved = ApiErrorParser::resolve_http_error(
			is_array( $decoded ) ? $decoded : null,
			$status_code,
			array(
				'fallback_message'    => __( 'The Fashinola service could not complete the account request. Please try again.', 'fashinola' ),
				'fallback_code'       => 'fashinola_api_rejected',
				'unavailable_message' => __( 'The Fashinola service is temporarily unavailable. Your connection was not changed.', 'fashinola' ),
				'code_map'            => $code_map,
				'message_map'         => $message_map,
			)
		);

		if ( isset( $message_map[ $resolved['code'] ] ) && is_string( $message_map[ $resolved['code'] ] ) ) {
			$resolved['message'] = $message_map[ $resolved['code'] ];
		}

		return $resolved;
	}

	/**
	 * @param string $code Plugin error code.
	 * @return string
	 */
	private static function message_for( $code ) {
		switch ( $code ) {
			case 'fashinola_token_invalid':
				return __( 'Fashinola rejected the installation credentials. Try connecting again from the Fashinola settings screen.', 'fashinola' );
			case 'fashinola_installation_revoked':
				return __( 'This WordPress installation was revoked in Fashinola.', 'fashinola' );
			case 'fashinola_site_mismatch':
				return __( 'The site address does not match the Fashinola installation for this plugin.', 'fashinola' );
			case 'fashinola_https_required':
				return __( 'Account connection needs an HTTPS callback address on this site.', 'fashinola' );
			case 'fashinola_invalid_code':
				return __( 'The authorization code was rejected. Start the connection again.', 'fashinola' );
			case 'fashinola_authorization_expired':
				return __( 'The connection request expired. Start it again from Fashinola settings.', 'fashinola' );
			case 'fashinola_authorization_replayed':
				return __( 'This connection link was already used. Start the connection again.', 'fashinola' );
			case 'fashinola_pkce_failed':
				return __( 'Fashinola could not verify the connection request. Start it again.', 'fashinola' );
			case 'fashinola_not_connected':
				return __( 'This site is not connected to a Fashinola account.', 'fashinola' );
			case 'fashinola_other_account':
				return __( 'This website is already connected to another Fashinola account. Disconnect it there before connecting a different account.', 'fashinola' );
			case 'fashinola_already_connected':
				return __( 'This website is already connected to a Fashinola account.', 'fashinola' );
			case 'fashinola_invalid_state':
				return __( 'The connection attempt could not be verified. Start it again from Fashinola settings.', 'fashinola' );
			case 'fashinola_api_unavailable':
				return __( 'The Fashinola service is temporarily unavailable. Your connection was not changed.', 'fashinola' );
			default:
				return __( 'The Fashinola service could not complete the account request. Please try again.', 'fashinola' );
		}
	}

	/**
	 * @param string $path Relative path.
	 * @param string $code Plugin error code.
	 * @return void
	 */
	private function log_failure( $path, $code ) {
		$enabled = (bool) apply_filters(
			'fashinola_log_connection_failures',
			ApiEnvironment::ENV_DEVELOPMENT === ApiEnvironment::resolve() || ( defined( 'WP_DEBUG' ) && WP_DEBUG )
		);

		if ( ! $enabled || ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		wc_get_logger()->warning(
			'Fashinola account connection request failed.',
			array(
				'source' => 'fashinola',
				'path'   => $path,
				'code'   => $code,
			)
		);
	}
}
