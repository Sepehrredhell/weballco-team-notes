<?php
/**
 * Note editor modal.
 *
 * @package WebAllCo\TeamNotes
 */

use WebAllCo\TeamNotes\Admin\Admin;
use WebAllCo\TeamNotes\Helpers\Jalali;
use WebAllCo\TeamNotes\Helpers\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wac-modal" id="wac-editor-modal" hidden role="dialog" aria-modal="true" aria-labelledby="wac-editor-title">
	<div class="wac-modal-box">
		<div class="wac-modal-head">
			<h2 id="wac-editor-title"><?php esc_html_e( 'یادداشت جدید', 'weballco-notes' ); ?></h2>
			<button type="button" class="wac-modal-close" data-close aria-label="<?php esc_attr_e( 'بستن', 'weballco-notes' ); ?>">×</button>
		</div>

		<form id="wac-note-form" autocomplete="off">
			<input type="hidden" name="id" value="0">

			<label class="wac-field">
				<span><?php esc_html_e( 'عنوان', 'weballco-notes' ); ?></span>
				<input type="text" name="title" class="wac-input" maxlength="200" required>
			</label>

			<label class="wac-field">
				<span><?php esc_html_e( 'متن یادداشت', 'weballco-notes' ); ?></span>
				<textarea name="content" class="wac-input" rows="5" placeholder="<?php esc_attr_e( 'با @نام‌کاربری هم‌تیمی را منشن کنید', 'weballco-notes' ); ?>"></textarea>
			</label>

			<div class="wac-field-row">
				<label class="wac-field">
					<span><?php esc_html_e( 'دسته‌بندی', 'weballco-notes' ); ?></span>
					<select name="category" class="wac-input">
						<?php foreach ( Settings::categories() as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="wac-field">
					<span><?php esc_html_e( 'اولویت', 'weballco-notes' ); ?></span>
					<select name="priority" class="wac-input">
						<?php foreach ( Admin::priority_labels() as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $slug, 'normal' ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="wac-field">
					<span><?php esc_html_e( 'وضعیت', 'weballco-notes' ); ?></span>
					<select name="status" class="wac-input">
						<?php foreach ( Admin::status_labels() as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>

			<div class="wac-field-row">
				<div class="wac-field">
					<span><?php esc_html_e( 'تاریخ سررسید', 'weballco-notes' ); ?></span>
					<div class="wac-datepicker-wrap">
						<input type="text" id="wac-due-date" name="due_date" class="wac-input wac-datepicker" placeholder="<?php echo esc_attr( Jalali::fa( '1403/08/15' ) ); ?>" data-gregorian="" readonly>
						<button type="button" class="wac-datepicker-clear" title="<?php esc_attr_e( 'پاک کردن', 'weballco-notes' ); ?>">×</button>
					</div>
				</div>
				<label class="wac-field">
					<span><?php esc_html_e( 'ساعت', 'weballco-notes' ); ?></span>
					<input type="time" name="due_time" class="wac-input" value="00:00">
				</label>
			</div>

			<div class="wac-field">
				<span><?php esc_html_e( 'رنگ یادداشت', 'weballco-notes' ); ?></span>
				<div class="wac-colors" role="radiogroup">
					<?php foreach ( Admin::color_labels() as $slug => $label ) : ?>
						<label class="wac-swatch wac-color-<?php echo esc_attr( $slug ); ?>" title="<?php echo esc_attr( $label ); ?>">
							<input type="radio" name="color" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $slug, 'yellow' ); ?>>
							<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</div>

			<label class="wac-check"><input type="checkbox" name="is_pinned" value="1"> <?php esc_html_e( 'سنجاق شود', 'weballco-notes' ); ?></label>

			<div class="wac-modal-foot">
				<button type="button" class="wac-btn" data-close><?php esc_html_e( 'انصراف', 'weballco-notes' ); ?></button>
				<button type="submit" class="wac-btn wac-btn-primary"><?php esc_html_e( 'ذخیره', 'weballco-notes' ); ?></button>
			</div>
		</form>
	</div>
</div>
