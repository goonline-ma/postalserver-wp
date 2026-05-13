<?php
/**
 * Postal Server Dashboard
 *
 * Analytics overview page with stat cards, charts, and recent activity.
 *
 * @package PostalServer
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Postal_Dashboard {

    /**
     * Render the dashboard page.
     *
     * @return void
     */
    public static function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $stats_all   = Postal_Logger::get_stats( 'all' );
        $stats_today = Postal_Logger::get_stats( 'today' );
        $stats_7d    = Postal_Logger::get_stats( '7days' );
        $daily_stats = Postal_Logger::get_daily_stats( 30 );
        $recent_logs = Postal_Logger::get_recent( 10 );
        $is_configured = Postal_Helpers::is_configured();
        ?>
        <div class="postal-wrap">
            <div class="postal-header">
                <div class="postal-header__title">
                    <span class="dashicons dashicons-email-alt"></span>
                    <h1><?php esc_html_e( 'Postal Server Dashboard', 'postal-server' ); ?></h1>
                </div>
                <div class="postal-header__actions">
                    <?php if ( ! $is_configured ) : ?>
                        <a href="<?php echo esc_url( Postal_Helpers::admin_url( 'postal-server-wizard' ) ); ?>" class="postal-btn postal-btn--primary">
                            <span class="dashicons dashicons-admin-generic"></span>
                            <?php esc_html_e( 'Run Setup Wizard', 'postal-server' ); ?>
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo esc_url( Postal_Helpers::admin_url( 'postal-server-settings' ) ); ?>" class="postal-btn postal-btn--outline">
                        <span class="dashicons dashicons-admin-generic"></span>
                        <?php esc_html_e( 'Settings', 'postal-server' ); ?>
                    </a>
                </div>
            </div>

            <?php if ( ! $is_configured ) : ?>
                <div class="postal-notice postal-notice--warning">
                    <span class="dashicons dashicons-warning"></span>
                    <p>
                        <?php
                        printf(
                            /* translators: %s: Setup wizard link */
                            esc_html__( 'Postal Server is not configured yet. %s to get started.', 'postal-server' ),
                            '<a href="' . esc_url( Postal_Helpers::admin_url( 'postal-server-wizard' ) ) . '">' . esc_html__( 'Run the setup wizard', 'postal-server' ) . '</a>'
                        );
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Connection Status -->
            <div class="postal-connection-status <?php echo $is_configured ? 'postal-connection-status--connected' : 'postal-connection-status--disconnected'; ?>">
                <span class="postal-connection-status__dot"></span>
                <span class="postal-connection-status__text">
                    <?php
                    echo $is_configured
                        ? esc_html__( 'Connected to Postal Server', 'postal-server' )
                        : esc_html__( 'Not Connected', 'postal-server' );
                    ?>
                </span>
                <?php if ( $is_configured ) : ?>
                    <span class="postal-connection-status__url"><?php echo esc_html( Postal_Helpers::get_option( 'server_url' ) ); ?></span>
                <?php endif; ?>
            </div>

            <!-- Stat Cards -->
            <div class="postal-stats-grid">
                <div class="postal-stat-card">
                    <div class="postal-stat-card__icon postal-stat-card__icon--blue">
                        <span class="dashicons dashicons-email"></span>
                    </div>
                    <div class="postal-stat-card__content">
                        <div class="postal-stat-card__value"><?php echo esc_html( number_format_i18n( $stats_all['total'] ) ); ?></div>
                        <div class="postal-stat-card__label"><?php esc_html_e( 'Total Emails', 'postal-server' ); ?></div>
                    </div>
                </div>

                <div class="postal-stat-card">
                    <div class="postal-stat-card__icon postal-stat-card__icon--emerald">
                        <span class="dashicons dashicons-calendar-alt"></span>
                    </div>
                    <div class="postal-stat-card__content">
                        <div class="postal-stat-card__value"><?php echo esc_html( number_format_i18n( $stats_today['total'] ) ); ?></div>
                        <div class="postal-stat-card__label"><?php esc_html_e( 'Emails Today', 'postal-server' ); ?></div>
                    </div>
                </div>

                <div class="postal-stat-card">
                    <div class="postal-stat-card__icon postal-stat-card__icon--indigo">
                        <span class="dashicons dashicons-chart-pie"></span>
                    </div>
                    <div class="postal-stat-card__content">
                        <div class="postal-stat-card__value"><?php echo esc_html( $stats_all['success_rate'] ); ?>%</div>
                        <div class="postal-stat-card__label"><?php esc_html_e( 'Success Rate', 'postal-server' ); ?></div>
                    </div>
                </div>

                <div class="postal-stat-card">
                    <div class="postal-stat-card__icon postal-stat-card__icon--rose">
                        <span class="dashicons dashicons-dismiss"></span>
                    </div>
                    <div class="postal-stat-card__content">
                        <div class="postal-stat-card__value"><?php echo esc_html( number_format_i18n( $stats_7d['failed'] ) ); ?></div>
                        <div class="postal-stat-card__label"><?php esc_html_e( 'Failed (7 days)', 'postal-server' ); ?></div>
                    </div>
                </div>
            </div>

            <!-- Chart + Quick Actions -->
            <div class="postal-dashboard-grid">
                <!-- Chart -->
                <div class="postal-card postal-card--chart">
                    <div class="postal-card__header">
                        <h2><?php esc_html_e( 'Email Activity (Last 30 Days)', 'postal-server' ); ?></h2>
                    </div>
                    <div class="postal-card__body">
                        <canvas id="postal-chart" width="800" height="300"></canvas>
                    </div>
                    <script>
                        var postalChartData = <?php echo wp_json_encode( $daily_stats ); ?>;
                    </script>
                </div>

                <!-- Quick Actions -->
                <div class="postal-card postal-card--actions">
                    <div class="postal-card__header">
                        <h2><?php esc_html_e( 'Quick Actions', 'postal-server' ); ?></h2>
                    </div>
                    <div class="postal-card__body">
                        <div class="postal-quick-actions">
                            <div class="postal-quick-action">
                                <label for="postal-quick-test-email"><?php esc_html_e( 'Send Test Email', 'postal-server' ); ?></label>
                                <div class="postal-input-group">
                                    <input type="email" id="postal-quick-test-email"
                                        class="postal-input"
                                        value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"
                                        placeholder="recipient@example.com" />
                                    <button type="button" id="postal-quick-send-test" class="postal-btn postal-btn--primary postal-btn--sm">
                                        <span class="dashicons dashicons-email"></span>
                                        <?php esc_html_e( 'Send', 'postal-server' ); ?>
                                    </button>
                                </div>
                                <div id="postal-quick-test-result" class="postal-notice postal-notice--inline" style="display:none;"></div>
                            </div>

                            <div class="postal-quick-action__links">
                                <a href="<?php echo esc_url( Postal_Helpers::admin_url( 'postal-server-logs' ) ); ?>" class="postal-action-link">
                                    <span class="dashicons dashicons-list-view"></span>
                                    <?php esc_html_e( 'View All Logs', 'postal-server' ); ?>
                                </a>
                                <a href="<?php echo esc_url( Postal_Helpers::admin_url( 'postal-server-settings' ) ); ?>" class="postal-action-link">
                                    <span class="dashicons dashicons-admin-generic"></span>
                                    <?php esc_html_e( 'Plugin Settings', 'postal-server' ); ?>
                                </a>
                                <a href="<?php echo esc_url( Postal_Helpers::admin_url( 'postal-server-wizard' ) ); ?>" class="postal-action-link">
                                    <span class="dashicons dashicons-admin-tools"></span>
                                    <?php esc_html_e( 'Run Setup Wizard', 'postal-server' ); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="postal-card">
                <div class="postal-card__header">
                    <h2><?php esc_html_e( 'Recent Activity', 'postal-server' ); ?></h2>
                    <a href="<?php echo esc_url( Postal_Helpers::admin_url( 'postal-server-logs' ) ); ?>" class="postal-card__header-link">
                        <?php esc_html_e( 'View All', 'postal-server' ); ?> →
                    </a>
                </div>
                <div class="postal-card__body postal-card__body--flush">
                    <?php if ( empty( $recent_logs ) ) : ?>
                        <div class="postal-empty-state">
                            <span class="dashicons dashicons-email-alt"></span>
                            <p><?php esc_html_e( 'No emails sent yet. Send a test email to get started!', 'postal-server' ); ?></p>
                        </div>
                    <?php else : ?>
                        <table class="postal-table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'Status', 'postal-server' ); ?></th>
                                    <th><?php esc_html_e( 'To', 'postal-server' ); ?></th>
                                    <th><?php esc_html_e( 'Subject', 'postal-server' ); ?></th>
                                    <th><?php esc_html_e( 'Date', 'postal-server' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $recent_logs as $log ) : ?>
                                    <tr>
                                        <td><?php echo Postal_Helpers::get_status_badge( $log['status'] ); ?></td>
                                        <td><?php echo esc_html( Postal_Helpers::truncate( $log['to_email'], 35 ) ); ?></td>
                                        <td><?php echo esc_html( Postal_Helpers::truncate( $log['subject'], 40 ) ); ?></td>
                                        <td class="postal-table__date"><?php echo esc_html( Postal_Helpers::time_ago( $log['created_at'] ) ); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}
