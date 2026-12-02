<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the active tab.
$wpotp_current = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'wpotp-settings';
$wpotp_configured = WPOTP_Settings::is_configured();
?>
<div class="wpotp-wrap">
	<div class="wpotp-header">
		<div class="wpotp-header-title">
			<span class="wpotp-logo dashicons dashicons-shield"></span>
			<div>
				<h1>OTP Verify</h1>
				<p>Universal phone verification for your WordPress forms</p>
			</div>
		</div>
		<div class="wpotp-status-pill <?php echo $wpotp_configured ? 'is-good' : 'is-warn'; ?>">
			<?php echo $wpotp_configured ? '● ' . esc_html( strtok( WPOTP_Providers::NAMES[ WPOTP_Settings::get( 'provider' ) ] ?? 'Provider', '(' ) ) . ' configured' : '● Provider not configured'; ?>
		</div>
	</div>

	<div class="wpotp-tabs">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpotp-settings' ) ); ?>" class="wpotp-tab <?php echo 'wpotp-settings' === $wpotp_current ? 'is-active' : ''; ?>">Settings</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpotp-forms' ) ); ?>" class="wpotp-tab <?php echo 'wpotp-forms' === $wpotp_current ? 'is-active' : ''; ?>">Forms</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpotp-logs' ) ); ?>" class="wpotp-tab <?php echo 'wpotp-logs' === $wpotp_current ? 'is-active' : ''; ?>">Verification Logs</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpotp-guide' ) ); ?>" class="wpotp-tab <?php echo 'wpotp-guide' === $wpotp_current ? 'is-active' : ''; ?>">Setup Guide</a>
	</div>
</div>
