<?php
/**
 * Fashinola uninstall cleanup.
 *
 * Settings are kept while the plugin is deactivated and removed only when
 * the plugin is deleted from WordPress.
 *
 * @package Fashinola
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Define the plugin path independently of the main plugin file.
if ( ! defined( 'FASHINOLA_PATH' ) ) {
    define( 'FASHINOLA_PATH', plugin_dir_path( __FILE__ ) );
}

require_once FASHINOLA_PATH . 'src/Autoloader.php';

Fashinola\Autoloader::register();

delete_option( 'fashinola_settings' );
delete_option( 'fashinola_needs_api_registration' );
delete_option( 'fashinola_register_last_error' );
delete_option( 'fashinola_plugin_installation_linked' );
delete_option( 'fashinola_generation_storage_version' );
delete_option( 'fashinola_generation_result_dedupe_version' );
delete_option( 'fashinola_account_connection' );
delete_option( 'fashinola_connection_pending' );
delete_option( 'fashinola_connection_exchange_lock' );
delete_option( 'fashinola_connection_exchange_lock_at' );
delete_option( 'fashinola_connection_replay_guard' );
delete_transient( 'fashinola_register_backoff' );
delete_transient( 'fashinola_connection_status' );
delete_transient( 'fashinola_resume_generation_polls' );

Fashinola\Generations\GenerationRepository::delete_all();
