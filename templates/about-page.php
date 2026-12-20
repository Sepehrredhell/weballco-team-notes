<?php
/**
 * About page.
 *
 * @package WebAllCo\TeamNotes
 */

use WebAllCo\TeamNotes\Admin\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$colors = array(
	'Primary Navy' => '#1a3673',
	'Accent Teal'  => '#2ab5b5',
	'Dark Slate'   => '#0f1f45',
	'Light BG'     => '#f5f7fa',
);
?>
<div class="wrap wac-wrap" dir="rtl">
	<?php Admin::page_header( __( 'درباره وب‌آلکو', 'weballco-notes' ) ); ?>

	<section class="wac-about">
		<img src="<?php echo esc_url( WAC_URL . 'assets/images/logo.svg' ); ?>" width="96" height="96" alt="<?php esc_attr_e( 'لوگوی وب‌آلکو', 'weballco-notes' ); ?>">
		<h2><?php esc_html_e( 'وب‌آلکو', 'weballco-notes' ); ?></h2>
		<p class="wac-slogan"><?php esc_html_e( 'از ایده تا اجرای برند شما با وب‌آلکو', 'weballco-notes' ); ?></p>
		<p><?php esc_html_e( 'طراحی برند، طراحی وب‌سایت و دیجیتال مارکتینگ', 'weballco-notes' ); ?></p>
		<p><a href="https://weballco.ir" target="_blank" rel="noopener noreferrer">weballco.ir</a></p>
		<p class="wac-muted"><?php echo esc_html( sprintf( /* translators: %s: version */ __( 'نسخه افزونه: %s', 'weballco-notes' ), WAC_VERSION ) ); ?></p>
		<div class="wac-palette">
			<?php foreach ( $colors as $name => $hex ) : ?>
				<span class="wac-chip" style="background:<?php echo esc_attr( $hex ); ?>"><span dir="ltr"><?php echo esc_html( $name . ' ' . $hex ); ?></span></span>
			<?php endforeach; ?>
		</div>
	</section>
</div>
