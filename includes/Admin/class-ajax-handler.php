<?php
namespace WebAllCo\TeamNotes\Admin;

use WebAllCo\TeamNotes\Helpers\Jalali;
use WebAllCo\TeamNotes\Helpers\Logger;
use WebAllCo\TeamNotes\Helpers\Notifications;
use WebAllCo\TeamNotes\Helpers\Sanitizer;
use WebAllCo\TeamNotes\Helpers\Settings;
use WebAllCo\TeamNotes\Models\Note;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All AJAX endpoints. Every endpoint verifies nonce + capability; writes are rate limited.
 */
class Ajax_Handler {

	public function hooks() {
		$actions = array(
			'get_notes', 'get_note', 'save_note', 'delete_note', 'toggle_pin', 'set_status',
			'add_comment', 'get_comments', 'mark_seen',
			'save_settings', 'save_category', 'delete_category',
			'jalali_to_gregorian', 'gregorian_to_jalali',
		);
		foreach ( $actions as $a ) {
			add_action( 'wp_ajax_wac_' . $a, array( $this, 'handle_' . $a ) );
		}
	}

	/* ------------------------------ Guards ------------------------------ */

	private function guard( $cap = 'edit_posts', $write = false ) {
		if ( ! check_ajax_referer( 'wac_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'نشست منقضی شده است. صفحه را رفرش کنید.', 'weballco-notes' ) ), 403 );
		}
		if ( ! current_user_can( $cap ) ) {
			wp_send_json_error( array( 'message' => __( 'دسترسی کافی ندارید.', 'weballco-notes' ) ), 403 );
		}
		if ( $write ) {
			$this->rate_limit();
		}
	}

	private function rate_limit() {
		$limit = max( 5, (int) Settings::get( 'rate_limit', 30 ) );
		$key   = 'wac_rl_' . get_current_user_id();
		$data  = get_transient( $key );
		$now   = time();
		if ( ! is_array( $data ) || $now - $data['start'] >= MINUTE_IN_SECONDS ) {
			$data = array( 'count' => 0, 'start' => $now );
		}
		++$data['count'];
		if ( $data['count'] > $limit ) {
			wp_send_json_error( array( 'message' => __( 'تعداد درخواست‌ها زیاد است. کمی صبر کنید.', 'weballco-notes' ) ), 429 );
		}
		set_transient( $key, $data, MINUTE_IN_SECONDS );
	}

	private function post( $key, $default = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in guard().
		return isset( $_POST[ $key ] ) ? $_POST[ $key ] : $default;
	}

	private function note_or_fail( $manage = false ) {
		$id   = absint( $this->post( 'id', 0 ) );
		$note = $id ? Note::get( $id ) : null;
		if ( ! $note ) {
			wp_send_json_error( array( 'message' => __( 'یادداشت پیدا نشد.', 'weballco-notes' ) ), 404 );
		}
		if ( $manage && ! Note::can_manage( $note ) ) {
			wp_send_json_error( array( 'message' => __( 'فقط نویسنده یا مدیر می‌تواند این یادداشت را تغییر دهد.', 'weballco-notes' ) ), 403 );
		}
		return $note;
	}

	/* ------------------------------ Notes ------------------------------ */

	public function handle_get_notes() {
		$this->guard();
		$args  = array(
			'search'   => Sanitizer::text( $this->post( 'search' ) ),
			'category' => sanitize_key( $this->post( 'category' ) ),
			'priority' => sanitize_key( $this->post( 'priority' ) ),
			'status'   => sanitize_key( $this->post( 'status' ) ),
			'mine'     => ! empty( $this->post( 'mine' ) ),
		);
		$notes = Note::query( $args );
		$html  = '';
		foreach ( $notes as $note ) {
			$html .= Admin::render_to_string( 'note-card', array( 'note' => $note ) );
		}
		wp_send_json_success( array( 'html' => $html, 'count' => count( $notes ) ) );
	}

	public function handle_get_note() {
		$this->guard();
		$note = $this->note_or_fail();
		wp_send_json_success(
			array(
				'id'       => (int) $note->id,
				'title'    => $note->title,
				'content'  => $note->content,
				'color'    => $note->color,
				'category' => $note->category,
				'priority' => $note->priority,
				'status'   => $note->status,
				'pinned'   => (int) $note->is_pinned,
				'due_j'    => $note->due_date ? Jalali::to_jalali( $note->due_date, 'Y/m/d' ) : '',
				'due_g'    => $note->due_date ? substr( $note->due_date, 0, 10 ) : '',
				'due_time' => $note->due_date ? substr( $note->due_date, 11, 5 ) : '00:00',
				'can_edit' => Note::can_manage( $note ),
			)
		);
	}

	public function handle_save_note() {
		$this->guard( 'edit_posts', true );

		$title = Sanitizer::text( $this->post( 'title' ) );
		if ( '' === $title ) {
			wp_send_json_error( array( 'message' => __( 'عنوان یادداشت الزامی است.', 'weballco-notes' ) ), 422 );
		}
		$due = Sanitizer::due_date( $this->post( 'due_date' ), (string) $this->post( 'due_time', '00:00' ) );
		if ( false === $due ) {
			wp_send_json_error( array( 'message' => __( 'تاریخ شمسی نامعتبر است.', 'weballco-notes' ) ), 422 );
		}

		$data = array(
			'title'     => $title,
			'content'   => Sanitizer::content( $this->post( 'content' ) ),
			'color'     => Sanitizer::pick( $this->post( 'color' ), Sanitizer::COLORS, 'yellow' ),
			'category'  => Sanitizer::category( $this->post( 'category' ) ),
			'priority'  => Sanitizer::pick( $this->post( 'priority' ), Sanitizer::PRIORITIES, 'normal' ),
			'status'    => Sanitizer::pick( $this->post( 'status' ), Sanitizer::STATUSES, 'pending' ),
			'due_date'  => $due,
			'is_pinned' => ! empty( $this->post( 'is_pinned' ) ),
		);

		$id = absint( $this->post( 'id', 0 ) );
		if ( $id ) {
			$note = Note::get( $id );
			if ( ! $note ) {
				wp_send_json_error( array( 'message' => __( 'یادداشت پیدا نشد.', 'weballco-notes' ) ), 404 );
			}
			if ( ! Note::can_manage( $note ) ) {
				wp_send_json_error( array( 'message' => __( 'فقط نویسنده یا مدیر می‌تواند این یادداشت را ویرایش کند.', 'weballco-notes' ) ), 403 );
			}
			if ( ! Note::update( $id, $data ) ) {
				wp_send_json_error( array( 'message' => __( 'ذخیره‌سازی ناموفق بود.', 'weballco-notes' ) ), 500 );
			}
			Logger::log( 'note_update', $id );
		} else {
			$id = Note::create( $data );
			if ( ! $id ) {
				wp_send_json_error( array( 'message' => __( 'ذخیره‌سازی ناموفق بود.', 'weballco-notes' ) ), 500 );
			}
			Logger::log( 'note_create', $id );
		}
		wp_send_json_success( array( 'id' => $id ) );
	}

	public function handle_delete_note() {
		$this->guard( 'edit_posts', true );
		$note = $this->note_or_fail( true );
		if ( ! Note::delete( $note->id ) ) {
			wp_send_json_error( array( 'message' => __( 'حذف یادداشت ناموفق بود.', 'weballco-notes' ) ), 500 );
		}
		Logger::log( 'note_delete', $note->id );
		wp_send_json_success();
	}

	public function handle_toggle_pin() {
		$this->guard( 'edit_posts', true );
		$note = $this->note_or_fail();
		$new  = $note->is_pinned ? 0 : 1;
		Note::set_pinned( $note->id, $new );
		wp_send_json_success( array( 'pinned' => $new ) );
	}

	public function handle_set_status() {
		$this->guard( 'edit_posts', true );
		$note   = $this->note_or_fail();
		$status = Note::set_status( $note->id, $this->post( 'status' ) );
		if ( ! $status ) {
			wp_send_json_error( array( 'message' => __( 'تغییر وضعیت ناموفق بود.', 'weballco-notes' ) ), 500 );
		}
		Logger::log( 'note_status', $note->id, $status );
		wp_send_json_success( array( 'status' => $status ) );
	}

	/* ----------------------------- Comments ----------------------------- */

	private function comments_html( $note_id ) {
		$html = '';
		foreach ( Note::get_comments( $note_id ) as $c ) {
			$html .= '<div class="wac-comment">'
				. get_avatar( $c->user_id, 28 )
				. '<div class="wac-comment-body"><strong>' . esc_html( get_the_author_meta( 'display_name', $c->user_id ) ) . '</strong>'
				. ' <span class="wac-comment-time" title="' . esc_attr( Jalali::display( $c->created_at, true ) ) . '">' . esc_html( Jalali::format_relative( $c->created_at ) ) . '</span>'
				. '<p>' . Admin::format_text( $c->content ) . '</p></div></div>';
		}
		return $html ? $html : '<p class="wac-empty">' . esc_html__( 'هنوز کامنتی ثبت نشده است.', 'weballco-notes' ) . '</p>';
	}

	public function handle_get_comments() {
		$this->guard();
		$note = $this->note_or_fail();
		wp_send_json_success( array( 'html' => $this->comments_html( $note->id ) ) );
	}

	public function handle_add_comment() {
		$this->guard( 'edit_posts', true );
		$note    = $this->note_or_fail();
		$content = Sanitizer::textarea( $this->post( 'content' ) );
		if ( '' === $content ) {
			wp_send_json_error( array( 'message' => __( 'متن کامنت خالی است.', 'weballco-notes' ) ), 422 );
		}
		if ( ! Note::add_comment( $note->id, $content ) ) {
			wp_send_json_error( array( 'message' => __( 'ثبت کامنت ناموفق بود.', 'weballco-notes' ) ), 500 );
		}
		Logger::log( 'comment_add', $note->id );
		wp_send_json_success( array( 'html' => $this->comments_html( $note->id ) ) );
	}

	public function handle_mark_seen() {
		$this->guard();
		Notifications::mark_seen( get_current_user_id() );
		wp_send_json_success();
	}

	/* ----------------------- Settings / Categories ----------------------- */

	public function handle_save_settings() {
		$this->guard( 'manage_options', true );
		Settings::update(
			array(
				'calendar'   => Sanitizer::pick( $this->post( 'calendar' ), array( 'jalali', 'gregorian', 'both' ), 'jalali' ),
				'separator'  => in_array( $this->post( 'separator' ), array( '/', '-', '.' ), true ) ? $this->post( 'separator' ) : '/',
				'digits'     => Sanitizer::pick( $this->post( 'digits' ), array( 'fa', 'en' ), 'fa' ),
				'rate_limit' => min( 300, max( 5, absint( $this->post( 'rate_limit', 30 ) ) ) ),
				'mentions'   => empty( $this->post( 'mentions' ) ) ? 0 : 1,
			)
		);
		Logger::log( 'settings_save' );
		wp_send_json_success();
	}

	public function handle_save_category() {
		$this->guard( 'manage_options', true );
		$label = Sanitizer::text( $this->post( 'label' ) );
		$slug  = Sanitizer::slug( $this->post( 'slug' ) );
		if ( '' === $label ) {
			wp_send_json_error( array( 'message' => __( 'نام دسته‌بندی الزامی است.', 'weballco-notes' ) ), 422 );
		}
		if ( '' === $slug ) {
			// Persian labels do not slugify; use a short unique key.
			$slug = 'c' . substr( md5( $label . microtime() ), 0, 8 );
		}
		$cats          = Settings::categories();
		$cats[ $slug ] = $label;
		Settings::update( array( 'categories' => $cats ) );
		wp_send_json_success();
	}

	public function handle_delete_category() {
		$this->guard( 'manage_options', true );
		global $wpdb;
		$slug = Sanitizer::slug( $this->post( 'slug' ) );
		if ( '' === $slug || 'general' === $slug ) {
			wp_send_json_error( array( 'message' => __( 'این دسته‌بندی قابل حذف نیست.', 'weballco-notes' ) ), 422 );
		}

		$table       = Note::table();
		$options     = $wpdb->options;
		$option_name = Settings::OPTION;

		// Direct mysqli on the standard wpdb write handle only; no wpdb query()/retry path.
		$dbh = ( isset( $wpdb->dbh ) && is_object( $wpdb->dbh ) && get_class( $wpdb->dbh ) === 'mysqli' && get_class( $wpdb ) === 'wpdb' ) ? $wpdb->dbh : null;
		$client = function_exists( 'mysqli_get_client_info' ) ? (string) mysqli_get_client_info() : '';
		$is_mysqlnd = ( false !== strpos( $client, 'mysqlnd' ) );
		if ( null === $dbh || ! $is_mysqlnd || ! function_exists( 'mysqli_query' ) || ! function_exists( 'mysqli_real_escape_string' ) || ! function_exists( 'mysqli_affected_rows' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'حذف دسته ناموفق بود: امکان اجرای امن تراکنش روی اتصال mysqli/mysqlnd استاندارد وردپرس وجود ندارد.', 'weballco-notes' ) ),
				500
			);
		}

