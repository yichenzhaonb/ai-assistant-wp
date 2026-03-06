<?php
/**
 * OpenAI API client wrapper using wp_remote_post.
 *
 * @package AI_Assistant_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AI_Assistant_WP_OpenAI
 */
class AI_Assistant_WP_OpenAI {

	/**
	 * OpenAI API URL for chat completions.
	 *
	 * @var string
	 */
	const API_URL = 'https://api.openai.com/v1/chat/completions';

	/**
	 * Send a chat message to OpenAI and return the assistant reply.
	 *
	 * @param string $api_key   API key (must not be empty).
	 * @param string $model     Model name (e.g. gpt-4o-mini).
	 * @param string $system    System prompt.
	 * @param string $user_msg  User message.
	 * @param int    $max_tokens Max tokens for response.
	 * @return array{ success: bool, reply?: string, error?: string }
	 */
	public static function chat( $api_key, $model, $system, $user_msg, $max_tokens = 400 ) {
		if ( empty( $user_msg ) ) {
			return array(
				'success' => false,
				'error'   => __( 'Missing API key or message.', 'ai-assistant-wp' ),
			);
		}

		// Dev mode: return mock response without calling OpenAI (no API key or cost).
		if ( defined( 'AI_ASSISTANT_DEV_MODE' ) && AI_ASSISTANT_DEV_MODE ) {
			$mock = sprintf(
				/* translators: %s: the user's message (echoed back in mock) */
				__( 'This is a mock AI response for testing. You said: "%s"', 'ai-assistant-wp' ),
				$user_msg
			);
			return array(
				'success' => true,
				'reply'   => $mock,
			);
		}

		if ( empty( $api_key ) ) {
			return array(
				'success' => false,
				'error'   => __( 'Missing API key or message.', 'ai-assistant-wp' ),
			);
		}

		$body = array(
			'model'      => $model,
			'max_tokens' => (int) $max_tokens,
			'messages'   => array(
				array(
					'role'    => 'system',
					'content' => $system,
				),
				array(
					'role'    => 'user',
					'content' => $user_msg,
				),
			),
		);

		$response = wp_remote_post(
			self::API_URL,
			array(
				'timeout' => 60,
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $api_key,
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body_raw = wp_remote_retrieve_body( $response );
		$data = json_decode( $body_raw, true );

		if ( $code !== 200 ) {
			$error = isset( $data['error']['message'] ) ? $data['error']['message'] : $body_raw;
			return array(
				'success' => false,
				'error'   => $error,
			);
		}

		$reply = '';
		if ( ! empty( $data['choices'][0]['message']['content'] ) ) {
			$reply = trim( $data['choices'][0]['message']['content'] );
		}

		return array(
			'success' => true,
			'reply'   => $reply,
		);
	}
}
