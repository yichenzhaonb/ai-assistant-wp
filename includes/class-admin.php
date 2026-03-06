<?php
/**
 * Admin settings page and usage logs page.
 *
 * @package AI_Assistant_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AI_Assistant_WP_Admin
 */
class AI_Assistant_WP_Admin {

	/**
	 * Option key for settings.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'ai_assistant_settings';

	/**
	 * Option key for logs.
	 *
	 * @var string
	 */
	const LOG_OPTION_KEY = 'ai_assistant_logs';

	/**
	 * Singleton instance.
	 *
	 * @var AI_Assistant_WP_Admin|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return AI_Assistant_WP_Admin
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
		add_action( 'admin_menu', array( $this, 'add_menus' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'handle_clear_logs' ) );
	}

	/**
	 * Add settings and logs under one Settings submenu.
	 */
	public function add_menus() {
		add_options_page(
			__( 'AI Chatbot', 'ai-assistant-wp' ),
			__( 'AI Chatbot', 'ai-assistant-wp' ),
			'manage_options',
			'ai-assistant-wp',
			array( $this, 'render_settings_page' )
		);
		add_options_page(
			__( 'AI Chatbot Logs', 'ai-assistant-wp' ),
			__( 'Chatbot Logs', 'ai-assistant-wp' ),
			'manage_options',
			'ai-assistant-wp-logs',
			array( $this, 'render_logs_page' )
		);
	}

