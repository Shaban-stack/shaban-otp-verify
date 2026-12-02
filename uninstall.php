<?php
/**
 * Runs only when the site owner deletes the plugin from Plugins (not on deactivate).
 * Removes the plugin's tables and settings.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Free and Pro share settings and tables: keep them while the other edition is still installed.
$wpotp_other = 'shaban-otp-verify' === basename( __DIR__ ) ? 'shaban-otp-verify-pro' : 'shaban-otp-verify';
if ( is_dir( WP_PLUGIN_DIR . '/' . $wpotp_other ) ) {
	return;
}

global $wpdb;
// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- dropping the plugin's own tables.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'wpotp_verified_tokens' ) );
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'wpotp_verification_logs' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", '_transient_wpotp_%', '_transient_timeout_wpotp_%' ) );
// phpcs:enable
delete_option( 'wpotp_settings' );
