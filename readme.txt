=== AI Chatbot for WordPress ===

Contributors: (your name)
Tags: chatbot, openai, ai, assistant
Requires at least: 5.8
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a simple OpenAI-powered chatbot to your site via shortcode [ai_chatbot]. Configure your API key and behavior in Settings → AI Chatbot.

== Description ==

This plugin adds a chat widget to your WordPress site powered by OpenAI's API. Visitors can type messages and receive AI-generated replies. Ideal for site FAQs, support, or general assistance.

Features:

* Admin settings for OpenAI API key, model, system prompt, max tokens, and rate limit
* Shortcode: [ai_chatbot] to place the chat anywhere
* REST API endpoint with nonce verification and per-IP rate limiting
* Basic usage logs (last 200 entries, view last 50 in admin, option to clear)

== Installation ==

1. Upload the plugin folder to wp-content/plugins/
2. Activate "AI Chatbot for WordPress" in the Plugins screen
3. Go to Settings → AI Chatbot and enter your OpenAI API key
4. Add the shortcode [ai_chatbot] to any post or page

== Usage ==

* Shortcode: [ai_chatbot]
* Optional: Gutenberg block (stubbed for future release)

== Development mode (mock API) ==

To test the frontend, REST API, and UI without calling OpenAI or incurring cost, add this to your wp-config.php (above "That's all, stop editing!"):

define('AI_ASSISTANT_DEV_MODE', true);

With dev mode on, the plugin returns a fake response instead of calling the API. No API key is required. Remember to remove or set to false before going live.

== External Services ==

This plugin sends user-submitted chat messages to OpenAI's API (https://openai.com) to generate replies. Use of the chatbot is subject to OpenAI's terms of service and privacy policy. The site administrator is responsible for API key security and usage costs.

== Privacy ==

* User input: Messages typed in the chat are sent to OpenAI's servers to generate responses. Do not use for sensitive or confidential information unless you have reviewed OpenAI's data usage policies.
* Logging: The plugin may log request metadata (timestamp, hashed IP, character counts, success/failure) for administration and debugging. Stored logs are kept in the WordPress database (option ai_assistant_logs) and can be cleared from Settings → AI Chatbot Logs.
* The OpenAI API key is stored in the WordPress database and is never sent to the frontend or exposed to visitors.

== Changelog ==

= 1.0.0 =
* Initial release. Admin settings, shortcode, REST chat endpoint, nonce/rate limit/input limits, usage logs.
