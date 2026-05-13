<?php
/**
 * Postal Server Admin Controller
 *
 * Orchestrates the admin interface: menus, settings, asset loading, and page routing.
 *
 * @package PostalServer
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Postal_Admin {

    /**
     * Initialize admin hooks.
     *
     * @return void
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
        add_action( 'admin_init', array( __CLASS__, 'maybe_redirect_to_wizard' ) );
    }

    /**
     * Register the admin menu pages.
     *
     * @return void
     */
    public static function register_menu() {
        // Top-level menu.
        add_menu_page(
            __( 'Postal Server', 'postal-server' ),
            __( 'Postal Server', 'postal-server' ),
            'manage_options',
            'postal-server',
            array( 'Postal_Dashboard', 'render' ),
            'dashicons-email-alt',
            58
        );

        // Dashboard (duplicate of top-level to rename the first submenu).
        add_submenu_page(
            'postal-server',
            __( 'Dashboard', 'postal-server' ),
            __( 'Dashboard', 'postal-server' ),
            'manage_options',
            'postal-server',
            array( 'Postal_Dashboard', 'render' )
        );

        // Mail Logs.
        add_submenu_page(
            'postal-server',
            __( 'Mail Logs', 'postal-server' ),
            __( 'Mail Logs', 'postal-server' ),
            'manage_options',
            'postal-server-logs',
            array( 'Postal_Logs', 'render' )
        );

        // Settings.
        add_submenu_page(
            'postal-server',
            __( 'Settings', 'postal-server' ),
            __( 'Settings', 'postal-server' ),
            'manage_options',
            'postal-server-settings',
            array( __CLASS__, 'render_settings' )
        );

        // Setup Wizard (hidden from menu).
        add_submenu_page(
            null,
            __( 'Setup Wizard', 'postal-server' ),
            __( 'Setup Wizard', 'postal-server' ),
            'manage_options',
            'postal-server-wizard',
            array( 'Postal_Wizard', 'render' )
        );
    }

    /**
     * Register plugin settings with the Settings API.
     *
     * @return void
     */
    public static function register_settings() {
        // Register setting group.
        register_setting( 'postal_server_settings', 'postal_server_url', array(
            'type'              => 'string',
            'sanitize_callback' => array( 'Postal_Helpers', 'sanitize_server_url' ),
        ) );

        register_setting( 'postal_server_settings', 'postal_api_key', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ) );

        register_setting( 'postal_server_settings', 'postal_from_email', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_email',
        ) );

        register_setting( 'postal_server_settings', 'postal_from_name', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ) );

        register_setting( 'postal_server_settings', 'postal_enabled', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '1',
        ) );

        register_setting( 'postal_server_settings', 'postal_logging_enabled', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '1',
        ) );

        register_setting( 'postal_server_settings', 'postal_log_retention_days', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 30,
        ) );

        // Connection section.
        add_settings_section(
            'postal_connection',
            __( 'Connection Settings', 'postal-server' ),
            array( __CLASS__, 'render_connection_section' ),
            'postal_server_settings'
        );

        add_settings_field(
            'postal_server_url',
            __( 'Server URL', 'postal-server' ),
            array( __CLASS__, 'render_field_server_url' ),
            'postal_server_settings',
            'postal_connection'
        );

        add_settings_field(
            'postal_api_key',
            __( 'API Key', 'postal-server' ),
            array( __CLASS__, 'render_field_api_key' ),
            'postal_server_settings',
            'postal_connection'
        );

        // Sender section.
        add_settings_section(
            'postal_sender',
            __( 'Default Sender', 'postal-server' ),
            array( __CLASS__, 'render_sender_section' ),
            'postal_server_settings'
        );

        add_settings_field(
            'postal_from_email',
            __( 'From Email', 'postal-server' ),
            array( __CLASS__, 'render_field_from_email' ),
            'postal_server_settings',
            'postal_sender'
        );

        add_settings_field(
            'postal_from_name',
            __( 'From Name', 'postal-server' ),
            array( __CLASS__, 'render_field_from_name' ),
            'postal_server_settings',
            'postal_sender'
        );

        // General section.
        add_settings_section(
            'postal_general',
            __( 'General Settings', 'postal-server' ),
            null,
            'postal_server_settings'
        );

        add_settings_field(
            'postal_enabled',
            __( 'Enable Mail Override', 'postal-server' ),
            array( __CLASS__, 'render_field_enabled' ),
            'postal_server_settings',
            'postal_general'
        );

        add_settings_field(
            'postal_logging_enabled',
            __( 'Enable Logging', 'postal-server' ),
            array( __CLASS__, 'render_field_logging' ),
            'postal_server_settings',
            'postal_general'
        );

        add_settings_field(
            'postal_log_retention_days',
            __( 'Log Retention', 'postal-server' ),
            array( __CLASS__, 'render_field_retention' ),
            'postal_server_settings',
            'postal_general'
        );
    }

    /**
     * Enqueue admin assets only on plugin pages.
     *
     * @param string $hook The current admin page hook.
     * @return void
     */
    public static function enqueue_assets( $hook ) {
        $plugin_pages = array(
            'toplevel_page_postal-server',
            'postal-server_page_postal-server-logs',
            'postal-server_page_postal-server-settings',
            'admin_page_postal-server-wizard',
        );

        if ( ! in_array( $hook, $plugin_pages, true ) ) {
            return;
        }

        wp_enqueue_style(
            'postal-admin',
            POSTAL_PLUGIN_URL . 'assets/css/postal-admin.css',
            array(),
            POSTAL_VERSION
        );

        wp_enqueue_script(
            'postal-admin',
            POSTAL_PLUGIN_URL . 'assets/js/postal-admin.js',
            array( 'jquery' ),
            POSTAL_VERSION,
            true
        );

        wp_localize_script( 'postal-admin', 'postalAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'postal_admin_nonce' ),
            'i18n'    => array(
                'testing'       => __( 'Testing connection…', 'postal-server' ),
                'sending'       => __( 'Sending test email…', 'postal-server' ),
                'success'       => __( 'Success!', 'postal-server' ),
                'error'         => __( 'Error', 'postal-server' ),
                'confirmDelete' => __( 'Are you sure you want to delete this log entry?', 'postal-server' ),
                'confirmBulk'   => __( 'Are you sure you want to delete the selected log entries?', 'postal-server' ),
                'noEmail'       => __( 'Please enter an email address.', 'postal-server' ),
            ),
        ) );
    }

    /**
     * Redirect to the setup wizard on first activation.
     *
     * @return void
     */
    public static function maybe_redirect_to_wizard() {
        if ( ! get_transient( 'postal_activation_redirect' ) ) {
            return;
        }

        delete_transient( 'postal_activation_redirect' );

        // Don't redirect during bulk activations or AJAX.
        if ( wp_doing_ajax() || isset( $_GET['activate-multi'] ) ) {
            return;
        }

        // Only redirect if not yet configured.
        if ( ! Postal_Helpers::is_configured() && Postal_Helpers::get_option( 'wizard_completed' ) !== '1' ) {
            wp_safe_redirect( Postal_Helpers::admin_url( 'postal-server-wizard' ) );
            exit;
        }
    }

    /**
     * Render the settings page.
     *
     * @return void
     */
    public static function render_settings() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Show save confirmation.
        if ( isset( $_GET['settings-updated'] ) ) {
            add_settings_error(
                'postal_messages',
                'postal_updated',
                __( 'Settings saved.', 'postal-server' ),
                'updated'
            );
        }
        ?>
        <div class="postal-wrap">
            <div class="postal-header">
                <div class="postal-header__title">
                    <span class="dashicons dashicons-email-alt"></span>
                    <h1><?php esc_html_e( 'Postal Server Settings', 'postal-server' ); ?></h1>
                </div>
                <div class="postal-header__actions">
                    <button type="button" id="postal-test-connection" class="postal-btn postal-btn--outline">
                        <span class="dashicons dashicons-update"></span>
                        <?php esc_html_e( 'Test Connection', 'postal-server' ); ?>
                    </button>
                </div>
            </div>

            <div id="postal-connection-result" class="postal-notice" style="display:none;"></div>

            <?php settings_errors( 'postal_messages' ); ?>

            <form method="post" action="options.php" class="postal-settings-form">
                <?php
                settings_fields( 'postal_server_settings' );
                do_settings_sections( 'postal_server_settings' );
                submit_button( __( 'Save Settings', 'postal-server' ), 'postal-btn postal-btn--primary postal-btn--large' );
                ?>
            </form>

            <div class="postal-card" style="margin-top: 24px;">
                <div class="postal-card__header">
                    <h2><?php esc_html_e( 'Send Test Email', 'postal-server' ); ?></h2>
                </div>
                <div class="postal-card__body">
                    <div class="postal-quick-action">
                        <label for="postal-settings-test-email"><?php esc_html_e( 'Recipient email address:', 'postal-server' ); ?></label>
                        <div class="postal-input-group">
                            <input type="email" id="postal-settings-test-email" class="postal-input postal-input--wide" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" placeholder="your@email.com" />
                            <button type="button" id="postal-settings-send-test" class="postal-btn postal-btn--primary">
                                <span class="dashicons dashicons-email"></span>
                                <?php esc_html_e( 'Send Test', 'postal-server' ); ?>
                            </button>
                        </div>
                        <div id="postal-settings-test-result" class="postal-notice postal-notice--inline" style="display:none;"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    // =========================================================================
    // Settings Field Renderers
    // =========================================================================

    /**
     * Render the connection section description.
     */
    public static function render_connection_section() {
        echo '<p class="postal-section-desc">' .
            esc_html__( 'Enter your Postal Server URL and API key. You can find your API key in the Postal web interface under your mail server\'s credentials.', 'postal-server' ) .
            '</p>';
    }

    /**
     * Render the sender section description.
     */
    public static function render_sender_section() {
        echo '<p class="postal-section-desc">' .
            esc_html__( 'Set default sender details. Individual plugins can override these on a per-email basis.', 'postal-server' ) .
            '</p>';
    }

    /**
     * Render the Server URL field.
     */
    public static function render_field_server_url() {
        $value = Postal_Helpers::get_option( 'server_url' );
        printf(
            '<input type="url" id="postal_server_url" name="postal_server_url" value="%s" class="postal-input postal-input--wide" placeholder="https://postal.yourdomain.com" />
            <p class="postal-field-help">%s</p>',
            esc_attr( $value ),
            esc_html__( 'The full URL of your Postal Server instance (including https://).', 'postal-server' )
        );
    }

    /**
     * Render the API Key field.
     */
    public static function render_field_api_key() {
        $value = Postal_Helpers::get_option( 'api_key' );
        printf(
            '<div class="postal-input-group">
                <input type="password" id="postal_api_key" name="postal_api_key" value="%s" class="postal-input postal-input--wide" autocomplete="off" />
                <button type="button" class="postal-btn postal-btn--icon postal-toggle-password" data-target="postal_api_key" title="%s">
                    <span class="dashicons dashicons-visibility"></span>
                </button>
            </div>
            <p class="postal-field-help">%s</p>',
            esc_attr( $value ),
            esc_attr__( 'Toggle visibility', 'postal-server' ),
            esc_html__( 'Your server-level API credential from the Postal web interface.', 'postal-server' )
        );
    }

    /**
     * Render the From Email field.
     */
    public static function render_field_from_email() {
        $value = Postal_Helpers::get_option( 'from_email', get_option( 'admin_email' ) );
        printf(
            '<input type="email" id="postal_from_email" name="postal_from_email" value="%s" class="postal-input postal-input--wide" placeholder="noreply@yourdomain.com" />
            <p class="postal-field-help">%s</p>',
            esc_attr( $value ),
            esc_html__( 'Default "From" email address. Must be authorized on your Postal Server.', 'postal-server' )
        );
    }

    /**
     * Render the From Name field.
     */
    public static function render_field_from_name() {
        $value = Postal_Helpers::get_option( 'from_name', get_option( 'blogname' ) );
        printf(
            '<input type="text" id="postal_from_name" name="postal_from_name" value="%s" class="postal-input postal-input--wide" placeholder="%s" />',
            esc_attr( $value ),
            esc_attr( get_option( 'blogname' ) )
        );
    }

    /**
     * Render the Enable toggle.
     */
    public static function render_field_enabled() {
        $value = Postal_Helpers::get_option( 'enabled', '1' );
        printf(
            '<label class="postal-toggle">
                <input type="checkbox" name="postal_enabled" value="1" %s />
                <span class="postal-toggle__slider"></span>
                <span class="postal-toggle__label">%s</span>
            </label>
            <p class="postal-field-help">%s</p>',
            checked( $value, '1', false ),
            esc_html__( 'Route all WordPress emails through Postal Server', 'postal-server' ),
            esc_html__( 'When disabled, WordPress will use its default mail function.', 'postal-server' )
        );
    }

    /**
     * Render the Logging toggle.
     */
    public static function render_field_logging() {
        $value = Postal_Helpers::get_option( 'logging_enabled', '1' );
        printf(
            '<label class="postal-toggle">
                <input type="checkbox" name="postal_logging_enabled" value="1" %s />
                <span class="postal-toggle__slider"></span>
                <span class="postal-toggle__label">%s</span>
            </label>',
            checked( $value, '1', false ),
            esc_html__( 'Log all sent emails for tracking and debugging', 'postal-server' )
        );
    }

    /**
     * Render the Log Retention field.
     */
    public static function render_field_retention() {
        $value = Postal_Helpers::get_option( 'log_retention_days', 30 );
        printf(
            '<input type="number" id="postal_log_retention_days" name="postal_log_retention_days" value="%d" class="postal-input postal-input--small" min="1" max="365" />
            <span class="postal-field-suffix">%s</span>
            <p class="postal-field-help">%s</p>',
            intval( $value ),
            esc_html__( 'days', 'postal-server' ),
            esc_html__( 'Logs older than this will be automatically cleaned up.', 'postal-server' )
        );
    }
}
