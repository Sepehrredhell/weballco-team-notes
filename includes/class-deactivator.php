<?php
namespace WebAllCo\TeamNotes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Deactivator {

	public static function deactivate() {
		// Data is kept on deactivation; uninstall.php handles full cleanup.
		delete_transient( 'wac_dashboard_stats' );
	}
}
