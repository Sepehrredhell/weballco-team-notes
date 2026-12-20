<?php
namespace WebAllCo\TeamNotes\Admin;

use WebAllCo\TeamNotes\Helpers\Jalali;
use WebAllCo\TeamNotes\Helpers\Notifications;
use WebAllCo\TeamNotes\Helpers\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Assets + template rendering helpers.
 */
class Admin {

	public function hooks() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/** Current ?page= value. */
	public static function current_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	}

	/**
	 * Render a template from /templates with variables.
	 */
	public static function render( $template, array $vars = array() ) {
		$template = sanitize_file_name( $template );
		$file     = WAC_PATH . 'templates/' . $template . '.php';
		if ( ! is_readable( $file ) ) {
			return;
		}
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $vars, EXTR_SKIP );
		include $file;
	}

	/** Same as render() but returns the HTML. */
	public static function render_to_string( $template, array $vars = array() ) {
		ob_start();
		self::render( $template, $vars );
		return ob_get_clean();
	}

	/** Branded page header. */
	public static function page_header( $title, $subtitle = '' ) {
		?>
		<div class="wac-header">
			<img class="wac-header-logo" src="<?php echo esc_url( WAC_URL . 'assets/images/logo.svg' ); ?>" width="60" height="60" alt="<?php esc_attr_e( 'لوگوی وب‌آلکو', 'weballco-notes' ); ?>">
			<div class="wac-header-text">
				<h1><?php echo esc_html( $title ); ?></h1>
				<p><?php echo esc_html( $subtitle ? $subtitle : __( 'از ایده تا اجرای برند شما با وب‌آلکو', 'weballco-notes' ) ); ?></p>
			</div>
		</div>
		<?php
	}

	/** Safe text output with line breaks and @mention highlighting. */
	public static function format_text( $text ) {
		$text = esc_html( wp_strip_all_tags( (string) $text ) );
		$text = preg_replace( '/(^|[\s(])@([\p{L}\p{N}_.\-]+)/u', '$1<span class="wac-mention">@$2</span>', $text );
		return nl2br( $text );
	}

	/** Label maps used by templates. */
	public static function priority_labels() {
		return array(
			'urgent'    => __( 'فوری', 'weballco-notes' ),
			'important' => __( 'مهم', 'weballco-notes' ),
			'normal'    => __( 'عادی', 'weballco-notes' ),
		);
	}

	public static function status_labels() {
		return array(
			'pending'  => __( 'در انتظار', 'weballco-notes' ),
			'progress' => __( 'در حال انجام', 'weballco-notes' ),
			'done'     => __( 'انجام شده', 'weballco-notes' ),
		);
	}

	public static function color_labels() {
		return array(
			'yellow' => __( 'زرد', 'weballco-notes' ),
			'navy'   => __( 'سرمه‌ای', 'weballco-notes' ),
			'teal'   => __( 'فیروزه‌ای', 'weballco-notes' ),
			'white'  => __( 'سفید', 'weballco-notes' ),
			'rose'   => __( 'صورتی', 'weballco-notes' ),
			'green'  => __( 'سبز', 'weballco-notes' ),
		);
	}

	/** Team members (anyone who can edit posts). */
	public static function team_users() {
		$users = get_users(
			array(
				'capability' => 'edit_posts',
				'orderby'    => 'display_name',
				'fields'     => array( 'ID', 'user_login', 'display_name' ),
			)
		);
		$out = array();
		foreach ( $users as $u ) {
			$out[] = array(
				'id'    => (int) $u->ID,
				'login' => $u->user_login,
				'name'  => $u->display_name,
			);
		}
		return $out;
	}

	public function enqueue( $hook ) {
		// 1. Menu styles on every admin screen (fixes menu icon size).
		wp_enqueue_style( 'wac-admin-menu', WAC_URL . 'assets/css/admin-menu.css', array(), WAC_VERSION );

		$page   = self::current_page();
		$ours   = 0 === strpos( $page, 'wac-' );
		$is_dsh = 'index.php' === $hook;
		if ( ! $ours && ! $is_dsh ) {
			return;
		}

		// 2. Brand tokens.
		wp_enqueue_style( 'wac-brand', WAC_URL . 'assets/css/weballco-brand.css', array(), WAC_VERSION );
		// 3. Components.
		wp_enqueue_style( 'wac-admin', WAC_URL . 'assets/css/admin-style.css', array( 'wac-brand' ), WAC_VERSION );
		// 4. Readability fixes (must load last).
		wp_enqueue_style( 'wac-readability', WAC_URL . 'assets/css/readability-fix.css', array( 'wac-admin' ), WAC_VERSION );

		if ( ! $ours ) {
			return;
		}

		// 5. Date picker CSS.
		wp_enqueue_style( 'wac-datepicker', WAC_URL . 'assets/css/datepicker.css', array( 'wac-admin' ), WAC_VERSION );

		// 6. Main script.
		wp_enqueue_script( 'wac-admin', WAC_URL . 'assets/js/admin-script.js', array( 'jquery' ), WAC_VERSION, true );
		// 7. Date picker script.
		wp_enqueue_script( 'wac-jalali-datepicker', WAC_URL . 'assets/js/jalali-datepicker.js', array( 'wac-admin' ), WAC_VERSION, true );

		// 8. Localize.
		wp_localize_script(
			'wac-admin',
			'wacData',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'wac_nonce' ),
				'userId'         => get_current_user_id(),
				'users'          => self::team_users(),
				'unseen'         => Notifications::unseen_count( get_current_user_id() ),
				'calendar'       => Settings::get( 'calendar', 'jalali' ),
				'digits'         => Settings::get( 'digits', 'fa' ),
				'jalaliToday'    => Jalali::today_jalali( 'Y/m/d' ),
				'todayGregorian' => current_time( 'Y-m-d' ),
				'jalaliMonths'   => array_values( Jalali::MONTHS ),
				'jalaliWeekdays' => array( 'شنبه', 'یک‌شنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه' ),
				'i18n'           => array(
					'saved'         => __( 'ذخیره شد.', 'weballco-notes' ),
					'deleted'       => __( 'حذف شد.', 'weballco-notes' ),
					'confirmDelete' => __( 'این یادداشت برای همیشه حذف شود؟', 'weballco-notes' ),
					'confirmCat'    => __( 'این دسته‌بندی حذف شود؟ یادداشت‌های آن به «عمومی» منتقل می‌شوند.', 'weballco-notes' ),
					'error'         => __( 'خطایی رخ داد. دوباره تلاش کنید.', 'weballco-notes' ),
					'newNote'       => __( 'یادداشت جدید', 'weballco-notes' ),
					'editNote'      => __( 'ویرایش یادداشت', 'weballco-notes' ),
					'today'         => __( 'امروز', 'weballco-notes' ),
					'tomorrow'      => __( 'فردا', 'weballco-notes' ),
					'nextWeek'      => __( 'هفته آینده', 'weballco-notes' ),
					'clear'         => __( 'پاک کردن', 'weballco-notes' ),
					'noResults'     => __( 'یادداشتی پیدا نشد.', 'weballco-notes' ),
					'titleRequired' => __( 'عنوان یادداشت الزامی است.', 'weballco-notes' ),
				),
			)
		);
	}
}
