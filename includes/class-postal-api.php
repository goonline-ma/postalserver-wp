<?php
/**
 * Postal Server API Client
 *
 * Handles all HTTP communication with the Postal Server API.
 *
 * @package PostalServer
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Postal_API {

    /**
     * The Postal Server base URL.
     *
     * @var string
     */
    private $server_url;

    /**
     * The API key for authentication.
     *
     * @var string
     */
    private $api_key;

    /**
     * HTTP request timeout in seconds.
     *
     * @var int
     */
    private $timeout = 30;

    /**
     * Constructor.
     *
     * @param string|null $server_url The Postal Server URL.
     * @param string|null $api_key    The API key.
     */
    public function __construct( $server_url = null, $api_key = null ) {
        $this->server_url = $server_url ?: Postal_Helpers::get_option( 'server_url' );
        $this->api_key    = $api_key ?: Postal_Helpers::get_option( 'api_key' );
    }

    /**
     * Send an email via the structured message endpoint.
     *
     * @param array $params {
     *     Email parameters.
     *
     *     @type array  $to         Recipient email addresses.
     *     @type string $from       Sender email address.
     *     @type string $sender     Sender header address.
     *     @type string $subject    Email subject.
     *     @type string $plain_body Plain text body.
     *     @type string $html_body  HTML body.
     *     @type array  $cc         CC addresses.
     *     @type array  $bcc        BCC addresses.
     *     @type string $reply_to   Reply-To address.
     *     @type string $tag        Email tag.
     *     @type array  $attachments Attachments array.
     *     @type array  $headers    Additional headers.
     * }
     * @return array|WP_Error
     */
    public function send_message( $params ) {
        $body = array();

        // Required fields.
        if ( ! empty( $params['to'] ) ) {
            $body['to'] = (array) $params['to'];
        }

        if ( ! empty( $params['from'] ) ) {
            $body['from'] = $params['from'];
        }

        if ( ! empty( $params['subject'] ) ) {
            $body['subject'] = $params['subject'];
        }

        // Body content.
        if ( ! empty( $params['html_body'] ) ) {
            $body['html_body'] = $params['html_body'];
        }

        if ( ! empty( $params['plain_body'] ) ) {
            $body['plain_body'] = $params['plain_body'];
        }

        // Optional fields.
        if ( ! empty( $params['sender'] ) ) {
            $body['sender'] = $params['sender'];
        }

        if ( ! empty( $params['cc'] ) ) {
            $body['cc'] = (array) $params['cc'];
        }

        if ( ! empty( $params['bcc'] ) ) {
            $body['bcc'] = (array) $params['bcc'];
        }

        if ( ! empty( $params['reply_to'] ) ) {
            $body['reply_to'] = $params['reply_to'];
        }

        if ( ! empty( $params['tag'] ) ) {
            $body['tag'] = $params['tag'];
        }

        if ( ! empty( $params['headers'] ) && is_array( $params['headers'] ) ) {
            $body['headers'] = $params['headers'];
        }

        // Attachments.
        if ( ! empty( $params['attachments'] ) && is_array( $params['attachments'] ) ) {
            $body['attachments'] = array();
            foreach ( $params['attachments'] as $attachment ) {
                if ( is_string( $attachment ) && file_exists( $attachment ) ) {
                    // File path — read and encode.
                    $file_data = file_get_contents( $attachment );
                    if ( false !== $file_data ) {
                        $body['attachments'][] = array(
                            'name'         => basename( $attachment ),
                            'content_type' => mime_content_type( $attachment ) ?: 'application/octet-stream',
                            'data'         => base64_encode( $file_data ),
                        );
                    }
                } elseif ( is_array( $attachment ) ) {
                    // Pre-formatted attachment array.
                    $body['attachments'][] = $attachment;
                }
            }
        }

        return $this->request( '/api/v1/send/message', $body );
    }

    /**
     * Send a raw RFC 2822 message.
     *
     * @param string       $mail_from Sender address for logging.
     * @param string|array $rcpt_to   Recipient address(es).
     * @param string       $data      Raw RFC 2822 message data (will be base64-encoded).
     * @return array|WP_Error
     */
    public function send_raw( $mail_from, $rcpt_to, $data ) {
        $body = array(
            'mail_from' => $mail_from,
            'rcpt_to'   => (array) $rcpt_to,
            'data'      => base64_encode( $data ),
        );

        return $this->request( '/api/v1/send/raw', $body );
    }

    /**
     * Retrieve message details.
     *
     * @param int  $id          The Postal message ID.
     * @param bool $expansions  Whether to include expansions.
     * @return array|WP_Error
     */
    public function get_message( $id, $expansions = true ) {
        $body = array(
            'id'          => (int) $id,
            '_expansions' => $expansions,
        );

        return $this->request( '/api/v1/messages/message', $body );
    }

    /**
     * Retrieve delivery attempts for a message.
     *
     * @param int $id The Postal message ID.
     * @return array|WP_Error
     */
    public function get_deliveries( $id ) {
        $body = array(
            'id' => (int) $id,
        );

        return $this->request( '/api/v1/messages/deliveries', $body );
    }

    /**
     * Test the connection to the Postal Server.
     *
     * Sends a deliberately invalid payload to confirm the server is reachable
     * and the API key is valid. A `parameter-error` or `ValidationError` means
     * connectivity + auth are working. An `AccessDenied` error means the key
     * is invalid.
     *
     * @return array {
     *     @type bool   $success Whether the connection is valid.
     *     @type string $message Human-readable result message.
     * }
     */
    public function test_connection() {
        // Send an intentionally invalid request.
        $result = $this->request( '/api/v1/send/message', array(
            'from'    => 'test@test.com',
            'subject' => 'Connection Test',
        ) );

        if ( is_wp_error( $result ) ) {
            return array(
                'success' => false,
                'message' => $result->get_error_message(),
            );
        }

        // If we got a response, check the status.
        $status = isset( $result['status'] ) ? $result['status'] : '';

        // These statuses mean the server received our request and the API key worked.
        if ( in_array( $status, array( 'parameter-error', 'error' ), true ) ) {
            $error_code = isset( $result['data']['code'] ) ? $result['data']['code'] : '';

            // AccessDenied means the API key is invalid.
            if ( 'AccessDenied' === $error_code ) {
                return array(
                    'success' => false,
                    'message' => __( 'API key is invalid. Please check your credentials.', 'postal-server' ),
                );
            }

            // Any other error (NoRecipients, ValidationError, etc.) means connection is good.
            return array(
                'success' => true,
                'message' => __( 'Connection successful! Your Postal Server is reachable and the API key is valid.', 'postal-server' ),
            );
        }

        // Success status (unlikely for this test payload, but handle it).
        if ( 'success' === $status ) {
            return array(
                'success' => true,
                'message' => __( 'Connection successful!', 'postal-server' ),
            );
        }

        // Unknown status.
        return array(
            'success' => false,
            'message' => __( 'Unexpected response from the server. Please verify your server URL.', 'postal-server' ),
        );
    }

    /**
     * Make an HTTP POST request to the Postal API.
     *
     * @param string $endpoint The API endpoint path.
     * @param array  $body     The request body parameters.
     * @return array|WP_Error Parsed JSON response or WP_Error on failure.
     */
    private function request( $endpoint, $body = array() ) {
        $url = untrailingslashit( $this->server_url ) . $endpoint;

        $args = array(
            'method'  => 'POST',
            'timeout' => $this->timeout,
            'headers' => array(
                'Content-Type'     => 'application/json',
                'X-Server-API-Key' => $this->api_key,
            ),
            'body'    => wp_json_encode( $body ),
        );

        $response = wp_remote_post( $url, $args );

        // Check for HTTP errors.
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $http_code = wp_remote_retrieve_response_code( $response );
        $raw_body  = wp_remote_retrieve_body( $response );

        // Handle non-200 status codes.
        if ( $http_code >= 500 ) {
            return new WP_Error(
                'postal_server_error',
                sprintf(
                    /* translators: %d: HTTP status code */
                    __( 'Postal Server returned an error (HTTP %d). Please try again later.', 'postal-server' ),
                    $http_code
                )
            );
        }

        if ( $http_code >= 300 && $http_code < 400 ) {
            return new WP_Error(
                'postal_redirect',
                __( 'The server returned a redirect. Please check your server URL and ensure it uses HTTPS.', 'postal-server' )
            );
        }

        // Parse JSON.
        $data = json_decode( $raw_body, true );

        if ( null === $data ) {
            return new WP_Error(
                'postal_invalid_response',
                __( 'Could not parse the server response. Please verify your server URL.', 'postal-server' )
            );
        }

        return $data;
    }
}