		$mysqli_query = static function ( $sql ) use ( $dbh ) {
			try {
				return @mysqli_query( $dbh, $sql );
			} catch ( \mysqli_sql_exception $e ) {
				return false;
			}
		};

		$invalidate_caches = static function () use ( $option_name ) {
			Settings::flush_cache();
			wp_cache_delete( $option_name, 'options' );
			wp_cache_delete( 'alloptions', 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			Note::flush_cache();
		};

		$fail = static function ( $message, $code = 500 ) {
			wp_send_json_error( array( 'message' => $message ), $code );
		};

		$fail_uncertain = static function () use ( $invalidate_caches ) {
			$invalidate_caches();
			wp_send_json_error(
				array( 'message' => __( 'حذف دسته ناموفق بود. وضعیت داده‌ها نامشخص است؛ بررسی دستی لازم است.', 'weballco-notes' ) ),
				500
			);
		};

		$esc = static function ( $value ) use ( $dbh ) {
			return mysqli_real_escape_string( $dbh, (string) $value );
		};

		// Preflight: both tables must be InnoDB on the same write connection before any change.
		$tables_sql = "'" . $esc( $table ) . "', '" . $esc( $options ) . "'";
		$engines_sql = "SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ({$tables_sql})";
		$engines_res = $mysqli_query( $engines_sql );
		if ( false === $engines_res ) {
			$fail( __( 'حذف دسته ناموفق بود.', 'weballco-notes' ) );
		}
		$engines = array();
		while ( true ) {
			$row = mysqli_fetch_assoc( $engines_res );
			if ( false === $row ) {
				mysqli_free_result( $engines_res );
				$fail( __( 'حذف دسته ناموفق بود.', 'weballco-notes' ) );
			}
			if ( null === $row ) {
				break;
			}
			$engines[] = strtoupper( (string) ( isset( $row['ENGINE'] ) ? $row['ENGINE'] : '' ) );
		}
		mysqli_free_result( $engines_res );
		if ( count( $engines ) !== 2 || count( array_unique( $engines ) ) !== 1 || 'INNODB' !== $engines[0] ) {
			$fail( __( 'حذف دسته ناموفق بود.', 'weballco-notes' ) );
		}

		if ( false === $mysqli_query( 'START TRANSACTION' ) ) {
			$fail( __( 'حذف دسته ناموفق بود.', 'weballco-notes' ) );
		}

		$ok = true;

		$option_sql = "SELECT option_value, autoload FROM `{$options}` WHERE option_name = '" . $esc( $option_name ) . "' LIMIT 1 FOR UPDATE";
		$option_res = $mysqli_query( $option_sql );
		$option_row = null;
		if ( false === $option_res ) {
			$ok = false;
		} else {
			$option_row = mysqli_fetch_assoc( $option_res );
			if ( false === $option_row ) {
				mysqli_free_result( $option_res );
				$ok = false;
				$option_row = null;
			} else {
				mysqli_free_result( $option_res );
				if ( null === $option_row ) {
					$option_row = null; // Missing row: insert path.
				} elseif ( ! is_array( $option_row ) ) {
					$ok = false;
					$option_row = null;
				}
			}
		}

		$current = Settings::defaults();
		if ( $ok && null !== $option_row ) {
			$raw = maybe_unserialize( isset( $option_row['option_value'] ) ? $option_row['option_value'] : '' );
			if ( is_array( $raw ) ) {
				$current = wp_parse_args( $raw, Settings::defaults() );
			} else {
				// Existing row is malformed; do not silently overwrite settings.
				$ok = false;
			}
		}

		$cats = ( isset( $current['categories'] ) && is_array( $current['categories'] ) ) ? $current['categories'] : array();
		if ( empty( $cats ) ) {
			$cats = Settings::default_categories();
		}
		if ( $ok && ( 'general' === $slug || ! isset( $cats[ $slug ] ) ) ) {
			$rolled_back = $mysqli_query( 'ROLLBACK' );
			if ( false === $rolled_back ) {
				$fail_uncertain();
			}
			$fail( __( 'این دسته‌بندی قابل حذف نیست.', 'weballco-notes' ), 422 );
		}

		if ( $ok ) {
			$move_sql = "UPDATE `{$table}` SET category = 'general' WHERE category = '" . $esc( $slug ) . "'";
			$moved    = $mysqli_query( $move_sql );
			if ( false === $moved ) {
				$ok = false;
			}
		}

		if ( $ok ) {
			unset( $cats[ $slug ] );
			$current['categories'] = $cats;
			$serialized            = maybe_serialize( $current );
			if ( null !== $option_row ) {
				$save_sql = "UPDATE `{$options}` SET option_value = '" . $esc( $serialized ) . "' WHERE option_name = '" . $esc( $option_name ) . "'";
				$saved    = $mysqli_query( $save_sql );
				if ( false === $saved || 1 !== (int) mysqli_affected_rows( $dbh ) ) {
					$ok = false;
				}
			} else {
				$save_sql = "INSERT INTO `{$options}` (option_name, option_value, autoload) VALUES ('" . $esc( $option_name ) . "', '" . $esc( $serialized ) . "', 'yes')";
				$saved    = $mysqli_query( $save_sql );
				if ( false === $saved || 1 !== (int) mysqli_affected_rows( $dbh ) ) {
					$ok = false;
				}
			}
		}

		if ( $ok ) {
			$committed = $mysqli_query( 'COMMIT' );
			if ( false === $committed ) {
				// Best effort only; a later rollback success does not prove COMMIT did not happen.
				$mysqli_query( 'ROLLBACK' );
				$fail_uncertain();
			}

			$invalidate_caches();
			wp_send_json_success();
		}

		$rolled_back = $mysqli_query( 'ROLLBACK' );
		if ( false === $rolled_back ) {
			$fail_uncertain();
		}
		$fail( __( 'حذف دسته ناموفق بود.', 'weballco-notes' ) );
	}

	/* ---------------------------- Date convert ---------------------------- */

	public function handle_jalali_to_gregorian() {
		$this->guard();
		$out = Jalali::to_gregorian( Sanitizer::text( $this->post( 'date' ) ) );
		if ( ! $out ) {
			wp_send_json_error( array( 'message' => __( 'تاریخ شمسی نامعتبر است.', 'weballco-notes' ) ), 422 );
		}
		wp_send_json_success( array( 'date' => substr( $out, 0, 10 ) ) );
	}

	public function handle_gregorian_to_jalali() {
		$this->guard();
		$in = Sanitizer::text( $this->post( 'date' ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}/', $in ) ) {
			wp_send_json_error( array( 'message' => __( 'تاریخ میلادی نامعتبر است.', 'weballco-notes' ) ), 422 );
		}
		wp_send_json_success( array( 'date' => Jalali::to_jalali( $in, 'Y/m/d' ) ) );
	}
}
