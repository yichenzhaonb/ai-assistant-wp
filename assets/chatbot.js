/**
 * AI Chatbot for WordPress - frontend chat UI.
 * Sends messages to REST API with X-WP-Nonce, shows loading and errors.
 */
(function () {
	'use strict';

	var config = window.aiChatbotConfig || {};
	var restUrl = config.restUrl || '';
	var nonce = config.nonce || '';
	var strings = config.strings || {};

	function init() {
		document.querySelectorAll('.ai-chatbot-wrap').forEach(function (wrap) {
			var messages = wrap.querySelector('.ai-chatbot-messages');
			var input = wrap.querySelector('.ai-chatbot-input');
			var sendBtn = wrap.querySelector('.ai-chatbot-send');
			var errorEl = wrap.querySelector('.ai-chatbot-error');
			if (!messages || !input || !sendBtn) return;

			function showError(msg) {
				if (errorEl) {
					errorEl.textContent = msg;
					errorEl.hidden = false;
				}
			}
			function hideError() {
				if (errorEl) errorEl.hidden = true;
			}

			function addMessage(role, text) {
				var div = document.createElement('div');
				div.className = 'ai-chatbot-msg ai-chatbot-msg--' + role;
				div.setAttribute('role', 'log');
				var content = document.createElement('div');
				content.className = 'ai-chatbot-msg-content';
				content.textContent = text;
				div.appendChild(content);
				messages.appendChild(div);
				messages.scrollTop = messages.scrollHeight;
			}

			function setLoading(on) {
				sendBtn.disabled = on;
				sendBtn.textContent = on ? (strings.sending || 'Sending...') : (config.sendLabel || 'Send');
			}

			function sendMessage() {
				var message = (input.value || '').trim();
				if (!message || !restUrl || !nonce) return;
				hideError();
				addMessage('user', message);
				input.value = '';
				setLoading(true);

				var body = JSON.stringify({
					message: message,
					pageUrl: window.location.href || '',
					pageTitle: document.title || ''
				});

				fetch(restUrl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-WP-Nonce': nonce
					},
					body: body,
					credentials: 'same-origin'
				})
					.then(function (res) {
						return res.json().then(function (data) {
							return { status: res.status, data: data };
						});
					})
					.then(function (result) {
						if (result.status === 429) {
							showError(strings.rateLimit || 'Too many requests. Please try again in a minute.');
							return;
						}
						if (result.data.reply) {
							addMessage('assistant', result.data.reply);
						} else if (result.data.error) {
							showError(result.data.error);
						} else if (result.data.message) {
							showError(result.data.message);
						} else {
							showError(strings.error || 'Something went wrong. Please try again.');
						}
					})
					.catch(function () {
						showError(strings.error || 'Something went wrong. Please try again.');
					})
					.finally(function () {
						setLoading(false);
					});
			}

			sendBtn.addEventListener('click', sendMessage);
			input.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' && !e.shiftKey) {
					e.preventDefault();
					sendMessage();
				}
			});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
