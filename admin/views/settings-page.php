<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$wpotp_s = WPOTP_Settings::get_all();
?>
<div class="wrap wpotp-page">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag. ?>
		<div class="wpotp-notice">Settings saved.</div>
	<?php endif; ?>

	<div class="wpotp-grid">
		<div class="wpotp-card wpotp-card-main">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'wpotp_save_settings' ); ?>
				<input type="hidden" name="action" value="wpotp_save_settings" />

				<h2 class="wpotp-card-title">OTP Provider</h2>
				<p class="wpotp-card-subtitle">Pick the service that sends your OTPs. You use your own account with it and pay it directly.</p>

				<div class="wpotp-field-row">
					<label>Provider</label>
					<select name="provider" id="wpotp-provider">
						<?php foreach ( WPOTP_Providers::NAMES as $wpotp_key => $wpotp_label ) : ?>
							<option value="<?php echo esc_attr( $wpotp_key ); ?>" <?php selected( $wpotp_s['provider'], $wpotp_key ); ?>><?php echo esc_html( $wpotp_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="wpotp-muted"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpotp-guide' ) ); ?>">Step-by-step setup guide →</a></p>
				</div>

				<div class="wpotp-provider-group" data-provider="firebase">
					<p class="wpotp-card-subtitle"><a href="https://console.firebase.google.com" target="_blank" rel="noopener">Firebase console</a> → Authentication → Sign-in method → enable <strong>Phone</strong>, add your domain under Authentication → Settings → Authorized domains, then copy the Web App config. Real SMS needs the Blaze (billing) plan.</p>
					<div class="wpotp-field-row">
						<label>API Key</label>
						<input type="text" name="firebase_api_key" value="<?php echo esc_attr( $wpotp_s['firebase_api_key'] ); ?>" placeholder="AIzaSy…" autocomplete="off" />
					</div>
					<div class="wpotp-field-row">
						<label>Auth Domain</label>
						<input type="text" name="firebase_auth_domain" value="<?php echo esc_attr( $wpotp_s['firebase_auth_domain'] ); ?>" placeholder="yourproject.firebaseapp.com" autocomplete="off" />
					</div>
					<div class="wpotp-field-row">
						<label>Project ID</label>
						<input type="text" name="firebase_project_id" value="<?php echo esc_attr( $wpotp_s['firebase_project_id'] ); ?>" placeholder="yourproject-12345" autocomplete="off" />
					</div>
					<div class="wpotp-field-row">
						<label>Messaging Sender ID</label>
						<input type="text" name="firebase_sender_id" value="<?php echo esc_attr( $wpotp_s['firebase_sender_id'] ); ?>" placeholder="1234567890" autocomplete="off" />
					</div>
					<div class="wpotp-field-row">
						<label>App ID</label>
						<input type="text" name="firebase_app_id" value="<?php echo esc_attr( $wpotp_s['firebase_app_id'] ); ?>" placeholder="1:1234567890:web:abcdef" autocomplete="off" />
					</div>
				</div>

				<script>
				(function () {
					var sel = document.getElementById('wpotp-provider');
					function show() {
						document.querySelectorAll('.wpotp-provider-group').forEach(function (g) {
							g.style.display = g.getAttribute('data-provider') === sel.value ? '' : 'none';
						});
					}
					sel.addEventListener('change', show);
					show();
				})();
				</script>

				<hr class="wpotp-divider" />

				<h2 class="wpotp-card-title">Behavior</h2>

				<div class="wpotp-field-row wpotp-field-row-inline">
					<div>
						<label>Default Country Code</label>
						<input type="text" name="default_country_code" value="<?php echo esc_attr( $wpotp_s['default_country_code'] ); ?>" style="width:100px;" />
					</div>
					<div>
						<label>Verified Token Validity (minutes)</label>
						<input type="number" name="otp_token_ttl" value="<?php echo esc_attr( $wpotp_s['otp_token_ttl'] ); ?>" min="1" max="120" style="width:100px;" />
					</div>
					<div>
						<label><?php esc_html_e( 'Extra country codes', 'shaban-otp-verify' ); ?></label>
						<input type="text" name="countries" value="<?php echo esc_attr( $wpotp_s['countries'] ); ?>" placeholder="+971, +44, +1" style="width:160px;" />
					</div>
				</div>

				<div class="wpotp-field-row wpotp-field-row-inline">
					<div>
						<label>"Send OTP" Button Text</label>
						<input type="text" name="button_text" value="<?php echo esc_attr( $wpotp_s['button_text'] ); ?>" />
					</div>
					<div>
						<label>Verified Label Text</label>
						<input type="text" name="verified_text" value="<?php echo esc_attr( $wpotp_s['verified_text'] ); ?>" />
					</div>
				</div>

				<div class="wpotp-field-row">
					<label>Brand Color</label>
					<input type="text" name="brand_color" value="<?php echo esc_attr( $wpotp_s['brand_color'] ); ?>" class="wpotp-color-input" />
				</div>

				<button type="submit" class="wpotp-btn-primary">Save Settings</button>
			</form>
		</div>

		<div class="wpotp-card wpotp-card-side">
			<h3>Setup Checklist</h3>
			<?php
			global $wpdb;
			$wpotp_has_logs  = (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i LIMIT 1', $wpdb->prefix . WPOTP_TABLE_LOGS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- plugin's own table.
			$wpotp_has_forms = false;
			foreach ( WPOTP_Frontend::FORM_PLUGINS as $wpotp_k ) {
				if ( WPOTP_Settings::get( 'enabled_' . $wpotp_k, array() ) ) {
					$wpotp_has_forms = true;
				}
			}
			?>
			<ul class="wpotp-checklist">
				<li class="<?php echo WPOTP_Settings::is_configured() ? 'done' : ''; ?>">Provider chosen and its keys filled in</li>
				<li class="<?php echo $wpotp_has_logs ? 'done' : ''; ?>">First successful test verification <span class="wpotp-muted">(proves the provider works)</span></li>
				<li class="<?php echo $wpotp_has_forms ? 'done' : ''; ?>">Go to the <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpotp-forms' ) ); ?>">Forms tab</a> to turn on OTP per form</li>
			</ul>

			<h3>Cost</h3>
			<p class="wpotp-muted">Google bills your Firebase project per SMS. Firebase sends the code straight from the visitor's browser, so this plugin cannot cap it. In Google Cloud set a budget alert, and under Firebase Authentication → Settings → SMS region policy allow only the countries you serve.</p>
		</div>
	</div>
</div>
