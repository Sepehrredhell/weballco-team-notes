<?php
/**
 * Team members page.
 *
 * @package WebAllCo\TeamNotes
 */

use WebAllCo\TeamNotes\Admin\Admin;
use WebAllCo\TeamNotes\Helpers\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;
$table  = $wpdb->prefix . 'wac_notes';
$rows   = $wpdb->get_results( "SELECT author_id, COUNT(*) c FROM {$table} GROUP BY author_id" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$counts = array();
foreach ( (array) $rows as $r ) {
	$counts[ (int) $r->author_id ] = (int) $r->c;
}
$users = get_users( array( 'capability' => 'edit_posts', 'orderby' => 'display_name' ) );
?>
<div class="wrap wac-wrap" dir="rtl">
	<?php Admin::page_header( __( 'اعضای تیم', 'weballco-notes' ), __( 'برای منشن کردن از @نام‌کاربری استفاده کنید', 'weballco-notes' ) ); ?>

	<div class="wac-team">
		<?php foreach ( $users as $u ) : ?>
			<div class="wac-card wac-member">
				<?php echo get_avatar( $u->ID, 64 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<h3><?php echo esc_html( $u->display_name ); ?></h3>
				<code dir="ltr">@<?php echo esc_html( $u->user_login ); ?></code>
				<p class="wac-muted"><?php echo esc_html( translate_user_role( wp_roles()->roles[ $u->roles[0] ?? 'subscriber' ]['name'] ?? '' ) ); ?></p>
				<p><?php echo esc_html( sprintf( /* translators: %s: number of notes */ __( '%s یادداشت', 'weballco-notes' ), Jalali::fa( (string) ( $counts[ (int) $u->ID ] ?? 0 ) ) ) ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
</div>
