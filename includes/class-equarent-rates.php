<?php
/**
 * Rates repository — the I/O side of pricing. Holds the base pricing settings (an option) and the
 * seasonal rate rules (a table), and feeds them to the pure engine (EquaRent_Pricing).
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Rates {

	const OPTION = 'equarent_pricing';

	/** Current pricing settings (raw option, defaults applied by the engine on use). */
	public static function settings() {
		$equarent_opt = get_option( self::OPTION, array() );
		return is_array( $equarent_opt ) ? $equarent_opt : array();
	}

	/** Normalised settings (defaults + types), convenient for the admin form. */
	public static function settings_normalized() {
		return EquaRent_Pricing::normalize_settings( self::settings() );
	}

	/** Replace the pricing settings with a normalised copy of $in. */
	public static function update_settings( array $in ) {
		update_option( self::OPTION, EquaRent_Pricing::normalize_settings( $in ) );
	}

	/** All seasonal rate rules, ordered by priority then start date. */
	public static function rules() {
		global $wpdb;
		$equarent_table = EquaRent_DB::table( 'rate_rule' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- read of a plugin-owned table; name is {prefix}equarent_rate_rule (no user input); columns hardcoded; admin-side, not a cacheable hot path.
		$equarent_rows = $wpdb->get_results( "SELECT id, label, date_start, date_end, price, min_nights, priority FROM `{$equarent_table}` ORDER BY priority DESC, date_start ASC", ARRAY_A );
		return is_array( $equarent_rows ) ? $equarent_rows : array();
	}

	/** Insert a rate rule from sanitised fields; returns the new id. */
	public static function add_rule( array $rule ) {
		global $wpdb;
		$equarent_now = gmdate( 'Y-m-d H:i:s' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- insert into a plugin-owned table; $wpdb->insert escapes values via the explicit format list.
		$wpdb->insert(
			EquaRent_DB::table( 'rate_rule' ),
			array(
				'label'      => (string) $rule['label'],
				'date_start' => (string) $rule['date_start'],
				'date_end'   => (string) $rule['date_end'],
				'price'      => (int) $rule['price'],
				'min_nights' => (int) $rule['min_nights'],
				'priority'   => (int) $rule['priority'],
				'created_at' => $equarent_now,
				'updated_at' => $equarent_now,
			),
			array( '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/** Delete a rate rule by id. */
	public static function delete_rule( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- delete from a plugin-owned table by integer id; $wpdb->delete escapes via the format list.
		return (bool) $wpdb->delete( EquaRent_DB::table( 'rate_rule' ), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/** Convenience: quote the configured property for a stay. */
	public static function quote_for( $checkin, $checkout, $guests ) {
		return EquaRent_Pricing::quote( self::settings(), self::rules(), $checkin, $checkout, $guests );
	}
}
