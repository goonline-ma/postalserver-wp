<?php
/**
 * Postal Server Helpers
 *
 * Static utility class providing shared helper methods used throughout the plugin.
 *
 * @package PostalServer
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Postal_Helpers {

    /**
     * Get a plugin option.
     *
     * @param string $key     Option key (without the 'postal_' prefix).
     * @param mixed  $default Default value.
     * @return mixed
     */
    public static function get_option( $key, $default = '' ) {
        return get_option( 'postal_' . $key, $default );
    }

    /**
     * Update a plugin option.
     *
     * @param string $key   Option key (without the 'postal_' prefix).
     * @param mixed  $value Option value.
     * @return bool
     */
    public static function update_option( $key, $value ) {
        return update_option( 'postal_' . $key, $value );
    }

    /**
     * Delete a plugin option.
     *
     * @param string $key Option key (without the 'postal_' prefix).
     * @return bool
     */
    public static function delete_option( $key ) {
        return delete_option( 'postal_' . $key );
    }

    /**
     * Check whether the plugin is fully configured.
     *
     * @return bool
     */
    public static function is_configured() {
        $url = self::get_option( 'server_url' );
        $key = self::get_option( 'api_key' );

        return ! empty( $url ) && ! empty( $key );
    }

    /**
     * Check whether the mail override is enabled.
     *
     * @return bool
     */
    public static function is_enabled() {
        return self::is_configured() && self::get_option( 'enabled', '1' ) === '1';
    }

    /**
     * Check whether logging is enabled.
     *
     * @return bool
     */
    public static function is_logging_enabled() {
        return self::get_option( 'logging_enabled', '1' ) === '1';
    }

    /**
     * Sanitize and normalize a Postal Server URL.
     *
     * @param string $url The raw URL input.
     * @return string
     */
    public static function sanitize_server_url( $url ) {
        $url = esc_url_raw( trim( $url ) );
        $url = untrailingslashit( $url );

        return $url;
    }

    /**
     * Get the full API endpoint URL.
     *
     * @param string $endpoint The API endpoint path (e.g. '/api/v1/send/message').
     * @return string
     */
    public static function get_api_url( $endpoint ) {
        $base = self::get_option( 'server_url' );
        $base = untrailingslashit( $base );

        return $base . $endpoint;
    }

    /**
     * Format a datetime string for display using WordPress settings.
     *
     * @param string $datetime MySQL datetime string.
     * @return string
     */
    public static function format_date( $datetime ) {
        if ( empty( $datetime ) ) {
            return '—';
        }

        $timestamp = strtotime( $datetime );
        $format    = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

        return date_i18n( $format, $timestamp );
    }

    /**
     * Format a relative time string (e.g. "2 hours ago").
     *
     * @param string $datetime MySQL datetime string.
     * @return string
     */
    public static function time_ago( $datetime ) {
        if ( empty( $datetime ) ) {
            return '—';
        }

        $timestamp = strtotime( $datetime );

        return human_time_diff( $timestamp, time() ) . ' ' . __( 'ago', 'postal-server' );
    }

    /**
     * Render a status badge HTML element.
     *
     * @param string $status The status string.
     * @return string HTML markup for the badge.
     */
    public static function get_status_badge( $status ) {
        $labels = array(
            'sent'      => __( 'Sent', 'postal-server' ),
            'delivered' => __( 'Delivered', 'postal-server' ),
            'failed'    => __( 'Failed', 'postal-server' ),
            'bounced'   => __( 'Bounced', 'postal-server' ),
            'pending'   => __( 'Pending', 'postal-server' ),
        );

        $label = isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( $status );

        return sprintf(
            '<span class="postal-badge postal-badge--%s">%s</span>',
            esc_attr( $status ),
            esc_html( $label )
        );
    }

    /**
     * Get all plugin option keys for cleanup.
     *
     * @return array
     */
    public static function get_all_option_keys() {
        return array(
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
    }

    /**
     * Truncate a string with an ellipsis.
     *
     * @param string $string The string to truncate.
     * @param int    $length Maximum length.
     * @return string
     */
    public static function truncate( $string, $length = 50 ) {
        if ( mb_strlen( $string ) <= $length ) {
            return $string;
        }

        return mb_substr( $string, 0, $length ) . '…';
    }

    /**
     * Get the admin page URL for a plugin page.
     *
     * @param string $page   The page slug.
     * @param array  $params Additional query parameters.
     * @return string
     */
    public static function admin_url( $page = 'postal-server', $params = array() ) {
        $params['page'] = $page;

        return add_query_arg( $params, admin_url( 'admin.php' ) );
    }
}
