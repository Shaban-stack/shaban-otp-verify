<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPOTP_REST {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route( 'wpotp/v1', '/verify-token', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'verify_token' ),
			'permission_callback' => '__return_true', // Public on purpose: the Firebase ID token is the proof.
			'args'                => array(
				'id_token' => array( 'required' => true ),
				'phone'    => array( 'required' => true ),
			),
		) );
	}

	/** Country code the visitor picked, if the admin allows it; otherwise the default. */
	public static function country_code( $cc ) {
		$default = WPOTP_Settings::get( 'default_country_code', '+91' );
		$cc      = '+' . preg_replace( '/\D/', '', (string) $cc );
		return in_array( $cc, self::allowed_countries(), true ) ? $cc : $default;
	}

	public static function allowed_countries() {
		$list = array_filter( array_map( function ( $c ) {
			$d = preg_replace( '/\D/', '', $c );
			return $d ? '+' . $d : '';
		}, explode( ',', (string) WPOTP_Settings::get( 'countries', '' ) ) ) );
		array_unshift( $list, WPOTP_Settings::get( 'default_country_code', '+91' ) );
		return array_values( array_unique( $list ) );
	}

	/**
	 * Browser finished Firebase's OTP confirm() and sent us the ID token.
	 * Re-verify it here (signature + claims), then mint our own single-use
	 * token that the form submits as a hidden field.
	 *
	 * No WP nonce on purpose: a cached page serves a stale nonce and this
	 * endpoint would 403 for real visitors. The signed Firebase token is the check.
	 */
	public function verify_token( WP_REST_Request $request ) {
		$payload = WPOTP_Firebase::verify_id_token( (string) $request->get_param( 'id_token' ) );
		if ( is_wp_error( $payload ) ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => $payload->get_error_message() ), 400 );
		}

		$verified_phone = WPOTP_Firebase::normalize_phone( $request->get_param( 'phone' ) );
		$expected       = preg_replace( '/\D/', '', self::country_code( $request->get_param( 'cc' ) ) ) . $verified_phone;

		// The number Firebase verified must be the number in the form field (with its country code).
		if ( preg_replace( '/\D/', '', (string) $payload['phone_number'] ) !== $expected ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => __( 'Verified number does not match the form field.', 'shaban-otp-verify' ) ), 400 );
		}

		return new WP_REST_Response( array( 'success' => true, 'token' => $this->issue_token( $verified_phone, $request ) ), 200 );
	}

	/** Mint our single-use token for a verified number and log the verification. */
	private function issue_token( $verified_phone, WP_REST_Request $request ) {
		global $wpdb;
		$token = wp_generate_password( 40, false, false );
		$ttl   = (int) WPOTP_Settings::get( 'otp_token_ttl', 15 );

		// Token times are GMT end to end (gmdate), so the site timezone can't skew expiry.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- plugin's own table.
		$wpdb->insert( $wpdb->prefix . WPOTP_TABLE_TOKENS, array(
			'token'      => $token,
			'phone'      => $verified_phone,
			'used'       => 0,
			'created_at' => gmdate( 'Y-m-d H:i:s' ),
			'expires_at' => gmdate( 'Y-m-d H:i:s', time() + $ttl * MINUTE_IN_SECONDS ),
		) );

		// Dashboard log keeps site-local time for display.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- plugin's own table.
		$wpdb->insert( $wpdb->prefix . WPOTP_TABLE_LOGS, array(
			'phone'       => $verified_phone,
			'form_plugin' => sanitize_text_field( (string) $request->get_param( 'form_plugin' ) ),
			'form_id'     => sanitize_text_field( (string) $request->get_param( 'form_id' ) ),
			'status'      => 'verified',
			'ip_address'  => self::ip(),
			'created_at'  => current_time( 'mysql' ),
		) );

		return $token;
	}

	/**
	 * Called by the form adapters on submit. One UPDATE both checks and burns
	 * the token, so two simultaneous submits can't both win.
	 */
	public static function consume_token( $token, $phone ) {
		global $wpdb;
		$table = $wpdb->prefix . WPOTP_TABLE_TOKENS;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- plugin's own table; must not be cached.
		$rows = $wpdb->query( $wpdb->prepare(
			'UPDATE %i SET used = 1 WHERE token = %s AND phone = %s AND used = 0 AND expires_at >= %s',
			$table,
			$token,
			WPOTP_Firebase::normalize_phone( $phone ),
			gmdate( 'Y-m-d H:i:s' )
		) );

		return 1 === $rows;
	}

	/** REMOTE_ADDR only: forwarded headers are set by the visitor and can be faked. */
	public static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}
}
