<?php
/**
 * REST API endpoint for chat and rate limiting.
 *
 * @package AI_Assistant_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AI_Assistant_WP_REST
 */
class AI_Assistant_WP_REST {

	/**
	 * Namespace for REST routes.
	 *
	 * @var string
	 */
	const NAMESPACE = 'ai-assistant/v1';

	/**
	 * Max entries to keep in logs.
	 *
	 * @var int
	 */
	const LOG_CAP = 200;

	/**
	 * Singleton instance.
	 *
	 * @var AI_Assistant_WP_REST|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return AI_Assistant_WP_REST
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Registers REST route.
	 */
	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/chat',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_chat' ),
				'permission_callback' => array( $this, 'check_nonce' ),
				'args'                => array(
					'message'   => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => array( $this, 'sanitize_message' ),
						'validate_callback' => array( $this, 'validate_message' ),
					),
					'pageUrl'   => array(
						'required' => false,
						'type'     => 'string',
						'default'  => '',
					),
					'pageTitle' => array(
						'required' => false,
						'type'     => 'string',
						'default'  => '',
					),
				),
			)
		);
	}

	/**
	 * Permission callback: validate WP nonce from X-WP-Nonce. Return 403 if missing/invalid.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool|WP_Error
	 */
	public function check_nonce( $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( empty( $nonce ) ) {
			return new WP_Error( 'missing_nonce', __( 'Missing nonce.', 'ai-assistant-wp' ), array( 'status' => 403 ) );
		}
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'ai-assistant-wp' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Sanitize message: strip tags and limit length (2000).
	 *
	 * @param string $value Raw message.
	 * @return string
	 */
	public function sanitize_message( $value ) {
		$value = wp_strip_all_tags( $value );
		return strlen( $value ) > 2000 ? substr( $value, 0, 2000 ) : $value;
	}

	/**
	 * Validate message: must be non-empty after sanitization.
	 *
	 * @param string           $value   Sanitized value.
	 * @param WP_REST_Request  $request Request object.
	 * @param string           $param   Param key.
	 * @return true|WP_Error
	 */
	public function validate_message( $value, $request, $param ) {
		if ( '' === $value ) {
			return new WP_Error( 'invalid_message', __( 'Message is required and cannot be empty after sanitization.', 'ai-assistant-wp' ), array( 'status' => 400 ) );
		}
		return true;
	}

	/**
	 * Check rate limit (transient per IP). Return true if allowed, WP_Error with 429 if exceeded.
	 *
	 * @return true|WP_Error
	 */
	private function check_rate_limit() {
		$settings = $this->get_settings();
		$rpm      = isset( $settings['requests_per_minute'] ) ? (int) $settings['requests_per_minute'] : 5;
		$ip       = $this->get_client_ip();
		$key      = 'ai_assistant_rate_' . md5( $ip );
		$count    = (int) get_transient( $key );
		if ( $count >= $rpm ) {
			return new WP_Error( 'rate_limit', __( 'Too many requests. Please try again later.', 'ai-assistant-wp' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Get client IP (respecting proxies).
	 *
	 * @return string
	 */
	private function get_client_ip() {
		$keys = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' );
		foreach ( $keys as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$ip = is_string( $_SERVER[ $key ] ) ? trim( explode( ',', $_SERVER[ $key ] )[0] ) : '';
				if ( $ip ) {
					return $ip;
				}
			}
		}
		return '0.0.0.0';
	}

	/**
	 * Get plugin settings with defaults.
	 *
	 * @return array
	 */
	private function get_settings() {
		$defaults = array(
			'api_key'              => '',
			'model'                => 'gpt-4o-mini',
			'system_prompt'        => 'You are a helpful assistant for this website.',
			'max_tokens'           => 400,
			'requests_per_minute'  => 5,
		);
		$opts = get_option( 'ai_assistant_settings', array() );
		return wp_parse_args( is_array( $opts ) ? $opts : array(), $defaults );
	}

	/**
	 * Append a log entry and cap at LOG_CAP.
	 *
	 * @param array $entry Entry with timestamp, ip_hash, chars_in, chars_out, success.
	 */
	/**
	 * Return a safe, user-facing message for API errors. Quota/billing details stay in logs only.
	 *
	 * @param string $raw_error Error message from OpenAI or other source.
	 * @return string
	 */
	private function get_public_error_message( $raw_error ) {
		$lower = strtolower( $raw_error );
		if ( strpos( $lower, 'quota' ) !== false || strpos( $lower, 'billing' ) !== false || strpos( $lower, 'exceeded' ) !== false ) {
			return __( 'The chat service is temporarily unavailable. Please try again later or contact the site owner.', 'ai-assistant-wp' );
		}
		if ( strpos( $lower, 'invalid api key' ) !== false || strpos( $lower, 'incorrect api key' ) !== false ) {
			return __( 'The chat service is not configured correctly. Please contact the site owner.', 'ai-assistant-wp' );
		}
		// For other errors, show a generic message so we don't leak internal details.
		return __( 'The chat is temporarily unavailable. Please try again in a moment.', 'ai-assistant-wp' );
	}

	/**
	 * Append a log entry and cap at LOG_CAP.
		$logs = get_option( 'ai_assistant_logs', array() );
		if ( ! is_array( $logs ) ) {
			$logs = array();
		}
		array_unshift( $logs, $entry );
		$logs = array_slice( $logs, 0, self::LOG_CAP );
		update_option( 'ai_assistant_logs', $logs );
	}

	/**
	 * Handle POST /chat: rate limit, call OpenAI, log, return reply.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_chat( $request ) {
		$rate = $this->check_rate_limit();
		if ( is_wp_error( $rate ) ) {
			$this->log_request( array(
				'timestamp'  => current_time( 'mysql' ),
				'ip_hash'    => md5( $this->get_client_ip() ),
				'chars_in'   => 0,
				'chars_out'  => 0,
				'success'    => 0,
				'note'       => 'rate_limit',
			) );
			return $rate;
		}

		$message = $request->get_param( 'message' );
		$settings = $this->get_settings();
		$api_key  = isset( $settings['api_key'] ) ? $settings['api_key'] : '';
		if ( empty( $api_key ) ) {
			$this->log_request( array(
				'timestamp'  => current_time( 'mysql' ),
				'ip_hash'    => md5( $this->get_client_ip() ),
				'chars_in'   => strlen( $message ),
				'chars_out'  => 0,
				'success'    => 0,
				'note'       => 'no_api_key',
			) );
			return new WP_Error( 'config', __( 'Chat is not configured. Please contact the site administrator.', 'ai-assistant-wp' ), array( 'status' => 503 ) );
		}

		$model       = isset( $settings['model'] ) ? $settings['model'] : 'gpt-4o-mini';
		$system      = isset( $settings['system_prompt'] ) ? $settings['system_prompt'] : 'You are a helpful assistant for this website.';
		$max_tokens  = isset( $settings['max_tokens'] ) ? (int) $settings['max_tokens'] : 400;

		$result = AI_Assistant_WP_OpenAI::chat( $api_key, $model, $system, $message, $max_tokens );

		$chars_out = 0;
		if ( ! empty( $result['reply'] ) ) {
			$chars_out = strlen( $result['reply'] );
		}

		$this->log_request( array(
			'timestamp' => current_time( 'mysql' ),
			'ip_hash'   => md5( $this->get_client_ip() ),
			'chars_in'  => strlen( $message ),
			'chars_out' => $chars_out,
			'success'   => $result['success'] ? 1 : 0,
			'note'      => $result['success'] ? '' : ( isset( $result['error'] ) ? $result['error'] : 'error' ),
		) );

		if ( ! $result['success'] ) {
			$error_message = isset( $result['error'] ) ? $result['error'] : __( 'An error occurred.', 'ai-assistant-wp' );
			// Don't expose quota/billing details to visitors; show generic message. Full error is in logs.
			$public_message = $this->get_public_error_message( $error_message );
			return new WP_REST_Response(
				array(
					'reply' => '',
					'error' => $public_message,
				),
				200
			);
		}

		return new WP_REST_Response( array( 'reply' => $result['reply'] ), 200 );
	}
}
