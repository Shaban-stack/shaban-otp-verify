<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPOTP_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_wpotp_save_settings', array( $this, 'save_settings' ) );
		add_action( 'admin_post_wpotp_save_forms', array( $this, 'save_forms' ) );
		add_action( 'admin_post_wpotp_clear_logs', array( $this, 'clear_logs' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPOTP_PLUGIN_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	public function register_menu() {
		add_menu_page(
			'OTP Verify',
			'OTP Verify',
			'manage_options',
			'wpotp-settings',
			array( $this, 'render_settings_page' ),
			'dashicons-shield',
			58
		);

		add_submenu_page( 'wpotp-settings', 'Settings', 'Settings', 'manage_options', 'wpotp-settings', array( $this, 'render_settings_page' ) );
		add_submenu_page( 'wpotp-settings', 'Forms', 'Forms', 'manage_options', 'wpotp-forms', array( $this, 'render_forms_page' ) );
		add_submenu_page( 'wpotp-settings', 'Verification Logs', 'Verification Logs', 'manage_options', 'wpotp-logs', array( $this, 'render_logs_page' ) );
		add_submenu_page( 'wpotp-settings', 'Setup Guide', 'Setup Guide', 'manage_options', 'wpotp-guide', array( $this, 'render_guide_page' ) );
	}

	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'wpotp' ) === false ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wpotp-admin', WPOTP_PLUGIN_URL . 'assets/css/admin.css', array(), (int) @filemtime( WPOTP_PLUGIN_DIR . 'assets/css/admin.css' ) );
		wp_enqueue_script( 'wpotp-admin', WPOTP_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), (int) @filemtime( WPOTP_PLUGIN_DIR . 'assets/js/admin.js' ), true );
	}

	public function save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
		check_admin_referer( 'wpotp_save_settings' );

		$text = array( 'provider', 'countries' );
		$settings = array(
			'firebase_api_key'     => sanitize_text_field( wp_unslash( $_POST['firebase_api_key'] ?? '' ) ),
			'firebase_auth_domain' => sanitize_text_field( wp_unslash( $_POST['firebase_auth_domain'] ?? '' ) ),
			'firebase_project_id'  => sanitize_text_field( wp_unslash( $_POST['firebase_project_id'] ?? '' ) ),
			'firebase_sender_id'   => sanitize_text_field( wp_unslash( $_POST['firebase_sender_id'] ?? '' ) ),
			'firebase_app_id'      => sanitize_text_field( wp_unslash( $_POST['firebase_app_id'] ?? '' ) ),
			'default_country_code' => sanitize_text_field( wp_unslash( $_POST['default_country_code'] ?? '+91' ) ),
			'otp_token_ttl'        => absint( $_POST['otp_token_ttl'] ?? 15 ),
			'button_text'          => sanitize_text_field( wp_unslash( $_POST['button_text'] ?? 'Verify Number' ) ),
			'verified_text'        => sanitize_text_field( wp_unslash( $_POST['verified_text'] ?? 'Verified ✓' ) ),
			'brand_color'          => sanitize_hex_color( wp_unslash( $_POST['brand_color'] ?? '#2563eb' ) ),
		);

		foreach ( $text as $key ) {
			$settings[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) );
		}
		if ( ! isset( WPOTP_Providers::NAMES[ $settings['provider'] ] ) ) {
			$settings['provider'] = 'firebase';
		}
		// Enabled-form lists live on the Forms page; update() merges, so they are kept.

		WPOTP_Settings::update( $settings );

		wp_safe_redirect( add_query_arg( array( 'page' => 'wpotp-settings', 'saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function save_forms() {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
		check_admin_referer( 'wpotp_save_forms' );

		$updates = array();
		foreach ( WPOTP_Frontend::FORM_PLUGINS as $plugin_key ) {
			$posted = isset( $_POST[ 'enabled_' . $plugin_key ] ) && is_array( $_POST[ 'enabled_' . $plugin_key ] )
				? array_map( 'sanitize_text_field', wp_unslash( $_POST[ 'enabled_' . $plugin_key ] ) )
				: array();
			$updates[ 'enabled_' . $plugin_key ] = $posted;
		}

		WPOTP_Settings::update( $updates );

		wp_safe_redirect( add_query_arg( array( 'page' => 'wpotp-forms', 'saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** "Dashboard" link on the Plugins screen, like the other sitebyshaban plugins. */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wpotp-settings' ) ) . '">' . esc_html__( 'Dashboard', 'shaban-otp-verify' ) . '</a>' );
		return $links;
	}

	public function row_meta( $links, $file ) {
		if ( plugin_basename( WPOTP_PLUGIN_FILE ) === $file ) {
			$links[] = '<a href="https://wordpress.org/support/plugin/shaban-otp-verify/reviews/#new-post" target="_blank" rel="noopener">' . esc_html__( 'Rate this plugin', 'shaban-otp-verify' ) . ' <span style="color:#ffb900">★★★★★</span></a>';
			$links[] = '<a href="https://wordpress.org/support/plugin/shaban-otp-verify/" target="_blank" rel="noopener">' . esc_html__( 'Support', 'shaban-otp-verify' ) . '</a>';
		}
		return $links;
	}

	public function clear_logs() {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
		check_admin_referer( 'wpotp_clear_logs' );
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $wpdb->prefix . WPOTP_TABLE_LOGS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- plugin's own table.
		wp_safe_redirect( add_query_arg( array( 'page' => 'wpotp-logs', 'cleared' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}


	public function render_settings_page() {
		require WPOTP_PLUGIN_DIR . 'admin/views/settings-page.php';
	}

	public function render_forms_page() {
		require WPOTP_PLUGIN_DIR . 'admin/views/forms-page.php';
	}

	public function render_guide_page() {
		require WPOTP_PLUGIN_DIR . 'admin/views/guide-page.php';
	}

	public function render_logs_page() {
		require WPOTP_PLUGIN_DIR . 'admin/views/logs-page.php';
	}
}
