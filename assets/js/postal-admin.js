/**
 * Postal Server Admin Interactivity
 */

(function ($) {
    'use strict';

    $(document).ready(function () {

        // =====================================================================
        // Password Toggle
        // =====================================================================
        $('.postal-toggle-password').on('click', function (e) {
            e.preventDefault();
            const targetId = $(this).data('target');
            const $input = $('#' + targetId);
            const $icon = $(this).find('.dashicons');

            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
            } else {
                $input.attr('type', 'password');
                $icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
            }
        });

        // =====================================================================
        // Test Connection (Wizard & Settings)
        // =====================================================================
        $('#postal-test-connection, #postal-wizard-test-connection').on('click', function (e) {
            e.preventDefault();

            const $btn = $(this);
            const $result = $btn.closest('form, .postal-wrap').find('.postal-notice').first();
            const originalText = $btn.html();

            // Get values if inside form
            const serverUrl = $('#postal_server_url').val() || '';
            const apiKey = $('#postal_api_key').val() || '';

            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update-alt"></span> ' + postalAdmin.i18n.testing);
            $result.hide().removeClass('postal-notice--success postal-notice--error');

            $.ajax({
                url: postalAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'postal_test_connection',
                    nonce: postalAdmin.nonce,
                    server_url: serverUrl,
                    api_key: apiKey
                },
                success: function (response) {
                    $result.show()
                        .addClass(response.success ? 'postal-notice--success' : 'postal-notice--error')
                        .html('<span class="dashicons dashicons-' + (response.success ? 'yes-alt' : 'warning') + '"></span><p>' + response.data.message + '</p>');
                },
                error: function () {
                    $result.show()
                        .addClass('postal-notice--error')
                        .html('<span class="dashicons dashicons-warning"></span><p>' + postalAdmin.i18n.error + '</p>');
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalText);
                }
            });
        });

        // =====================================================================
        // Send Test Email (Wizard & Dashboard)
        // =====================================================================
        $('#postal-wizard-send-test, #postal-quick-send-test, #postal-settings-send-test').on('click', function (e) {
            e.preventDefault();

            const $btn = $(this);
            const $container = $btn.closest('.postal-form-group, .postal-quick-action');
            const $input = $container.find('input[type="email"]');
            const $result = $container.parent().find('.postal-notice').first();
            const email = $input.val();
            const originalText = $btn.html();

            if (!email) {
                alert(postalAdmin.i18n.noEmail);
                return;
            }

            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update-alt"></span>');
            $result.hide().removeClass('postal-notice--success postal-notice--error');

            $.ajax({
                url: postalAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'postal_send_test_email',
                    nonce: postalAdmin.nonce,
                    to: email
                },
                success: function (response) {
                    $result.show()
                        .addClass(response.success ? 'postal-notice--success' : 'postal-notice--error')
                        .html('<span class="dashicons dashicons-' + (response.success ? 'yes-alt' : 'warning') + '"></span><p>' + response.data.message + '</p>');
                },
                error: function () {
                    $result.show()
                        .addClass('postal-notice--error')
                        .html('<span class="dashicons dashicons-warning"></span><p>' + postalAdmin.i18n.error + '</p>');
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalText);
                }
            });
        });

        // =====================================================================
        // Log Details Modal
        // =====================================================================
        $(document).on('click', '.postal-view-details', function (e) {
            e.preventDefault();

            const logId = $(this).data('id');
            const $modal = $('#postal-log-detail-modal');
            const $body = $('#postal-log-detail-body');

            $modal.fadeIn('fast');
            $body.html('<div class="postal-loading">Loading...</div>');

            $.ajax({
                url: postalAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'postal_get_log_detail',
                    nonce: postalAdmin.nonce,
                    log_id: logId
                },
                success: function (response) {
                    if (response.success) {
                        $body.html(response.data.html);
                    } else {
                        $body.html('<div class="postal-notice postal-notice--error"><p>' + response.data.message + '</p></div>');
                    }
                },
                error: function () {
                    $body.html('<div class="postal-notice postal-notice--error"><p>' + postalAdmin.i18n.error + '</p></div>');
                }
            });
        });

        $('.postal-modal__close, .postal-modal__overlay').on('click', function () {
            $('#postal-log-detail-modal').fadeOut('fast');
        });

        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                $('#postal-log-detail-modal').fadeOut('fast');
            }
        });

        // =====================================================================
        // Export CSV
        // =====================================================================
        $('#postal-export-csv').on('click', function (e) {
            e.preventDefault();
            
            // Build query string from current form
            const params = new URLSearchParams(window.location.search);
            params.set('action', 'postal_export_logs');
            params.set('nonce', postalAdmin.nonce);
            
            // Remove WP_List_Table specific params that we don't need for export
            params.delete('paged');
            params.delete('_wpnonce');
            params.delete('_wp_http_referer');
            
            window.location.href = postalAdmin.ajaxUrl + '?' + params.toString();
        });

        // =====================================================================
        // Dashboard Chart (Lightweight Canvas API)
        // =====================================================================
        if (typeof postalChartData !== 'undefined' && $('#postal-chart').length) {
            renderChart('postal-chart', postalChartData);
        }

        function renderChart(canvasId, data) {
            const canvas = document.getElementById(canvasId);
            const ctx = canvas.getContext('2d');
            
            // Handle high DPI displays
            const dpr = window.devicePixelRatio || 1;
            const rect = canvas.getBoundingClientRect();
            
            canvas.width = rect.width * dpr;
            canvas.height = rect.height * dpr;
            ctx.scale(dpr, dpr);
            
            const width = rect.width;
            const height = rect.height;
            const padding = { top: 20, right: 20, bottom: 40, left: 40 };
            
            const graphWidth = width - padding.left - padding.right;
            const graphHeight = height - padding.top - padding.bottom;
            
            // Find max value
            const maxTotal = Math.max(...data.map(d => d.total));
            // Round up to nearest 10, min 10
            const yMax = Math.max(10, Math.ceil(maxTotal / 10) * 10);
            
            // Drawing variables
            const barWidth = (graphWidth / data.length) * 0.6;
            const barSpacing = (graphWidth / data.length);
            
            // Clear canvas
            ctx.clearRect(0, 0, width, height);
            
            // Draw grid lines and Y-axis labels
            ctx.fillStyle = '#64748b'; // text-muted
            ctx.font = '11px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            
            const gridLines = 5;
            for (let i = 0; i <= gridLines; i++) {
                const val = yMax * (i / gridLines);
                const y = padding.top + graphHeight - (graphHeight * (i / gridLines));
                
                // Label
                ctx.fillText(Math.round(val), padding.left - 10, y);
                
                // Line
                ctx.beginPath();
                ctx.moveTo(padding.left, y);
                ctx.lineTo(width - padding.right, y);
                ctx.strokeStyle = 'rgba(0,0,0,0.05)';
                ctx.lineWidth = 1;
                ctx.stroke();
            }
            
            // Draw bars
            data.forEach((d, i) => {
                const x = padding.left + (i * barSpacing) + (barSpacing - barWidth) / 2;
                
                // Sent bar
                const sentHeight = (d.sent / yMax) * graphHeight;
                if (sentHeight > 0) {
                    const sentY = padding.top + graphHeight - sentHeight;
                    ctx.fillStyle = '#3b82f6'; // primary blue
                    
                    // Rounded top corners if no fails on top
                    if (d.failed === 0) {
                        roundRect(ctx, x, sentY, barWidth, sentHeight, {tl: 4, tr: 4, bl: 0, br: 0});
                    } else {
                        ctx.fillRect(x, sentY, barWidth, sentHeight);
                    }
                }
                
                // Failed bar (stacked on top)
                const failedHeight = (d.failed / yMax) * graphHeight;
                if (failedHeight > 0) {
                    const failedY = padding.top + graphHeight - sentHeight - failedHeight;
                    ctx.fillStyle = '#ef4444'; // danger red
                    roundRect(ctx, x, failedY, barWidth, failedHeight, {tl: 4, tr: 4, bl: 0, br: 0});
                }
                
                // X-axis label (show ~7 labels across)
                if (i % Math.ceil(data.length / 7) === 0 || i === data.length - 1) {
                    const date = new Date(d.date);
                    const label = date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
                    ctx.fillStyle = '#64748b';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'top';
                    ctx.fillText(label, x + barWidth / 2, padding.top + graphHeight + 10);
                }
            });
        }
        
        function roundRect(ctx, x, y, width, height, radius) {
            ctx.beginPath();
            ctx.moveTo(x + radius.tl, y);
            ctx.lineTo(x + width - radius.tr, y);
            ctx.quadraticCurveTo(x + width, y, x + width, y + radius.tr);
            ctx.lineTo(x + width, y + height - radius.br);
            ctx.quadraticCurveTo(x + width, y + height, x + width - radius.br, y + height);
            ctx.lineTo(x + radius.bl, y + height);
            ctx.quadraticCurveTo(x, y + height, x, y + height - radius.bl);
            ctx.lineTo(x, y + radius.tl);
            ctx.quadraticCurveTo(x, y, x + radius.tl, y);
            ctx.closePath();
            ctx.fill();
        }

    });

})(jQuery);
