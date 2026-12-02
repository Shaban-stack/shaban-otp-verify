<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$wpotp_s = WPOTP_Settings::get_all();

/**
 * Detect installed forms per plugin so the admin can toggle OTP on
 * individual forms rather than site-wide.
 */
function wpotp_get_cf7_list() {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) return array();
	$posts = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'numberposts' => -1 ) );
	$out = array();
	foreach ( $posts as $p ) $out[] = array( 'id' => $p->ID, 'title' => $p->post_title );
	return $out;
}

/**
 * Elementor Pro doesn't keep a central forms table — form widgets live
 * embedded inside page/post _elementor_data JSON. We scan for widgets of
 * type "form" across published content and pull out each one's "Name"
 * field (form_name) plus which page it's on, so the admin can identify
 * and enable individual forms even though Elementor has no numeric ID
 * for them the way the other plugins do.
 */
function wpotp_get_elementor_list() {
	// Deliberately not gated behind class_exists('\ElementorPro\Plugin') —
	// GPL-repackaged forks like "PRO Elements" sometimes use a different
	// internal namespace even though the widget JSON structure (and the
	// "form" widgetType string) stays the same. Scanning postmeta directly
	// works regardless of which specific plugin rendered the widget.
	global $wpdb;

	// Scan regular content (pages/posts) AND elementor_library entries —
	// forms built as a Template/Popup/global widget in Theme Builder live
	// in a separate elementor_library post, not in the page that displays
	// them, so we need both sources to catch every form on the site.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- no WP API finds Elementor form widgets.
	$rows = $wpdb->get_results(
		"SELECT p.post_title, p.ID, p.post_type, pm.meta_value FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_elementor_data' AND pm.meta_value LIKE '%\"widgetType\":\"form\"%'
		 AND p.post_status IN ('publish', 'private')"
	);

	$out = array();
	$seen_names = array();

	foreach ( $rows as $row ) {
		$tree = json_decode( $row->meta_value, true );
		if ( ! is_array( $tree ) ) {
			continue;
		}
		$walk = function ( $nodes ) use ( &$walk, &$out, &$seen_names, $row ) {
			foreach ( $nodes as $node ) {
				if ( ! is_array( $node ) ) {
					continue;
				}
				if ( ( $node['widgetType'] ?? '' ) === 'form' ) {
					$name       = trim( (string) ( $node['settings']['form_name'] ?? '' ) );
					$identifier = '' !== $name ? $name : 'untitled-' . $row->ID;
					$label      = '' !== $name ? $name : 'Untitled Form (' . $row->post_title . ')';
					if ( empty( $seen_names[ $identifier ] ) ) {
						$seen_names[ $identifier ] = true;
						$out[] = array( 'id' => $identifier, 'title' => $label . ' — on "' . $row->post_title . '"' );
					}
				}
				if ( ! empty( $node['elements'] ) ) {
					$walk( $node['elements'] );
				}
			}
		};
		$walk( $tree );
	}

	return $out;
}

$wpotp_plugin_groups = array(
	'cf7'          => array( 'label' => 'Contact Form 7', 'forms' => wpotp_get_cf7_list() ),
	'elementor'    => array( 'label' => 'Elementor Pro Forms', 'forms' => wpotp_get_elementor_list() ),
);
?>
<div class="wrap wpotp-page">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag. ?>
		<div class="wpotp-notice">Form settings saved.</div>
	<?php endif; ?>

	<?php if ( ! WPOTP_Settings::is_configured() ) : ?>
		<div class="wpotp-notice wpotp-notice-warn">
			Choose an OTP provider and add its keys on the <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpotp-settings' ) ); ?>">Settings tab</a> first — OTP won't run on any form until that's done.
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'wpotp_save_forms' ); ?>
		<input type="hidden" name="action" value="wpotp_save_forms" />

		<div class="wpotp-card">
			<p class="wpotp-card-subtitle">Turn on OTP verification for individual forms. Only forms detected on this site are listed below — forms you don't enable are completely unaffected.</p>
			<p class="wpotp-muted"><?php esc_html_e( 'WooCommerce and more form plugins are available in Shaban OTP Verify Pro.', 'shaban-otp-verify' ); ?></p>

			<?php foreach ( $wpotp_plugin_groups as $wpotp_key => $wpotp_group ) : ?>
				<div class="wpotp-plugin-group">
					<div class="wpotp-plugin-group-header">
						<h3><?php echo esc_html( $wpotp_group['label'] ); ?></h3>
						<?php if ( empty( $wpotp_group['forms'] ) ) : ?>
							<span class="wpotp-tag wpotp-tag-muted">Not detected</span>
						<?php else : ?>
							<span class="wpotp-tag wpotp-tag-good"><?php echo count( $wpotp_group['forms'] ); ?> form(s) found</span>
						<?php endif; ?>
					</div>

					<?php if ( ! empty( $wpotp_group['forms'] ) ) : ?>
						<table class="wpotp-form-table">
							<?php foreach ( $wpotp_group['forms'] as $wpotp_form ) :
								$wpotp_checked = WPOTP_Settings::is_enabled_for( $wpotp_key, $wpotp_form['id'] );
							?>
								<tr>
									<td class="wpotp-form-name"><?php echo esc_html( $wpotp_form['title'] ); ?> <span class="wpotp-muted">#<?php echo esc_html( $wpotp_form['id'] ); ?></span></td>
									<td class="wpotp-form-toggle">
										<label class="wpotp-switch">
											<input type="checkbox" name="enabled_<?php echo esc_attr( $wpotp_key ); ?>[]" value="<?php echo esc_attr( $wpotp_form['id'] ); ?>" <?php checked( $wpotp_checked ); ?> />
											<span class="wpotp-slider"></span>
										</label>
									</td>
								</tr>
							<?php endforeach; ?>
						</table>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

			<button type="submit" class="wpotp-btn-primary">Save Form Settings</button>
		</div>
	</form>
</div>
