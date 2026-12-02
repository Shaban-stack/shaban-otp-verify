<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$wpotp_current_provider = WPOTP_Settings::get( 'provider', 'firebase' );
$wpotp_settings_url = admin_url( 'admin.php?page=wpotp-settings' );
$wpotp_forms_url    = admin_url( 'admin.php?page=wpotp-forms' );
?>
<div class="wrap wpotp-page">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<div class="wpotp-card wpotp-guide">
		<h2 class="wpotp-card-title">Setup Guide</h2>
		<p>Visitors confirm their phone number with a one-time code before a form goes through. You use your own Firebase account and pay Google directly for each message.</p>

		<h3>1. Provider</h3>
		<p>This edition sends codes with Firebase Phone Auth (Google). You use your own Firebase project and Google bills you per SMS (about ₹6 after 10 free per day; Blaze plan needed for real numbers). Prices change, so check Google's pricing page before going live.</p>

		<h3>2. Set up Firebase</h3>
		<p>When done, paste the keys on the <a href="<?php echo esc_url( $wpotp_settings_url ); ?>">Settings tab</a> and click Save Settings.</p>

		<details id="firebase" <?php echo esc_attr( 'firebase' === $wpotp_current_provider ? 'open' : '' ); ?>>
			<summary>Firebase Phone Auth</summary>
			<p>Sends the SMS from the visitor's browser. Real SMS needs the <strong>Blaze</strong> (pay-as-you-go) plan; without billing only test numbers work.</p>
			<ol>
				<li>Go to <a href="https://console.firebase.google.com" target="_blank" rel="noopener">console.firebase.google.com</a> → <strong>Create a project</strong>.</li>
				<li><strong>Build → Authentication → Get started</strong>.</li>
				<li><strong>Sign-in method</strong> → <strong>Add new provider</strong> → <strong>Phone</strong> → Enable → Save.</li>
				<li><strong>Settings → Authorized domains → Add domain</strong>: your domain without <code>https://</code> (add the <code>www.</code> version too if you use it).</li>
				<li><strong>Settings → SMS region policy</strong>: "Allow" with no regions blocks everyone. Either Allow and add your countries, or choose Deny with an empty list to allow all. Save.</li>
				<li>Gear icon → <strong>Project settings → General → Your apps</strong> → web icon <code>&lt;/&gt;</code> → Register app. Copy <code>apiKey</code>, <code>authDomain</code>, <code>projectId</code>, <code>messagingSenderId</code>, <code>appId</code>.</li>
				<li>For real SMS: <strong>Upgrade → Blaze</strong>, add a card, and set a budget alert in Google Cloud Billing.</li>
				<li>Settings tab → Provider: Firebase → paste the five values → Save Settings.</li>
			</ol>
			<p><strong>Free testing:</strong> Authentication → Sign-in method → Phone → <em>Phone numbers for testing</em> → add a made-up number (e.g. <code>+91 99999 99999</code>) with a fixed code (e.g. <code>123456</code>). No SMS is sent.</p>
			<table class="wpotp-form-table wpotp-guide-table">
				<thead><tr><th>Error on the form</th><th>Fix</th></tr></thead>
				<tbody>
					<tr><td>auth/operation-not-allowed</td><td>Step 3 (Phone not enabled) or step 5 (region policy)</td></tr>
					<tr><td>auth/billing-not-enabled</td><td>Step 7: upgrade to Blaze</td></tr>
					<tr><td>auth/unauthorized-domain</td><td>Step 4: add your domain</td></tr>
					<tr><td>auth/quota-exceeded</td><td>Daily quota reached; add billing or wait until tomorrow</td></tr>
				</tbody>
			</table>
		</details>

		<h3>3. Turn on your forms</h3>
		<ol>
			<li>Open the <a href="<?php echo esc_url( $wpotp_forms_url ); ?>">Forms tab</a>, switch on the forms to protect and click Save Form Settings.</li>
			<li>Hard-refresh the page with the form: a <strong>Verify Number</strong> button appears under the phone field.</li>
		</ol>
		<ul>
			<li><strong>Elementor Pro / PRO Elements:</strong> forms are listed by Form Name; give each form a unique name and use a Tel field.</li>
			<li><strong>Contact Form 7:</strong> listed by title; the first phone field is verified.</li>
		</ul>

		<h3><?php esc_html_e( 'Extra options', 'shaban-otp-verify' ); ?></h3>
		<ul>
			<li><strong>Country picker:</strong> Settings → Extra country codes, e.g. <code>+971, +44, +1</code>. Visitors then pick their code next to the Verify button; the Default Country Code is pre-selected. With Firebase, also allow those countries in its SMS region policy.</li>
			<li><strong>Logs:</strong> Verification Logs → Clear all logs.</li>
			<li><strong>Deleting the plugin</strong> (not just deactivating) removes its settings, logs and tables.</li>
		</ul>

		<h3>4. Test before going live</h3>
		<ol>
			<li>Submit (or Place Order) without verifying → it must be blocked.</li>
			<li>Verify with your own number → <strong>Verified ✓</strong> → submit → it goes through.</li>
			<li>Check the new row under <strong>Verification Logs</strong>.</li>
			<li>Purge any page cache after installing or updating the plugin.</li>
		</ol>

		<h3>5. Troubleshooting</h3>
		<table class="wpotp-form-table wpotp-guide-table">
			<thead><tr><th>Problem</th><th>Fix</th></tr></thead>
			<tbody>
				<tr><td>No Verify button</td><td>Switch the form on, purge cache, hard-refresh, use a Tel/phone field</td></tr>
				<tr><td>Elementor form not listed</td><td>Publish the page; give each form a unique Form Name</td></tr>
				<tr><td>"Could not send the OTP right now"</td><td>Check the <code>[WPOTP]</code> line in the PHP error log (turn on <code>WP_DEBUG_LOG</code> → <code>wp-content/debug.log</code>): usually wrong Firebase keys, an unauthorized domain or billing not enabled</td></tr>
				<tr><td>"Invalid or expired OTP"</td><td>Click Resend and use the newest code (codes last 10 minutes)</td></tr>
				<tr><td>Header says "Provider not configured"</td><td>Fill in the API Key, Project ID and App ID and save</td></tr>
			</tbody>
		</table>
	</div>
</div>
