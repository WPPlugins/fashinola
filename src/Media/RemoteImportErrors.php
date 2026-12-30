<?php
/**
 * Maps remote HTTP/import failures to merchant-friendly messages.
 *
 * @package Fashinola
 */

namespace Fashinola\Media;

defined( 'ABSPATH' ) || exit;

/**
 * Turns wp_remote_* and download_url failures into clear, non-technical copy.
 */
class RemoteImportErrors {

	/**
	 * Build a WP_Error for a failed remote image request.
	 *
	 * @param string               $error_code Plugin error code.
	 * @param int                  $status     Suggested REST HTTP status.
	 * @param \WP_Error|array|null $response   WP_Error or HTTP response array.
	 * @param string               $phase      Either "verify" or "download".
	 * @return \WP_Error
	 */
	public static function from_http_failure( $error_code, $status, $response, $phase = 'download' ) {
		if ( $response instanceof \WP_Error ) {
			return new \WP_Error(
				$error_code,
				self::message_from_wp_error( $response, $phase ),
				array(
					'status' => $status,
					'reason' => self::reason_from_wp_error( $response ),
				)
			);
		}

		$http_code = 0;

		if ( is_array( $response ) ) {
			$http_code = (int) wp_remote_retrieve_response_code( $response );
		}

		return new \WP_Error(
			$error_code,
			self::message_from_status_code( $http_code, $phase ),
			array(
				'status'      => $status,
				'http_status' => $http_code,
				'reason'      => self::reason_from_status_code( $http_code ),
			)
		);
	}

	/**
	 * Build a WP_Error from download_url()'s WP_Error wrapper.
	 *
	 * @param \WP_Error $error download_url() failure.
	 * @return \WP_Error
	 */
	public static function from_download_url_error( \WP_Error $error ) {
		$data      = $error->get_error_data();
		$http_code = is_array( $data ) && isset( $data['code'] ) ? (int) $data['code'] : 0;

		if ( $http_code >= 400 ) {
			return new \WP_Error(
				'fashinola_remote_download_failed',
				self::message_from_status_code( $http_code, 'download' ),
				array(
					'status'      => 400,
					'http_status' => $http_code,
					'reason'      => self::reason_from_status_code( $http_code ),
				)
			);
		}

		return new \WP_Error(
			'fashinola_remote_download_failed',
			self::message_from_wp_error( $error, 'download' ),
			array(
				'status' => 400,
				'reason' => self::reason_from_wp_error( $error ),
			)
		);
	}

	/**
	 * @param int    $http_code HTTP status.
	 * @param string $phase     verify|download.
	 * @return string
	 */
	public static function message_from_status_code( $http_code, $phase = 'download' ) {
		$reason = self::reason_from_status_code( $http_code );

		switch ( $reason ) {
			case 'not_found':
				return __( 'That image URL was not found. Check the link or choose another product image.', 'fashinola' );

			case 'forbidden':
				return __( 'The image host blocked this server from downloading the file (hotlink or access restriction). Upload the image to your Media Library or pick an image already stored on this site.', 'fashinola' );

			case 'unauthorized':
				return __( 'The image host requires authentication and does not allow public downloads. Upload the image manually or use a publicly accessible URL.', 'fashinola' );

			case 'rate_limited':
				return __( 'The image host is temporarily limiting requests. Wait a moment and try again, or upload the image from your computer.', 'fashinola' );

			case 'server_error':
				return __( 'The image host returned a server error. Try again later or upload the image from your computer.', 'fashinola' );

			case 'client_error':
				return __( 'The image host rejected the download request. Use a direct image URL or upload the file to your Media Library.', 'fashinola' );
		}

		if ( 'verify' === $phase ) {
			return __( 'Could not reach the image URL from this site. Check the link, your server outbound access, or upload the image manually.', 'fashinola' );
		}

		return __( 'Could not download the image from that URL. If the image opens in your browser, the host may block server-side imports—upload it to the Media Library instead.', 'fashinola' );
	}

	/**
	 * @param \WP_Error $error   Transport error.
	 * @param string    $phase   verify|download.
	 * @return string
	 */
	public static function message_from_wp_error( \WP_Error $error, $phase = 'download' ) {
		$reason = self::reason_from_wp_error( $error );

		switch ( $reason ) {
			case 'timeout':
				return __( 'The connection to the image host timed out. Try again or upload the image from your computer.', 'fashinola' );

			case 'ssl':
				return __( 'Could not establish a secure connection to the image host. Check the URL or upload the image manually.', 'fashinola' );

			case 'dns':
				return __( 'The image host could not be resolved. Check the URL spelling or upload the image manually.', 'fashinola' );

			case 'connection':
				return __( 'This site could not connect to the image host. Check firewall or hosting outbound rules, or upload the image manually.', 'fashinola' );
		}

		return self::message_from_status_code( 0, $phase );
	}

	/**
	 * @param int $http_code HTTP status code.
	 * @return string Machine-readable reason slug.
	 */
	public static function reason_from_status_code( $http_code ) {
		$http_code = (int) $http_code;

		if ( 404 === $http_code ) {
			return 'not_found';
		}

		if ( 401 === $http_code || 407 === $http_code ) {
			return 'unauthorized';
		}

		if ( 403 === $http_code ) {
			return 'forbidden';
		}

		if ( 429 === $http_code ) {
			return 'rate_limited';
		}

		if ( $http_code >= 500 && $http_code <= 599 ) {
			return 'server_error';
		}

		if ( $http_code >= 400 && $http_code <= 499 ) {
			return 'client_error';
		}

		return 'unknown';
	}

	/**
	 * @param \WP_Error $error Transport-layer error.
	 * @return string Machine-readable reason slug.
	 */
	public static function reason_from_wp_error( \WP_Error $error ) {
		$message = strtolower( (string) $error->get_error_message() );

		if ( false !== strpos( $message, 'timed out' ) || false !== strpos( $message, 'timeout' ) ) {
			return 'timeout';
		}

		if ( false !== strpos( $message, 'ssl' ) || false !== strpos( $message, 'certificate' ) ) {
			return 'ssl';
		}

		if ( false !== strpos( $message, 'could not resolve' ) || false !== strpos( $message, 'name or service not known' ) ) {
			return 'dns';
		}

		if ( false !== strpos( $message, 'connection refused' ) || false !== strpos( $message, 'failed to connect' ) ) {
			return 'connection';
		}

		return 'unknown';
	}

	/**
	 * Whether a failed HEAD should not block a GET attempt.
	 *
	 * Some hosts disable HEAD or return errors only for HEAD while GET still works.
	 *
	 * @param \WP_Error|array $head HEAD response.
	 * @return bool
	 */
	public static function should_attempt_download_after_head_failure( $head ) {
		if ( $head instanceof \WP_Error ) {
			return true;
		}

		if ( ! is_array( $head ) ) {
			return true;
		}

		$code = (int) wp_remote_retrieve_response_code( $head );

		if ( 0 === $code ) {
			return true;
		}

		if ( in_array( $code, array( 405, 501 ), true ) ) {
			return true;
		}

		return false;
	}
}
