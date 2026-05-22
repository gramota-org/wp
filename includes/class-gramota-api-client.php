<?php
/**
 * Thin HTTP wrapper around the Gramota verification API.
 *
 * @package Gramota_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Minimal client. One method: create a verification session. We don't
 * proxy the GET /v1/verifications/:id call from PHP — the widget polls
 * it directly from the browser using the short-lived clientToken.
 *
 * Future-paid-tier note: when the merchant exceeds their free-tier quota
 * the Gramota API will respond with 429 + a body describing the upgrade
 * URL. We surface that 429 verbatim to the front-end so the widget (or a
 * future upgrade-prompt UI in checkout.js) can present whatever the API
 * tells it to. No special-casing in this layer.
 */
class Gramota_Api_Client {

	/**
	 * Create a verification session.
	 *
	 * @param string $preset Preset slug (age-18 | age-21 | kyc-basic).
	 * @return array|WP_Error  array{ session_id: string, client_token: string, request_uri: string } or WP_Error.
	 */
	public function create_verification( $preset ) {
		$api_key = Gramota_Settings::get( 'gramota_api_key' );
		if ( '' === $api_key ) {
			return new WP_Error( 'gramota_no_key', __( 'Gramota API key is not configured.', 'gramota-wp' ) );
		}

		$url = trailingslashit( Gramota_Settings::api_base_url() ) . 'v1/verifications';

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
					'User-Agent'    => 'gramota-wp/' . GRAMOTA_WP_VERSION . '; ' . home_url(),
				),
				'body'    => wp_json_encode( array( 'preset' => $preset ) ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error(
				'gramota_api_error',
				sprintf( /* translators: %d: HTTP status code */ __( 'Gramota API returned HTTP %d.', 'gramota-wp' ), $code ),
				array(
					'status' => $code,
					'body'   => $body,
				)
			);
		}

		if ( ! is_array( $body ) || empty( $body['id'] ) || empty( $body['clientToken'] ) ) {
			return new WP_Error( 'gramota_bad_response', __( 'Gramota API returned an unexpected response shape.', 'gramota-wp' ) );
		}

		return array(
			'session_id'   => (string) $body['id'],
			'client_token' => (string) $body['clientToken'],
			'request_uri'  => isset( $body['requestUri'] ) ? (string) $body['requestUri'] : '',
		);
	}
}
