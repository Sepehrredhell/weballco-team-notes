<?php
namespace WebAllCo\TeamNotes\Admin;

use WebAllCo\TeamNotes\Models\Note;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress dashboard widget.
 */
class Dashboard {

	public function hooks() {
		add_action( 'wp_dashboard_setup', array( $this, 'register_widget' ) );
	}

	public function register_widget() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'wac_summary_widget',
			__( 'خلاصه یادداشت‌های وب‌آلکو', 'weballco-notes' ),
			array( $this, 'render' )
		);
	}

	public function render() {
		$notes = Note::query( array( 'limit' => 5 ) );
		Admin::render(
			'widget-summary',
			array(
				'stats' => Note::stats(),
				'notes' => $notes,
			)
		);
	}
}
