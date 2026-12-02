<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** Contact Form 7: server-side gate only (the widget JS finds the form itself). */
class WPOTP_Adapter_CF7 {

	public function __construct() {
		if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
			return;
		}
		add_filter( 'wpcf7_validate', array( $this, 'validate_otp' ), 20, 2 );
	}

	public function validate_otp( $result, $tags ) {
		$submission = WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return $result;
		}

		if ( ! WPOTP_Settings::is_enabled_for( 'cf7', $submission->get_contact_form()->id() ) ) {
			return $result;
		}

		$posted = $submission->get_posted_data();
		$token  = isset( $posted['wpotp_token'] ) ? sanitize_text_field( $posted['wpotp_token'] ) : '';
		$phone  = isset( $posted['wpotp_verified_phone'] ) ? sanitize_text_field( $posted['wpotp_verified_phone'] ) : '';

		if ( ! $token || ! $phone || ! WPOTP_REST::consume_token( $token, $phone ) ) {
			$result->invalidate( 'wpotp_token', __( 'Please verify your phone number before submitting.', 'shaban-otp-verify' ) );
		}

		return $result;
	}
}
