<?php
/**
 * Postal Server Logger
 *
 * Manages the mail log database table and provides query/stats methods.
 *
 * @package PostalServer
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Postal_Logger {

    /**
     * Get the full table name including WordPress prefix.
     *
     * @return string
     */
    public static function get_table_name() {
        global $wpdb;

        return $wpdb->prefix . 'postal_logs';
    }

    /**
     * Create or update the log table.
     *
     * @return void
     */
    public static function create_table() {
        global $wpdb;

        $table_name      = self::get_table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table_name} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            postal_message_id varchar(255) DEFAULT '' NOT NULL,
            postal_id bigint(20) DEFAULT 0 NOT NULL,
            postal_token varchar(100) DEFAULT '' NOT NULL,
            to_email text NOT NULL,
            from_email varchar(255) DEFAULT '' NOT NULL,
            subject text NOT NULL,
            status varchar(20) DEFAULT 'pending' NOT NULL,
            error_message text DEFAULT '' NOT NULL,
            response_data longtext DEFAULT '' NOT NULL,
            source varchar(100) DEFAULT '' NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY created_at (created_at),
            KEY postal_message_id (postal_message_id(191))
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        Postal_Helpers::update_option( 'db_version', POSTAL_DB_VERSION );
    }

    /**
     * Insert a log entry.
     *
     * @param array $data {
     *     Log data.
     *
     *     @type string $postal_message_id Postal message ID.
     *     @type int    $postal_id         Postal numeric ID.
     *     @type string $postal_token      Postal token.
     *     @type string $to_email          Recipient(s).
     *     @type string $from_email        Sender.
     *     @type string $subject           Subject.
     *     @type string $status            Status (sent, failed, delivered, bounced).
     *     @type string $error_message     Error details.
     *     @type string $response_data     Full JSON response.
     *     @type string $source            Origin (e.g. wp_mail, test, plugin-name).
     * }
     * @return int|false The log entry ID or false on failure.
     */
    public static function log( $data ) {
        global $wpdb;

        if ( ! Postal_Helpers::is_logging_enabled() ) {
            return false;
        }

        $defaults = array(
            'postal_message_id' => '',
            'postal_id'         => 0,
            'postal_token'      => '',
            'to_email'          => '',
            'from_email'        => '',
            'subject'           => '',
            'status'            => 'pending',
            'error_message'     => '',
            'response_data'     => '',
            'source'            => 'wp_mail',
            'created_at'        => current_time( 'mysql' ),
        );

        $data = wp_parse_args( $data, $defaults );

        $result = $wpdb->insert(
            self::get_table_name(),
            array(
                'postal_message_id' => sanitize_text_field( $data['postal_message_id'] ),
                'postal_id'         => intval( $data['postal_id'] ),
                'postal_token'      => sanitize_text_field( $data['postal_token'] ),
                'to_email'          => sanitize_text_field( $data['to_email'] ),
                'from_email'        => sanitize_email( $data['from_email'] ),
                'subject'           => sanitize_text_field( $data['subject'] ),
                'status'            => sanitize_key( $data['status'] ),
                'error_message'     => sanitize_textarea_field( $data['error_message'] ),
                'response_data'     => $data['response_data'],
                'source'            => sanitize_text_field( $data['source'] ),
                'created_at'        => $data['created_at'],
            ),
            array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        return false !== $result ? $wpdb->insert_id : false;
    }

    /**
     * Query log entries with pagination, filtering, and search.
     *
     * @param array $args {
     *     Query arguments.
     *
     *     @type int    $per_page Number of items per page. Default 20.
     *     @type int    $page     Current page. Default 1.
     *     @type string $status   Filter by status. Default empty (all).
     *     @type string $search   Search in to_email and subject. Default empty.
     *     @type string $orderby  Column to order by. Default 'created_at'.
     *     @type string $order    ASC or DESC. Default 'DESC'.
     *     @type string $date_from Filter from date. Default empty.
     *     @type string $date_to   Filter to date. Default empty.
     * }
     * @return array {
     *     @type array $items       The log entries.
     *     @type int   $total_items Total matching entries.
     *     @type int   $total_pages Total pages.
     * }
     */
    public static function get_logs( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'per_page'  => 20,
            'page'      => 1,
            'status'    => '',
            'search'    => '',
            'orderby'   => 'created_at',
            'order'     => 'DESC',
            'date_from' => '',
            'date_to'   => '',
        );

        $args  = wp_parse_args( $args, $defaults );
        $table = self::get_table_name();

        // Build WHERE clauses.
        $where  = array( '1=1' );
        $values = array();

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'status = %s';
            $values[] = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $search   = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[]  = '(to_email LIKE %s OR subject LIKE %s OR from_email LIKE %s)';
            $values[] = $search;
            $values[] = $search;
            $values[] = $search;
        }

        if ( ! empty( $args['date_from'] ) ) {
            $where[]  = 'created_at >= %s';
            $values[] = $args['date_from'] . ' 00:00:00';
        }

        if ( ! empty( $args['date_to'] ) ) {
            $where[]  = 'created_at <= %s';
            $values[] = $args['date_to'] . ' 23:59:59';
        }

        $where_sql = implode( ' AND ', $where );

        // Sanitize orderby.
        $allowed_orderby = array( 'id', 'to_email', 'from_email', 'subject', 'status', 'created_at' );
        $orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
        $order           = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

        // Count total.
        $count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
        if ( ! empty( $values ) ) {
            $count_sql = $wpdb->prepare( $count_sql, $values );
        }
        $total_items = (int) $wpdb->get_var( $count_sql );

        // Fetch items.
        $per_page = max( 1, intval( $args['per_page'] ) );
        $page     = max( 1, intval( $args['page'] ) );
        $offset   = ( $page - 1 ) * $per_page;

        $query = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";

        $query_values   = array_merge( $values, array( $per_page, $offset ) );
        $prepared_query = $wpdb->prepare( $query, $query_values );
        $items          = $wpdb->get_results( $prepared_query, ARRAY_A );

        return array(
            'items'       => $items ?: array(),
            'total_items' => $total_items,
            'total_pages' => ceil( $total_items / $per_page ),
        );
    }

    /**
     * Get a single log entry.
     *
     * @param int $id The log entry ID.
     * @return array|null
     */
    public static function get_log( $id ) {
        global $wpdb;

        $table = self::get_table_name();

        return $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ),
            ARRAY_A
        );
    }

    /**
     * Delete a single log entry.
     *
     * @param int $id The log entry ID.
     * @return bool
     */
    public static function delete_log( $id ) {
        global $wpdb;

        return false !== $wpdb->delete(
            self::get_table_name(),
            array( 'id' => (int) $id ),
            array( '%d' )
        );
    }

    /**
     * Delete multiple log entries.
     *
     * @param array $ids Array of log entry IDs.
     * @return int Number of deleted rows.
     */
    public static function delete_logs( $ids ) {
        global $wpdb;

        if ( empty( $ids ) ) {
            return 0;
        }

        $ids         = array_map( 'intval', $ids );
        $table       = self::get_table_name();
        $placeholder = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

        return $wpdb->query(
            $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ({$placeholder})", $ids )
        );
    }

    /**
     * Delete logs older than a certain number of days.
     *
     * @param int $days Number of days to retain.
     * @return int Number of deleted rows.
     */
    public static function delete_old_logs( $days ) {
        global $wpdb;

        $table    = self::get_table_name();
        $cutoff   = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );

        return $wpdb->query(
            $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff )
        );
    }

    /**
     * Get aggregate statistics for the dashboard.
     *
     * @param string $period 'today', '7days', '30days', 'all'. Default 'all'.
     * @return array {
     *     @type int   $total      Total emails.
     *     @type int   $sent       Sent count.
     *     @type int   $failed     Failed count.
     *     @type int   $delivered  Delivered count.
     *     @type int   $bounced    Bounced count.
     *     @type float $success_rate Success percentage.
     * }
     */
    public static function get_stats( $period = 'all' ) {
        global $wpdb;

        $table = self::get_table_name();
        $where = '1=1';

        switch ( $period ) {
            case 'today':
                $where = $wpdb->prepare( 'DATE(created_at) = %s', current_time( 'Y-m-d' ) );
                break;
            case '7days':
                $where = $wpdb->prepare( 'created_at >= %s', gmdate( 'Y-m-d H:i:s', strtotime( '-7 days' ) ) );
                break;
            case '30days':
                $where = $wpdb->prepare( 'created_at >= %s', gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) ) );
                break;
        }

        $results = $wpdb->get_results(
            "SELECT status, COUNT(*) as count FROM {$table} WHERE {$where} GROUP BY status",
            ARRAY_A
        );

        $stats = array(
            'total'        => 0,
            'sent'         => 0,
            'failed'       => 0,
            'delivered'    => 0,
            'bounced'      => 0,
            'success_rate' => 0,
        );

        foreach ( $results as $row ) {
            $count = (int) $row['count'];
            $stats['total'] += $count;

            if ( isset( $stats[ $row['status'] ] ) ) {
                $stats[ $row['status'] ] = $count;
            }
        }

        if ( $stats['total'] > 0 ) {
            $successful          = $stats['sent'] + $stats['delivered'];
            $stats['success_rate'] = round( ( $successful / $stats['total'] ) * 100, 1 );
        }

        return $stats;
    }

    /**
     * Get daily send counts for the last N days (for charts).
     *
     * @param int $days Number of days to look back. Default 30.
     * @return array Array of {date, sent, failed, total} entries.
     */
    public static function get_daily_stats( $days = 30 ) {
        global $wpdb;

        $table  = self::get_table_name();
        $cutoff = gmdate( 'Y-m-d', strtotime( "-{$days} days" ) );

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DATE(created_at) as date,
                    SUM(CASE WHEN status IN ('sent','delivered') THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                    COUNT(*) as total
                FROM {$table}
                WHERE DATE(created_at) >= %s
                GROUP BY DATE(created_at)
                ORDER BY DATE(created_at) ASC",
                $cutoff
            ),
            ARRAY_A
        );

        // Fill in gaps for days with no data.
        $filled = array();
        $period = new DatePeriod(
            new DateTime( $cutoff ),
            new DateInterval( 'P1D' ),
            new DateTime( 'tomorrow' )
        );

        $data_by_date = array();
        foreach ( $results as $row ) {
            $data_by_date[ $row['date'] ] = $row;
        }

        foreach ( $period as $date ) {
            $d = $date->format( 'Y-m-d' );
            if ( isset( $data_by_date[ $d ] ) ) {
                $filled[] = array(
                    'date'   => $d,
                    'sent'   => (int) $data_by_date[ $d ]['sent'],
                    'failed' => (int) $data_by_date[ $d ]['failed'],
                    'total'  => (int) $data_by_date[ $d ]['total'],
                );
            } else {
                $filled[] = array(
                    'date'   => $d,
                    'sent'   => 0,
                    'failed' => 0,
                    'total'  => 0,
                );
            }
        }

        return $filled;
    }

    /**
     * Get recent log entries.
     *
     * @param int $limit Number of entries. Default 10.
     * @return array
     */
    public static function get_recent( $limit = 10 ) {
        global $wpdb;

        $table = self::get_table_name();

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d",
                $limit
            ),
            ARRAY_A
        ) ?: array();
    }

    /**
     * Drop the log table (used on uninstall).
     *
     * @return void
     */
    public static function drop_table() {
        global $wpdb;

        $table = self::get_table_name();
        $wpdb->query( "DROP TABLE IF EXISTS {$table}" );
    }
}
