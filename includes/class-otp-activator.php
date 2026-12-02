<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPOTP_Activator {

	public static function activate() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$tokens_table = $wpdb->prefix . WPOTP_TABLE_TOKENS;
		$logs_table   = $wpdb->prefix . WPOTP_TABLE_LOGS;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Holds a short-lived, single-use token issued after a phone number
		// is successfully verified via Firebase. The form's JS attaches this
		// token as a hidden field; the adapter checks it server-side on submit.
		$sql1 = "CREATE TABLE {$tokens_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			token VARCHAR(64) NOT NULL,
			phone VARCHAR(20) NOT NULL,
			used TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			expires_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY token (token),
			KEY phone (phone)
		) {$charset_collate};";

		// Human-readable log for the admin dashboard: which forms verified
		// which numbers and when. Helps debugging + gives visibility.
		$sql2 = "CREATE TABLE {$logs_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			phone VARCHAR(20) NOT NULL,
			form_plugin VARCHAR(50) DEFAULT NULL,
			form_id VARCHAR(50) DEFAULT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'verified',
			ip_address VARCHAR(45) DEFAULT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY phone (phone),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql1 );
		dbDelta( $sql2 );

		if ( false === get_option( 'wpotp_settings' ) ) {
			add_option( 'wpotp_settings', array(
				'firebase_api_key'    => '',
				'firebase_auth_domain'=> '',
				'firebase_project_id' => '',
				'firebase_sender_id'  => '',
				'firebase_app_id'     => '',
				'default_country_code'=> '+91',
				'otp_token_ttl'       => 15, // minutes the verified token stays valid before submit
				'enabled_cf7'         => array(),
				'enabled_elementor'   => array(), // array of form NAMES, or ['all']
				'button_text'         => 'Verify Number',
				'verified_text'       => 'Verified ✓',
				'brand_color'         => '#2563eb',
			) );
		}
	}

	public static function deactivate() {
		// Intentionally left blank — we keep tables & settings on deactivate
		// so nothing is lost if the site owner re-enables the plugin later.
	}
}
