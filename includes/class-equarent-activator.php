<?php
/**
 * Activation / deactivation.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Activator {

	public static function activate() {
		EquaRent_DB::install();
		self::add_role();
		if ( ! wp_next_scheduled( EquaRent_Channels::CRON_HOOK ) ) {
			// The custom recurrences (equarent_15min / equarent_3hours / equarent_6hours) are registered
			// by a cron_schedules filter that normally runs on plugins_loaded — which does NOT fire for
			// the plugin being activated. Register it here, before scheduling, or a saved custom interval
			// would schedule an unknown recurrence and trigger _doing_it_wrong() under WP_DEBUG on
			// reactivation. Re-adding the same callable is idempotent.
			add_filter( 'cron_schedules', array( 'EquaRent_Channels', 'cron_schedules' ) );
			$equarent_intervals = EquaRent_Channels::intervals();
			$equarent_iv        = $equarent_intervals[ EquaRent_Channels::interval() ];
			wp_schedule_event( time() + $equarent_iv[1], $equarent_iv[0], EquaRent_Channels::CRON_HOOK );
		}
		update_option( 'equarent_version', EQUARENT_VERSION );
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( EquaRent_Channels::CRON_HOOK );
	}

	/** The rental manager handles the site, bookings, rates and calendar — not the sensitive settings. */
	private static function add_role() {
		add_role( 'equarent_manager', __( 'Rental manager', 'equarent' ), array( 'read' => true ) );
		foreach ( array( 'administrator', 'equarent_manager' ) as $equarent_role_name ) {
			$equarent_role = get_role( $equarent_role_name );
			if ( $equarent_role ) {
				$equarent_role->add_cap( EQUARENT_CAP );
			}
		}
	}
}
