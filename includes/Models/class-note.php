<?php
namespace WebAllCo\TeamNotes\Models;

use WebAllCo\TeamNotes\Helpers\Sanitizer;
use WebAllCo\TeamNotes\Helpers\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Note data model (table: {prefix}wac_notes) + comments.
 */
class Note {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wac_notes';
	}

	public static function comments_table() {
		global $wpdb;
		return $wpdb->prefix . 'wac_comments';
	}

	/**
	 * Whether a user may edit/delete a note (author or admin).
	 */
	public static function can_manage( $note, $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		if ( ! $note ) {
			return false;
		}
		return (int) $note->author_id === $user_id || user_can( $user_id, 'manage_options' );
	}

	public static function get( $id ) {
		global $wpdb;
		$t = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Create a note. $data must already be sanitized.
	 *
	 * @return int|false Insert ID.
	 */
	public static function create( array $data ) {
		global $wpdb;
		$now = current_time( 'mysql' );
		$row = array(
			'author_id'  => get_current_user_id(),
			'title'      => $data['title'],
			'content'    => $data['content'],
			'color'      => $data['color'],
			'category'   => $data['category'],
			'priority'   => $data['priority'],
			'status'     => $data['status'],
			'is_pinned'  => empty( $data['is_pinned'] ) ? 0 : 1,
			'due_date'   => $data['due_date'],
			'created_at' => $now,
			'updated_at' => $now,
		);
		$fmt = array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' );
		if ( null === $row['due_date'] ) {
			unset( $row['due_date'] );
			$fmt = array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' );
		}
		if ( ! $wpdb->insert( self::table(), $row, $fmt ) ) {
			return false;
		}
		$id = (int) $wpdb->insert_id;
		Notifications::add_mentions( $id, $data['title'] . ' ' . $data['content'], get_current_user_id() );
		self::flush_cache();
		return $id;
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$t   = self::table();
		$due = $data['due_date'];
		$set = array(
			'title = %s',
			'content = %s',
			'color = %s',
			'category = %s',
			'priority = %s',
			'status = %s',
			null === $due ? 'due_date = NULL' : 'due_date = %s',
			'updated_at = %s',
		);
		$args = array(
			$data['title'],
			$data['content'],
			$data['color'],
			$data['category'],
			$data['priority'],
			$data['status'],
		);
		if ( null !== $due ) {
			$args[] = $due;
		}
		$args[] = current_time( 'mysql' );
		$args[] = (int) $id;

		$sql = "UPDATE {$t} SET " . implode( ', ', $set ) . ' WHERE id = %d'; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$ok  = $wpdb->query( $wpdb->prepare( $sql, $args ) );
		if ( false === $ok ) {
			return false;
		}

		Notifications::add_mentions( $id, $data['title'] . ' ' . $data['content'], get_current_user_id() );
		self::flush_cache();
		return true;
	}

	/**
	 * Only InnoDB gives us rollback across all three tables. Mixed or unknown
	 * engines are rejected so a failed step cannot leave partial deletions.
	 */
	private static function transactional_tables( array $tables ) {
		global $wpdb;
		$placeholders = implode( ', ', array_fill( 0, count( $tables ), '%s' ) );
		$engines      = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$tables
			)
		);
		if ( ! is_array( $engines ) || count( $engines ) !== count( $tables ) ) {
			return false;
		}
		$engines = array_map( 'strtoupper', $engines );
		return 1 === count( array_unique( $engines ) ) && 'INNODB' === $engines[0];
	}

	public static function delete( $id ) {
		global $wpdb;
		$id = (int) $id;

		$tables = array( self::table(), self::comments_table(), Notifications::table() );
		if ( ! self::transactional_tables( $tables ) ) {
			return false;
		}
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			return false;
		}

		$ok = true;

		$deleted = $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) );
		if ( false === $deleted || 0 === (int) $deleted ) {
			$ok = false;
		}

		if ( $ok ) {
			$deleted = $wpdb->delete( self::comments_table(), array( 'note_id' => $id ), array( '%d' ) );
			if ( false === $deleted ) {
				$ok = false;
			}
		}

		if ( $ok ) {
			$deleted = $wpdb->delete( Notifications::table(), array( 'note_id' => $id ), array( '%d' ) );
			if ( false === $deleted ) {
				$ok = false;
			}
		}

		if ( $ok && false === $wpdb->query( 'COMMIT' ) ) {
			$ok = false;
		}

		if ( ! $ok ) {
			$wpdb->query( 'ROLLBACK' );
			return false;
		}

		self::flush_cache();
		return true;
	}

	public static function set_pinned( $id, $pinned ) {
		global $wpdb;
		$ok = $wpdb->update( self::table(), array( 'is_pinned' => $pinned ? 1 : 0, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => (int) $id ), array( '%d', '%s' ), array( '%d' ) );
		self::flush_cache();
		return false !== $ok;
	}

	public static function set_status( $id, $status ) {
		global $wpdb;
		$status = Sanitizer::pick( $status, Sanitizer::STATUSES, 'pending' );
		$ok     = $wpdb->update( self::table(), array( 'status' => $status, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => (int) $id ), array( '%s', '%s' ), array( '%d' ) );
		self::flush_cache();
		return false !== $ok ? $status : false;
	}

	/**
	 * Query notes.
	 *
	 * @param array $args search, category, priority, status, mine (bool), limit.
	 * @return object[]
	 */
	public static function query( array $args = array() ) {
		global $wpdb;
		$t  = self::table();
		$ct = self::comments_table();

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['category'] ) ) {
			$where[]  = 'n.category = %s';
			$params[] = sanitize_key( $args['category'] );
		}
		if ( ! empty( $args['priority'] ) && in_array( $args['priority'], Sanitizer::PRIORITIES, true ) ) {
			$where[]  = 'n.priority = %s';
			$params[] = $args['priority'];
		}
		if ( ! empty( $args['status'] ) && in_array( $args['status'], Sanitizer::STATUSES, true ) ) {
			$where[]  = 'n.status = %s';
			$params[] = $args['status'];
		}
		if ( ! empty( $args['mine'] ) ) {
			$where[]  = 'n.author_id = %d';
			$params[] = get_current_user_id();
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';
			$where[]  = '(n.title LIKE %s OR n.content LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}

		$limit    = isset( $args['limit'] ) ? max( 1, min( 500, absint( $args['limit'] ) ) ) : 200;
		$params[] = $limit;

		$sql = "SELECT n.*, (SELECT COUNT(*) FROM {$ct} c WHERE c.note_id = n.id) AS comment_count
			FROM {$t} n WHERE " . implode( ' AND ', $where ) . '
			ORDER BY n.is_pinned DESC, n.updated_at DESC, n.id DESC LIMIT %d';

		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/* ------------------------- Stats ------------------------- */

	public static function stats() {
		$cached = get_transient( 'wac_dashboard_stats' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$t     = self::table();
		$now   = current_time( 'mysql' );
		$today = substr( $now, 0, 10 );

		$stats = array(
			'total'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'pending'  => 0,
			'progress' => 0,
			'done'     => 0,
			'overdue'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE due_date IS NOT NULL AND due_date < %s AND status <> 'done'", $now ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'today'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE due_date >= %s AND due_date < DATE_ADD(%s, INTERVAL 1 DAY) AND status <> 'done'", $today, $today ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'by_cat'   => array(),
			'by_prio'  => array( 'urgent' => 0, 'important' => 0, 'normal' => 0 ),
		);

		foreach ( (array) $wpdb->get_results( "SELECT status, COUNT(*) c FROM {$t} GROUP BY status" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( isset( $stats[ $r->status ] ) ) {
				$stats[ $r->status ] = (int) $r->c;
			}
		}
		foreach ( (array) $wpdb->get_results( "SELECT category, COUNT(*) c FROM {$t} GROUP BY category" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$stats['by_cat'][ $r->category ] = (int) $r->c;
		}
		foreach ( (array) $wpdb->get_results( "SELECT priority, COUNT(*) c FROM {$t} WHERE status <> 'done' GROUP BY priority" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( isset( $stats['by_prio'][ $r->priority ] ) ) {
				$stats['by_prio'][ $r->priority ] = (int) $r->c;
			}
		}

		set_transient( 'wac_dashboard_stats', $stats, 5 * MINUTE_IN_SECONDS );
		return $stats;
	}

	public static function flush_cache() {
		delete_transient( 'wac_dashboard_stats' );
	}

	/* ------------------------ Comments ------------------------ */

	public static function add_comment( $note_id, $content ) {
		global $wpdb;
		$ok = $wpdb->insert(
			self::comments_table(),
			array(
				'note_id'    => (int) $note_id,
				'user_id'    => get_current_user_id(),
				'content'    => $content,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s' )
		);
		if ( ! $ok ) {
			return false;
		}
		$id = (int) $wpdb->insert_id;
		Notifications::add_mentions( $note_id, $content, get_current_user_id() );
		return $id;
	}

	public static function get_comments( $note_id ) {
		global $wpdb;
		$ct = self::comments_table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$ct} WHERE note_id = %d ORDER BY id ASC", $note_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
