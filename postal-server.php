<?php
/**
 * Plugin Name: Postal Server
 * Plugin URI:  https://github.com/goonline-ma/postalserver-wp
 * Description: Send all WordPress emails through your Postal Server instance via its HTTP API. Features a setup wizard, connection testing, detailed mail logs, and an analytics dashboard.
 * Version:     1.0.0
 * Author:      goonline.ma
 * Author URI:  https://goonline.ma
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: postal-server
 * Domain Path: /languages
 * Requires at least: 5.7
 * Requires PHP: 7.4
 *
 * @package PostalServer
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ─── Constants ───────────────────────────────────────────────────────────────

define( 'POSTAL_VERSION', '1.0.0' );
define( 'POSTAL_DB_VERSION', '1.0.0' );
define( 'POSTAL_PLUGIN_FILE', __FILE__ );
define( 'POSTAL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'POSTAL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'POSTAL_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// ─── Autoload Classes ───────────────────────────────────────────────────────

require_once POSTAL_PLUGIN_DIR . 'includes/class-postal-helpers.php';
require_once POSTAL_PLUGIN_DIR . 'includes/class-postal-api.php';
require_once POSTAL_PLUGIN_DIR . 'includes/class-postal-logger.php';
require_once POSTAL_PLUGIN_DIR . 'includes/class-postal-mailer.php';

if ( is_admin() ) {
    require_once POSTAL_PLUGIN_DIR . 'admin/class-postal-admin.php';
    require_once POSTAL_PLUGIN_DIR . 'admin/class-postal-wizard.php';
    require_once POSTAL_PLUGIN_DIR . 'admin/class-postal-dashboard.php';
    require_once POSTAL_PLUGIN_DIR . 'admin/class-postal-logs.php';
    require_once POSTAL_PLUGIN_DIR . 'admin/class-postal-ajax.php';
}

// ─── Activation ─────────────────────────────────────────────────────────────

register_activation_hook( __FILE__, 'postal_server_activate' );

/**
 * Plugin activation: create the database table and set a redirect transient.
 *
 * @return void
 */
function postal_server_activate() {
    Postal_Logger::create_table();
    set_transient( 'postal_activation_redirect', true, 30 );

    // Set defaults.
    if ( false === get_option( 'postal_log_retention_days' ) ) {
        update_option( 'postal_log_retention_days', 30 );
    }
}

// ─── Deactivation ───────────────────────────────────────────────────────────

register_deactivation_hook( __FILE__, 'postal_server_deactivate' );

/**
 * Plugin deactivation: clean up transients but preserve data.
 *
 * @return void
 */
function postal_server_deactivate() {
    delete_transient( 'postal_activation_redirect' );

    // Remove the scheduled log cleanup event.
    $timestamp = wp_next_scheduled( 'postal_cleanup_logs' );
    if ( $timestamp ) {
        wp_unschedule_event( $timestamp, 'postal_cleanup_logs' );
    }
}

// ─── Initialize ─────────────────────────────────────────────────────────────

add_action( 'plugins_loaded', 'postal_server_init' );

/**
 * Initialize plugin components after all plugins are loaded.
 *
 * @return void
 */
function postal_server_init() {
    // Load translations.
    load_plugin_textdomain( 'postal-server', false, dirname( POSTAL_PLUGIN_BASENAME ) . '/languages' );

    // Check if database needs update.
    if ( Postal_Helpers::get_option( 'db_version' ) !== POSTAL_DB_VERSION ) {
        Postal_Logger::create_table();
    }

    // Initialize the mail override.
    Postal_Mailer::init();

    // Initialize admin interface.
    if ( is_admin() ) {
        Postal_Admin::init();
        Postal_Ajax::init();
    }
}

// ─── Scheduled Log Cleanup ──────────────────────────────────────────────────

add_action( 'postal_cleanup_logs', 'postal_server_cleanup_logs' );

/**
 * Clean up old log entries based on retention setting.
 *
 * @return void
 */
function postal_server_cleanup_logs() {
    $days = Postal_Helpers::get_option( 'log_retention_days', 30 );
    if ( $days > 0 ) {
        Postal_Logger::delete_old_logs( $days );
    }
}

// Schedule the daily cleanup if not already scheduled.
add_action( 'admin_init', 'postal_server_schedule_cleanup' );

/**
 * Ensure the daily cleanup cron is scheduled.
 *
 * @return void
 */
function postal_server_schedule_cleanup() {
    if ( ! wp_next_scheduled( 'postal_cleanup_logs' ) ) {
        wp_schedule_event( time(), 'daily', 'postal_cleanup_logs' );
    }
}

// ─── Plugin Action Links ────────────────────────────────────────────────────

add_filter( 'plugin_action_links_' . POSTAL_PLUGIN_BASENAME, 'postal_server_action_links' );

/**
 * Add action links to the plugins list page.
 *
 * @param array $links Existing action links.
 * @return array
 */
function postal_server_action_links( $links ) {
    $plugin_links = array(
        '<a href="' . esc_url( Postal_Helpers::admin_url( 'postal-server-settings' ) ) . '">' . esc_html__( 'Settings', 'postal-server' ) . '</a>',
        '<a href="' . esc_url( Postal_Helpers::admin_url( 'postal-server' ) ) . '">' . esc_html__( 'Dashboard', 'postal-server' ) . '</a>',
    );

    return array_merge( $plugin_links, $links );
}
