<?php
/**
 * Guest reviews: on-site submission (moderated), approval workflow, and read helpers
 * for the front block.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Reviews {

	const STATUS_PENDING  = 'pending';
	const STATUS_APPROVED = 'approved';
	const STATUS_REJECTED = 'rejected';

	private static function columns() {
		return array(
			'author_name'     => '%s',
			'rating'          => '%d',
			'title'           => '%s',
			'body'            => '%s',
			'status'          => '%s',
			'reservation_ref' => '%s',
			'stay_month'      => '%s',
		);
	}

	/** A guest submission (always moderated → pending). Returns the new id or 0. */
	public static function submit( array $in ) {
		$rating  = isset( $in['rating'] ) ? (int) $in['rating'] : 0;
		$name    = isset( $in['author_name'] ) ? sanitize_text_field( $in['author_name'] ) : '';
		$body    = isset( $in['body'] ) ? sanitize_textarea_field( $in['body'] ) : '';
		$consent = ! empty( $in['consent'] );
		// Consent is mandatory; a rating, a name and a few words are required.
		if ( ! $consent || $rating < 1 || $rating > 5 || '' === $name || '' === trim( $body ) ) {
			return 0;
		}
		// "Show my first name" — when off, the review is published anonymously.
		$show = ! isset( $in['show_name'] ) || ! empty( $in['show_name'] );
		if ( ! $show ) {
			$name = __( 'A guest', 'equarent' );
		}
		$ref = isset( $in['reservation_ref'] ) ? sanitize_text_field( $in['reservation_ref'] ) : '';
		// One review per reservation. The public review form is gated by an HMAC token tied to the
		// booking reference; refusing a second review for a reference that already has one makes that
		// link single-use, so a held token cannot post repeat reviews on the public endpoint.
		if ( '' !== $ref && self::exists_for_ref( $ref ) ) {
			return 0;
		}
		// Global policy: hold for moderation, or publish immediately.
		$status = ( class_exists( 'EquaRent_Settings' ) && ! EquaRent_Settings::reviews_moderation() ) ? self::STATUS_APPROVED : self::STATUS_PENDING;
		return self::insert(
			array(
				'author_name'     => $name,
				'rating'          => $rating,
				'title'           => isset( $in['title'] ) ? sanitize_text_field( $in['title'] ) : '',
				'body'            => $body,
				'status'          => $status,
				'reservation_ref' => $ref,
				'stay_month'      => isset( $in['stay_month'] ) ? sanitize_text_field( $in['stay_month'] ) : '',
			)
		);
	}

	/** True when a review already exists for this reservation reference (one review per booking). */
	private static function exists_for_ref( $ref ) {
		global $wpdb;
		$table = EquaRent_DB::table( 'review' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- existence check on a plugin-owned table; only the hardcoded table name is interpolated, the reference is bound via prepare().
		$n = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$table}` WHERE reservation_ref = %s", $ref ) );
		return (int) $n > 0;
	}

	// EquaRent records on-site guest reviews (submit() above), moderated by the owner.

	private static function insert( array $fields ) {
		global $wpdb;
		$now               = gmdate( 'Y-m-d H:i:s' );
		$fields['created_at'] = $now;
		$fields['updated_at'] = $now;
		$allowed = self::columns();
		$formats = array();
		foreach ( array_keys( $fields ) as $col ) {
			$formats[] = isset( $allowed[ $col ] ) ? $allowed[ $col ] : '%s';
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- insert into a plugin-owned table; $wpdb->insert binds via the format list.
		$wpdb->insert( EquaRent_DB::table( 'review' ), $fields, $formats );
		return (int) $wpdb->insert_id;
	}

	public static function set_status( $id, $status ) {
		if ( ! in_array( $status, array( self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED ), true ) ) {
			return;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- update a plugin-owned row by id.
		$wpdb->update( EquaRent_DB::table( 'review' ), array( 'status' => $status, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => (int) $id ), array( '%s', '%s' ), array( '%d' ) );
	}

	public static function delete( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- delete a plugin-owned row by id.
		$wpdb->delete( EquaRent_DB::table( 'review' ), array( 'id' => (int) $id ), array( '%d' ) );
	}

	private static function read_cols() {
		$cols = array_merge( array( 'id' ), array_keys( self::columns() ), array( 'created_at' ) );
		return '`' . implode( '`, `', $cols ) . '`';
	}

	/** Approved reviews for the front, most recent first. */
	public static function approved( $limit = 30 ) {
		global $wpdb;
		$table = EquaRent_DB::table( 'review' );
		$cols  = self::read_cols();
		$limit = max( 1, min( 200, (int) $limit ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- approved reviews read; limit bound via prepare, only the hardcoded table name + owned column list interpolated.
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` WHERE status = 'approved' ORDER BY created_at DESC LIMIT %d", $limit ) );
	}

	/** { count, average } over approved reviews. */
	public static function stats() {
		global $wpdb;
		$table = EquaRent_DB::table( 'review' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- aggregate over a plugin-owned table; no user input.
		$row = $wpdb->get_row( "SELECT COUNT(*) AS c, AVG(rating) AS a FROM `{$table}` WHERE status = 'approved'" );
		return array(
			'count'   => $row ? (int) $row->c : 0,
			'average' => $row && $row->c ? round( (float) $row->a, 1 ) : 0.0,
		);
	}

	/** Approved reviews, best-rated first (for the preview band). */
	public static function top_rated( $limit = 20 ) {
		global $wpdb;
		$table = EquaRent_DB::table( 'review' );
		$cols  = self::read_cols();
		$limit = max( 1, min( 60, (int) $limit ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- approved reviews read; limit bound via prepare, only the hardcoded table + owned column list interpolated.
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` WHERE status = 'approved' ORDER BY rating DESC, created_at DESC LIMIT %d", $limit ) );
	}

	/** Count of approved reviews (for pagination). */
	public static function count_approved() {
		global $wpdb;
		$table = EquaRent_DB::table( 'review' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- count over a plugin-owned table; no user input.
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}` WHERE status = 'approved'" );
	}

	/** One page of approved reviews, newest first (for the full list). */
	public static function approved_page( $per_page = 10, $offset = 0 ) {
		global $wpdb;
		$table    = EquaRent_DB::table( 'review' );
		$cols     = self::read_cols();
		$per_page = max( 1, min( 50, (int) $per_page ) );
		$offset   = max( 0, (int) $offset );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- approved reviews page; values bound via prepare, only the hardcoded table + owned column list interpolated.
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` WHERE status = 'approved' ORDER BY created_at DESC LIMIT %d OFFSET %d", $per_page, $offset ) );
	}

	/**
	 * A tamper-proof review token for a reservation reference (no DB column needed).
	 *
	 * @param string $reference Reservation reference.
	 * @return string
	 */
	public static function make_token( $reference ) {
		$reference = (string) $reference;
		return rawurlencode( $reference ) . '.' . substr( hash_hmac( 'sha256', $reference, wp_salt( 'auth' ) ), 0, 20 );
	}

	/**
	 * Validates a review token and returns the reservation reference, or '' if invalid.
	 *
	 * @param string $token Token from the review link.
	 * @return string
	 */
	public static function verify_token( $token ) {
		$token = (string) $token;
		$dot   = strrpos( $token, '.' );
		if ( false === $dot ) {
			return '';
		}
		$reference = rawurldecode( substr( $token, 0, $dot ) );
		$sig       = substr( $token, $dot + 1 );
		$expected  = substr( hash_hmac( 'sha256', $reference, wp_salt( 'auth' ) ), 0, 20 );
		return hash_equals( $expected, $sig ) ? $reference : '';
	}

	/** Admin list, optionally filtered by status. */
	public static function recent( $limit = 100, $status = '' ) {
		global $wpdb;
		$table = EquaRent_DB::table( 'review' );
		$cols  = self::read_cols();
		$limit = max( 1, min( 500, (int) $limit ) );
		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- admin list; values bound via prepare, only the hardcoded table name + owned column list interpolated.
			return (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` WHERE status = %s ORDER BY created_at DESC LIMIT %d", $status, $limit ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- admin list; limit bound via prepare, only the hardcoded table name + owned column list interpolated.
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM `{$table}` ORDER BY created_at DESC LIMIT %d", $limit ) );
	}
}
