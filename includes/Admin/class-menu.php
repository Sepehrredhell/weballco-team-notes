<?php
namespace WebAllCo\TeamNotes\Admin;

use WebAllCo\TeamNotes\Helpers\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu registration.
 */
class Menu {

	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register' ) );
	}

	public function register() {
		$unseen = Notifications::unseen_count( get_current_user_id() );
		$badge  = $unseen > 0 ? ' <span class="wac-menu-badge awaiting-mod">' . esc_html( number_format_i18n( $unseen ) ) . '</span>' : '';
		$title  = esc_html__( 'یادداشت‌های وب‌آلکو', 'weballco-notes' ) . $badge;

		add_menu_page(
			__( 'یادداشت‌های وب‌آلکو', 'weballco-notes' ),
			$title,
			'edit_posts',
			WAC_SLUG,
			array( $this, 'page_board' ),
			WAC_URL . 'assets/images/logo-menu.svg',
			26
		);

		$subs = array(
			array( WAC_SLUG, __( 'تخته یادداشت‌ها', 'weballco-notes' ), 'edit_posts', WAC_SLUG, 'page_board' ),
			array( WAC_SLUG, __( 'داشبورد تیم', 'weballco-notes' ), 'edit_posts', 'wac-dashboard', 'page_dashboard' ),
			array( WAC_SLUG, __( 'دسته‌بندی‌ها', 'weballco-notes' ), 'manage_options', 'wac-categories', 'page_categories' ),
			array( WAC_SLUG, __( 'اعضای تیم', 'weballco-notes' ), 'edit_posts', 'wac-team', 'page_team' ),
			array( WAC_SLUG, __( 'تنظیمات', 'weballco-notes' ), 'manage_options', 'wac-settings', 'page_settings' ),
			array( WAC_SLUG, __( 'درباره وب‌آلکو', 'weballco-notes' ), 'edit_posts', 'wac-about', 'page_about' ),
		);
		foreach ( $subs as $s ) {
			add_submenu_page( $s[0], $s[1], $s[1], $s[2], $s[3], array( $this, $s[4] ) );
		}
	}

	private function render( $template ) {
		Admin::render( $template );
	}

	public function page_board() {
		$this->render( 'notes-board' );
	}

	public function page_dashboard() {
		$this->render( 'dashboard-page' );
	}

	public function page_categories() {
		$this->render( 'categories-page' );
	}

	public function page_team() {
		$this->render( 'team-page' );
	}

	public function page_settings() {
		$this->render( 'settings-page' );
	}

	public function page_about() {
		$this->render( 'about-page' );
	}
}
