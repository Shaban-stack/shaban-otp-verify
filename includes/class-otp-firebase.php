<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Verifies Firebase Phone-Auth ID tokens server-side, without requiring
 * the Firebase Admin SDK / Composer. Uses Google's public signing certs
 * and native OpenSSL to check the JWT signature + claims.
 *
 * Why we need this at all: Firebase verifies the OTP on the client (in
 * the browser). That alone is NOT trustworthy — a user could fake a
 * "success" via devtools. So after client-side verification we get an
 * ID token from Firebase and re-verify IT here, server-side, before we
 * ever mark a phone number as verified in our own DB.
 */
class WPOTP_Firebase {

	const CERTS_URL   = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
	const CERTS_CACHE_KEY = 'wpotp_google_certs';

	/**
	 * Verify a Firebase ID token and return the decoded payload (contains
	 * phone_number, sub, aud, exp, etc.) or a WP_Error on failure.
	 */
	public static function verify_id_token( $id_token ) {
		$project_id = WPOTP_Settings::get( 'firebase_project_id' );
		if ( empty( $project_id ) ) {
			return new WP_Error( 'wpotp_no_project', 'Firebase Project ID is not configured.' );
		}

		$parts = explode( '.', $id_token );
		if ( count( $parts ) !== 3 ) {
			return new WP_Error( 'wpotp_bad_token', 'Malformed token.' );
		}

		list( $b64_header, $b64_payload, $b64_sig ) = $parts;

		$header  = json_decode( self::b64url_decode( $b64_header ), true );
		$payload = json_decode( self::b64url_decode( $b64_payload ), true );
		$sig     = self::b64url_decode( $b64_sig );

		if ( ! $header || ! $payload ) {
			return new WP_Error( 'wpotp_bad_token', 'Could not decode token.' );
		}

		if ( empty( $header['kid'] ) || 'RS256' !== ( $header['alg'] ?? '' ) ) {
			return new WP_Error( 'wpotp_bad_alg', 'Unexpected token algorithm.' );
		}

		// --- Claim checks ---
		$now = time();
		if ( empty( $payload['exp'] ) || $now >= $payload['exp'] ) {
			return new WP_Error( 'wpotp_expired', 'Token has expired.' );
		}
		if ( empty( $payload['iat'] ) || $payload['iat'] > $now + 60 ) {
			return new WP_Error( 'wpotp_bad_iat', 'Token issued-at is invalid.' );
		}
		if ( ( $payload['aud'] ?? '' ) !== $project_id ) {
			return new WP_Error( 'wpotp_bad_aud', 'Token audience mismatch.' );
		}
		if ( ( $payload['iss'] ?? '' ) !== 'https://securetoken.google.com/' . $project_id ) {
			return new WP_Error( 'wpotp_bad_iss', 'Token issuer mismatch.' );
		}
		if ( empty( $payload['sub'] ) ) {
			return new WP_Error( 'wpotp_bad_sub', 'Token subject missing.' );
		}
		if ( empty( $payload['phone_number'] ) ) {
			return new WP_Error( 'wpotp_no_phone', 'Token does not contain a verified phone number.' );
		}

		// --- Signature check ---
		$cert_pem = self::get_cert_for_kid( $header['kid'] );
		if ( ! $cert_pem ) {
			return new WP_Error( 'wpotp_no_cert', 'Could not fetch signing certificate.' );
		}

		$public_key   = openssl_pkey_get_public( $cert_pem );
		if ( ! $public_key ) {
			return new WP_Error( 'wpotp_bad_cert', 'Invalid certificate.' );
		}

		$signed_input = $b64_header . '.' . $b64_payload;
		$valid = openssl_verify( $signed_input, $sig, $public_key, OPENSSL_ALGO_SHA256 );

		if ( 1 !== $valid ) {
			return new WP_Error( 'wpotp_bad_sig', 'Token signature is invalid.' );
		}

		return $payload;
	}

	private static function get_cert_for_kid( $kid ) {
		$certs = get_transient( self::CERTS_CACHE_KEY );

		if ( false === $certs || empty( $certs[ $kid ] ) ) {
			$response = wp_remote_get( self::CERTS_URL, array( 'timeout' => 10 ) );
			if ( is_wp_error( $response ) ) {
				return false;
			}
			$body  = wp_remote_retrieve_body( $response );
			$certs = json_decode( $body, true );
			if ( ! is_array( $certs ) ) {
				return false;
			}
			// Google sends Cache-Control max-age; a flat 1-hour cache is a
			// safe, simple default that avoids hammering their endpoint.
			set_transient( self::CERTS_CACHE_KEY, $certs, HOUR_IN_SECONDS );
		}

		return isset( $certs[ $kid ] ) ? $certs[ $kid ] : false;
	}

	private static function b64url_decode( $input ) {
		$b64 = strtr( $input, '-_', '+/' );
		$pad = strlen( $b64 ) % 4;
		if ( $pad ) {
			$b64 .= str_repeat( '=', 4 - $pad );
		}
		return base64_decode( $b64 );
	}

	/**
	 * Normalize any phone format (with/without +91, with/without leading 0)
	 * down to a plain 10-digit Indian mobile number for comparison/storage.
	 */
	public static function normalize_phone( $phone ) {
		$d = ltrim( preg_replace( '/\D/', '', (string) $phone ), '0' );
		// Only strip a leading 91 when digits are left over: real mobiles can start with 91.
		return ( strlen( $d ) > 10 && 0 === strpos( $d, '91' ) ) ? substr( $d, 2 ) : $d;
	}
}
