<?php
/**
 * Plugin Name:       WebAllCo Team Notes
 * Plugin URI:        https://weballco.ir
 * Description:       ابزار داخلی تیم وب‌آلکو برای مدیریت یادداشت‌های چسبان، تسک‌ها و هماهنگی پروژه‌ها با پشتیبانی کامل از تقویم شمسی و RTL.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            WebAllCo Team
 * Author URI:        https://weballco.ir
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       weballco-notes
 * Domain Path:       /languages
 *
 * @package WebAllCo\TeamNotes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WAC_VERSION', '1.0.0' );
define( 'WAC_FILE', __FILE__ );
define( 'WAC_PATH', plugin_dir_path( __FILE__ ) );
define( 'WAC_URL', plugin_dir_url( __FILE__ ) );
define( 'WAC_SLUG', 'wac-notes' );

/**
 * PSR-4 style autoloader.
 * WebAllCo\TeamNotes\Admin\Menu  -> includes/Admin/class-menu.php
 * WebAllCo\TeamNotes\Plugin      -> includes/class-plugin.php
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'WebAllCo\\TeamNotes\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$name     = array_pop( $parts );
		$file     = 'class-' . strtolower( str_replace( '_', '-', $name ) ) . '.php';
		$dir      = $parts ? implode( '/', $parts ) . '/' : '';
		$path     = WAC_PATH . 'includes/' . $dir . $file;
		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

register_activation_hook( __FILE__, array( 'WebAllCo\\TeamNotes\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WebAllCo\\TeamNotes\\Deactivator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		\WebAllCo\TeamNotes\Plugin::instance()->run();
	}
);
