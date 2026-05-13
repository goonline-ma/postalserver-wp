<?php
/**
 * Postal Server AJAX Handlers
 *
 * Handles all AJAX requests for the admin interface.
 *
 * @package PostalServer
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Postal_Ajax {

    /**
     * Register AJAX hooks.
     *
     * @return void
     */
    public static function init() {
        add_action( 'wp_ajax_postal_test_connection', array( __CLASS__, 'test_connection' ) );
        add_action( 'wp_ajax_postal_send_test_email', array( __CLASS__, 'send_test_email' ) );
        add_action( 'wp_ajax_postal_get_log_detail', array( __CLASS__, 'get_log_detail' ) );
        add_action( 'wp_ajax_postal_export_logs', array( __CLASS__, 'export_logs' ) );
    }

    /**
     * Test connection to Postal Server.
     *
     * @return void
     */
    public static function test_connection() {
        check_ajax_referer( 'postal_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'postal-server' ) ) );
        }

        // Use provided values if available (from wizard), otherwise use saved options.
        $server_url = isset( $_POST['server_url'] ) ? esc_url_raw( trim( $_POST['server_url'] ) ) : '';
        $api_key    = isset( $_POST['api_key'] ) ? sanitize_text_field( $_POST['api_key'] ) : '';

        if ( empty( $server_url ) ) {
            $server_url = Postal_Helpers::get_option( 'server_url' );
        }
        if ( empty( $api_key ) ) {
            $api_key = Postal_Helpers::get_option( 'api_key' );
        }

        if ( empty( $server_url ) || empty( $api_key ) ) {
            wp_send_json_error( array(
                'message' => __( 'Please enter both the server URL and API key.', 'postal-server' ),
            ) );
        }

        $api    = new Postal_API( $server_url, $api_key );
        $result = $api->test_connection();

        if ( $result['success'] ) {
            wp_send_json_success( array( 'message' => $result['message'] ) );
        } else {
            wp_send_json_error( array( 'message' => $result['message'] ) );
        }
    }

    /**
     * Send a test email.
     *
     * @return void
     */
    public static function send_test_email() {
        check_ajax_referer( 'postal_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'postal-server' ) ) );
        }

        $to = isset( $_POST['to'] ) ? sanitize_email( $_POST['to'] ) : '';

        if ( empty( $to ) || ! is_email( $to ) ) {
            wp_send_json_error( array(
                'message' => __( 'Please enter a valid email address.', 'postal-server' ),
            ) );
        }

        $site_name = get_option( 'blogname' );
        $subject   = sprintf(
            /* translators: %s: Site name */
            __( '[%s] Postal Server Test Email', 'postal-server' ),
            $site_name
        );

        $headers = array( 'Content-Type: text/html; charset=UTF-8' );

        $body = self::get_test_email_html( $site_name );

        $result = wp_mail( $to, $subject, $body, $headers );

        if ( $result ) {
            wp_send_json_success( array(
                'message' => sprintf(
                    /* translators: %s: Email address */
                    __( 'Test email sent successfully to %s!', 'postal-server' ),
                    $to
                ),
            ) );
        } else {
            wp_send_json_error( array(
                'message' => __( 'Failed to send test email. Please check your logs for details.', 'postal-server' ),
            ) );
        }
    }

    /**
     * Get log entry details for the modal.
     *
     * @return void
     */
    public static function get_log_detail() {
        check_ajax_referer( 'postal_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'postal-server' ) ) );
        }

        $id  = isset( $_POST['log_id'] ) ? intval( $_POST['log_id'] ) : 0;
        $log = Postal_Logger::get_log( $id );

        if ( ! $log ) {
            wp_send_json_error( array( 'message' => __( 'Log entry not found.', 'postal-server' ) ) );
        }

        // Format the response data.
        $response_data = '';
        if ( ! empty( $log['response_data'] ) ) {
            $decoded = json_decode( $log['response_data'], true );
            if ( $decoded ) {
                $response_data = wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
            } else {
                $response_data = $log['response_data'];
            }
        }

        $html = '<div class="postal-detail-grid">';

        $fields = array(
            __( 'Status', 'postal-server' )     => Postal_Helpers::get_status_badge( $log['status'] ),
            __( 'Date', 'postal-server' )        => esc_html( Postal_Helpers::format_date( $log['created_at'] ) ),
            __( 'To', 'postal-server' )          => esc_html( $log['to_email'] ),
            __( 'From', 'postal-server' )        => esc_html( $log['from_email'] ),
            __( 'Subject', 'postal-server' )     => esc_html( $log['subject'] ),
            __( 'Source', 'postal-server' )       => esc_html( $log['source'] ),
            __( 'Postal Message ID', 'postal-server' ) => '<code>' . esc_html( $log['postal_message_id'] ?: '—' ) . '</code>',
            __( 'Postal ID', 'postal-server' )   => '<code>' . esc_html( $log['postal_id'] ?: '—' ) . '</code>',
            __( 'Postal Token', 'postal-server' ) => '<code>' . esc_html( $log['postal_token'] ?: '—' ) . '</code>',
        );

        foreach ( $fields as $label => $value ) {
            $html .= sprintf(
                '<div class="postal-detail-row"><span class="postal-detail-label">%s</span><span class="postal-detail-value">%s</span></div>',
                esc_html( $label ),
                $value
            );
        }

        if ( ! empty( $log['error_message'] ) ) {
            $html .= sprintf(
                '<div class="postal-detail-row postal-detail-row--error"><span class="postal-detail-label">%s</span><span class="postal-detail-value">%s</span></div>',
                esc_html__( 'Error', 'postal-server' ),
                esc_html( $log['error_message'] )
            );
        }

        if ( ! empty( $response_data ) ) {
            $html .= sprintf(
                '<div class="postal-detail-row postal-detail-row--full"><span class="postal-detail-label">%s</span><pre class="postal-detail-code">%s</pre></div>',
                esc_html__( 'API Response', 'postal-server' ),
                esc_html( $response_data )
            );
        }

        $html .= '</div>';

        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * Export logs as CSV.
     *
     * @return void
     */
    public static function export_logs() {
        check_ajax_referer( 'postal_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized.', 'postal-server' ) );
        }

        $args = array(
            'per_page'  => 10000,
            'page'      => 1,
            'status'    => isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '',
            'search'    => isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '',
            'date_from' => isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] ) : '',
            'date_to'   => isset( $_GET['date_to'] ) ? sanitize_text_field( $_GET['date_to'] ) : '',
        );

        $result = Postal_Logger::get_logs( $args );

        $filename = 'postal-server-logs-' . gmdate( 'Y-m-d-His' ) . '.csv';

        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        $output = fopen( 'php://output', 'w' );

        // UTF-8 BOM for Excel compatibility.
        fprintf( $output, "\xEF\xBB\xBF" );

        // Header row.
        fputcsv( $output, array(
            'ID',
            'Date',
            'Status',
            'To',
            'From',
            'Subject',
            'Source',
            'Postal Message ID',
            'Postal ID',
            'Error Message',
        ) );

        // Data rows.
        foreach ( $result['items'] as $log ) {
            fputcsv( $output, array(
                $log['id'],
                $log['created_at'],
                $log['status'],
                $log['to_email'],
                $log['from_email'],
                $log['subject'],
                $log['source'],
                $log['postal_message_id'],
                $log['postal_id'],
                $log['error_message'],
            ) );
        }

        fclose( $output );
        exit;
    }

    /**
     * Generate the test email HTML body.
     *
     * @param string $site_name The site name.
     * @return string
     */
    private static function get_test_email_html( $site_name ) {
        $now = Postal_Helpers::format_date( current_time( 'mysql' ) );

        return '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background-color:#f4f5f7;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;">
<div style="max-width:560px;margin:40px auto;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);">
    <div style="background:linear-gradient(135deg,#3b82f6,#1d4ed8);padding:40px 32px;text-align:center;">
        <h1 style="color:#ffffff;margin:0;font-size:24px;font-weight:600;">✉️ Postal Server</h1>
        <p style="color:rgba(255,255,255,0.85);margin:8px 0 0;font-size:14px;">Test Email</p>
    </div>
    <div style="padding:32px;">
        <h2 style="color:#1e293b;margin:0 0 12px;font-size:20px;">Connection Verified!</h2>
        <p style="color:#475569;line-height:1.6;margin:0 0 20px;">
            This test email confirms that your WordPress site <strong>' . esc_html( $site_name ) . '</strong> is successfully sending emails through the Postal Server API.
        </p>
        <div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;padding:16px;margin:0 0 20px;">
            <p style="color:#0369a1;margin:0;font-size:13px;">
                <strong>Sent at:</strong> ' . esc_html( $now ) . '<br>
                <strong>Plugin:</strong> Postal Server for WordPress v' . esc_html( POSTAL_VERSION ) . '
            </p>
        </div>
        <p style="color:#94a3b8;font-size:12px;margin:0;">
            This is an automated test email. No action is required.
        </p>
    </div>
    <div style="background:#f8fafc;padding:16px 32px;text-align:center;border-top:1px solid #e2e8f0;">
        <p style="color:#94a3b8;font-size:12px;margin:0;">
            Powered by <a href="https://postalserver.io" style="color:#3b82f6;text-decoration:none;">Postal Server</a> · Plugin by <a href="https://goonline.ma" style="color:#3b82f6;text-decoration:none;">goonline.ma</a>
        </p>
    </div>
</div>
</body>
</html>';
    }
}
