<?php
/**
 * Rules for merchant-facing credit balance notices.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

defined( 'ABSPATH' ) || exit;

/**
 * Decides when settings and admin UI should warn about credit balance.
 */
class CreditNoticePolicy {

	/**
	 * Show a low-balance heads-up when credits are at or below this value (not at zero).
	 */
	const LOW_BALANCE_THRESHOLD = 10;

	/**
	 * @param mixed $credits Credit count from connection status.
	 * @return int|null
	 */
	public static function normalize_credits( $credits ) {
		if ( ! is_int( $credits ) && ! ( is_string( $credits ) && is_numeric( $credits ) ) ) {
			return null;
		}

		return max( 0, (int) $credits );
	}

	/**
	 * @param string   $state   Connection state slug.
	 * @param int|null $credits Available credits.
	 * @return bool
	 */
	public static function should_show_no_credits_notice( $state, $credits ) {
		if ( 'connected' !== $state || null === $credits || 0 !== $credits ) {
			return false;
		}

		return true;
	}

	/**
	 * @param string   $state   Connection state slug.
	 * @param int|null $credits Available credits.
	 * @return bool
	 */
	public static function should_show_low_balance_notice( $state, $credits ) {
		if ( 'connected' !== $state || null === $credits ) {
			return false;
		}

		return $credits > 0 && $credits <= self::LOW_BALANCE_THRESHOLD;
	}

	/**
	 * @param string $state Connection state slug.
	 * @return bool
	 */
	public static function should_show_pricing_cta_for_subscription( $state ) {
		return 'subscription_inactive' === $state;
	}
}
