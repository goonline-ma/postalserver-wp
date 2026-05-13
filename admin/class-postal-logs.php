<?php
/**
 * Postal Server Mail Logs
 *
 * Log viewer using WP_List_Table for browsing, filtering, and managing email logs.
 *
 * @package PostalServer
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Logs list table.
 */
class Postal_Logs_Table extends WP_List_Table {

    /**
     * Constructor.
     */
    public function __construct() {
        parent::__construct( array(
            'singular' => 'postal_log',
            'plural'   => 'postal_logs',
            'ajax'     => false,
        ) );
    }

    /**
     * Define columns.
     *
     * @return array
     */
    public function get_columns() {
        return array(
            'cb'         => '<input type="checkbox" />',
            'status'     => __( 'Status', 'postal-server' ),
            'to_email'   => __( 'To', 'postal-server' ),
            'from_email' => __( 'From', 'postal-server' ),
            'subject'    => __( 'Subject', 'postal-server' ),
            'source'     => __( 'Source', 'postal-server' ),
            'postal_id'  => __( 'Postal ID', 'postal-server' ),
            'created_at' => __( 'Date', 'postal-server' ),
        );
    }

    /**
     * Define sortable columns.
     *
     * @return array
     */
    public function get_sortable_columns() {
        return array(
            'to_email'   => array( 'to_email', false ),
            'status'     => array( 'status', false ),
            'created_at' => array( 'created_at', true ),
        );
    }

    /**
     * Checkbox column.
     *
     * @param array $item The log entry.
     * @return string
     */
    public function column_cb( $item ) {
        return sprintf(
            '<input type="checkbox" name="log_ids[]" value="%d" />',
            $item['id']
        );
    }

    /**
     * Status column.
     *
     * @param array $item The log entry.
     * @return string
     */
    public function column_status( $item ) {
        return Postal_Helpers::get_status_badge( $item['status'] );
    }

    /**
     * To column with row actions.
     *
     * @param array $item The log entry.
     * @return string
     */
    public function column_to_email( $item ) {
        $email = esc_html( Postal_Helpers::truncate( $item['to_email'], 35 ) );

        $actions = array(
            'view'   => sprintf(
                '<a href="#" class="postal-view-details" data-id="%d">%s</a>',
                $item['id'],
                esc_html__( 'View Details', 'postal-server' )
            ),
            'delete' => sprintf(
                '<a href="%s" class="postal-delete-log" onclick="return confirm(postalAdmin.i18n.confirmDelete);">%s</a>',
                wp_nonce_url(
                    add_query_arg( array( 'action' => 'delete', 'log_id' => $item['id'] ), Postal_Helpers::admin_url( 'postal-server-logs' ) ),
                    'postal_delete_log_' . $item['id']
                ),
                esc_html__( 'Delete', 'postal-server' )
            ),
        );

        return $email . $this->row_actions( $actions );
    }

    /**
     * From column.
     *
     * @param array $item The log entry.
     * @return string
     */
    public function column_from_email( $item ) {
        return esc_html( Postal_Helpers::truncate( $item['from_email'], 30 ) );
    }

    /**
     * Subject column.
     *
     * @param array $item The log entry.
     * @return string
     */
    public function column_subject( $item ) {
        return esc_html( Postal_Helpers::truncate( $item['subject'], 45 ) );
    }

    /**
     * Source column.
     *
     * @param array $item The log entry.
     * @return string
     */
    public function column_source( $item ) {
        $source = $item['source'];
        if ( empty( $source ) || 'wordpress' === $source ) {
            return '<span class="postal-source-badge">WordPress</span>';
        }

        // Format "plugin:name" or "theme:name".
        $parts = explode( ':', $source, 2 );
        if ( count( $parts ) === 2 ) {
            return sprintf(
                '<span class="postal-source-badge postal-source-badge--%s" title="%s">%s</span>',
                esc_attr( $parts[0] ),
                esc_attr( $source ),
                esc_html( $parts[1] )
            );
        }

        return '<span class="postal-source-badge">' . esc_html( $source ) . '</span>';
    }

    /**
     * Postal ID column.
     *
     * @param array $item The log entry.
     * @return string
     */
    public function column_postal_id( $item ) {
        if ( empty( $item['postal_id'] ) ) {
            return '<span class="postal-muted">—</span>';
        }

        return '<code>' . esc_html( $item['postal_id'] ) . '</code>';
    }

    /**
     * Date column.
     *
     * @param array $item The log entry.
     * @return string
     */
    public function column_created_at( $item ) {
        return sprintf(
            '<span title="%s">%s</span>',
            esc_attr( Postal_Helpers::format_date( $item['created_at'] ) ),
            esc_html( Postal_Helpers::time_ago( $item['created_at'] ) )
        );
    }

    /**
     * Define bulk actions.
     *
     * @return array
     */
    public function get_bulk_actions() {
        return array(
            'bulk_delete' => __( 'Delete', 'postal-server' ),
        );
    }

