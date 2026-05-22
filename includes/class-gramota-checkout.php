<?php
/**
 * WooCommerce checkout integration.
 *
 * Renders the "Verify your identity" panel above the payment block and
 * blocks submission unless the hidden status field reads "verified".
 *
 * @package Gramota_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checkout-side glue: render the panel, enqueue assets, validate on submit.
 */
class Gramota_Checkout {

	/**
	 * Asset handle for our checkout.js. Matches the convention WC uses
	 * for its own scripts (slug-purpose).
	 */
	const SCRIPT_HANDLE = 'gramota-wp-checkout';

	/**
	 * Handle for the externally-hosted widget JS.
	 */
	const WIDGET_HANDLE = 'gramota-widget';

	/**
	 * Handle for the externally-hosted widget CSS.
	 */
	const WIDGET_CSS_HANDLE = 'gramota-widget-css';

	/**
	 * Handle for our own checkout CSS.
	 */
	const STYLE_HANDLE = 'gramota-wp-checkout-css';

	/**
	 * Register WC hooks.
	 */
	public function register_hooks() {
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_on_submit' ) );
	}

	/**
	 * Render the verification panel + enqueue widget + checkout assets.
	 *
	 * Hooked on `woocommerce_review_order_before_payment`, which fires
	 * inside the order-review block on the checkout page — exactly where
	 * the spec asks for "before the Place order button".
	 */
	public function render_panel() {
		// If the API key is not set we still render a stub but disabled,
		// so the merchant testing checkout sees that something is wired
		// but won't yet load assets.
		$api_key_set = '' !== Gramota_Settings::get( 'gramota_api_key' );

		$widget_url     = esc_url( Gramota_Settings::get( 'gramota_widget_url' ) );
		$widget_css_url = esc_url( Gramota_Settings::get( 'gramota_widget_css_url' ) );

		if ( $api_key_set ) {
			wp_enqueue_style(
				self::WIDGET_CSS_HANDLE,
				$widget_css_url,
				array(),
				null // no ?ver — CDN handles cache busting.
			);
			wp_enqueue_style(
				self::STYLE_HANDLE,
				GRAMOTA_WP_URL . 'assets/checkout.css',
				array(),
				GRAMOTA_WP_VERSION
			);

			// Widget script — registered as a dependency of our bridge so
			// the loader guarantees ordering even though WP's enqueue is
			// async by default.
			wp_enqueue_script(
				self::WIDGET_HANDLE,
				$widget_url,
				array(),
				null,
				true
			);
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				GRAMOTA_WP_URL . 'assets/checkout.js',
				array( self::WIDGET_HANDLE ),
				GRAMOTA_WP_VERSION,
				true
			);

			// JS globals the bridge reads. Nonce ties the REST call to the
			// active session so a leaked URL can't be replayed cross-user.
			wp_localize_script(
				self::SCRIPT_HANDLE,
				'GramotaCheckout',
				array(
					'startUrl'      => esc_url_raw( rest_url( 'gramota/v1/start-verification' ) ),
					'nonce'         => wp_create_nonce( 'wp_rest' ),
					'preset'        => Gramota_Settings::get( 'gramota_preset' ),
					'apiBase'       => esc_url_raw( Gramota_Settings::api_base_url() ),
					'i18n'          => array(
						'title'   => __( 'Verify your identity', 'gramota-wp' ),
						'desc'    => __( 'Scan the QR code with your EU Digital Identity Wallet to confirm you are eligible for this purchase. We never see your wallet contents — only a yes/no result.', 'gramota-wp' ),
						'loading' => __( 'Loading verification…', 'gramota-wp' ),
						'error'   => __( 'Could not start verification. Please refresh and try again.', 'gramota-wp' ),
					),
				)
			);
		}

		echo '<div class="gramota-checkout-panel" data-gramota-ready="' . esc_attr( $api_key_set ? '1' : '0' ) . '">';
		echo '<h3>' . esc_html__( 'Verify your identity', 'gramota-wp' ) . '</h3>';
		echo '<p class="description">' . esc_html__( 'Scan the QR code with your EU Digital Identity Wallet to confirm you are eligible for this purchase. We never see your wallet contents — only a yes/no result.', 'gramota-wp' ) . '</p>';
		echo '<div id="gramota-widget-container"></div>';
		echo '<input type="hidden" id="gramota-verification-id" name="gramota_verification_id" value="" />';
		echo '<input type="hidden" id="gramota-verification-status" name="gramota_verification_status" value="pending" />';

		if ( ! $api_key_set ) {
			echo '<p class="gramota-warning"><em>' . esc_html__( 'Gramota is not configured (missing API key). Verification is skipped.', 'gramota-wp' ) . '</em></p>';
		}

		echo '</div>';
	}

	/**
	 * Server-side gate. WC will display every wc_add_notice('error', ...) as
	 * a checkout error and refuse to place the order.
	 *
	 * If the merchant hasn't configured an API key we let the order through
	 * — the merchant has bigger problems than checkout enforcement at that
	 * point, and we don't want to brick a live store the moment the plugin
	 * is activated.
	 */
	public function validate_on_submit() {
		if ( '' === Gramota_Settings::get( 'gramota_api_key' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce itself before reaching this hook.
		$status = isset( $_POST['gramota_verification_status'] )
			? sanitize_text_field( wp_unslash( $_POST['gramota_verification_status'] ) )
			: '';
		// phpcs:enable

		if ( 'verified' !== $status ) {
			wc_add_notice(
				__( 'Please complete identity verification before placing your order.', 'gramota-wp' ),
				'error'
			);
		}
	}
}
