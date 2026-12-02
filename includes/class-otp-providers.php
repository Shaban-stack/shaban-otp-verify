<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Providers available in this edition. Firebase sends from the browser and is checked by WPOTP_Firebase.
 */
class WPOTP_Providers {

	const NAMES = array(
		'firebase' => 'Firebase Phone Auth (Google)',
	);

}
