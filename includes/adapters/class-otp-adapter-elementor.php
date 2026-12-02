<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Elementor Pro / PRO Elements forms: server-side gate only (the widget JS
 * finds the form and names its hidden inputs form_fields[...]).
 *
 * Forms are identified by their Form Name (Content > Form Fields > Form Name);
 * unnamed forms by "untitled-{post id}", same as the Forms tab and the JS.
 */
class WPOTP_Adapter_Elementor {

	public function __construct() {
		add_action( 'elementor_pro/forms/validation', array( $this, 'validate_otp' ), 10, 2 );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Elementor verifies its own form nonce before this hook.
	public function validate_otp( $record, $ajax_handler ) {
		$form_name = $record->get_form_settings( 'form_name' );
		if ( empty( $form_name ) && ! empty( $_POST['post_id'] ) ) {
			$form_name = 'untitled-' . absint( $_POST['post_id'] );
		}

		if ( ! WPOTP_Settings::is_enabled_for( 'elementor', $form_name ) ) {
			return;
		}

		// Our hidden inputs aren't Elementor fields, so read them from the raw POST.
		$token = isset( $_POST['form_fields']['wpotp_token'] ) ? sanitize_text_field( wp_unslash( $_POST['form_fields']['wpotp_token'] ) ) : '';
		$phone = isset( $_POST['form_fields']['wpotp_verified_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['form_fields']['wpotp_verified_phone'] ) ) : '';

		if ( ! $token || ! $phone || ! WPOTP_REST::consume_token( $token, $phone ) ) {
			$ajax_handler->add_error_message( __( 'Please verify your phone number before submitting.', 'shaban-otp-verify' ) );
			$ajax_handler->is_success = false;
		}
	}
	// phpcs:enable
}