	/**
	 * Register settings and sanitize callbacks.
	 */
	public function register_settings() {
		register_setting(
			'ai_assistant_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);

		add_settings_section(
			'ai_assistant_main',
			__( 'OpenAI Configuration', 'ai-assistant-wp' ),
			array( $this, 'section_callback' ),
			'ai-assistant-wp'
		);

		add_settings_field(
			'ai_assistant_api_key',
			__( 'OpenAI API Key', 'ai-assistant-wp' ),
			array( $this, 'field_api_key' ),
			'ai-assistant-wp',
			'ai_assistant_main'
		);
		add_settings_field(
			'ai_assistant_model',
			__( 'Model', 'ai-assistant-wp' ),
			array( $this, 'field_model' ),
			'ai-assistant-wp',
			'ai_assistant_main'
		);
		add_settings_field(
			'ai_assistant_system_prompt',
			__( 'System Prompt', 'ai-assistant-wp' ),
			array( $this, 'field_system_prompt' ),
			'ai-assistant-wp',
			'ai_assistant_main'
		);
		add_settings_field(
			'ai_assistant_max_tokens',
			__( 'Max Tokens', 'ai-assistant-wp' ),
			array( $this, 'field_max_tokens' ),
			'ai-assistant-wp',
			'ai_assistant_main'
		);
		add_settings_field(
			'ai_assistant_requests_per_minute',
			__( 'Requests per minute per IP', 'ai-assistant-wp' ),
			array( $this, 'field_requests_per_minute' ),
			'ai-assistant-wp',
			'ai_assistant_main'
		);
	}

	/**
	 * Sanitize settings. Never expose API key to frontend (stored only in DB).
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}
		$out = array();
		if ( isset( $input['api_key'] ) && is_string( $input['api_key'] ) ) {
			$out['api_key'] = sanitize_text_field( trim( $input['api_key'] ) );
		}
		if ( isset( $input['model'] ) && is_string( $input['model'] ) ) {
			$out['model'] = sanitize_text_field( $input['model'] );
		}
		if ( isset( $input['system_prompt'] ) && is_string( $input['system_prompt'] ) ) {
			$out['system_prompt'] = sanitize_textarea_field( $input['system_prompt'] );
		}
		if ( isset( $input['max_tokens'] ) ) {
			$out['max_tokens'] = max( 1, min( 4096, (int) $input['max_tokens'] ) );
		}
		if ( isset( $input['requests_per_minute'] ) ) {
			$out['requests_per_minute'] = max( 1, min( 120, (int) $input['requests_per_minute'] ) );
		}
		return $out;
	}

	/**
	 * Section description.
	 */
	public function section_callback() {
		echo '<p>' . esc_html__( 'Configure the OpenAI-powered chatbot. API key is stored in the database and never sent to the frontend.', 'ai-assistant-wp' ) . '</p>';
		echo '<p class="description">' . esc_html__( 'If you see "quota" or "billing" errors in the usage logs, check your OpenAI account plan and billing at platform.openai.com.', 'ai-assistant-wp' ) . '</p>';
	}

	/**
	 * Field: API key (password type).
	 */
	public function field_api_key() {
		$opts = get_option( self::OPTION_KEY, array() );
		$val  = isset( $opts['api_key'] ) ? $opts['api_key'] : '';
		echo '<input type="password" name="' . esc_attr( self::OPTION_KEY ) . '[api_key]" value="' . esc_attr( $val ) . '" class="regular-text" autocomplete="off" />';
		echo '<p class="description">' . esc_html__( 'Your OpenAI API key. Keep it secret.', 'ai-assistant-wp' ) . '</p>';
	}

	/**
	 * Field: model.
	 */
	public function field_model() {
		$opts = get_option( self::OPTION_KEY, array() );
		$val  = isset( $opts['model'] ) ? $opts['model'] : 'gpt-4o-mini';
		echo '<input type="text" name="' . esc_attr( self::OPTION_KEY ) . '[model]" value="' . esc_attr( $val ) . '" class="regular-text" />';
		echo '<p class="description">' . esc_html__( 'Default: gpt-4o-mini', 'ai-assistant-wp' ) . '</p>';
	}

	/**
	 * Field: system prompt.
	 */
	public function field_system_prompt() {
		$opts = get_option( self::OPTION_KEY, array() );
		$val  = isset( $opts['system_prompt'] ) ? $opts['system_prompt'] : 'You are a helpful assistant for this website.';
		echo '<textarea name="' . esc_attr( self::OPTION_KEY ) . '[system_prompt]" rows="4" class="large-text">' . esc_textarea( $val ) . '</textarea>';
	}

	/**
	 * Field: max tokens.
	 */
	public function field_max_tokens() {
		$opts = get_option( self::OPTION_KEY, array() );
		$val  = isset( $opts['max_tokens'] ) ? (int) $opts['max_tokens'] : 400;
		echo '<input type="number" name="' . esc_attr( self::OPTION_KEY ) . '[max_tokens]" value="' . esc_attr( $val ) . '" min="1" max="4096" />';
		echo '<p class="description">' . esc_html__( 'Default: 400', 'ai-assistant-wp' ) . '</p>';
	}

	/**
	 * Field: requests per minute.
	 */
	public function field_requests_per_minute() {
		$opts = get_option( self::OPTION_KEY, array() );
		$val  = isset( $opts['requests_per_minute'] ) ? (int) $opts['requests_per_minute'] : 5;
		echo '<input type="number" name="' . esc_attr( self::OPTION_KEY ) . '[requests_per_minute]" value="' . esc_attr( $val ) . '" min="1" max="120" />';
		echo '<p class="description">' . esc_html__( 'Default: 5', 'ai-assistant-wp' ) . '</p>';
	}

	/**
	 * Render main settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AI Chatbot Settings', 'ai-assistant-wp' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'ai_assistant_settings_group' );
				do_settings_sections( 'ai-assistant-wp' );
				submit_button();
				?>
			</form>
			<p>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=ai-assistant-wp-logs' ) ); ?>"><?php esc_html_e( 'View usage logs', 'ai-assistant-wp' ); ?></a>
			</p>
			<p>
				<strong><?php esc_html_e( 'Shortcode', 'ai-assistant-wp' ); ?></strong>: <code>[ai_chatbot]</code>
			</p>
		</div>
		<?php
	}

	/**
	 * Handle clear logs action.
	 */
	public function handle_clear_logs() {
		if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'ai-assistant-wp-logs' ) {
			return;
		}
		if ( ! isset( $_GET['action'] ) || $_GET['action'] !== 'clear' ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'ai_assistant_clear_logs' ) ) {
			return;
		}
		update_option( self::LOG_OPTION_KEY, array() );
		wp_safe_redirect( add_query_arg( array( 'page' => 'ai-assistant-wp-logs', 'cleared' => '1' ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	/**
	 * Render logs page: last 50 entries and clear button.
	 */
	public function render_logs_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$logs = get_option( self::LOG_OPTION_KEY, array() );
		if ( ! is_array( $logs ) ) {
			$logs = array();
		}
		$logs = array_slice( $logs, 0, 50 );
		$clear_url = wp_nonce_url( add_query_arg( array( 'page' => 'ai-assistant-wp-logs', 'action' => 'clear' ), admin_url( 'options-general.php' ) ), 'ai_assistant_clear_logs' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AI Chatbot Usage Logs', 'ai-assistant-wp' ); ?></h1>
			<?php if ( isset( $_GET['cleared'] ) && $_GET['cleared'] === '1' ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Logs cleared.', 'ai-assistant-wp' ); ?></p></div>
			<?php endif; ?>
			<p>
				<a href="<?php echo esc_url( $clear_url ); ?>" class="button" onclick="return confirm('<?php echo esc_js( __( 'Clear all logs?', 'ai-assistant-wp' ) ); ?>');"><?php esc_html_e( 'Clear logs', 'ai-assistant-wp' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=ai-assistant-wp' ) ); ?>"><?php esc_html_e( 'Back to settings', 'ai-assistant-wp' ); ?></a>
			</p>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Time', 'ai-assistant-wp' ); ?></th>
						<th><?php esc_html_e( 'IP (hash)', 'ai-assistant-wp' ); ?></th>
						<th><?php esc_html_e( 'Chars in', 'ai-assistant-wp' ); ?></th>
						<th><?php esc_html_e( 'Chars out', 'ai-assistant-wp' ); ?></th>
						<th><?php esc_html_e( 'Success', 'ai-assistant-wp' ); ?></th>
						<th><?php esc_html_e( 'Note', 'ai-assistant-wp' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $logs ) ) : ?>
						<tr><td colspan="6"><?php esc_html_e( 'No logs yet.', 'ai-assistant-wp' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $logs as $entry ) : ?>
							<tr>
								<td><?php echo esc_html( isset( $entry['timestamp'] ) ? $entry['timestamp'] : '-' ); ?></td>
								<td><code><?php echo esc_html( isset( $entry['ip_hash'] ) ? $entry['ip_hash'] : '-' ); ?></code></td>
								<td><?php echo esc_html( isset( $entry['chars_in'] ) ? (string) $entry['chars_in'] : '-' ); ?></td>
								<td><?php echo esc_html( isset( $entry['chars_out'] ) ? (string) $entry['chars_out'] : '-' ); ?></td>
								<td><?php echo isset( $entry['success'] ) && $entry['success'] ? esc_html__( 'Yes', 'ai-assistant-wp' ) : esc_html__( 'No', 'ai-assistant-wp' ); ?></td>
								<td><?php echo esc_html( isset( $entry['note'] ) ? $entry['note'] : '' ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
