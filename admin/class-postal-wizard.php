<?php
/**
 * Postal Server Setup Wizard
 *
 * Multi-step guided setup flow for first-time configuration.
 *
 * @package PostalServer
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Postal_Wizard {

    /**
     * Wizard steps definition.
     *
     * @return array
     */
    private static function get_steps() {
        return array(
            'welcome'    => array(
                'title' => __( 'Welcome', 'postal-server' ),
                'icon'  => 'dashicons-admin-home',
            ),
            'connection' => array(
                'title' => __( 'Connection', 'postal-server' ),
                'icon'  => 'dashicons-admin-links',
            ),
            'sender'     => array(
                'title' => __( 'Sender', 'postal-server' ),
                'icon'  => 'dashicons-admin-users',
            ),
            'test'       => array(
                'title' => __( 'Test Email', 'postal-server' ),
                'icon'  => 'dashicons-email',
            ),
            'complete'   => array(
                'title' => __( 'Complete', 'postal-server' ),
                'icon'  => 'dashicons-yes-alt',
            ),
        );
    }

    /**
     * Render the setup wizard page.
     *
     * @return void
     */
    public static function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $steps        = self::get_steps();
        $current_step = isset( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : 'welcome';

        if ( ! array_key_exists( $current_step, $steps ) ) {
            $current_step = 'welcome';
        }

        $step_keys  = array_keys( $steps );
        $step_index = array_search( $current_step, $step_keys, true );
        $prev_step  = $step_index > 0 ? $step_keys[ $step_index - 1 ] : '';
        $next_step  = $step_index < count( $step_keys ) - 1 ? $step_keys[ $step_index + 1 ] : '';

        // Handle form submissions.
        if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['postal_wizard_nonce'] ) ) {
            if ( wp_verify_nonce( $_POST['postal_wizard_nonce'], 'postal_wizard_action' ) ) {
                self::handle_submission( $current_step );
            }
        }
        ?>
        <div class="postal-wrap postal-wizard">
            <div class="postal-wizard__header">
                <div class="postal-wizard__logo">
                    <span class="dashicons dashicons-email-alt"></span>
                    <span><?php esc_html_e( 'Postal Server Setup', 'postal-server' ); ?></span>
                </div>
                <a href="<?php echo esc_url( Postal_Helpers::admin_url( 'postal-server' ) ); ?>" class="postal-wizard__skip">
                    <?php esc_html_e( 'Skip Setup', 'postal-server' ); ?> →
                </a>
            </div>

            <!-- Step Progress -->
            <div class="postal-wizard__progress">
                <?php
                $i = 0;
                foreach ( $steps as $key => $step ) :
                    $is_active    = ( $key === $current_step );
                    $is_completed = ( $i < $step_index );
                    $classes      = 'postal-wizard__step';
                    if ( $is_active ) {
                        $classes .= ' postal-wizard__step--active';
                    }
                    if ( $is_completed ) {
                        $classes .= ' postal-wizard__step--completed';
                    }
                    ?>
                    <div class="<?php echo esc_attr( $classes ); ?>">
                        <div class="postal-wizard__step-indicator">
                            <?php if ( $is_completed ) : ?>
                                <span class="dashicons dashicons-yes"></span>
                            <?php else : ?>
                                <span><?php echo esc_html( $i + 1 ); ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="postal-wizard__step-title"><?php echo esc_html( $step['title'] ); ?></span>
                    </div>
                    <?php if ( $i < count( $steps ) - 1 ) : ?>
                        <div class="postal-wizard__step-connector <?php echo $is_completed ? 'postal-wizard__step-connector--completed' : ''; ?>"></div>
                    <?php endif; ?>
                    <?php
                    $i++;
                endforeach;
                ?>
            </div>

            <!-- Step Content -->
            <div class="postal-wizard__content">
                <?php
                $method = 'render_step_' . $current_step;
                if ( method_exists( __CLASS__, $method ) ) {
                    self::$method( $prev_step, $next_step );
                }
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render the Welcome step.
     */
    private static function render_step_welcome( $prev, $next ) {
        ?>
        <div class="postal-wizard__card">
            <div class="postal-wizard__card-icon">
                <span class="dashicons dashicons-email-alt"></span>
            </div>
            <h2><?php esc_html_e( 'Welcome to Postal Server for WordPress', 'postal-server' ); ?></h2>
            <p class="postal-wizard__lead">
                <?php esc_html_e( 'This wizard will help you configure your WordPress site to send all emails through your Postal Server instance using its HTTP API.', 'postal-server' ); ?>
            </p>

            <div class="postal-wizard__features">
                <div class="postal-wizard__feature">
                    <span class="dashicons dashicons-shield-alt"></span>
                    <div>
                        <strong><?php esc_html_e( 'Reliable Delivery', 'postal-server' ); ?></strong>
                        <p><?php esc_html_e( 'Route all WordPress emails through your own mail infrastructure.', 'postal-server' ); ?></p>
                    </div>
                </div>
                <div class="postal-wizard__feature">
                    <span class="dashicons dashicons-chart-bar"></span>
                    <div>
                        <strong><?php esc_html_e( 'Full Visibility', 'postal-server' ); ?></strong>
                        <p><?php esc_html_e( 'Track every email with detailed logs and delivery status.', 'postal-server' ); ?></p>
                    </div>
                </div>
                <div class="postal-wizard__feature">
                    <span class="dashicons dashicons-performance"></span>
                    <div>
                        <strong><?php esc_html_e( 'Analytics Dashboard', 'postal-server' ); ?></strong>
                        <p><?php esc_html_e( 'Monitor send rates, failures, and trends at a glance.', 'postal-server' ); ?></p>
                    </div>
                </div>
            </div>

            <div class="postal-wizard__prereqs">
                <h3><?php esc_html_e( 'What you\'ll need:', 'postal-server' ); ?></h3>
                <ul>
                    <li><span class="dashicons dashicons-yes"></span> <?php esc_html_e( 'Your Postal Server URL (e.g., https://postal.yourdomain.com)', 'postal-server' ); ?></li>
                    <li><span class="dashicons dashicons-yes"></span> <?php esc_html_e( 'A Server API key from the Postal web interface', 'postal-server' ); ?></li>
                    <li><span class="dashicons dashicons-yes"></span> <?php esc_html_e( 'An authorized sender email address', 'postal-server' ); ?></li>
                </ul>
            </div>

            <div class="postal-wizard__actions">
                <a href="<?php echo esc_url( self::step_url( $next ) ); ?>" class="postal-btn postal-btn--primary postal-btn--large">
                    <?php esc_html_e( 'Let\'s Get Started', 'postal-server' ); ?> →
                </a>
            </div>
        </div>
        <?php
    }

    /**
     * Render the Connection step.
     */
    private static function render_step_connection( $prev, $next ) {
        $server_url = Postal_Helpers::get_option( 'server_url' );
        $api_key    = Postal_Helpers::get_option( 'api_key' );
        ?>
        <div class="postal-wizard__card">
            <h2><?php esc_html_e( 'Connect to Your Postal Server', 'postal-server' ); ?></h2>
            <p class="postal-wizard__lead">
                <?php esc_html_e( 'Enter your Postal Server details below and test the connection.', 'postal-server' ); ?>
            </p>

            <form method="post" class="postal-wizard__form">
                <?php wp_nonce_field( 'postal_wizard_action', 'postal_wizard_nonce' ); ?>

                <div class="postal-form-group">
                    <label for="postal_server_url"><?php esc_html_e( 'Server URL', 'postal-server' ); ?></label>
                    <input type="url" id="postal_server_url" name="postal_server_url"
                        value="<?php echo esc_attr( $server_url ); ?>"
                        class="postal-input postal-input--wide"
                        placeholder="https://postal.yourdomain.com"
                        required />
                    <p class="postal-field-help"><?php esc_html_e( 'The URL of your Postal Server instance.', 'postal-server' ); ?></p>
                </div>

                <div class="postal-form-group">
                    <label for="postal_api_key"><?php esc_html_e( 'API Key', 'postal-server' ); ?></label>
                    <div class="postal-input-group">
                        <input type="password" id="postal_api_key" name="postal_api_key"
                            value="<?php echo esc_attr( $api_key ); ?>"
                            class="postal-input postal-input--wide"
                            autocomplete="off"
                            required />
                        <button type="button" class="postal-btn postal-btn--icon postal-toggle-password" data-target="postal_api_key">
                            <span class="dashicons dashicons-visibility"></span>
                        </button>
                    </div>
                    <p class="postal-field-help"><?php esc_html_e( 'Found in your Postal web interface under your mail server\'s API credentials.', 'postal-server' ); ?></p>
                </div>

                <div id="postal-wizard-connection-result" class="postal-notice" style="display:none;"></div>

                <div class="postal-wizard__actions">
                    <a href="<?php echo esc_url( self::step_url( $prev ) ); ?>" class="postal-btn postal-btn--outline">
                        ← <?php esc_html_e( 'Back', 'postal-server' ); ?>
                    </a>
                    <div class="postal-wizard__actions-right">
                        <button type="button" id="postal-wizard-test-connection" class="postal-btn postal-btn--outline">
                            <span class="dashicons dashicons-update"></span>
                            <?php esc_html_e( 'Test Connection', 'postal-server' ); ?>
                        </button>
                        <button type="submit" name="postal_save_connection" class="postal-btn postal-btn--primary">
                            <?php esc_html_e( 'Save & Continue', 'postal-server' ); ?> →
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * Render the Sender step.
     */
    private static function render_step_sender( $prev, $next ) {
        $from_email = Postal_Helpers::get_option( 'from_email', get_option( 'admin_email' ) );
        $from_name  = Postal_Helpers::get_option( 'from_name', get_option( 'blogname' ) );
        ?>
        <div class="postal-wizard__card">
            <h2><?php esc_html_e( 'Configure Default Sender', 'postal-server' ); ?></h2>
            <p class="postal-wizard__lead">
                <?php esc_html_e( 'Set the default "From" address for all outgoing emails. This must be authorized on your Postal Server.', 'postal-server' ); ?>
            </p>

            <form method="post" class="postal-wizard__form">
                <?php wp_nonce_field( 'postal_wizard_action', 'postal_wizard_nonce' ); ?>

                <div class="postal-form-group">
                    <label for="postal_from_email"><?php esc_html_e( 'From Email Address', 'postal-server' ); ?></label>
                    <input type="email" id="postal_from_email" name="postal_from_email"
                        value="<?php echo esc_attr( $from_email ); ?>"
                        class="postal-input postal-input--wide"
                        placeholder="noreply@yourdomain.com"
                        required />
                    <p class="postal-field-help"><?php esc_html_e( 'This address must be authorized to send from your Postal Server.', 'postal-server' ); ?></p>
                </div>

                <div class="postal-form-group">
                    <label for="postal_from_name"><?php esc_html_e( 'From Name', 'postal-server' ); ?></label>
                    <input type="text" id="postal_from_name" name="postal_from_name"
                        value="<?php echo esc_attr( $from_name ); ?>"
                        class="postal-input postal-input--wide"
                        placeholder="<?php echo esc_attr( get_option( 'blogname' ) ); ?>" />
                </div>

                <div class="postal-wizard__actions">
                    <a href="<?php echo esc_url( self::step_url( $prev ) ); ?>" class="postal-btn postal-btn--outline">
                        ← <?php esc_html_e( 'Back', 'postal-server' ); ?>
                    </a>
                    <button type="submit" name="postal_save_sender" class="postal-btn postal-btn--primary">
                        <?php esc_html_e( 'Save & Continue', 'postal-server' ); ?> →
                    </button>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * Render the Test Email step.
     */
    private static function render_step_test( $prev, $next ) {
        $admin_email = get_option( 'admin_email' );
        ?>
        <div class="postal-wizard__card">
            <h2><?php esc_html_e( 'Send a Test Email', 'postal-server' ); ?></h2>
            <p class="postal-wizard__lead">
                <?php esc_html_e( 'Let\'s verify everything works by sending a test email through your Postal Server.', 'postal-server' ); ?>
            </p>

            <div class="postal-form-group">
                <label for="postal_test_email"><?php esc_html_e( 'Send test email to:', 'postal-server' ); ?></label>
                <div class="postal-input-group">
                    <input type="email" id="postal_test_email" name="postal_test_email"
                        value="<?php echo esc_attr( $admin_email ); ?>"
                        class="postal-input postal-input--wide"
                        placeholder="your@email.com" />
                    <button type="button" id="postal-wizard-send-test" class="postal-btn postal-btn--primary">
                        <span class="dashicons dashicons-email"></span>
                        <?php esc_html_e( 'Send Test', 'postal-server' ); ?>
                    </button>
                </div>
            </div>

            <div id="postal-wizard-test-result" class="postal-notice" style="display:none;"></div>

            <div class="postal-wizard__actions">
                <a href="<?php echo esc_url( self::step_url( $prev ) ); ?>" class="postal-btn postal-btn--outline">
                    ← <?php esc_html_e( 'Back', 'postal-server' ); ?>
                </a>
                <a href="<?php echo esc_url( self::step_url( $next ) ); ?>" class="postal-btn postal-btn--primary">
                    <?php esc_html_e( 'Continue', 'postal-server' ); ?> →
                </a>
            </div>
        </div>
        <?php
    }

    /**
     * Render the Complete step.
     */
    private static function render_step_complete( $prev, $next ) {
        // Mark wizard as completed (only on first visit).
        if ( Postal_Helpers::get_option( 'wizard_completed' ) !== '1' ) {
            Postal_Helpers::update_option( 'wizard_completed', '1' );
            Postal_Helpers::update_option( 'enabled', '1' );
            Postal_Helpers::update_option( 'logging_enabled', '1' );
        }
        ?>
        <div class="postal-wizard__card postal-wizard__card--success">
            <div class="postal-wizard__card-icon postal-wizard__card-icon--success">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <h2><?php esc_html_e( 'You\'re All Set!', 'postal-server' ); ?></h2>
            <p class="postal-wizard__lead">
                <?php esc_html_e( 'Your WordPress site is now configured to send emails through Postal Server. All outgoing emails will be routed through the API and logged for your review.', 'postal-server' ); ?>
            </p>

            <div class="postal-wizard__summary">
                <div class="postal-wizard__summary-item">
                    <span class="dashicons dashicons-admin-links"></span>
                    <div>
                        <strong><?php esc_html_e( 'Server', 'postal-server' ); ?></strong>
                        <span><?php echo esc_html( Postal_Helpers::get_option( 'server_url' ) ); ?></span>
                    </div>
                </div>
                <div class="postal-wizard__summary-item">
                    <span class="dashicons dashicons-email"></span>
                    <div>
                        <strong><?php esc_html_e( 'From', 'postal-server' ); ?></strong>
                        <span><?php echo esc_html( Postal_Helpers::get_option( 'from_name' ) . ' <' . Postal_Helpers::get_option( 'from_email' ) . '>' ); ?></span>
                    </div>
                </div>
            </div>

            <div class="postal-wizard__actions postal-wizard__actions--center">
                <a href="<?php echo esc_url( Postal_Helpers::admin_url( 'postal-server' ) ); ?>" class="postal-btn postal-btn--primary postal-btn--large">
                    <span class="dashicons dashicons-dashboard"></span>
                    <?php esc_html_e( 'Go to Dashboard', 'postal-server' ); ?>
                </a>
                <a href="<?php echo esc_url( Postal_Helpers::admin_url( 'postal-server-settings' ) ); ?>" class="postal-btn postal-btn--outline">
                    <span class="dashicons dashicons-admin-generic"></span>
                    <?php esc_html_e( 'Plugin Settings', 'postal-server' ); ?>
                </a>
            </div>
        </div>
        <?php
    }

    /**
     * Handle form submissions for wizard steps.
     *
     * @param string $step The current step.
     * @return void
     */
    private static function handle_submission( $step ) {
        switch ( $step ) {
            case 'connection':
                if ( isset( $_POST['postal_save_connection'] ) ) {
                    $server_url = isset( $_POST['postal_server_url'] ) ? Postal_Helpers::sanitize_server_url( $_POST['postal_server_url'] ) : '';
                    $api_key    = isset( $_POST['postal_api_key'] ) ? sanitize_text_field( $_POST['postal_api_key'] ) : '';

                    Postal_Helpers::update_option( 'server_url', $server_url );
                    Postal_Helpers::update_option( 'api_key', $api_key );

                    wp_safe_redirect( self::step_url( 'sender' ) );
                    exit;
                }
                break;

            case 'sender':
                if ( isset( $_POST['postal_save_sender'] ) ) {
                    $from_email = isset( $_POST['postal_from_email'] ) ? sanitize_email( $_POST['postal_from_email'] ) : '';
                    $from_name  = isset( $_POST['postal_from_name'] ) ? sanitize_text_field( $_POST['postal_from_name'] ) : '';

                    Postal_Helpers::update_option( 'from_email', $from_email );
                    Postal_Helpers::update_option( 'from_name', $from_name );

                    wp_safe_redirect( self::step_url( 'test' ) );
                    exit;
                }
                break;
        }
    }

    /**
     * Build a wizard step URL.
     *
     * @param string $step The step key.
     * @return string
     */
    private static function step_url( $step ) {
        return Postal_Helpers::admin_url( 'postal-server-wizard', array( 'step' => $step ) );
    }
}
