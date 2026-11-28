<?php
/**
 * Reservation engine — creation, status lifecycle, and the bridge to availability.
 *
 * A booking is created claim-FIRST: the nights are claimed atomically (EquaRent_Availability::claim,
 * the anti-double-booking gate) before the reservation row is written, so a reservation can never
 * exist for nights it does not actually hold. Payment confirms a pending reservation; cancelling or
 * expiring it releases its nights.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Reservation {

	const STATUS_PENDING   = 'pending';
	const STATUS_CONFIRMED = 'confirmed';
	const STATUS_CANCELLED = 'cancelled';
	const STATUS_EXPIRED   = 'expired';

	/** Owned columns → format (explicit; a column this plugin does not own is never named here). */
	private static function columns() {
		return array(
			'reference'     => '%s',
			'status'        => '%s',
			'checkin'       => '%s',
			'checkout'      => '%s',
			'guests'        => '%d',
			'currency'      => '%s',
			'total'         => '%d',
			'deposit'       => '%d',
			'quote'         => '%s',
			'guest_name'    => '%s',
			'guest_email'   => '%s',
			'guest_phone'   => '%s',
			'guest_message'       => '%s',
			'payment_ref'         => '%s',
			'consent_marketing'   => '%d',
			'review_requested_at' => '%s',
			'lang'                => '%s',
		);
	}

	/** Confirmed reservations whose stay ended $days ago and not yet asked for a review. */
	public static function due_for_review_request( $days ) {
		global $wpdb;
		$table  = EquaRent_DB::table( 'reservation' );
		$cutoff = gmdate( 'Y-m-d', time() - ( max( 0, (int) $days ) * DAY_IN_SECONDS ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- select confirmed stays past checkout not yet asked; value bound via prepare, only the hardcoded table name interpolated.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT reference FROM `{$table}` WHERE status = 'confirmed' AND checkout <= %s AND ( review_requested_at IS NULL OR review_requested_at = '' )", $cutoff ) );
		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[] = self::get( $row->reference );
		}
		return $out;
	}

	/** Mark that a review request was sent for a reservation. */
	public static function mark_review_requested( $reference ) {
		self::set_fields( $reference, array( 'review_requested_at' => gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Create a reservation from visitor input.
	 *
	 * @param array $input checkin, checkout, guests, guest_name, guest_email, guest_phone, guest_message.
	 * @return array{ok:bool,reason:string,reference:string,quote:array}
	 */
	public static function create( array $input ) {
		$checkin  = isset( $input['checkin'] ) ? (string) $input['checkin'] : '';
		$checkout = isset( $input['checkout'] ) ? (string) $input['checkout'] : '';
		$guests   = isset( $input['guests'] ) ? max( 1, (int) $input['guests'] ) : 1;

		$quote = EquaRent_Rates::quote_for( $checkin, $checkout, $guests );
		if ( empty( $quote['valid'] ) ) {
			return array(
				'ok'     => false,
				'reason' => 'quote:' . ( isset( $quote['reason'] ) ? $quote['reason'] : 'invalid' ),
				'quote'  => $quote,
			);
		}

		$nights = EquaRent_Availability::nights_between( $checkin, $checkout );
		if ( empty( $nights ) ) {
			return array(
				'ok'     => false,
				'reason' => 'dates',
				'quote'  => $quote,
			);
		}

		// Enforce the property's maximum capacity (the form's max is client-side only).
		$listing = EquaRent_Listing::get();
		if ( (int) $listing->max_guests > 0 && $guests > (int) $listing->max_guests ) {
			return array(
				'ok'     => false,
				'reason' => 'capacity',
				'quote'  => $quote,
			);
		}

		// Online payment is all-or-nothing: if the stay must be paid online (amount_due_now > 0) but Stripe
		// is not configured, refuse the booking rather than strand it as an unpayable pending request.
		// The "none" mode owes 0 and always passes. This mirrors, server-side, the greyed-out "Pay in
		// full" mode in the admin, so a forged POST cannot create a payable-but-unpayable reservation.
		$settings = EquaRent_Rates::settings_normalized();
		$due      = EquaRent_Pricing::amount_due_now( (int) $quote['total'], $settings );
		if ( $due > 0 && ! EquaRent_Stripe::is_configured() ) {
			return array(
				'ok'     => false,
				'reason' => 'payment_unavailable',
				'quote'  => $quote,
			);
		}

		// Claim FIRST — the atomic anti-double-booking gate. A reference is generated and the claim
		// is retried on the (vanishingly rare) reference collision.
		$reference = '';
		$claimed   = false;
		for ( $attempt = 0; $attempt < 5 && ! $claimed; $attempt++ ) {
			$reference = self::generate_reference();
			$claimed   = EquaRent_Availability::claim( $nights, EquaRent_Availability::STATUS_BOOKED, 'direct', $reference );
			if ( ! $claimed && self::get( $reference ) ) {
				continue; // reference already used by another reservation: try a new one.
			}
			if ( ! $claimed ) {
				// Nights are taken by someone else (not a reference clash): stop.
				return array(
					'ok'     => false,
					'reason' => 'unavailable',
					'quote'  => $quote,
				);
			}
		}
		if ( ! $claimed ) {
			return array(
				'ok'     => false,
				'reason' => 'unavailable',
				'quote'  => $quote,
			);
		}

		global $wpdb;
		$now    = gmdate( 'Y-m-d H:i:s' );
		$fields = array(
			'reference'     => $reference,
			'status'        => self::STATUS_PENDING,
			'checkin'       => $checkin,
			'checkout'      => $checkout,
			'guests'        => $guests,
			'currency'      => (string) $quote['currency'],
			'total'         => (int) $quote['total'],
			'deposit'       => EquaRent_Pricing::amount_due_now( (int) $quote['total'], $settings ),
			'quote'         => wp_json_encode( $quote ),
			'guest_name'    => isset( $input['guest_name'] ) ? (string) $input['guest_name'] : '',
			'guest_email'   => isset( $input['guest_email'] ) ? (string) $input['guest_email'] : '',
			'guest_phone'   => isset( $input['guest_phone'] ) ? (string) $input['guest_phone'] : '',
			'guest_message'     => isset( $input['guest_message'] ) ? (string) $input['guest_message'] : '',
			'payment_ref'       => '',
			'consent_marketing' => ! empty( $input['consent_marketing'] ) ? 1 : 0,
			'lang'              => isset( $input['lang'] ) ? EquaRent_I18n::normalize_code( $input['lang'] ) : '',
			'created_at'        => $now,
			'updated_at'        => $now,
		);
		// Build $formats from the actual $fields keys (robust to extra owned columns not set here).
		$allowed = self::columns();
		$formats = array();
		foreach ( array_keys( $fields ) as $equarent_col ) {
			$formats[] = isset( $allowed[ $equarent_col ] ) ? $allowed[ $equarent_col ] : '%s';
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- insert into a plugin-owned table; $wpdb->insert binds values via the format list.
		$inserted = $wpdb->insert( EquaRent_DB::table( 'reservation' ), $fields, $formats );
		if ( ! $inserted ) {
			// Could not persist: give the nights back so they are not orphaned.
			EquaRent_Availability::release( $reference );
			return array(
				'ok'     => false,
				'reason' => 'persist',
				'quote'  => $quote,
			);
		}

		/** Neutral event: a reservation was created (still pending payment). */
		do_action( 'equarent_reservation_created', $reference, self::get( $reference ) );

		return array(
			'ok'        => true,
			'reason'    => '',
			'reference' => $reference,
			'quote'     => $quote,
		);
	}

	/** Mark a pending reservation confirmed (e.g. payment captured) and record its payment reference. */
	public static function confirm( $reference, $payment_ref = '' ) {
		$reservation = self::get( $reference );
		if ( ! $reservation ) {
			return false;
		}
		if ( self::STATUS_CONFIRMED === $reservation->status ) {
			return false; // idempotent: Stripe re-delivers events.
		}
		if ( self::STATUS_PENDING !== $reservation->status ) {
			// Late payment on a cancelled/expired reservation whose nights were already released:
			// do NOT resurrect it (it would show paid with no occupancy). Record for the owner.
			EquaRent_DB::log( 'reservation', 'payment on non-pending reservation ' . $reference . ' (status ' . $reservation->status . ')' );
			return false;
		}
		self::set_fields(
			$reference,
			array(
				'status'      => self::STATUS_CONFIRMED,
				'payment_ref' => (string) $payment_ref,
			)
		);
		/** Neutral event: a reservation is confirmed/paid. Emails + integrations subscribe here. */
		do_action( 'equarent_reservation_confirmed', $reference, self::get( $reference ) );
		return true;
	}

	/** Cancel a reservation and release its nights. */
	public static function cancel( $reference ) {
		$reservation = self::get( $reference );
		if ( ! $reservation ) {
			return false;
		}
		EquaRent_Availability::release( $reference );
		self::set_fields( $reference, array( 'status' => self::STATUS_CANCELLED ) );
		do_action( 'equarent_reservation_cancelled', $reference, self::get( $reference ) );
		return true;
	}

	/**
	 * Whether a reservation may be permanently DELETED from the list (as opposed to cancelled). Delete
	 * is an archival purge of a FINISHED reservation, so it is allowed only when the booking is already
	 * terminal (cancelled/expired) OR its stay is over (checkout in the past). A live or still-upcoming
	 * pending/confirmed booking is NOT deletable — it must be cancelled first, which frees its nights
	 * through the cancellation flow. This keeps delete free of any cancellation side effects.
	 *
	 * @param object|null $reservation Reservation row (from get()).
	 * @return bool
	 */
	public static function is_deletable( $reservation ) {
		if ( ! $reservation ) {
			return false;
		}
		$status = isset( $reservation->status ) ? (string) $reservation->status : '';
		if ( self::STATUS_CANCELLED === $status || self::STATUS_EXPIRED === $status ) {
			return true;
		}
		$checkout = isset( $reservation->checkout ) ? (string) $reservation->checkout : '';
		return '' !== $checkout && $checkout < current_time( 'Y-m-d' );
	}

	/**
	 * Permanently delete a reservation row and (by default) free any nights it still holds. This fires NO
	 * cancellation cascade (no refund / guest email / channel notice): callers must gate on is_deletable()
	 * so only finished reservations ever reach here. Any related stored data is purged by listeners of the
	 * 'equarent_reservation_deleted' action; the guest review is kept.
	 *
	 * $free_nights defaults to true (release the held nights). A caller may pass false to remove the row
	 * while keeping its nights in place.
	 *
	 * @param string $reference   Reservation reference.
	 * @param bool   $free_nights Whether to release the held nights (default true).
	 * @return bool True when a row was deleted.
	 */
	public static function delete( $reference, $free_nights = true ) {
		$reservation = self::get( $reference );
		if ( ! $reservation ) {
			return false;
		}
		if ( $free_nights ) {
			EquaRent_Availability::release( $reference ); // frees held booked nights; idempotent (no-op once freed).
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- delete a plugin-owned table row by reference; $wpdb->delete binds the value.
		$wpdb->delete( EquaRent_DB::table( 'reservation' ), array( 'reference' => (string) $reference ), array( '%s' ) );
		/** Neutral event: a reservation row was permanently removed. Listeners purge related rows here. */
		do_action( 'equarent_reservation_deleted', (string) $reference, $reservation );
		return true;
	}

	/**
	 * Expire the nights held by abandoned ONLINE-PAYMENT checkouts: pending reservations with an amount
	 * due online (deposit > 0) that are older than $minutes. A no-online-payment request (deposit = 0)
	 * is an owner-managed booking awaiting manual validation, never an abandoned checkout, so it is left
	 * pending until the owner validates or cancels it.
	 */
	public static function expire_stale( $minutes = 60 ) {
		global $wpdb;
		$table  = EquaRent_DB::table( 'reservation' );
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $minutes ) * MINUTE_IN_SECONDS ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- reads stale pending references from a plugin-owned table; value bound via prepare, only the hardcoded table name interpolated.
		$refs = $wpdb->get_col( $wpdb->prepare( "SELECT reference FROM `{$table}` WHERE status = 'pending' AND deposit > 0 AND created_at < %s", $cutoff ) );
		$count = 0;
		foreach ( (array) $refs as $reference ) {
			EquaRent_Availability::release( $reference );
			self::set_fields( $reference, array( 'status' => self::STATUS_EXPIRED ) );
			++$count;
		}
		return $count;
	}

	/** Explicit column list for reads (never SELECT * — preservation by ignorance). */
	private static function read_columns() {
		$cols = array_merge( array( 'id' ), array_keys( self::columns() ), array( 'created_at', 'updated_at' ) );
		return '`' . implode( '`, `', $cols ) . '`';
	}

	/** Fetch one reservation by reference, or null. */
	public static function get( $reference ) {
		global $wpdb;
		$table = EquaRent_DB::table( 'reservation' );
		$cols  = self::read_columns();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- single-row read from a plugin-owned table; reference bound via prepare, only the hardcoded table name + owned column list interpolated.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` WHERE reference = %s LIMIT 1", (string) $reference ) );
		return $row ? $row : null;
	}

	/** Recent reservations (for the admin list), optionally filtered by status. */
	public static function recent( $limit = 50, $status = '' ) {
		global $wpdb;
		$table = EquaRent_DB::table( 'reservation' );
		$cols  = self::read_columns();
		$limit = max( 1, min( 500, (int) $limit ) );
		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- list read from a plugin-owned table; values bound via prepare, only the hardcoded table name + owned column list interpolated.
			return (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` WHERE status = %s ORDER BY created_at DESC LIMIT %d", (string) $status, $limit ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- list read from a plugin-owned table; limit bound via prepare, only the hardcoded table name + owned column list interpolated.
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` ORDER BY created_at DESC LIMIT %d", $limit ) );
	}

	/**
	 * A page of reservations for the admin list (fixed page size), optionally filtered by status.
	 * $paged is clamped to the last populated page when it runs past the end.
	 *
	 * @param int    $per_page Rows per page (1-100).
	 * @param int    $paged    Requested 1-based page.
	 * @param string $status   Optional status filter.
	 * @return array{rows:array,total:int,paged:int,pages:int}
	 */
	public static function page( $per_page = 20, $paged = 1, $status = '' ) {
		global $wpdb;
		$table    = EquaRent_DB::table( 'reservation' );
		$cols     = self::read_columns();
		$per_page = max( 1, min( 100, (int) $per_page ) );
		$paged    = max( 1, (int) $paged );

		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- count from a plugin-owned table; status bound via prepare, only the hardcoded table name interpolated.
			$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$table}` WHERE status = %s", (string) $status ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- count from a plugin-owned table; only the hardcoded table name interpolated.
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" );
		}

		$pages = max( 1, (int) ceil( $total / $per_page ) );
		if ( $paged > $pages ) {
			$paged = $pages;
		}
		$offset = ( $paged - 1 ) * $per_page;

		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- list read from a plugin-owned table; values bound via prepare, only the hardcoded table name + owned column list interpolated.
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` WHERE status = %s ORDER BY created_at DESC LIMIT %d OFFSET %d", (string) $status, $per_page, $offset ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- list read from a plugin-owned table; values bound via prepare, only the hardcoded table name + owned column list interpolated.
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` ORDER BY created_at DESC LIMIT %d OFFSET %d", $per_page, $offset ) );
		}

		return array(
			'rows'  => $rows,
			'total' => $total,
			'paged' => $paged,
			'pages' => $pages,
		);
	}

	/** Update explicit columns of a reservation by reference. */
	private static function set_fields( $reference, array $fields ) {
		global $wpdb;
		$allowed = self::columns();
		$write   = array();
		$formats = array();
		foreach ( $fields as $col => $val ) {
			if ( isset( $allowed[ $col ] ) ) {
				$write[ $col ] = $val;
				$formats[]     = $allowed[ $col ];
			}
		}
		if ( empty( $write ) ) {
			return;
		}
		$write['updated_at'] = gmdate( 'Y-m-d H:i:s' );
		$formats[]           = '%s';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- update a plugin-owned table row by reference; $wpdb->update binds values via the format list.
		$wpdb->update( EquaRent_DB::table( 'reservation' ), $write, array( 'reference' => (string) $reference ), $formats, array( '%s' ) );
	}

	/** A unique, human-ish booking reference (12 uppercase hex chars). */
	private static function generate_reference() {
		try {
			$bytes = random_bytes( 6 );
		} catch ( Exception $e ) {
			$bytes = wp_generate_password( 6, false, false );
		}
		return strtoupper( bin2hex( (string) $bytes ) );
	}

	/**
	 * An unguessable guest access token for a reservation reference, derived (not stored) from the reference
	 * and a site secret. The reference alone is not secret — it can appear in the shared iCal export's event
	 * identifiers — so it must not, on its own, unlock a booking's details. This token does; it travels only
	 * in the Stripe return URL we build for the guest, never in any public feed. No DB column is needed.
	 *
	 * @param string $reference Reservation reference.
	 * @return string Hex token, or '' for an empty reference.
	 */
	public static function access_token( $reference ) {
		$reference = (string) $reference;
		if ( '' === $reference ) {
			return '';
		}
		return substr( hash_hmac( 'sha256', 'equarent_payresult|' . $reference, wp_salt( 'auth' ) ), 0, 20 );
	}

	/**
	 * Whether a guest access token matches a reference (constant-time comparison).
	 *
	 * @param string $reference Reservation reference.
	 * @param string $token     Token from the return URL.
	 * @return bool
	 */
	public static function verify_access_token( $reference, $token ) {
		$expected = self::access_token( $reference );
		return '' !== $expected && hash_equals( $expected, (string) $token );
	}
}
