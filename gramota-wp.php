<?php
/**
 * Plugin Name:       Gramota — EU Digital Identity for WooCommerce
 * Plugin URI:        https://gramota.eu
 * Description:       Verify customer identity, age, or KYC at WooCommerce checkout using the EU Digital Identity Wallet. Embeds the Gramota QR widget before "Place order".
 * Version:           0.1.0
 * Requires at least: 6.0
 * Tested up to:      6.5
 * Requires PHP:      7.4
 * Author:            Gramota
 * Author URI:        https://gramota.eu
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gramota-wp
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   8.7
 *
 * @package Gramota_WP
 */

// Guard against direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants. The slug "gramota-wp" matches the directory name and is
// what wordpress.org would assign on submission — the slug is derived from
// the plugin folder name on the wordpress.org SVN repo, so we keep that
// consistent everywhere (text domain, asset handles, option prefix root).
define( 'GRAMOTA_WP_VERSION', '0.1.0' );
define( 'GRAMOTA_WP_SLUG', 'gramota-wp' );
define( 'GRAMOTA_WP_FILE', __FILE__ );
define( 'GRAMOTA_WP_DIR', plugin_dir_path( __FILE__ ) );
define( 'GRAMOTA_WP_URL', plugin_dir_url( __FILE__ ) );

// PHP version guard — wordpress.org plugin directory requires PHP 7.4+ for
// new submissions, and our code uses null coalescing + typed properties.
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'Gramota requires PHP 7.4 or higher. The plugin is inactive.', 'gramota-wp' );
			echo '</p></div>';
		}
	);
	return;
}

// Load class files.
require_once GRAMOTA_WP_DIR . 'includes/class-gramota-plugin.php';
require_once GRAMOTA_WP_DIR . 'includes/class-gramota-settings.php';
require_once GRAMOTA_WP_DIR . 'includes/class-gramota-api-client.php';
require_once GRAMOTA_WP_DIR . 'includes/class-gramota-checkout.php';
require_once GRAMOTA_WP_DIR . 'includes/class-gramota-rest-bridge.php';

// Bootstrap on plugins_loaded so WooCommerce has had a chance to register
// itself. The plugin class handles the "WC not active" case itself.
add_action(
	'plugins_loaded',
	function () {
		Gramota_Plugin::instance()->init();
	}
);
