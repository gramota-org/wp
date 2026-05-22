<?php
/**
 * REST bridge — the browser hits this; this hits Gramota; the gk_live_*
 * key never leaves the server.
 *
 * @package Gramota_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes POST /wp-json/gramota/v1/start-verification.
 *
 * The customer's browser calls this endpoint. We:
 *   1. Verify the WP REST nonce (sent as X-WP-Nonce).
 *   2. Call POST https://api.gramota.eu/v1/verifications with our server key.
 *   3. Return the short-lived clientToken + sessionId to the browser.
 *
 * The widget then polls Gramota directly using the clientToken — we don't
 * proxy that traffic because (a) it's pointless server-side load and
 * (b) the clientToken is explicitly designed for browser use.
 */
class Gramota_Rest_Bridge {

	const NAMESPACE_PATH = 'gramota/v1';

	/**
	 * Register the route on rest_api_init.
	 */
	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the start-verification route.
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE_PATH,
			'/start-verification',
			array(
				'methods'             => WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'handle_start_verification' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);
	}

	/**
	 * Permission check. We require a valid wp_rest nonce — the same one WP
	 * core requires for any logged-out REST mutation when the
	 * X-WP-Nonce header is supplied. WC checkout pages are public, so we
	 * do NOT require a logged-in user.
	 *
	 * @param WP_REST_Request $request
	 * @return bool|WP_Error
	 */
	public function check_permission( WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! $nonce ) {
			$nonce = $request->get_param( '_wpnonce' );
		}
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new WP_Error( 'gramota_bad_nonce', __( 'Invalid or missing nonce.', 'gramota-wp' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Create a Gramota verification and return the browser-safe handles.
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_start_verification( WP_REST_Request $request ) {
		// Preset can be sent by the browser to override the configured
		// default — useful for multi-step checkouts that need different
		// verifications. If absent we use the merchant's saved preset.
		$preset = sanitize_text_field( (string) $request->get_param( 'preset' ) );
		if ( '' === $preset ) {
			$preset = Gramota_Settings::get( 'gramota_preset' );
		}

		// Whitelist — never forward arbitrary strings to the upstream API.
		$allowed = array( 'age-18', 'age-21', 'kyc-basic' );
		if ( ! in_array( $preset, $allowed, true ) ) {
			return new WP_Error( 'gramota_bad_preset', __( 'Unknown verification preset.', 'gramota-wp' ), array( 'status' => 400 ) );
		}

		$client = new Gramota_Api_Client();
		$result = $client->create_verification( $preset );

		if ( is_wp_error( $result ) ) {
			// Pass through whatever HTTP status the API returned (incl. 429
			// once the paid tier ships) so the front-end can react.
			// Future upgrade-prompt UI hook: a 402 / 429 from upstream would
			// surface here and could trigger an in-checkout upgrade CTA.
			$data   = $result->get_error_data();
			$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 502;
			return new WP_Error(
				$result->get_error_code(),
				$result->get_error_message(),
				array( 'status' => $status )
			);
		}

		return new WP_REST_Response(
			array(
				'sessionId'   => $result['session_id'],
				'clientToken' => $result['client_token'],
				'requestUri'  => $result['request_uri'],
				'apiBase'     => Gramota_Settings::api_base_url(),
			),
			201
		);
	}
}
