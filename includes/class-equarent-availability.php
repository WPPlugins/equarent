<?php
/**
 * Availability + anti-double-booking.
 *
 * Occupancy is stored one row per occupied night in the `night` table, with a UNIQUE index on the
 * date. A reservation claims its nights with a SINGLE multi-row INSERT: InnoDB executes it as one
 * atomic statement, so if ANY night is already taken the whole statement fails on the unique
 * constraint and NOTHING is inserted. That is the concurrency guarantee — two racing claims over
 * overlapping nights cannot both succeed, with no explicit locking.
 *
 * Night semantics follow the booking convention: a stay [checkin, checkout) occupies the nights
 * checkin … checkout-1 (the checkout day is free). Manual owner blocks, by contrast, use an
 * INCLUSIVE [from, to] range (the owner marks the exact days to make unavailable).
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Availability {

	const STATUS_BOOKED  = 'booked';
	const STATUS_BLOCKED = 'blocked';

	/**
	 * Atomically claim a set of nights. Returns true only if ALL nights were free and are now held.
	 * On any conflict the statement fails and no night is inserted (verified by tests).
	 */
	public static function claim( array $dates, $status, $source, $ref ) {
		global $wpdb;
		$dates = self::clean_dates( $dates );
		if ( empty( $dates ) ) {
			return false;
		}
		$table  = EquaRent_DB::table( 'night' );
		$now    = gmdate( 'Y-m-d H:i:s' );
		$chunks = array();
		$values = array();
		foreach ( $dates as $date ) {
			$chunks[] = '(%s, %s, %s, %s, %s)';
			array_push( $values, $date, (string) $status, (string) $source, (string) $ref, $now );
		}
		$sql = "INSERT INTO `{$table}` (night_date, status, source, ref, created_at) VALUES " . implode( ', ', $chunks );

		$prev = $wpdb->suppress_errors( true ); // a duplicate-key failure here is expected, not a bug.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- atomic claim into a plugin-owned table; values are bound via $wpdb->prepare (placeholders built per night), the only interpolation is the hardcoded owned table name.
		$res = $wpdb->query( $wpdb->prepare( $sql, $values ) );
		$wpdb->suppress_errors( $prev );

		return false !== $res && (int) $res === count( $dates );
	}

	/**
	 * Release the BOOKING nights held under a reference (e.g. a cancelled reservation). Manual blocks
	 * (status 'blocked') are never freed here, and an empty reference is refused so a stray release('')
	 * can never wipe occupancy in bulk. Returns the number of booking nights freed.
	 */
	public static function release( $ref ) {
		global $wpdb;
		$ref = (string) $ref;
		if ( '' === $ref ) {
			return 0;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- delete booking rows by reference on a plugin-owned table; $wpdb->delete binds the values.
		return (int) $wpdb->delete(
			EquaRent_DB::table( 'night' ),
			array(
				'ref'    => $ref,
				'status' => self::STATUS_BOOKED,
			),
			array( '%s', '%s' )
		);
	}

	/**
	 * True when every night of the stay [checkin, checkout) is free.
	 *
	 * Advisory / display only: it is a lock-free read and can go stale the instant it returns, so a
	 * booking flow MUST rely on claim() === true (claim directly, then branch on the boolean) and
	 * never gate a booking on a prior is_available() check.
	 */
	public static function is_available( $checkin, $checkout ) {
		global $wpdb;
		$nights = self::nights_between( $checkin, $checkout );
		if ( empty( $nights ) ) {
			return false;
		}
		$from  = self::clean_date( $checkin );
		$to    = self::clean_date( $checkout );
		$table = EquaRent_DB::table( 'night' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- occupancy count on a plugin-owned table; validated dates bound via prepare, only the hardcoded table name interpolated.
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$table}` WHERE night_date >= %s AND night_date < %s", $from, $to ) );
		return 0 === $count;
	}

	/** Occupied nights in an inclusive [from, to] range, keyed by date → row array. */
	public static function occupied( $from, $to ) {
		global $wpdb;
		$from  = self::clean_date( $from );
		$to    = self::clean_date( $to );
		$out   = array();
		if ( '' === $from || '' === $to ) {
			return $out;
		}
		$table = EquaRent_DB::table( 'night' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- range read on a plugin-owned table; dates bound via prepare, only the hardcoded table name interpolated.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT night_date, status, source, ref, note FROM `{$table}` WHERE night_date >= %s AND night_date <= %s ORDER BY night_date ASC", $from, $to ), ARRAY_A );
		foreach ( (array) $rows as $row ) {
			$out[ $row['night_date'] ] = $row;
		}
		return $out;
	}

	/** Block the free days of an INCLUSIVE [from, to] range (already-occupied days are left as-is). */
	public static function block_range( $from, $to, $note = '' ) {
		global $wpdb;
		$dates = self::inclusive_dates( $from, $to );
		if ( empty( $dates ) ) {
			return 0;
		}
		$table   = EquaRent_DB::table( 'night' );
		$now     = gmdate( 'Y-m-d H:i:s' );
		$note     = function_exists( 'mb_substr' ) ? mb_substr( (string) $note, 0, 255 ) : substr( (string) $note, 0, 255 ); // char-wise, never split a multibyte char.
		$chunks  = array();
		$values  = array();
		foreach ( $dates as $date ) {
			$chunks[] = '(%s, %s, %s, %s, %s, %s)';
			array_push( $values, $date, self::STATUS_BLOCKED, 'manual', '', $note, $now );
		}
		// INSERT IGNORE: a day that is already occupied is skipped, not overwritten (a booking wins).
		$sql = "INSERT IGNORE INTO `{$table}` (night_date, status, source, ref, note, created_at) VALUES " . implode( ', ', $chunks );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- block-free-days insert on a plugin-owned table; values bound via prepare, only the hardcoded table name interpolated.
		return (int) $wpdb->query( $wpdb->prepare( $sql, $values ) );
	}

	/**
	 * Import blocked nights from an external source (a calendar feed). Generic over the source label
	 * so any channel kind can use it; INSERT IGNORE means a real booking or manual block always wins.
	 * $dates is a list of Y-m-d. Returns the number of nights newly imported.
	 */
	public static function import_nights( array $dates, $source, $ref = '' ) {
		global $wpdb;
		$dates = self::clean_dates( $dates );
		if ( empty( $dates ) ) {
			return 0;
		}
		$table  = EquaRent_DB::table( 'night' );
		$now    = gmdate( 'Y-m-d H:i:s' );
		$chunks = array();
		$values = array();
		foreach ( $dates as $date ) {
			$chunks[] = '(%s, %s, %s, %s, %s)';
			array_push( $values, $date, self::STATUS_BLOCKED, (string) $source, (string) $ref, $now );
		}
		$sql = "INSERT IGNORE INTO `{$table}` (night_date, status, source, ref, created_at) VALUES " . implode( ', ', $chunks );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- imported-nights insert on a plugin-owned table; values bound via prepare, only the hardcoded table name interpolated.
		return (int) $wpdb->query( $wpdb->prepare( $sql, $values ) );
	}

	/** Remove every night held under a given source (used to rebuild an imported channel). */
	public static function clear_source( $source ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- delete a plugin-owned table's rows by source; $wpdb->delete binds the value.
		return (int) $wpdb->delete( EquaRent_DB::table( 'night' ), array( 'source' => (string) $source ), array( '%s' ) );
	}

	/** Unblock an INCLUSIVE [from, to] range (manual blocks only; never touches bookings). */
	public static function unblock_range( $from, $to ) {
		global $wpdb;
		$from = self::clean_date( $from );
		$to   = self::clean_date( $to );
		if ( '' === $from || '' === $to ) {
			return 0;
		}
		$table = EquaRent_DB::table( 'night' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- delete of manual blocks in a range on a plugin-owned table; dates bound via prepare, only the hardcoded table name + fixed literals interpolated.
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM `{$table}` WHERE status = 'blocked' AND source = 'manual' AND night_date >= %s AND night_date <= %s", $from, $to ) );
	}

	/**
	 * Occupancy as date ranges for iCal export: our own bookings (grouped by reference) and manual
	 * blocks (grouped into contiguous runs). Imported channel blocks are NOT exported (no feedback
	 * loop). Each range: [ 'uid' => string, 'start' => Y-m-d, 'end' => Y-m-d exclusive, 'summary' ].
	 */
	public static function export_ranges() {
		global $wpdb;
		$table  = EquaRent_DB::table( 'night' );
		$ranges = array();

		// Bookings: one contiguous range per reference (a reservation's nights are contiguous).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- aggregate read of a plugin-owned table; only the hardcoded table name is interpolated, no user input.
		$bookings = $wpdb->get_results( "SELECT ref, MIN(night_date) AS s, MAX(night_date) AS e FROM `{$table}` WHERE source = 'direct' AND ref <> '' GROUP BY ref" );
		foreach ( (array) $bookings as $b ) {
			$ranges[] = array(
				'uid'     => 'booking-' . $b->ref,
				'start'   => $b->s,
				'end'     => self::add_day( $b->e ),
				'summary' => 'Booked',
			);
		}

		// Manual blocks: contiguous runs.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- read of a plugin-owned table; only the hardcoded table name is interpolated, no user input.
		$blocked = $wpdb->get_col( "SELECT night_date FROM `{$table}` WHERE source = 'manual' AND status = 'blocked' ORDER BY night_date ASC" );
		$run_start = '';
		$prev      = '';
		foreach ( (array) $blocked as $date ) {
			if ( '' === $run_start ) {
				$run_start = $date;
			} elseif ( self::add_day( $prev ) !== $date ) {
				$ranges[]  = array(
					'uid'     => 'block-' . $run_start,
					'start'   => $run_start,
					'end'     => self::add_day( $prev ),
					'summary' => 'Blocked',
				);
				$run_start = $date;
			}
			$prev = $date;
		}
		if ( '' !== $run_start ) {
			$ranges[] = array(
				'uid'     => 'block-' . $run_start,
				'start'   => $run_start,
				'end'     => self::add_day( $prev ),
				'summary' => 'Blocked',
			);
		}
		return $ranges;
	}

	/** The day after a Y-m-d date (Y-m-d). */
	public static function add_day( $date ) {
		$dt = DateTimeImmutable::createFromFormat( 'Y-m-d', (string) $date, new DateTimeZone( 'UTC' ) );
		return $dt ? $dt->modify( '+1 day' )->format( 'Y-m-d' ) : (string) $date;
	}

	/** Nights of a stay [checkin, checkout): checkin … checkout-1. Empty on invalid/empty range. */
	public static function nights_between( $checkin, $checkout ) {
		$checkin  = self::clean_date( $checkin );
		$checkout = self::clean_date( $checkout );
		if ( '' === $checkin || '' === $checkout || $checkout <= $checkin ) {
			return array();
		}
		$zone   = new DateTimeZone( 'UTC' );
		$cursor = new DateTimeImmutable( $checkin . ' 00:00:00', $zone );
		$end    = new DateTimeImmutable( $checkout . ' 00:00:00', $zone );
		$out    = array();
		while ( $cursor < $end ) {
			$out[]  = $cursor->format( 'Y-m-d' );
			$cursor = $cursor->modify( '+1 day' );
		}
		return $out;
	}

	/** Inclusive [from, to] day list. Empty on invalid range. */
	private static function inclusive_dates( $from, $to ) {
		$from = self::clean_date( $from );
		$to   = self::clean_date( $to );
		if ( '' === $from || '' === $to || $to < $from ) {
			return array();
		}
		$zone   = new DateTimeZone( 'UTC' );
		$cursor = new DateTimeImmutable( $from . ' 00:00:00', $zone );
		$end    = new DateTimeImmutable( $to . ' 00:00:00', $zone );
		$out    = array();
		while ( $cursor <= $end ) {
			$out[]  = $cursor->format( 'Y-m-d' );
			$cursor = $cursor->modify( '+1 day' );
		}
		return $out;
	}

	/** Validate a single Y-m-d date; '' when not a real calendar date. */
	private static function clean_date( $value ) {
		$value = trim( (string) $value );
		$dt    = DateTime::createFromFormat( 'Y-m-d', $value );
		return ( $dt && $dt->format( 'Y-m-d' ) === $value ) ? $value : '';
	}

	/** Validate, de-duplicate and sort a list of Y-m-d dates. */
	private static function clean_dates( array $dates ) {
		$out = array();
		foreach ( $dates as $date ) {
			$clean = self::clean_date( $date );
			if ( '' !== $clean ) {
				$out[ $clean ] = true;
			}
		}
		$out = array_keys( $out );
		sort( $out );
		return $out;
	}
}
