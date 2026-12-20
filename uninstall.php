<?php
/**
 * Fired when the plugin is deleted from the Plugins screen.
 *
 * @package WebAllCo\TeamNotes
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove all plugin data for the current site.
 */
function wac_uninstall_site() {
	global $wpdb;

	foreach ( array( 'wac_notes', 'wac_comments', 'wac_mentions' ) as $table ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	delete_option( 'wac_settings' );
	delete_option( 'wac_db_version' );
	delete_option( 'wac_log' );
	delete_transient( 'wac_dashboard_stats' );

	// Rate-limit transients.
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_wac_rl_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_wac_rl_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$offset = 0;
	$batch  = 100;
	do {
		$sites = get_sites(
			array(
				'fields'  => 'ids',
				'number'  => $batch,
				'offset'  => $offset,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);
		foreach ( $sites as $blog_id ) {
			switch_to_blog( $blog_id );
			wac_uninstall_site();
			restore_current_blog();
		}
		$offset += count( $sites );
	} while ( count( $sites ) === $batch );
} else {
	wac_uninstall_site();
}
