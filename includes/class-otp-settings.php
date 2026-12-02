<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPOTP_Settings {

	public static function get_all() {
		$defaults = array(
			'provider'             => 'firebase',
			'firebase_api_key'     => '',
			'firebase_auth_domain' => '',
			'firebase_project_id'  => '',
			'firebase_sender_id'   => '',
			'firebase_app_id'      => '',
			'countries'            => '',
			'default_country_code' => '+91',
			'otp_token_ttl'        => 15,
			'enabled_cf7'          => array(),
			'enabled_elementor'    => array(),
			'button_text'          => 'Verify Number',
			'verified_text'        => 'Verified ✓',
			'brand_color'          => '#2563eb',
		);
		$saved = get_option( 'wpotp_settings', array() );
		return wp_parse_args( $saved, $defaults );
	}

	public static function get( $key, $default = '' ) {
		$all = self::get_all();
		return isset( $all[ $key ] ) ? $all[ $key ] : $default;
	}

	public static function update( $new_values ) {
		$current = self::get_all();
		$merged  = array_merge( $current, $new_values );
		update_option( 'wpotp_settings', $merged );
		return $merged;
	}

	/** Settings keys each provider needs before OTP can run. */
	const REQUIRED = array(
		'firebase'       => array( 'firebase_api_key', 'firebase_project_id', 'firebase_app_id' ),
	);

	/** Is $provider (default: the chosen one) filled in? */
	public static function is_configured( $provider = null ) {
		$s    = self::get_all();
		$need = self::REQUIRED[ $provider ?? $s['provider'] ] ?? array( 'none' );
		foreach ( $need as $key ) {
			if ( empty( $s[ $key ] ) ) {
				return false;
			}
		}
		return true;
	}

	public static function is_enabled_for( $plugin_key, $form_id ) {
		$list = self::get( 'enabled_' . $plugin_key, array() );
		if ( empty( $list ) ) return false;
		if ( in_array( 'all', $list, true ) ) return true;
		return in_array( (string) $form_id, array_map( 'strval', $list ), true );
	}
}
