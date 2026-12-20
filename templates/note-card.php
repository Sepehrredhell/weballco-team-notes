<?php
/**
 * Single note card. Expects $note (object).
 *
 * @package WebAllCo\TeamNotes
 */

use WebAllCo\TeamNotes\Admin\Admin;
use WebAllCo\TeamNotes\Helpers\Jalali;
use WebAllCo\TeamNotes\Helpers\Settings;
use WebAllCo\TeamNotes\Models\Note;

if ( ! defined( 'ABSPATH' ) || empty( $note ) ) {
	exit;
}

$priorities = Admin::priority_labels();
$statuses   = Admin::status_labels();
$cats       = Settings::categories();

$due_display      = $note->due_date ? Jalali::display( $note->due_date ) : '';
$due_relative     = $note->due_date ? Jalali::format_relative( $note->due_date ) : '';
$created_relative = Jalali::format_relative( $note->created_at );
$created_full     = Jalali::display( $note->created_at, true );
$is_overdue       = $note->due_date
	&& strtotime( $note->due_date . ' UTC' ) < Jalali::now_ts()
	&& 'done' !== $note->status;
$can_manage       = Note::can_manage( $note );
$color            = in_array( $note->color, array( 'yellow', 'navy', 'teal', 'white', 'rose', 'green' ), true ) ? $note->color : 'yellow';
$priority         = isset( $priorities[ $note->priority ] ) ? $note->priority : 'normal';
$status           = isset( $statuses[ $note->status ] ) ? $note->status : 'pending';
?>
<article class="wac-note wac-color-<?php echo esc_attr( $color ); ?> <?php echo $note->is_pinned ? 'is-pinned' : ''; ?> status-<?php echo esc_attr( $status ); ?>" data-id="<?php echo (int) $note->id; ?>" data-status="<?php echo esc_attr( $status ); ?>">

	<header class="wac-note-head">
		<h3 class="wac-note-title"><?php echo esc_html( $note->title ); ?></h3>
		<button type="button" class="wac-icon-btn wac-act-pin" title="<?php esc_attr_e( 'سنجاق / برداشتن سنجاق', 'weballco-notes' ); ?>" aria-pressed="<?php echo $note->is_pinned ? 'true' : 'false'; ?>">📌</button>
	</header>

	<?php if ( '' !== trim( (string) $note->content ) ) : ?>
		<div class="wac-note-body"><?php echo Admin::format_text( $note->content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside format_text(). ?></div>
	<?php endif; ?>

	<div class="wac-badges">
		<span class="wac-badge wac-prio wac-prio-<?php echo esc_attr( $priority ); ?>"><?php echo esc_html( $priorities[ $priority ] ); ?></span>
		<span class="wac-badge wac-cat"><?php echo esc_html( isset( $cats[ $note->category ] ) ? $cats[ $note->category ] : $cats['general'] ?? '' ); ?></span>
		<button type="button" class="wac-badge wac-status wac-status-<?php echo esc_attr( $status ); ?> wac-act-status" title="<?php esc_attr_e( 'تغییر وضعیت', 'weballco-notes' ); ?>"><?php echo esc_html( $statuses[ $status ] ); ?></button>
	</div>

	<footer class="wac-note-foot">
		<span class="wac-author">
			<?php echo get_avatar( $note->author_id, 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo esc_html( get_the_author_meta( 'display_name', $note->author_id ) ); ?>
		</span>

		<span class="wac-created" title="<?php echo esc_attr( $created_full ); ?>">🕐 <?php echo esc_html( $created_relative ); ?></span>

		<?php if ( $due_display ) : ?>
			<span class="wac-due <?php echo $is_overdue ? 'is-overdue' : ''; ?>" title="<?php echo esc_attr( $due_display ); ?>">
				⏰
				<?php if ( $is_overdue ) : ?>
					<?php esc_html_e( 'عقب‌افتاده', 'weballco-notes' ); ?> (<?php echo esc_html( $due_display ); ?>)
				<?php else : ?>
					<?php echo esc_html( $due_relative ); ?>
				<?php endif; ?>
			</span>
		<?php endif; ?>
	</footer>

	<div class="wac-note-actions">
		<button type="button" class="wac-icon-btn wac-act-comments" title="<?php esc_attr_e( 'کامنت‌ها', 'weballco-notes' ); ?>">💬 <?php echo esc_html( Jalali::fa( (string) (int) $note->comment_count ) ); ?></button>
		<?php if ( $can_manage ) : ?>
			<button type="button" class="wac-icon-btn wac-act-edit" title="<?php esc_attr_e( 'ویرایش', 'weballco-notes' ); ?>">✏️</button>
			<button type="button" class="wac-icon-btn wac-act-delete" title="<?php esc_attr_e( 'حذف', 'weballco-notes' ); ?>">🗑️</button>
		<?php endif; ?>
	</div>
</article>