    /**
     * Extra table navigation (filters).
     *
     * @param string $which Top or bottom.
     * @return void
     */
    public function extra_tablenav( $which ) {
        if ( 'top' !== $which ) {
            return;
        }

        $current_status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
        $date_from      = isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] ) : '';
        $date_to        = isset( $_GET['date_to'] ) ? sanitize_text_field( $_GET['date_to'] ) : '';
        ?>
        <div class="postal-filters">
            <select name="status" class="postal-filter-select">
                <option value=""><?php esc_html_e( 'All Statuses', 'postal-server' ); ?></option>
                <option value="sent" <?php selected( $current_status, 'sent' ); ?>><?php esc_html_e( 'Sent', 'postal-server' ); ?></option>
                <option value="delivered" <?php selected( $current_status, 'delivered' ); ?>><?php esc_html_e( 'Delivered', 'postal-server' ); ?></option>
                <option value="failed" <?php selected( $current_status, 'failed' ); ?>><?php esc_html_e( 'Failed', 'postal-server' ); ?></option>
                <option value="bounced" <?php selected( $current_status, 'bounced' ); ?>><?php esc_html_e( 'Bounced', 'postal-server' ); ?></option>
            </select>

            <input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>"
                class="postal-filter-date" placeholder="<?php esc_attr_e( 'From date', 'postal-server' ); ?>" />

            <input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>"
                class="postal-filter-date" placeholder="<?php esc_attr_e( 'To date', 'postal-server' ); ?>" />

            <?php submit_button( __( 'Filter', 'postal-server' ), 'postal-btn postal-btn--sm', 'filter_action', false ); ?>

            <button type="button" id="postal-export-csv" class="postal-btn postal-btn--outline postal-btn--sm">
                <span class="dashicons dashicons-download"></span>
                <?php esc_html_e( 'Export CSV', 'postal-server' ); ?>
            </button>
        </div>
        <?php
    }

    /**
     * Prepare items for display.
     *
     * @return void
     */
    public function prepare_items() {
        $per_page = 20;

        $args = array(
            'per_page'  => $per_page,
            'page'      => $this->get_pagenum(),
            'status'    => isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '',
            'search'    => isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '',
            'orderby'   => isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'created_at',
            'order'     => isset( $_GET['order'] ) ? sanitize_key( $_GET['order'] ) : 'DESC',
            'date_from' => isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] ) : '',
            'date_to'   => isset( $_GET['date_to'] ) ? sanitize_text_field( $_GET['date_to'] ) : '',
        );

        $result = Postal_Logger::get_logs( $args );

        $this->items = $result['items'];

        $this->set_pagination_args( array(
            'total_items' => $result['total_items'],
            'per_page'    => $per_page,
            'total_pages' => $result['total_pages'],
        ) );

        $this->_column_headers = array(
            $this->get_columns(),
            array(),
            $this->get_sortable_columns(),
        );
    }

    /**
     * Message for no items.
     *
     * @return void
     */
    public function no_items() {
        esc_html_e( 'No email logs found.', 'postal-server' );
    }
}

/**
 * Logs page controller.
 */
class Postal_Logs {

    /**
     * Render the logs page.
     *
     * @return void
     */
    public static function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Handle single delete action.
        if ( isset( $_GET['action'] ) && 'delete' === $_GET['action'] && isset( $_GET['log_id'] ) ) {
            $log_id = intval( $_GET['log_id'] );
            check_admin_referer( 'postal_delete_log_' . $log_id );
            Postal_Logger::delete_log( $log_id );

            wp_safe_redirect( remove_query_arg( array( 'action', 'log_id', '_wpnonce' ) ) );
            exit;
        }

        // Handle bulk delete action.
        if ( isset( $_POST['action'] ) && 'bulk_delete' === $_POST['action'] && ! empty( $_POST['log_ids'] ) ) {
            check_admin_referer( 'bulk-postal_logs' );
            $ids = array_map( 'intval', $_POST['log_ids'] );
            Postal_Logger::delete_logs( $ids );

            wp_safe_redirect( remove_query_arg( array( 'action', 'log_ids', '_wpnonce' ) ) );
            exit;
        }

        $table = new Postal_Logs_Table();
        $table->prepare_items();
        ?>
        <div class="postal-wrap">
            <div class="postal-header">
                <div class="postal-header__title">
                    <span class="dashicons dashicons-list-view"></span>
                    <h1><?php esc_html_e( 'Mail Logs', 'postal-server' ); ?></h1>
                </div>
            </div>

            <form method="get">
                <input type="hidden" name="page" value="postal-server-logs" />
                <?php
                $table->search_box( __( 'Search Logs', 'postal-server' ), 'postal-log-search' );
                $table->display();
                ?>
            </form>

            <!-- Detail Modal -->
            <div id="postal-log-detail-modal" class="postal-modal" style="display:none;">
                <div class="postal-modal__overlay"></div>
                <div class="postal-modal__content">
                    <div class="postal-modal__header">
                        <h3><?php esc_html_e( 'Email Details', 'postal-server' ); ?></h3>
                        <button type="button" class="postal-modal__close">&times;</button>
                    </div>
                    <div class="postal-modal__body" id="postal-log-detail-body">
                        <div class="postal-loading"><?php esc_html_e( 'Loading…', 'postal-server' ); ?></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
