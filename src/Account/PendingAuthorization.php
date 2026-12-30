<?php
/**
 * Short-lived server-side storage for an in-progress account connection.
 *
 * @package Fashinola
 */

namespace Fashinola\Account;

defined( 'ABSPATH' ) || exit;

/**
 * Stores OAuth state and the PKCE verifier outside autoloaded options.
 */
class PendingAuthorization {

	const OPTION = 'fashinola_connection_pending';

	const LOCK_OPTION = 'fashinola_connection_exchange_lock';

	const LOCK_TIME_OPTION = 'fashinola_connection_exchange_lock_at';

	const REPLAY_OPTION = 'fashinola_connection_replay_guard';

	/**
	 * @param array<string, mixed> $pending Pending authorization values.
	 * @return void
	 */
	public static function store( array $pending ) {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, $pending, '', false );
			return;
		}

		update_option( self::OPTION, $pending, false );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public static function get() {
		$stored = get_option( self::OPTION, false );

		return is_array( $stored ) ? $stored : null;
	}

	/**
	 * @return void
	 */
	public static function delete() {
		delete_option( self::OPTION );
	}

	/**
	 * Mark this state as used and remove the pending verifier.
	 *
	 * @param string $state OAuth state.
	 * @return bool False when this state was already consumed or another exchange holds the lock.
	 */
	public static function consume( $state ) {
		$hash = hash( 'sha256', (string) $state );

		if ( ! self::acquire_lock( $hash ) ) {
			return false;
		}

		$guard = get_option( self::REPLAY_OPTION, array() );

		if ( ! is_array( $guard ) ) {
			$guard = array();
		}

		if ( isset( $guard[ $hash ] ) ) {
			self::release_lock();
			return false;
		}

		$now = time();

		foreach ( $guard as $key => $used_at ) {
			if ( (int) $used_at < ( $now - 86400 ) ) {
				unset( $guard[ $key ] );
			}
		}

		$guard[ $hash ] = $now;
		update_option( self::REPLAY_OPTION, $guard, false );
		self::delete();
		self::release_lock();

		return true;
	}

	/**
	 * @param string $hash State hash.
	 * @return bool
	 */
	private static function acquire_lock( $hash ) {
		if ( add_option( self::LOCK_OPTION, $hash, '', false ) ) {
			update_option( self::LOCK_TIME_OPTION, time(), false );
			return true;
		}

		$locked_at = (int) get_option( self::LOCK_TIME_OPTION, 0 );

		if ( $locked_at > 0 && ( time() - $locked_at ) < 90 ) {
			return false;
		}

		delete_option( self::LOCK_OPTION );
		delete_option( self::LOCK_TIME_OPTION );

		if ( ! add_option( self::LOCK_OPTION, $hash, '', false ) ) {
			return false;
		}

		update_option( self::LOCK_TIME_OPTION, time(), false );

		return true;
	}

	/**
	 * @return void
	 */
	private static function release_lock() {
		delete_option( self::LOCK_OPTION );
		delete_option( self::LOCK_TIME_OPTION );
	}
}
