<?php
/**
 * Plugin Name: Shaban OTP Verify
 * Plugin URI: https://wordpress.org/plugins/shaban-otp-verify/
 * Description: Stop fake leads: visitors confirm their phone number with an SMS one-time code (Firebase Phone Auth) before an Elementor or Contact Form 7 form is submitted.
 * Version: 1.0.0
 * Author: sitebyshaban
 * Author URI: https://profiles.wordpress.org/sitebyshaban/
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: shaban-otp-verify
 *
 * Setup: WP Admin -> OTP Verify -> Settings (pick a provider, paste its keys), then Forms.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

// Free and Pro share the same code. Pro wins: if both are active, the Free copy switches itself off
// (in wp-admin) and Pro keeps running. WordPress loads plugins alphabetically, so Pro normally loads first.
$wpotp_pro_active = 'shaban-otp-verify' === basename( __DIR__ )
	&& in_array( 'shaban-otp-verify-pro/shaban-otp-verify-pro.php', (array) get_option( 'active_plugins', array() ), true );
if ( empty( $GLOBALS['wpotp_edition_hook'] ) ) { // both copies run this file: print the notice only once
	$GLOBALS['wpotp_edition_hook'] = true;
	add_action( 'admin_notices', function () {
		if ( get_transient( 'wpotp_free_off' ) ) {
			delete_transient( 'wpotp_free_off' );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Shaban OTP Verify Pro is active, so the Free edition was switched off. Your settings are kept.', 'shaban-otp-verify' ) . '</p></div>';
		}
	} );
}
if ( defined( 'WPOTP_VERSION' ) || $wpotp_pro_active ) {
	add_action( 'admin_init', function () {
		deactivate_plugins( 'shaban-otp-verify/shaban-otp-verify.php' ); // always the Free copy
		set_transient( 'wpotp_free_off', 1, 120 );
	} );
	return;
}

define( 'WPOTP_VERSION', '1.0.0' ); // Kept at 1.0.0 until launch; assets are cache-busted by file mtime instead.
define( 'WPOTP_PLUGIN_FILE', __FILE__ );
define( 'WPOTP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPOTP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPOTP_TABLE_TOKENS', 'wpotp_verified_tokens' );
define( 'WPOTP_TABLE_LOGS', 'wpotp_verification_logs' );

require_once WPOTP_PLUGIN_DIR . 'includes/class-otp-activator.php';
require_once WPOTP_PLUGIN_DIR . 'includes/class-otp-settings.php';
require_once WPOTP_PLUGIN_DIR . 'includes/class-otp-firebase.php';
require_once WPOTP_PLUGIN_DIR . 'includes/class-otp-providers.php';
require_once WPOTP_PLUGIN_DIR . 'includes/class-otp-rest.php';
require_once WPOTP_PLUGIN_DIR . 'includes/class-otp-admin.php';
require_once WPOTP_PLUGIN_DIR . 'includes/class-otp-frontend.php';

/** Adapter class => file. */
const WPOTP_ADAPTERS = array(
	'WPOTP_Adapter_CF7'       => 'class-otp-adapter-cf7.php',
	'WPOTP_Adapter_Elementor' => 'class-otp-adapter-elementor.php',
);
foreach ( WPOTP_ADAPTERS as $wpotp_file ) {
	if ( file_exists( WPOTP_PLUGIN_DIR . 'includes/adapters/' . $wpotp_file ) ) {
		require_once WPOTP_PLUGIN_DIR . 'includes/adapters/' . $wpotp_file;
	}
}

register_activation_hook( __FILE__, array( 'WPOTP_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WPOTP_Activator', 'deactivate' ) );

// Boot. A closure, not a named function: PHP declares named functions before the edition check above runs.
add_action( 'plugins_loaded', function () {
	new WPOTP_Admin();
	new WPOTP_REST();
	new WPOTP_Frontend();

	// Each adapter checks whether its form plugin is active and switched on.
	foreach ( array_keys( WPOTP_ADAPTERS ) as $class ) {
		if ( class_exists( $class ) ) {
			new $class();
		}
	}
} );
