<?php
/**
 * Stored Fashinola account snapshot.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

defined( 'ABSPATH' ) || exit;

/**
 * Persists connected account metadata. It is not an entitlement ledger.
 */
class AccountStore {

	const OPTION = 'fashinola_account_connection';

	/**
	 * @return array<string, mixed>
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * @return bool
	 */
	public static function is_connected() {
		$stored = self::get();

		return ! empty( $stored['connected'] );
	}

	/**
	 * @param array<string, mixed> $account Normalized account fields.
	 * @return void
	 */
	public static function save( array $account ) {
		$existing = self::get();

		if ( empty( $account['connected_at'] ) && ! empty( $existing['connected_at'] ) ) {
			$account['connected_at'] = $existing['connected_at'];
		}

		if ( empty( $account['connected_at'] ) ) {
			$account['connected_at'] = gmdate( 'c' );
		}

		$account['connected'] = true;

		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, $account, '', false );
			return;
		}

		update_option( self::OPTION, $account, false );
	}

	/**
	 * Remove cached account data without touching the installation UUID or API token.
	 *
	 * @return void
	 */
	public static function clear() {
		delete_option( self::OPTION );
	}
}
