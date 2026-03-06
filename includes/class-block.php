<?php
/**
 * Gutenberg block (stub): renders [ai_chatbot] shortcode. Structure for future block UI.
 *
 * @package AI_Assistant_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AI_Assistant_WP_Block
 */
class AI_Assistant_WP_Block {

	/**
	 * Register block.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			'ai-assistant-wp/chatbot',
			array(
				'api_version'     => 2,
				'title'           => __( 'AI Chatbot', 'ai-assistant-wp' ),
				'description'     => __( 'Insert the AI-powered chatbot.', 'ai-assistant-wp' ),
				'category'        => 'widgets',
				'icon'             => 'dashicons-format-chat',
				'keywords'         => array( 'chat', 'ai', 'openai', 'assistant' ),
				'supports'         => array(
					'html' => false,
				),
				'render_callback'  => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Render block: output shortcode. (Stub structure for future block attributes/UI.)
	 *
	 * @param array $attributes Block attributes (reserved for later).
	 * @return string
	 */
	public static function render( $attributes = array() ) {
		return do_shortcode( '[ai_chatbot]' );
	}
}
