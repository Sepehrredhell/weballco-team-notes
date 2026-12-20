<?php
/**
 * Settings page.
 *
 * @package WebAllCo\TeamNotes
 */

use WebAllCo\TeamNotes\Admin\Admin;
use WebAllCo\TeamNotes\Helpers\Jalali;
use WebAllCo\TeamNotes\Helpers\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s = Settings::all();
?>
<div class="wrap wac-wrap" dir="rtl">
	<?php Admin::page_header( __( 'تنظیمات', 'weballco-notes' ) ); ?>

	<section class="wac-card wac-narrow">
		<form id="wac-settings-form">
			<fieldset class="wac-field">
				<legend><?php esc_html_e( 'نمایش تاریخ', 'weballco-notes' ); ?></legend>
				<?php
				$opts = array(
					'jalali'    => __( 'شمسی', 'weballco-notes' ),
					'gregorian' => __( 'میلادی', 'weballco-notes' ),
					'both'      => __( 'هر دو', 'weballco-notes' ),
				);
				foreach ( $opts as $val => $label ) :
					?>
					<label class="wac-check"><input type="radio" name="calendar" value="<?php echo esc_attr( $val ); ?>" <?php checked( $s['calendar'], $val ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</fieldset>

			<label class="wac-field">
				<span><?php esc_html_e( 'جداکننده تاریخ', 'weballco-notes' ); ?></span>
				<select name="separator" class="wac-input">
					<?php foreach ( array( '/', '-', '.' ) as $sep ) : ?>
						<option value="<?php echo esc_attr( $sep ); ?>" <?php selected( $s['separator'], $sep ); ?>><?php echo esc_html( Jalali::fa( '1403' . $sep . '08' . $sep . '15' ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label class="wac-field">
				<span><?php esc_html_e( 'نوع ارقام', 'weballco-notes' ); ?></span>
				<select name="digits" class="wac-input">
					<option value="fa" <?php selected( $s['digits'], 'fa' ); ?>>۱۲۳ <?php esc_html_e( '(فارسی)', 'weballco-notes' ); ?></option>
					<option value="en" <?php selected( $s['digits'], 'en' ); ?>>123 <?php esc_html_e( '(انگلیسی)', 'weballco-notes' ); ?></option>
				</select>
			</label>

			<label class="wac-field">
				<span><?php esc_html_e( 'حداکثر عملیات نوشتن در دقیقه (برای هر کاربر)', 'weballco-notes' ); ?></span>
				<input type="number" name="rate_limit" class="wac-input" min="5" max="300" value="<?php echo esc_attr( (int) $s['rate_limit'] ); ?>">
			</label>

			<label class="wac-check"><input type="checkbox" name="mentions" value="1" <?php checked( ! empty( $s['mentions'] ) ); ?>> <?php esc_html_e( 'فعال‌سازی منشن (@) و اعلان‌ها', 'weballco-notes' ); ?></label>

			<div class="wac-modal-foot">
				<button type="submit" class="wac-btn wac-btn-primary"><?php esc_html_e( 'ذخیره تنظیمات', 'weballco-notes' ); ?></button>
			</div>
		</form>
	</section>
	<div id="wac-toast" class="wac-toast" role="status" aria-live="polite" hidden></div>
</div>
