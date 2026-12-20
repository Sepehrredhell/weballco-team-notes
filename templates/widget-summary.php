<?php
/**
 * WordPress dashboard widget. Expects $stats and $notes.
 *
 * @package WebAllCo\TeamNotes
 */

use WebAllCo\TeamNotes\Helpers\Jalali;

if ( ! defined( 'ABSPATH' ) || empty( $stats ) ) {
	exit;
}
?>
<div class="wac-widget" dir="rtl">
	<div class="wac-widget-stats">
		<div><strong><?php echo esc_html( Jalali::fa( (string) $stats['total'] ) ); ?></strong><span><?php esc_html_e( 'کل', 'weballco-notes' ); ?></span></div>
		<div><strong><?php echo esc_html( Jalali::fa( (string) $stats['today'] ) ); ?></strong><span><?php esc_html_e( 'امروز', 'weballco-notes' ); ?></span></div>
		<div class="is-danger"><strong><?php echo esc_html( Jalali::fa( (string) $stats['overdue'] ) ); ?></strong><span><?php esc_html_e( 'عقب‌افتاده', 'weballco-notes' ); ?></span></div>
	</div>

	<?php if ( ! empty( $notes ) ) : ?>
		<ul class="wac-widget-list">
			<?php foreach ( $notes as $n ) : ?>
				<li class="wac-widget-item wac-color-<?php echo esc_attr( $n->color ); ?>">
					<span class="wac-widget-title"><?php echo esc_html( $n->title ); ?></span>
					<span class="wac-widget-time"><?php echo esc_html( Jalali::format_relative( $n->updated_at ) ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p class="wac-empty"><?php esc_html_e( 'هنوز یادداشتی ثبت نشده است.', 'weballco-notes' ); ?></p>
	<?php endif; ?>

	<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=wac-notes' ) ); ?>"><?php esc_html_e( 'باز کردن تخته یادداشت‌ها', 'weballco-notes' ); ?></a></p>
</div>
