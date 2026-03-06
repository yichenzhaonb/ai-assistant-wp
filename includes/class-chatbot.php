<?php
/**
 * Shortcode, asset enqueue, and frontend config for the chatbot.
 *
 * @package AI_Assistant_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AI_Assistant_WP_Chatbot
 */
class AI_Assistant_WP_Chatbot {

	/**
	 * Singleton instance.
	 *
	 * @var AI_Assistant_WP_Chatbot|null
	 */
	private static $instance = null;

	/**
	 * Whether shortcode was rendered (so we enqueue only when present).
	 *
	 * @var bool
	 */
	private $shortcode_used = false;

	/**
	 * Get singleton instance.
	 *
	 * @return AI_Assistant_WP_Chatbot
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_shortcode( 'ai_chatbot', array( $this, 'render_shortcode' ) );
		add_action( 'wp_footer', array( $this, 'maybe_enqueue_assets' ), 5 );
	}

	/**
	 * Render [ai_chatbot] shortcode. Use unique ID for multiple instances.
	 *
	 * @param array $atts Shortcode attributes (reserved for future use).
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$this->shortcode_used = true;
		$id = esc_attr( wp_unique_id( 'ai-chatbot-' ) );
		$placeholder = esc_html__( 'Type your message...', 'ai-assistant-wp' );
		$send_label  = esc_attr__( 'Send', 'ai-assistant-wp' );
		ob_start();
		?>
		<div id="<?php echo $id; ?>" class="ai-chatbot-wrap" data-instance="<?php echo $id; ?>">
			<div class="ai-chatbot-messages"></div>
			<div class="ai-chatbot-input-wrap">
				<textarea class="ai-chatbot-input" rows="2" placeholder="<?php echo $placeholder; ?>" maxlength="2000"></textarea>
				<button type="button" class="ai-chatbot-send" aria-label="<?php echo $send_label; ?>"><?php echo esc_html__( 'Send', 'ai-assistant-wp' ); ?></button>
			</div>
			<div class="ai-chatbot-error" role="alert" hidden></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Enqueue scripts and styles only when shortcode is present; localize rest url, nonce, and settings.
	 */
	public function maybe_enqueue_assets() {
		if ( ! $this->shortcode_used ) {
			return;
		}
		$rest_url = rest_url( 'ai-assistant/v1/chat' );
		$nonce    = wp_create_nonce( 'wp_rest' );
		wp_enqueue_style(
			'ai-chatbot-css',
			AI_ASSISTANT_WP_PLUGIN_URL . 'assets/chatbot.css',
			array(),
			AI_ASSISTANT_WP_VERSION
		);
		wp_enqueue_script(
			'ai-chatbot-js',
			AI_ASSISTANT_WP_PLUGIN_URL . 'assets/chatbot.js',
			array(),
			AI_ASSISTANT_WP_VERSION,
			true
		);
		wp_localize_script( 'ai-chatbot-js', 'aiChatbotConfig', array(
			'restUrl'   => $rest_url,
			'nonce'     => $nonce,
			'sendLabel' => __( 'Send', 'ai-assistant-wp' ),
			'strings'   => array(
				'sending'   => __( 'Sending...', 'ai-assistant-wp' ),
				'error'     => __( 'Something went wrong. Please try again.', 'ai-assistant-wp' ),
				'rateLimit' => __( 'Too many requests. Please try again in a minute.', 'ai-assistant-wp' ),
			),
		) );
	}
}
