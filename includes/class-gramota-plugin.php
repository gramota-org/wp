<?php
/**
 * Bootstrap class — wires up hooks for the rest of the plugin.
 *
 * @package Gramota_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Singleton plugin bootstrap. Owns initialization of the settings,
 * checkout, and REST bridge subsystems.
 */
final class Gramota_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Gramota_Plugin|null
	 */
	private static $instance = null;

	/**
	 * @return Gramota_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor — use ::instance() instead.
	 */
	private function __construct() {}

	/**
	 * Register all hooks. Called from the plugins_loaded action in the main
	 * plugin file.
	 *
	 * If WooCommerce is not active we register an admin notice but otherwise
	 * stay dormant — we never want to fatal on a site where WC was disabled.
	 */
	public function init() {
		load_plugin_textdomain(
			'gramota-wp',
			false,
			dirname( plugin_basename( GRAMOTA_WP_FILE ) ) . '/languages'
		);

		if ( ! $this->is_woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'render_wc_missing_notice' ) );
			return;
		}

		// Settings tab under WooCommerce → Settings → Gramota.
		$settings = new Gramota_Settings();
		$settings->register_hooks();

		// Checkout integration — renders the panel, enqueues assets,
		// validates the verification status on submit.
		$checkout = new Gramota_Checkout();
		$checkout->register_hooks();

		// REST endpoint customers' browsers call to obtain a clientToken
		// without the gk_live_* key ever touching the browser.
		$rest_bridge = new Gramota_Rest_Bridge();
		$rest_bridge->register_hooks();
	}

	/**
	 * Detect a WooCommerce install. Checking the class is more reliable
	 * than is_plugin_active() at plugins_loaded time, because some hosts
	 * load WC via mu-plugins or composer.
	 *
	 * @return bool
	 */
	private function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Notice shown when WooCommerce is not detected.
	 */
	public function render_wc_missing_notice() {
		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'Gramota requires WooCommerce to be installed and active.', 'gramota-wp' );
		echo '</p></div>';
	}
}
