<?php
namespace WebAllCo\TeamNotes;

use WebAllCo\TeamNotes\Helpers\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Activator {

	public static function activate() {
		self::create_tables();
		update_option( 'wac_db_version', WAC_VERSION );
		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults() );
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$notes = $wpdb->prefix . 'wac_notes';
		dbDelta(
			"CREATE TABLE {$notes} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			author_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			title VARCHAR(255) NOT NULL DEFAULT '',
			content LONGTEXT NULL,
			color VARCHAR(20) NOT NULL DEFAULT 'yellow',
			category VARCHAR(50) NOT NULL DEFAULT 'general',
			priority VARCHAR(20) NOT NULL DEFAULT 'normal',
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			is_pinned TINYINT(1) NOT NULL DEFAULT 0,
			due_date DATETIME NULL DEFAULT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY author_id (author_id),
			KEY status (status),
			KEY category (category),
			KEY priority (priority),
			KEY due_date (due_date),
			KEY is_pinned (is_pinned)
		) {$charset};"
		);

		$comments = $wpdb->prefix . 'wac_comments';
		dbDelta(
			"CREATE TABLE {$comments} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			note_id BIGINT(20) UNSIGNED NOT NULL,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			content TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY note_id (note_id)
		) {$charset};"
		);

		$mentions = $wpdb->prefix . 'wac_mentions';
		dbDelta(
			"CREATE TABLE {$mentions} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			note_id BIGINT(20) UNSIGNED NOT NULL,
			from_user BIGINT(20) UNSIGNED NOT NULL,
			to_user BIGINT(20) UNSIGNED NOT NULL,
			seen TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY to_user_seen (to_user, seen),
			KEY note_id (note_id)
		) {$charset};"
		);
	}
}
