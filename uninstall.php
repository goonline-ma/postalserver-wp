<?php
/**
 * Uninstall handler for Postal Server plugin.
 *
 * Removes all plugin data including options, database tables, and transients.
 *
 * @package PostalServer
 */

// Abort if not called from WordPress uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// ─── Delete All Options ─────────────────────────────────────────────────────

$options = array(
    'postal_server_url',
    'postal_api_key',
    'postal_from_email',
    'postal_from_name',
    'postal_enabled',
    'postal_logging_enabled',
    'postal_log_retention_days',
    'postal_wizard_completed',
    'postal_db_version',
);

foreach ( $options as $option ) {
    delete_option( $option );
}

// ─── Drop the Log Table ─────────────────────────────────────────────────────

$table_name = $wpdb->prefix . 'postal_logs';
$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// ─── Remove Transients ──────────────────────────────────────────────────────

delete_transient( 'postal_activation_redirect' );

// ─── Remove Scheduled Events ────────────────────────────────────────────────

$timestamp = wp_next_scheduled( 'postal_cleanup_logs' );
if ( $timestamp ) {
    wp_unschedule_event( $timestamp, 'postal_cleanup_logs' );
}
