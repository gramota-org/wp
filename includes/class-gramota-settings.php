<?php
/**
 * WooCommerce Settings tab — "Gramota".
 *
 * @package Gramota_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a "Gramota" tab to WooCommerce → Settings and persists the values
 * as individual wp_options (not a single serialized blob — keeps things
 * legible and editable via wp-cli option update).
 */
class Gramota_Settings {

	/**
	 * Tab slug used in the URL: ?tab=gramota
	 */
	const TAB_ID = 'gramota';

	/**
	 * Default values for each setting. Used both when no row is present
	 * in wp_options and when the customer-facing code falls back.
	 */
	const DEFAULTS = array(
		'gramota_api_key'        => '',
		'gramota_preset'         => 'age-18',
		'gramota_test_mode'      => 'no',
		'gramota_widget_url'     => 'https://cdn.gramota.eu/widget/v1/gramota-widget.js',
		'gramota_widget_css_url' => 'https://cdn.gramota.eu/widget/v1/gramota-widget.css',
	);

	/**
	 * Register WooCommerce settings hooks.
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_' . self::TAB_ID, array( $this, 'render_tab' ) );
		add_action( 'woocommerce_update_options_' . self::TAB_ID, array( $this, 'save_tab' ) );

		// Sanity-check + mask the api_key value on save.
		add_filter( 'woocommerce_admin_settings_sanitize_option_gramota_api_key', array( $this, 'sanitize_api_key' ), 10, 3 );
	}

	/**
	 * Get a single setting with fallback to DEFAULTS.
	 *
	 * @param string $key Option key.
	 * @return string
	 */
	public static function get( $key ) {
		$default = self::DEFAULTS[ $key ] ?? '';
		return (string) get_option( $key, $default );
	}

	/**
	 * Resolved API base URL. Test mode currently toggles a UI flag only — once
	 * api.test.gramota.eu exists this branch flips to that host. Until then
	 * we still hit api.gramota.eu so merchants can already wire the toggle.
	 *
	 * @return string
	 */
	public static function api_base_url() {
		// TODO: when api.test.gramota.eu is live, change this to:
		//   return self::get( 'gramota_test_mode' ) === 'yes'
		//       ? 'https://api.test.gramota.eu'
		//       : 'https://api.gramota.eu';
		return 'https://api.gramota.eu';
	}

	/**
	 * @param array $tabs
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs[ self::TAB_ID ] = __( 'Gramota', 'gramota-wp' );
		return $tabs;
	}

	/**
	 * Render the tab body using WooCommerce's settings helpers so the
	 * styling matches every other WC tab.
	 */
	public function render_tab() {
		woocommerce_admin_fields( $this->get_field_definitions() );
	}

	/**
	 * Save handler. Delegates to WC's update helper which knows how to
	 * read $_POST keyed by the `id` of each field.
	 */
	public function save_tab() {
		woocommerce_update_options( $this->get_field_definitions() );
	}

	/**
	 * Validate the API key on save. We accept empty (merchant clearing it)
	 * or anything starting with `gk_live_`. Anything else gets dropped with
	 * an admin notice — better than silently saving garbage.
	 *
	 * @param mixed $value     Sanitized value about to be saved.
	 * @param array $option    Field definition.
	 * @param mixed $raw_value Raw $_POST value.
	 * @return string
	 */
	public function sanitize_api_key( $value, $option, $raw_value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( 0 !== strpos( $value, 'gk_live_' ) ) {
			WC_Admin_Settings::add_error( __( 'Gramota API key must start with "gk_live_". Value not saved.', 'gramota-wp' ) );
			return get_option( 'gramota_api_key', '' );
		}
		return $value;
	}

	/**
	 * Field definitions consumed by woocommerce_admin_fields/update_options.
	 *
	 * @return array
	 */
	private function get_field_definitions() {
		return array(
			array(
				'title' => __( 'Gramota', 'gramota-wp' ),
				'type'  => 'title',
				'desc'  => __( 'Configure the EU Digital Identity Wallet verification step shown at checkout. Get an API key from <a href="https://gramota.eu/dashboard" target="_blank">your Gramota dashboard</a>.', 'gramota-wp' ),
				'id'    => 'gramota_section_main',
			),
			array(
				'title'    => __( 'API key', 'gramota-wp' ),
				'desc'     => __( 'Your secret <code>gk_live_*</code> key. Stays server-side.', 'gramota-wp' ),
				'id'       => 'gramota_api_key',
				'type'     => 'password',
				'default'  => self::DEFAULTS['gramota_api_key'],
				'desc_tip' => true,
			),
			array(
				'title'    => __( 'Verification preset', 'gramota-wp' ),
				'desc'     => __( 'Which attribute set the wallet is asked to disclose.', 'gramota-wp' ),
				'id'       => 'gramota_preset',
				'type'     => 'select',
				'options'  => array(
					'age-18'    => __( 'Age 18+ (proof-of-age, minimal disclosure)', 'gramota-wp' ),
					'age-21'    => __( 'Age 21+ (proof-of-age, minimal disclosure)', 'gramota-wp' ),
					'kyc-basic' => __( 'KYC basic (name + date of birth)', 'gramota-wp' ),
				),
				'default'  => self::DEFAULTS['gramota_preset'],
				'desc_tip' => true,
			),
			array(
				'title'    => __( 'Test mode', 'gramota-wp' ),
				'desc'     => __( 'Use the Gramota test environment. (UI toggle is wired now; will switch to api.test.gramota.eu once that host is live.)', 'gramota-wp' ),
				'id'       => 'gramota_test_mode',
				'type'     => 'checkbox',
				'default'  => self::DEFAULTS['gramota_test_mode'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'gramota_section_main',
			),

			array(
				'title' => __( 'Advanced', 'gramota-wp' ),
				'type'  => 'title',
				'desc'  => __( 'Override the widget asset URLs — useful when developing against a local widget build.', 'gramota-wp' ),
				'id'    => 'gramota_section_advanced',
			),
			array(
				'title'    => __( 'Widget JS URL', 'gramota-wp' ),
				'desc'     => __( 'Customer-facing QR widget bundle.', 'gramota-wp' ),
				'id'       => 'gramota_widget_url',
				'type'     => 'text',
				'default'  => self::DEFAULTS['gramota_widget_url'],
				'css'      => 'min-width:420px;',
				'desc_tip' => true,
			),
			array(
				'title'    => __( 'Widget CSS URL', 'gramota-wp' ),
				'desc'     => __( 'Stylesheet that ships with the widget.', 'gramota-wp' ),
				'id'       => 'gramota_widget_css_url',
				'type'     => 'text',
				'default'  => self::DEFAULTS['gramota_widget_css_url'],
				'css'      => 'min-width:420px;',
				'desc_tip' => true,
			),
			array(
				'type' => 'sectionend',
				'id'   => 'gramota_section_advanced',
			),
		);
	}
}
