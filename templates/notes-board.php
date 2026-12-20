<?php
/**
 * Notes board page.
 *
 * @package WebAllCo\TeamNotes
 */

use WebAllCo\TeamNotes\Admin\Admin;
use WebAllCo\TeamNotes\Helpers\Settings;
use WebAllCo\TeamNotes\Models\Note;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$notes = Note::query();
?>
<div class="wrap wac-wrap" dir="rtl">
	<?php Admin::page_header( __( 'تخته یادداشت‌ها', 'weballco-notes' ) ); ?>

	<div class="wac-toolbar">
		<input type="search" id="wac-search" class="wac-input" placeholder="<?php esc_attr_e( 'جستجو در یادداشت‌ها…', 'weballco-notes' ); ?>">

		<select id="wac-filter-category" class="wac-input">
			<option value=""><?php esc_html_e( 'همه دسته‌ها', 'weballco-notes' ); ?></option>
			<?php foreach ( Settings::categories() as $slug => $label ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>

		<select id="wac-filter-priority" class="wac-input">
			<option value=""><?php esc_html_e( 'همه اولویت‌ها', 'weballco-notes' ); ?></option>
			<?php foreach ( Admin::priority_labels() as $slug => $label ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>

		<select id="wac-filter-status" class="wac-input">
			<option value=""><?php esc_html_e( 'همه وضعیت‌ها', 'weballco-notes' ); ?></option>
			<?php foreach ( Admin::status_labels() as $slug => $label ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>

		<label class="wac-check"><input type="checkbox" id="wac-filter-mine"> <?php esc_html_e( 'یادداشت‌های من', 'weballco-notes' ); ?></label>

		<button type="button" class="wac-btn wac-btn-primary" id="wac-new-note">＋ <?php esc_html_e( 'یادداشت جدید', 'weballco-notes' ); ?></button>
	</div>

	<div id="wac-board" class="wac-board" aria-live="polite">
		<?php
		foreach ( $notes as $note ) {
			Admin::render( 'note-card', array( 'note' => $note ) );
		}
		?>
	</div>
	<p id="wac-empty" class="wac-empty" <?php echo $notes ? 'hidden' : ''; ?>><?php esc_html_e( 'یادداشتی پیدا نشد.', 'weballco-notes' ); ?></p>

	<?php Admin::render( 'note-editor' ); ?>

	<!-- Comments modal -->
	<div class="wac-modal" id="wac-comments-modal" hidden role="dialog" aria-modal="true" aria-labelledby="wac-comments-title">
		<div class="wac-modal-box">
			<div class="wac-modal-head">
				<h2 id="wac-comments-title"><?php esc_html_e( 'کامنت‌ها', 'weballco-notes' ); ?></h2>
				<button type="button" class="wac-modal-close" data-close aria-label="<?php esc_attr_e( 'بستن', 'weballco-notes' ); ?>">×</button>
			</div>
			<div id="wac-comments-list" class="wac-comments"></div>
			<div class="wac-comment-form">
				<textarea id="wac-comment-text" class="wac-input" rows="3" placeholder="<?php esc_attr_e( 'کامنت بنویسید… با @نام‌کاربری هم‌تیمی را منشن کنید', 'weballco-notes' ); ?>"></textarea>
				<button type="button" class="wac-btn wac-btn-primary" id="wac-comment-send"><?php esc_html_e( 'ارسال', 'weballco-notes' ); ?></button>
			</div>
		</div>
	</div>

	<div id="wac-toast" class="wac-toast" role="status" aria-live="polite" hidden></div>
</div>
