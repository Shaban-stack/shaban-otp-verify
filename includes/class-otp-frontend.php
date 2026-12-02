<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPOTP_Frontend {

	const FORM_PLUGINS = array( 'cf7', 'elementor' );

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ) );
	}

	/**
	 * Loaded on every front-end page (forms can sit in popups/templates). The
	 * widget JS only acts on forms switched on in Settings, so other pages are untouched.
	 */
	public function maybe_enqueue() {
		if ( ! WPOTP_Settings::is_configured() ) {
			return;
		}

		$s    = WPOTP_Settings::get_all();
		$deps = array();
		if ( 'firebase' === $s['provider'] ) {
			wp_enqueue_script( 'firebase-app', WPOTP_PLUGIN_URL . 'assets/vendor/firebase-app-compat.js', array(), '10.12.2', true );
			wp_enqueue_script( 'firebase-auth', WPOTP_PLUGIN_URL . 'assets/vendor/firebase-auth-compat.js', array( 'firebase-app' ), '10.12.2', true );
			$deps = array( 'firebase-auth' );
		}

		wp_enqueue_style( 'wpotp-widget', WPOTP_PLUGIN_URL . 'assets/css/otp-widget.css', array(), (int) @filemtime( WPOTP_PLUGIN_DIR . 'assets/css/otp-widget.css' ) );
		wp_enqueue_script( 'wpotp-widget', WPOTP_PLUGIN_URL . 'assets/js/otp-widget.js', $deps, (int) @filemtime( WPOTP_PLUGIN_DIR . 'assets/js/otp-widget.js' ), true );

		$enabled = array();
		foreach ( self::FORM_PLUGINS as $key ) {
			$enabled[ $key ] = array_map( 'strval', array_values( (array) $s[ 'enabled_' . $key ] ) );
		}

		wp_localize_script( 'wpotp-widget', 'WPOTP', array(
			'restUrl'            => esc_url_raw( rest_url( 'wpotp/v1' ) ),
			'provider'           => $s['provider'],
			'enabled'            => $enabled,
			'firebase'           => array(
				'apiKey'            => $s['firebase_api_key'],
				'authDomain'        => $s['firebase_auth_domain'],
				'projectId'         => $s['firebase_project_id'],
				'messagingSenderId' => $s['firebase_sender_id'],
				'appId'             => $s['firebase_app_id'],
			),
			'defaultCountryCode' => $s['default_country_code'],
			'countries'          => WPOTP_REST::allowed_countries(),
			'buttonText'         => $s['button_text'],
			'verifiedText'       => $s['verified_text'],
			'brandColor'         => $s['brand_color'],
			'i18n'               => array(
				'confirm'            => __( 'Confirm', 'shaban-otp-verify' ),
				'resend'             => __( 'Resend', 'shaban-otp-verify' ),
				'codePlaceholder'    => __( 'Enter the code', 'shaban-otp-verify' ),
				'sentTo'             => __( 'OTP sent to', 'shaban-otp-verify' ),
				'sending'            => __( 'Sending OTP…', 'shaban-otp-verify' ),
				'verifying'          => __( 'Verifying…', 'shaban-otp-verify' ),
				'enterValid'         => __( 'Enter a valid mobile number.', 'shaban-otp-verify' ),
				'enterCode'          => __( 'Enter the code you received.', 'shaban-otp-verify' ),
				'requestNew'         => __( 'Please request a new OTP.', 'shaban-otp-verify' ),
				'invalidCode'        => __( 'Invalid or expired OTP. Try again.', 'shaban-otp-verify' ),
				'failed'             => __( 'Verification failed.', 'shaban-otp-verify' ),
				'sendFailed'         => __( 'Could not send the OTP right now. Please try again.', 'shaban-otp-verify' ),
				'invalidPhone'       => __( 'That phone number looks invalid.', 'shaban-otp-verify' ),
				'tooMany'            => __( 'Too many attempts. Try again later.', 'shaban-otp-verify' ),
				'quota'              => __( 'Daily verification limit reached. Try again tomorrow.', 'shaban-otp-verify' ),
				'unauthorizedDomain' => __( 'This site is not authorised in Firebase (Authorized domains).', 'shaban-otp-verify' ),
				'loggingIn'          => __( 'Logging you in…', 'shaban-otp-verify' ),
				'country'            => __( 'Country code', 'shaban-otp-verify' ),
			),
		) );
	}
}
