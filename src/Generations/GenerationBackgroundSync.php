<?php
/**
 * Background status polling for in-flight Virtual Try-On generations.
 *
 * Uses WooCommerce Action Scheduler when available, with WP-Cron as fallback so
 * generations keep syncing after the try-on modal is closed.
 *
 * @package Fashinola
 */

namespace Fashinola\Generations;

use Fashinola\Rest\ServiceContainer;

defined( 'ABSPATH' ) || exit;

/**
 * Schedules and runs deferred generation status refresh jobs.
 */
class GenerationBackgroundSync {

	/**
	 * Action Scheduler / WP-Cron hook name.
	 */
	const HOOK = 'fashinola_refresh_generation';

	/**
	 * Action Scheduler group.
	 */
	const GROUP = 'fashinola';

	/**
	 * Seconds between background polls.
	 */
	const POLL_DELAY = 15;

	/**
	 * Give up on generations stuck longer than this (seconds).
	 */
	const MAX_AGE = 2 * HOUR_IN_SECONDS;

	/**
	 * Register handlers.
	 *
	 * @return void
	 */
	public function register() {
		add_action( self::HOOK, array( $this, 'run' ), 10, 1 );
		add_action( 'init', array( $this, 'resume_pending_generations' ), 20 );
	}

	/**
	 * Queue the next background refresh for a generation.
	 *
	 * @param int $generation_id Local generation post ID.
	 * @return void
	 */
	public function schedule( $generation_id ) {
		$generation_id = absint( $generation_id );

		if ( $generation_id <= 0 ) {
			return;
		}

		if ( $this->has_pending_schedule( $generation_id ) ) {
			return;
		}

		$when = time() + self::POLL_DELAY;

		if ( $this->action_scheduler_available() ) {
			as_schedule_single_action(
				$when,
				self::HOOK,
				array( $generation_id ),
				self::GROUP
			);
			return;
		}

		if ( ! wp_next_scheduled( self::HOOK, array( $generation_id ) ) ) {
			wp_schedule_single_event( $when, self::HOOK, array( $generation_id ), true );
		}
	}

	/**
	 * Clear scheduled refresh jobs for a generation.
	 *
	 * @param int $generation_id Local generation post ID.
	 * @return void
	 */
	public function unschedule( $generation_id ) {
		$generation_id = absint( $generation_id );
		$args          = array( $generation_id );

		if ( $this->action_scheduler_available() && function_exists( 'as_unschedule_action' ) ) {
			as_unschedule_action( self::HOOK, $args, self::GROUP );
		}

		wp_clear_scheduled_hook( self::HOOK, $args );
	}

	/**
	 * Remove all plugin refresh actions (plugin deactivation).
	 *
	 * @return void
	 */
	public static function deactivation_cleanup() {
		wp_unschedule_hook( self::HOOK );

		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::HOOK, null, self::GROUP );
		}
	}

	/**
	 * Poll the external API once and reschedule while the generation is in progress.
	 *
	 * @param int $generation_id Local generation post ID.
	 * @return void
	 */
	public function run( $generation_id ) {
		$generation_id = absint( $generation_id );

		if ( $generation_id <= 0 ) {
			return;
		}

		$repository = new GenerationRepository();
		$generation = $repository->find( $generation_id );

		if ( null === $generation ) {
			$this->unschedule( $generation_id );
			return;
		}

		if ( ! GenerationStatus::should_poll( $generation->get_status() ) ) {
			$this->unschedule( $generation_id );
			return;
		}

		if ( $this->is_expired( $generation ) ) {
			$repository->update(
				$generation_id,
				array(
					'status'        => GenerationStatus::FAILED,
					'error_message' => __( 'Virtual Try-On timed out while waiting for the result. Try again or check Generations for details.', 'fashinola' ),
				)
			);
			$this->unschedule( $generation_id );
			return;
		}

		$result = ServiceContainer::generation_service()->refresh_without_auth( $generation_id );

		if ( is_wp_error( $result ) ) {
			$this->schedule( $generation_id );
			return;
		}

		if ( GenerationStatus::should_poll( $result->get_status() ) ) {
			$this->schedule( $generation_id );
			return;
		}

		$this->unschedule( $generation_id );
	}

	/**
	 * Re-queue background polling for generations left in a non-terminal state.
	 *
	 * @return void
	 */
	public function resume_pending_generations() {
		if ( get_transient( 'fashinola_resume_generation_polls' ) ) {
			return;
		}

		set_transient( 'fashinola_resume_generation_polls', 1, 5 * MINUTE_IN_SECONDS );

		$repository = new GenerationRepository();

		foreach ( $repository->list_in_progress() as $generation ) {
			$this->schedule( $generation->get_id() );
		}
	}

	/**
	 * @param int $generation_id Generation ID.
	 * @return bool
	 */
	private function has_pending_schedule( $generation_id ) {
		$args = array( $generation_id );

		if ( $this->action_scheduler_available() ) {
			if ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( self::HOOK, $args, self::GROUP ) ) {
				return true;
			}

			if ( function_exists( 'as_get_scheduled_actions' ) ) {
				$ids = as_get_scheduled_actions(
					array(
						'hook'     => self::HOOK,
						'args'     => $args,
						'group'    => self::GROUP,
						'status'   => 'pending',
						'per_page' => 1,
					),
					'ids'
				);

				return ! empty( $ids );
			}
		}

		return (bool) wp_next_scheduled( self::HOOK, $args );
	}

	/**
	 * @return bool
	 */
	private function action_scheduler_available() {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return false;
		}

		if ( class_exists( '\ActionScheduler' ) && method_exists( '\ActionScheduler', 'is_initialized' ) ) {
			return (bool) \ActionScheduler::is_initialized();
		}

		return did_action( 'action_scheduler_init' ) > 0;
	}

	/**
	 * @param Generation $generation Generation record.
	 * @return bool
	 */
	private function is_expired( Generation $generation ) {
		$created = strtotime( $generation->get_created_at() . ' UTC' );

		if ( false === $created || $created <= 0 ) {
			return false;
		}

		return ( time() - $created ) > self::MAX_AGE;
	}
}
