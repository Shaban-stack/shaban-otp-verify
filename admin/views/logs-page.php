<?php
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$wpotp_table = $wpdb->prefix . WPOTP_TABLE_LOGS;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination.
$wpotp_paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
$wpotp_per_page = 20;
$wpotp_offset   = ( $wpotp_paged - 1 ) * $wpotp_per_page;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- plugin's own table, admin-only page.
$wpotp_total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $wpotp_table ) );
$wpotp_rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY created_at DESC LIMIT %d OFFSET %d', $wpotp_table, $wpotp_per_page, $wpotp_offset ) );

$wpotp_total_pages = max( 1, (int) ceil( $wpotp_total / $wpotp_per_page ) );

// created_at is stored in site-local time, so compare against the site's "today", not MySQL's CURDATE().
$wpotp_today_count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE created_at >= %s', $wpotp_table, current_time( 'Y-m-d' ) . ' 00:00:00' ) );
$wpotp_month_count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE created_at >= %s', $wpotp_table, current_time( 'Y-m-01' ) . ' 00:00:00' ) );
// phpcs:enable
$wpotp_cc = WPOTP_Settings::get( 'default_country_code', '+91' );
?>
<div class="wrap wpotp-page">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<div class="wpotp-stats-row">
		<div class="wpotp-stat-card">
			<span class="wpotp-stat-number"><?php echo esc_html( $wpotp_total ); ?></span>
			<span class="wpotp-stat-label">Total Verifications</span>
		</div>
		<div class="wpotp-stat-card">
			<span class="wpotp-stat-number"><?php echo esc_html( $wpotp_today_count ); ?></span>
			<span class="wpotp-stat-label">Today</span>
		</div>
		<div class="wpotp-stat-card">
			<span class="wpotp-stat-number"><?php echo esc_html( $wpotp_month_count ); ?></span>
			<span class="wpotp-stat-label">This Month</span>
		</div>
	</div>

	<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag after redirect.
	if ( isset( $_GET['cleared'] ) ) : ?>
		<div class="wpotp-notice"><?php esc_html_e( 'Logs cleared.', 'shaban-otp-verify' ); ?></div>
	<?php endif; ?>

	<div class="wpotp-card">
		<?php if ( ! empty( $wpotp_rows ) ) : ?>
			<div class="wpotp-log-actions">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete all verification logs? This cannot be undone.', 'shaban-otp-verify' ) ); ?>');">
					<?php wp_nonce_field( 'wpotp_clear_logs' ); ?>
					<input type="hidden" name="action" value="wpotp_clear_logs" />
					<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Clear all logs', 'shaban-otp-verify' ); ?></button>
				</form>
			</div>
		<?php endif; ?>
		<?php if ( empty( $wpotp_rows ) ) : ?>
			<p class="wpotp-muted">No verifications logged yet. Once a visitor verifies a phone number on an enabled form, it'll show up here.</p>
		<?php else : ?>
			<table class="wpotp-form-table wpotp-logs-table">
				<thead>
					<tr>
						<th>Phone</th>
						<th>Form Plugin</th>
						<th>Form ID</th>
						<th>IP Address</th>
						<th>Date</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $wpotp_rows as $wpotp_row ) : ?>
						<tr>
							<td><?php echo esc_html( $wpotp_cc . ' ' . $wpotp_row->phone ); ?></td>
							<td><span class="wpotp-tag wpotp-tag-good"><?php echo esc_html( $wpotp_row->form_plugin ?: '—' ); ?></span></td>
							<td><?php echo esc_html( $wpotp_row->form_id ?: '—' ); ?></td>
							<td class="wpotp-muted"><?php echo esc_html( $wpotp_row->ip_address ?: '—' ); ?></td>
							<td class="wpotp-muted"><?php echo esc_html( $wpotp_row->created_at ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( $wpotp_total_pages > 1 ) : ?>
				<div class="wpotp-pagination">
					<?php for ( $wpotp_i = 1; $wpotp_i <= $wpotp_total_pages; $wpotp_i++ ) : ?>
						<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'wpotp-logs', 'paged' => $wpotp_i ), admin_url( 'admin.php' ) ) ); ?>"
						   class="<?php echo esc_attr( $wpotp_i === $wpotp_paged ? 'is-active' : '' ); ?>"><?php echo esc_html( $wpotp_i ); ?></a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
