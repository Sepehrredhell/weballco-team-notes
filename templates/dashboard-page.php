<?php
/**
 * Team dashboard page.
 *
 * @package WebAllCo\TeamNotes
 */

use WebAllCo\TeamNotes\Admin\Admin;
use WebAllCo\TeamNotes\Helpers\Jalali;
use WebAllCo\TeamNotes\Helpers\Logger;
use WebAllCo\TeamNotes\Helpers\Notifications;
use WebAllCo\TeamNotes\Helpers\Settings;
use WebAllCo\TeamNotes\Models\Note;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$stats    = Note::stats();
$mentions = Notifications::recent_for( get_current_user_id(), 8 );
$cats     = Settings::categories();
$max_cat  = max( 1, $stats['by_cat'] ? max( $stats['by_cat'] ) : 1 );
$total    = max( 1, $stats['total'] );
$kpis     = array(
	array( __( 'کل یادداشت‌ها', 'weballco-notes' ), $stats['total'], '' ),
	array( __( 'سررسید امروز', 'weballco-notes' ), $stats['today'], 'is-info' ),
	array( __( 'عقب‌افتاده', 'weballco-notes' ), $stats['overdue'], 'is-danger' ),
	array( __( 'انجام‌شده', 'weballco-notes' ), $stats['done'], 'is-success' ),
);
?>
<div class="wrap wac-wrap" dir="rtl" data-mark-seen="1">
	<?php Admin::page_header( __( 'داشبورد تیم', 'weballco-notes' ), sprintf( /* translators: %s: Jalali date */ __( 'امروز: %s', 'weballco-notes' ), Jalali::get_day_name( current_time( 'mysql' ) ) . ' ' . Jalali::display( current_time( 'mysql' ) ) ) ); ?>

	<div class="wac-stats">
		<?php foreach ( $kpis as $k ) : ?>
			<div class="wac-stat <?php echo esc_attr( $k[2] ); ?>">
				<div class="wac-stat-num"><?php echo esc_html( Jalali::fa( (string) $k[1] ) ); ?></div>
				<div class="wac-stat-label"><?php echo esc_html( $k[0] ); ?></div>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="wac-grid-2">
		<section class="wac-card">
			<h2><?php esc_html_e( 'وضعیت یادداشت‌ها', 'weballco-notes' ); ?></h2>
			<?php foreach ( Admin::status_labels() as $slug => $label ) : ?>
				<?php $n = (int) $stats[ $slug ]; ?>
				<div class="wac-bar-row">
					<span class="wac-bar-label"><?php echo esc_html( $label ); ?></span>
					<span class="wac-bar"><span class="wac-bar-fill wac-fill-<?php echo esc_attr( $slug ); ?>" style="width:<?php echo esc_attr( round( $n / $total * 100 ) ); ?>%"></span></span>
					<span class="wac-bar-num"><?php echo esc_html( Jalali::fa( (string) $n ) ); ?></span>
				</div>
			<?php endforeach; ?>

			<h2 class="wac-mt"><?php esc_html_e( 'اولویت‌های باز', 'weballco-notes' ); ?></h2>
			<?php foreach ( Admin::priority_labels() as $slug => $label ) : ?>
				<div class="wac-bar-row">
					<span class="wac-bar-label"><?php echo esc_html( $label ); ?></span>
					<span class="wac-badge wac-prio wac-prio-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( Jalali::fa( (string) (int) $stats['by_prio'][ $slug ] ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</section>

		<section class="wac-card">
			<h2><?php esc_html_e( 'یادداشت‌ها بر اساس دسته', 'weballco-notes' ); ?></h2>
			<?php foreach ( $cats as $slug => $label ) : ?>
				<?php $n = isset( $stats['by_cat'][ $slug ] ) ? (int) $stats['by_cat'][ $slug ] : 0; ?>
				<div class="wac-bar-row">
					<span class="wac-bar-label"><?php echo esc_html( $label ); ?></span>
					<span class="wac-bar"><span class="wac-bar-fill" style="width:<?php echo esc_attr( round( $n / $max_cat * 100 ) ); ?>%"></span></span>
					<span class="wac-bar-num"><?php echo esc_html( Jalali::fa( (string) $n ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</section>
	</div>

	<div class="wac-grid-2">
		<section class="wac-card">
			<h2><?php esc_html_e( 'منشن‌های اخیر شما', 'weballco-notes' ); ?></h2>
			<?php if ( $mentions ) : ?>
				<ul class="wac-list">
					<?php foreach ( $mentions as $m ) : ?>
						<li class="<?php echo $m->seen ? '' : 'is-unseen'; ?>">
							<strong><?php echo esc_html( get_the_author_meta( 'display_name', $m->from_user ) ); ?></strong>
							<?php esc_html_e( 'شما را در یادداشت', 'weballco-notes' ); ?>
							«<?php echo esc_html( $m->title ? $m->title : '—' ); ?>»
							<?php esc_html_e( 'منشن کرد', 'weballco-notes' ); ?>
							<span class="wac-muted"><?php echo esc_html( Jalali::format_relative( $m->created_at ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="wac-empty"><?php esc_html_e( 'منشنی ندارید.', 'weballco-notes' ); ?></p>
			<?php endif; ?>
		</section>

		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<section class="wac-card">
				<h2><?php esc_html_e( 'آخرین فعالیت‌ها', 'weballco-notes' ); ?></h2>
				<?php $log = Logger::recent( 8 ); ?>
				<?php if ( $log ) : ?>
					<ul class="wac-list">
						<?php foreach ( $log as $row ) : ?>
							<li>
								<strong><?php echo esc_html( get_the_author_meta( 'display_name', $row['user'] ) ); ?></strong>
								<code><?php echo esc_html( $row['action'] ); ?></code>
								<span class="wac-muted"><?php echo esc_html( Jalali::format_relative( $row['time'] ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="wac-empty"><?php esc_html_e( 'فعالیتی ثبت نشده است.', 'weballco-notes' ); ?></p>
				<?php endif; ?>
			</section>
		<?php endif; ?>
	</div>
</div>
