<?php
/**
 * Fetches spendable credits and per-generation cost from the Fashinola API.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

use Fashinola\Account\ConnectionStatus;
use Fashinola\Api\ApiException;
use Fashinola\Api\ConnectionClient;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only billing snapshot for the product try-on UI.
 */
class BillingQuoteService {

	/**
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function get_quote() {
		$connection = ConnectionStatus::get( true );
		$state      = isset( $connection['state'] ) ? (string) $connection['state'] : '';

		if ( ! in_array( $state, array( 'connected', 'subscription_inactive', 'api_unavailable' ), true ) ) {
			return new \WP_Error(
				'fashinola_not_connected',
				__( 'Connect your Fashinola account before generating try-ons.', 'fashinola' ),
				array( 'status' => 403 )
			);
		}

		try {
			$payload = ( new ConnectionClient() )->credits();
		} catch ( ApiException $exception ) {
			return $exception->to_wp_error();
		}

		$credits = isset( $payload['credits'] ) && is_array( $payload['credits'] ) ? $payload['credits'] : array();
		$vto     = isset( $payload['virtual_try_on'] ) && is_array( $payload['virtual_try_on'] ) ? $payload['virtual_try_on'] : array();

		$remaining = isset( $credits['remaining'] ) && is_numeric( $credits['remaining'] )
			? max( 0, (int) $credits['remaining'] )
			: null;

		$spendable = null;
		if ( isset( $credits['spendable'] ) && is_numeric( $credits['spendable'] ) ) {
			$spendable = max( 0, (int) $credits['spendable'] );
		} elseif ( isset( $credits['available'] ) && is_numeric( $credits['available'] ) ) {
			$spendable = max( 0, (int) $credits['available'] );
		}

		$reserved = isset( $credits['reserved'] ) && is_numeric( $credits['reserved'] )
			? max( 0, (int) $credits['reserved'] )
			: 0;

		if ( null === $remaining && null !== $spendable ) {
			$remaining = $spendable + $reserved;
		}

		$cost = isset( $vto['credit_cost'] ) && is_numeric( $vto['credit_cost'] )
			? max( 0, (int) $vto['credit_cost'] )
			: 0;

		return array(
			'spendable_credits'   => $spendable,
			'remaining_credits'   => $remaining,
			'reserved_credits'    => $reserved,
			'generation_cost'     => $cost,
			'billing_type_hint'   => ( null !== $spendable && $cost > 0 && $spendable >= $cost ) ? 'credits' : 'unknown',
			'can_afford'          => null === $spendable || 0 === $cost ? null : ( $spendable >= $cost ),
		);
	}
}
