<?php
/**
 * Categories management page.
 *
 * @package WebAllCo\TeamNotes
 */

use WebAllCo\TeamNotes\Admin\Admin;
use WebAllCo\TeamNotes\Helpers\Jalali;
use WebAllCo\TeamNotes\Helpers\Settings;
use WebAllCo\TeamNotes\Models\Note;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$counts = Note::stats()['by_cat'];
?>
<div class="wrap wac-wrap" dir="rtl">
	<?php Admin::page_header( __( 'مدیریت دسته‌بندی‌ها', 'weballco-notes' ) ); ?>

	<div class="wac-grid-2">
		<section class="wac-card">
			<h2><?php esc_html_e( 'دسته‌بندی‌های فعلی', 'weballco-notes' ); ?></h2>
			<table class="wac-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'نام', 'weballco-notes' ); ?></th>
						<th><?php esc_html_e( 'کلید', 'weballco-notes' ); ?></th>
						<th><?php esc_html_e( 'تعداد', 'weballco-notes' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( Settings::categories() as $slug => $label ) : ?>
						<tr data-slug="<?php echo esc_attr( $slug ); ?>">
							<td><?php echo esc_html( $label ); ?></td>
							<td><code><?php echo esc_html( $slug ); ?></code></td>
							<td><?php echo esc_html( Jalali::fa( (string) ( $counts[ $slug ] ?? 0 ) ) ); ?></td>
							<td>
								<?php if ( 'general' !== $slug ) : ?>
									<button type="button" class="wac-btn wac-btn-danger wac-cat-delete"><?php esc_html_e( 'حذف', 'weballco-notes' ); ?></button>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>

		<section class="wac-card">
			<h2><?php esc_html_e( 'افزودن / ویرایش دسته‌بندی', 'weballco-notes' ); ?></h2>
			<form id="wac-cat-form">
				<label class="wac-field">
					<span><?php esc_html_e( 'نام نمایشی', 'weballco-notes' ); ?></span>
					<input type="text" name="label" class="wac-input" maxlength="40" required>
				</label>
				<label class="wac-field">
					<span><?php esc_html_e( 'کلید انگلیسی (اختیاری)', 'weballco-notes' ); ?></span>
					<input type="text" name="slug" class="wac-input" maxlength="30" dir="ltr" placeholder="seo">
					<small class="wac-muted"><?php esc_html_e( 'اگر کلید موجود را وارد کنید، نام آن به‌روزرسانی می‌شود.', 'weballco-notes' ); ?></small>
				</label>
				<button type="submit" class="wac-btn wac-btn-primary"><?php esc_html_e( 'ذخیره دسته‌بندی', 'weballco-notes' ); ?></button>
			</form>
		</section>
	</div>
	<div id="wac-toast" class="wac-toast" role="status" aria-live="polite" hidden></div>
</div>
