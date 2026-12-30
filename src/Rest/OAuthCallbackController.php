<?php
/**
 * OAuth browser callback for Fashinola account connection.
 *
 * @package Fashinola
 */

namespace Fashinola\Rest;

use Fashinola\Account\BrowserBinding;
use Fashinola\Account\ConnectionService;
use Fashinola\Admin\AccountConnectionActions;
use Fashinola\Admin\AccountNotices;
use Fashinola\Api\ApiException;

defined( 'ABSPATH' ) || exit;

/**
 * Receives the browser redirect from Fashinola and completes the code exchange.
 *
 * WordPress REST cookie authentication is not available on this cross-site redirect.
 * Access is granted only after the state, installation, and browser binding match
 * values stored on the server when an administrator started the connection.
 */
class OAuthCallbackController {

	const NAMESPACE = 'fashinola/v1';

	/**
	 * Register the callback route.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/oauth/callback',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'code'  => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => array( $this, 'sanitize_token_param' ),
					),
					'state' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => array( $this, 'sanitize_token_param' ),
					),
					'error' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
	}

	/**
	 * The callback is a browser redirect. Authorization is the stored state, not a WordPress nonce.
	 *
	 * @return true
	 */
	public function permissions_check() {
		return true;
	}

	/**
	 * @param mixed $value Query value.
	 * @return string
	 */
	public function sanitize_token_param( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';

		if ( strlen( $value ) > 512 || ( '' !== $value && 1 !== preg_match( '/^[A-Za-z0-9\-._~]+$/', $value ) ) ) {
			return '';
		}

		return $value;
	}

	/**
	 * @param \WP_REST_Request $request Callback request.
	 * @return void
	 */
	public function handle( \WP_REST_Request $request ) {
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}

		$notice = 'connected';
		$error  = $this->callback_error( $request );

		try {
			if ( '' !== $error ) {
				ConnectionService::cancel(
					$error,
					(string) $request->get_param( 'state' ),
					BrowserBinding::read()
				);
				$notice = 'authorization_cancelled';
			} else {
				ConnectionService::complete(
					(string) $request->get_param( 'code' ),
					(string) $request->get_param( 'state' ),
					BrowserBinding::read()
				);
			}
		} catch ( ApiException $exception ) {
			$notice = AccountNotices::notice_for_error_code( $exception->get_error_code() );
		}

		wp_safe_redirect( AccountConnectionActions::settings_redirect_url( $notice ) );
		exit;
	}

	/**
	 * Read the OAuth error code from the callback.
	 *
	 * WordPress unsets $_GET['error'] while parsing permalinks, including REST
	 * requests. Fall back to the original query string so a provider or user
	 * cancellation can still be verified.
	 *
	 * @param \WP_REST_Request $request Callback request.
	 * @return string
	 */
	private function callback_error( \WP_REST_Request $request ) {
		$error = $request->get_param( 'error' );

		if ( is_string( $error ) && '' !== $error ) {
			return sanitize_key( $error );
		}

		return sanitize_key( $this->raw_query_value( 'error' ) );
	}

	/**
	 * Read one value from the original request query string.
	 *
	 * @param string $name Query parameter name.
	 * @return string
	 */
	private function raw_query_value( $name ) {
		$candidates = array();

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Values are parsed from the query string and sanitized by the caller.
		if ( ! empty( $_SERVER['QUERY_STRING'] ) && is_string( $_SERVER['QUERY_STRING'] ) ) {
			$candidates[] = wp_unslash( $_SERVER['QUERY_STRING'] );
		}

		if ( ! empty( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ) {
			$request_uri = wp_unslash( $_SERVER['REQUEST_URI'] );
			$query_pos   = strpos( $request_uri, '?' );

			if ( false !== $query_pos ) {
				$candidates[] = substr( $request_uri, $query_pos + 1 );
			}
		}
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		foreach ( $candidates as $query ) {
			$params = array();
			parse_str( $query, $params );

			if ( isset( $params[ $name ] ) && is_string( $params[ $name ] ) ) {
				return $params[ $name ];
			}
		}

		return '';
	}
}
