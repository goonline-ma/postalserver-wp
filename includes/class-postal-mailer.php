<?php
/**
 * Postal Server Mailer
 *
 * Overrides WordPress's wp_mail() function to send emails through the Postal Server API.
 *
 * @package PostalServer
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Postal_Mailer {

    /**
     * Initialize the mailer hooks.
     *
     * @return void
     */
    public static function init() {
        if ( ! Postal_Helpers::is_enabled() ) {
            return;
        }

        // Use the pre_wp_mail filter (WP 5.7+) for a non-destructive override.
        add_filter( 'pre_wp_mail', array( __CLASS__, 'intercept_wp_mail' ), 10, 2 );
    }

    /**
     * Intercept wp_mail() calls via the pre_wp_mail filter.
     *
     * @param null|bool $return Short-circuit return value. Null to continue, bool to short-circuit.
     * @param array     $atts   {
     *     Array of wp_mail() arguments.
     *
     *     @type string|string[] $to          Recipients.
     *     @type string          $subject     Subject.
     *     @type string          $message     Body content.
     *     @type string|string[] $headers     Email headers.
     *     @type string|string[] $attachments File paths.
     * }
     * @return bool|null True on success, false on failure.
     */
    public static function intercept_wp_mail( $return, $atts ) {
        // If another filter already handled it, respect that.
        if ( null !== $return ) {
            return $return;
        }

        $to          = isset( $atts['to'] ) ? $atts['to'] : '';
        $subject     = isset( $atts['subject'] ) ? $atts['subject'] : '';
        $message     = isset( $atts['message'] ) ? $atts['message'] : '';
        $headers     = isset( $atts['headers'] ) ? $atts['headers'] : '';
        $attachments = isset( $atts['attachments'] ) ? $atts['attachments'] : array();

        return self::send( $to, $subject, $message, $headers, $attachments );
    }

    /**
     * Send an email through the Postal Server API.
     *
     * @param string|array $to          Recipient(s).
     * @param string       $subject     Email subject.
     * @param string       $message     Email body.
     * @param string|array $headers     Email headers.
     * @param string|array $attachments File paths to attach.
     * @return bool True on success, false on failure.
     */
    public static function send( $to, $subject, $message, $headers = '', $attachments = array() ) {
        // Parse recipients.
        $to_addresses = self::parse_addresses( $to );

        if ( empty( $to_addresses ) ) {
            return false;
        }

        // Parse headers.
        $parsed_headers = self::parse_headers( $headers );

        // Determine From.
        $from_email = ! empty( $parsed_headers['from_email'] )
            ? $parsed_headers['from_email']
            : Postal_Helpers::get_option( 'from_email', get_option( 'admin_email' ) );

        $from_name = ! empty( $parsed_headers['from_name'] )
            ? $parsed_headers['from_name']
            : Postal_Helpers::get_option( 'from_name', get_option( 'blogname' ) );

        $from = ! empty( $from_name )
            ? sprintf( '%s <%s>', $from_name, $from_email )
            : $from_email;

        // Determine content type.
        $content_type = ! empty( $parsed_headers['content_type'] )
            ? $parsed_headers['content_type']
            : 'text/plain';

        $is_html = ( false !== stripos( $content_type, 'html' ) );

        // Build API params.
        $params = array(
            'to'      => $to_addresses,
            'from'    => $from,
            'subject' => $subject,
        );

        if ( $is_html ) {
            $params['html_body'] = $message;
        } else {
            $params['plain_body'] = $message;
        }

        // CC.
        if ( ! empty( $parsed_headers['cc'] ) ) {
            $params['cc'] = $parsed_headers['cc'];
        }

        // BCC.
        if ( ! empty( $parsed_headers['bcc'] ) ) {
            $params['bcc'] = $parsed_headers['bcc'];
        }

        // Reply-To.
        if ( ! empty( $parsed_headers['reply_to'] ) ) {
            $params['reply_to'] = $parsed_headers['reply_to'];
        }

        // Custom headers.
        if ( ! empty( $parsed_headers['custom'] ) ) {
            $params['headers'] = $parsed_headers['custom'];
        }

        // Attachments.
        if ( ! empty( $attachments ) ) {
            $attachments        = is_string( $attachments ) ? array( $attachments ) : $attachments;
            $params['attachments'] = $attachments; // The API client handles file reading.
        }

        // Send via API.
        $api    = new Postal_API();
        $result = $api->send_message( $params );

        // Log the result.
        $log_data = array(
            'to_email'   => implode( ', ', $to_addresses ),
            'from_email' => $from_email,
            'subject'    => $subject,
            'source'     => self::get_call_source(),
        );

        if ( is_wp_error( $result ) ) {
            $log_data['status']        = 'failed';
            $log_data['error_message'] = $result->get_error_message();
            $log_data['response_data'] = wp_json_encode( array( 'error' => $result->get_error_message() ) );

            Postal_Logger::log( $log_data );

            return false;
        }

        $status = isset( $result['status'] ) ? $result['status'] : '';

        if ( 'success' === $status ) {
            $data       = isset( $result['data'] ) ? $result['data'] : array();
            $message_id = isset( $data['message_id'] ) ? $data['message_id'] : '';
            $messages   = isset( $data['messages'] ) ? $data['messages'] : array();

            // Extract the first recipient's postal ID and token.
            $postal_id    = 0;
            $postal_token = '';
            if ( ! empty( $messages ) ) {
                $first = reset( $messages );
                $postal_id    = isset( $first['id'] ) ? (int) $first['id'] : 0;
                $postal_token = isset( $first['token'] ) ? $first['token'] : '';
            }

            $log_data['status']            = 'sent';
            $log_data['postal_message_id'] = $message_id;
            $log_data['postal_id']         = $postal_id;
            $log_data['postal_token']      = $postal_token;
            $log_data['response_data']     = wp_json_encode( $result );

            Postal_Logger::log( $log_data );

            return true;
        }

        // API returned an error.
        $error_code    = isset( $result['data']['code'] ) ? $result['data']['code'] : 'UnknownError';
        $error_message = isset( $result['data']['message'] ) ? $result['data']['message'] : __( 'Unknown API error', 'postal-server' );

        $log_data['status']        = 'failed';
        $log_data['error_message'] = $error_code . ': ' . $error_message;
        $log_data['response_data'] = wp_json_encode( $result );

        Postal_Logger::log( $log_data );

        return false;
    }

    /**
     * Parse address string(s) into an array of email addresses.
     *
     * Handles comma-separated strings, arrays, and "Name <email>" format.
     *
     * @param string|array $addresses The address(es) to parse.
     * @return array Array of email addresses.
     */
    private static function parse_addresses( $addresses ) {
        if ( empty( $addresses ) ) {
            return array();
        }

        if ( is_string( $addresses ) ) {
            $addresses = explode( ',', $addresses );
        }

        $parsed = array();
        foreach ( (array) $addresses as $address ) {
            $address = trim( $address );
            if ( empty( $address ) ) {
                continue;
            }

            // Extract email from "Name <email>" format.
            if ( preg_match( '/<([^>]+)>/', $address, $matches ) ) {
                $email = trim( $matches[1] );
            } else {
                $email = trim( $address );
            }

            if ( is_email( $email ) ) {
                $parsed[] = $email;
            }
        }

        return array_unique( $parsed );
    }

    /**
     * Parse email headers from string or array format.
     *
     * @param string|array $headers The raw headers.
     * @return array {
     *     @type string   $from_email   From email address.
     *     @type string   $from_name    From display name.
     *     @type string   $content_type Content type.
     *     @type string   $reply_to     Reply-To address.
     *     @type array    $cc           CC addresses.
     *     @type array    $bcc          BCC addresses.
     *     @type array    $custom       Other headers as key=>value.
     * }
     */
    private static function parse_headers( $headers ) {
        $parsed = array(
            'from_email'   => '',
            'from_name'    => '',
            'content_type' => '',
            'reply_to'     => '',
            'cc'           => array(),
            'bcc'          => array(),
            'custom'       => array(),
        );

        if ( empty( $headers ) ) {
            return $parsed;
        }

        // Normalize to array.
        if ( is_string( $headers ) ) {
            $headers = explode( "\n", str_replace( "\r\n", "\n", $headers ) );
        }

        foreach ( (array) $headers as $header ) {
            $header = trim( $header );
            if ( empty( $header ) ) {
                continue;
            }

            // Split header name and value.
            if ( false === strpos( $header, ':' ) ) {
                continue;
            }

            list( $name, $value ) = explode( ':', $header, 2 );
            $name  = strtolower( trim( $name ) );
            $value = trim( $value );

            switch ( $name ) {
                case 'from':
                    if ( preg_match( '/^(.+)\s*<(.+)>$/', $value, $matches ) ) {
                        $parsed['from_name']  = trim( $matches[1], ' "' );
                        $parsed['from_email'] = trim( $matches[2] );
                    } else {
                        $parsed['from_email'] = trim( $value );
                    }
                    break;

                case 'content-type':
                    $parts = explode( ';', $value );
                    $parsed['content_type'] = strtolower( trim( $parts[0] ) );
                    break;

                case 'cc':
                    $cc_addresses = self::parse_addresses( $value );
                    $parsed['cc'] = array_merge( $parsed['cc'], $cc_addresses );
                    break;

                case 'bcc':
                    $bcc_addresses = self::parse_addresses( $value );
                    $parsed['bcc'] = array_merge( $parsed['bcc'], $bcc_addresses );
                    break;

                case 'reply-to':
                    $reply_addresses     = self::parse_addresses( $value );
                    $parsed['reply_to']  = ! empty( $reply_addresses ) ? $reply_addresses[0] : '';
                    break;

                default:
                    // Preserve other headers.
                    $parsed['custom'][ $name ] = $value;
                    break;
            }
        }

        return $parsed;
    }

    /**
     * Try to determine the source of the wp_mail call (which plugin/theme triggered it).
     *
     * @return string The source identifier.
     */
    private static function get_call_source() {
        $trace  = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 10 ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
        $source = 'wordpress';

        foreach ( $trace as $frame ) {
            if ( empty( $frame['file'] ) ) {
                continue;
            }

            $file = str_replace( '\\', '/', $frame['file'] );

            // Skip our own plugin files.
            if ( false !== strpos( $file, 'postalserver-wp' ) ) {
                continue;
            }

            // Check if it's from a plugin.
            if ( false !== strpos( $file, '/plugins/' ) ) {
                preg_match( '/\/plugins\/([^\/]+)\//', $file, $matches );
                if ( ! empty( $matches[1] ) ) {
                    $source = 'plugin:' . $matches[1];
                    break;
                }
            }

            // Check if it's from a theme.
            if ( false !== strpos( $file, '/themes/' ) ) {
                preg_match( '/\/themes\/([^\/]+)\//', $file, $matches );
                if ( ! empty( $matches[1] ) ) {
                    $source = 'theme:' . $matches[1];
                    break;
                }
            }
        }

        return $source;
    }
}
