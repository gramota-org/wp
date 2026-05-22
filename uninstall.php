<?php
/**
 * Uninstall handler — runs when the plugin is deleted (not on simple deactivate).
 *
 * Cleans up plugin-owned wp_options. We deliberately do NOT touch order
 * metadata: any order that recorded a Gramota verification id is still
 * legitimate business data the merchant might need for compliance, even
 * after they uninstall the plugin.
 *
 * @package Gramota_WP
 */

// WP sets this constant before requiring uninstall.php. If we got loaded
// any other way, bail out — never run destructive operations from
// arbitrary contexts.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$gramota_options = array(
	'gramota_api_key',
	'gramota_preset',
	'gramota_test_mode',
	'gramota_widget_url',
	'gramota_widget_css_url',
);

foreach ( $gramota_options as $opt ) {
	delete_option( $opt );
	// Multisite: also clean up site-level option just in case.
	if ( function_exists( 'delete_site_option' ) ) {
		delete_site_option( $opt );
	}
}
