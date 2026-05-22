/**
 * Bridges the Gramota widget to WooCommerce's checkout form.
 *
 * Flow:
 *  1. On DOMContentLoaded, hit /wp-json/gramota/v1/start-verification.
 *  2. Mount the widget into #gramota-widget-container.
 *  3. When the widget's onComplete fires, write the result into the two
 *     hidden inputs WooCommerce will POST as part of the checkout form.
 *
 * Vanilla JS by design — WooCommerce ships jQuery but we don't want to
 * couple to it. Smaller surface, easier to debug, easier to drop in.
 */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	ready(function () {
		var panel = document.querySelector('.gramota-checkout-panel');
		if (!panel || panel.getAttribute('data-gramota-ready') !== '1') {
			// Plugin not configured — nothing to do.
			return;
		}

		var container = document.getElementById('gramota-widget-container');
		var idField = document.getElementById('gramota-verification-id');
		var statusField = document.getElementById('gramota-verification-status');

		if (!container || !idField || !statusField) {
			return;
		}

		var config = window.GramotaCheckout || {};
		if (!config.startUrl) {
			showError(container, 'Gramota: missing checkout config.');
			return;
		}

		showLoading(container, config.i18n && config.i18n.loading);

		startVerification(config)
			.then(function (session) {
				mountWidget(config, session, container, idField, statusField);
			})
			.catch(function (err) {
				console.error('[gramota-wp] start-verification failed', err);
				showError(container, (config.i18n && config.i18n.error) || 'Verification could not be started.');
			});

		// WooCommerce's checkout updates the order review fragment via AJAX,
		// which can blow away our DOM. Re-render whenever WC swaps the
		// review-order block back in. The 'updated_checkout' event is
		// dispatched on document.body by WC's checkout.js.
		document.body.addEventListener('updated_checkout', function () {
			var freshContainer = document.getElementById('gramota-widget-container');
			if (freshContainer && !freshContainer.hasChildNodes()) {
				// Mount again with a brand-new session.
				ready(function () { /* re-run via reload of this script not needed; just remount */ });
				startVerification(config)
					.then(function (session) {
						mountWidget(
							config,
							session,
							document.getElementById('gramota-widget-container'),
							document.getElementById('gramota-verification-id'),
							document.getElementById('gramota-verification-status')
						);
					})
					.catch(function (err) {
						console.error('[gramota-wp] re-mount failed', err);
					});
			}
		});
	});

	/**
	 * POST to the WordPress REST bridge.
	 */
	function startVerification(config) {
		return fetch(config.startUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': config.nonce || ''
			},
			body: JSON.stringify({ preset: config.preset })
		}).then(function (res) {
			if (!res.ok) {
				return res.json().then(function (body) {
					var msg = (body && body.message) || ('HTTP ' + res.status);
					var err = new Error(msg);
					err.status = res.status;
					err.body = body;
					throw err;
				});
			}
			return res.json();
		});
	}

	/**
	 * Mount the widget once we have a session.
	 */
	function mountWidget(config, session, container, idField, statusField) {
		if (!window.Gramota || typeof window.Gramota.mount !== 'function') {
			showError(container, 'Gramota widget script did not load.');
			return;
		}

		// Drop the loading placeholder before mounting.
		container.innerHTML = '';

		window.Gramota.mount(container, {
			sessionId: session.sessionId,
			clientToken: session.clientToken,
			apiBase: session.apiBase || config.apiBase,
			lang: (navigator.language && navigator.language.toLowerCase().indexOf('bg') === 0) ? 'bg' : 'en',
			onComplete: function (result) {
				if (!result) { return; }
				idField.value = result.sessionId || session.sessionId;
				statusField.value = result.status || 'failed';

				if (result.status === 'verified') {
					// Clear any prior WC notice. WC re-renders notices on
					// 'updated_checkout' so we don't need to manipulate the
					// DOM directly — but if the user already attempted to
					// submit, this gives instant feedback.
					var notices = document.querySelectorAll('.woocommerce-error, .woocommerce-NoticeGroup');
					notices.forEach(function (n) { n.remove(); });
				}
			}
		});
	}

	function showLoading(container, message) {
		container.innerHTML = '<div class="gramota-loading"><span class="gramota-spinner" aria-hidden="true"></span><span>' +
			escapeHtml(message || 'Loading…') + '</span></div>';
	}

	function showError(container, message) {
		container.innerHTML = '<div class="gramota-error" role="alert">' + escapeHtml(message) + '</div>';
	}

	function escapeHtml(s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
})();
