<?php
/**
 * Plugin Name: AI Chatbot for WordPress
 * Plugin URI: https://example.com/ai-chatbot-wp
 * Description: Adds a simple OpenAI-powered chatbot to your site via shortcode.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-assistant-wp
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AI_ASSISTANT_WP_VERSION', '1.0.0' );
define( 'AI_ASSISTANT_WP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AI_ASSISTANT_WP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AI_ASSISTANT_WP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once AI_ASSISTANT_WP_PLUGIN_DIR . 'includes/class-openai.php';
require_once AI_ASSISTANT_WP_PLUGIN_DIR . 'includes/class-rest.php';
require_once AI_ASSISTANT_WP_PLUGIN_DIR . 'includes/class-chatbot.php';
require_once AI_ASSISTANT_WP_PLUGIN_DIR . 'includes/class-admin.php';
require_once AI_ASSISTANT_WP_PLUGIN_DIR . 'includes/class-block.php';

/**
 * Activation: ensure logs option exists (capped at 200 entries).
 */
function ai_assistant_wp_activate() {
	if ( get_option( 'ai_assistant_logs' ) === false ) {
		add_option( 'ai_assistant_logs', array() );
	}
}
register_activation_hook( __FILE__, 'ai_assistant_wp_activate' );

/**
 * Bootstrap plugin components.
 */
function ai_assistant_wp_init() {
	AI_Assistant_WP_Admin::get_instance();
	AI_Assistant_WP_REST::get_instance();
	AI_Assistant_WP_Chatbot::get_instance();
	AI_Assistant_WP_Block::register();
}
add_action( 'init', 'ai_assistant_wp_init' );
