<?php
namespace WebAllCo\TeamNotes;

use WebAllCo\TeamNotes\Admin\Admin;
use WebAllCo\TeamNotes\Admin\Menu;
use WebAllCo\TeamNotes\Admin\Ajax_Handler;
use WebAllCo\TeamNotes\Admin\Dashboard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin singleton.
 */
final class Plugin {

	/** @var Plugin|null */
	private static $instance = null;

	/** @var bool */
	private $running = false;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function __clone() {}

	public function run() {
		if ( $this->running ) {
			return;
		}
		$this->running = true;

		load_plugin_textdomain( 'weballco-notes', false, dirname( plugin_basename( WAC_FILE ) ) . '/languages' );

		// Upgrade path: make sure tables exist after manual updates.
		if ( get_option( 'wac_db_version' ) !== WAC_VERSION ) {
			Activator::create_tables();
			update_option( 'wac_db_version', WAC_VERSION );
		}

		if ( is_admin() ) {
			( new Menu() )->hooks();
			( new Admin() )->hooks();
			( new Ajax_Handler() )->hooks();
			( new Dashboard() )->hooks();
		}
	}
}
