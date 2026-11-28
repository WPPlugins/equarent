<?php
/**
 * Uninstall — preservation by ignorance.
 *
 * Drops ONLY what this plugin owns. Any table or option it does not own is unknown here and is
 * never read, altered or dropped, so anything else sharing the database is left intact.
 *
 * @package EquaRent
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-equarent-db.php';

// Drop every table and option this plugin OWNS (preservation by ignorance: a table or option it
// does not own is never touched) — unless the owner asked to keep their data on the Settings screen.
$equarent_settings = get_option( 'equarent_settings' );
$equarent_keep     = is_array( $equarent_settings ) && ! empty( $equarent_settings['keep_data_on_uninstall'] );

if ( ! $equarent_keep ) {
	EquaRent_DB::drop_owned_tables();
	foreach ( EquaRent_DB::owned_options() as $equarent_option ) {
		delete_option( $equarent_option );
	}
	foreach ( EquaRent_DB::owned_user_meta() as $equarent_meta_key ) {
		delete_metadata( 'user', 0, $equarent_meta_key, '', true );
	}
	// Our own transients carry dynamic suffixes (per-user snooze, per-IP rate limit, cached site URL),
	// so remove them by our prefix. The shared EquaSuite content cache (equasuite_cc_*) is left alone:
	// it is regenerable, time-limited, and keyed per product, so another EquaSuite plugin may rely on it.
	global $wpdb;
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off uninstall cleanup of prefixed transients; no caching applies at uninstall.
		"DELETE FROM {$wpdb->options}
		  WHERE option_name LIKE '\\_transient\\_equarent\\_%'
		     OR option_name LIKE '\\_transient\\_timeout\\_equarent\\_%'"
	);
}

// Remove the custom capability from the administrator role (the dedicated role is dropped whole).
$equarent_admin_role = get_role( 'administrator' );
if ( $equarent_admin_role ) {
	$equarent_admin_role->remove_cap( 'manage_equarent' );
}
remove_role( 'equarent_manager' );
