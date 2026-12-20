<?php
namespace WebAllCo\TeamNotes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lightweight operation log (last 200 entries in an option).
 */
class Logger {

	const OPTION = 'wac_log';
	const LIMIT  = 200;

	public static function log( $action, $object_id = 0, $extra = '' ) {
		$log   = get_option( self::OPTION, array() );
		$log   = is_array( $log ) ? $log : array();
		$log[] = array(
			'time'   => current_time( 'mysql' ),
			'user'   => get_current_user_id(),
			'action' => sanitize_key( $action ),
			'object' => (int) $object_id,
			'extra'  => sanitize_text_field( (string) $extra ),
		);
		if ( count( $log ) > self::LIMIT ) {
			$log = array_slice( $log, -self::LIMIT );
		}
		update_option( self::OPTION, $log, false );
	}

	public static function recent( $n = 20 ) {
		$log = get_option( self::OPTION, array() );
		return is_array( $log ) ? array_reverse( array_slice( $log, -absint( $n ) ) ) : array();
	}
}
