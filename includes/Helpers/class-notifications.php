<?php
namespace WebAllCo\TeamNotes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @mention parsing + unseen counters.
 */
class Notifications {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wac_mentions';
	}

	/**
	 * Extract @login names from text and resolve to team user IDs.
	 *
	 * @return int[]
	 */
	public static function extract_user_ids( $text ) {
		if ( ! Settings::get( 'mentions', 1 ) ) {
			return array();
		}
		if ( ! preg_match_all( '/@([\p{L}\p{N}_.\-]+)/u', (string) $text, $m ) ) {
			return array();
		}
		$ids = array();
		foreach ( array_unique( $m[1] ) as $login ) {
			$user = get_user_by( 'login', $login );
			if ( $user && user_can( $user, 'edit_posts' ) ) {
				$ids[] = (int) $user->ID;
			}
		}
		return array_unique( $ids );
	}

	public static function add_mentions( $note_id, $text, $from_user ) {
		global $wpdb;
		foreach ( self::extract_user_ids( $text ) as $uid ) {
			if ( (int) $uid === (int) $from_user ) {
				continue;
			}
			$wpdb->insert(
				self::table(),
				array(
					'note_id'    => (int) $note_id,
					'from_user'  => (int) $from_user,
					'to_user'    => (int) $uid,
					'seen'       => 0,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%d', '%d', '%s' )
			);
		}
	}

	public static function unseen_count( $user_id ) {
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE to_user = %d AND seen = 0", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function mark_seen( $user_id ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'seen' => 1 ), array( 'to_user' => (int) $user_id, 'seen' => 0 ), array( '%d' ), array( '%d', '%d' ) );
	}

	public static function recent_for( $user_id, $limit = 10 ) {
		global $wpdb;
		$table = self::table();
		$notes = $wpdb->prefix . 'wac_notes';
		return $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->prepare(
				"SELECT m.*, n.title FROM {$table} m LEFT JOIN {$notes} n ON n.id = m.note_id WHERE m.to_user = %d ORDER BY m.id DESC LIMIT %d",
				$user_id,
				$limit
			)
		);
	}
}
