<?php
/**
 * The property — one row. It reads/writes the single lowest-id row and names only the columns it
 * owns, so it never touches a column it does not declare.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Listing {

	/** Owned columns → $wpdb format. EXPLICIT: a column this plugin does not own is never named here. */
	private static function columns() {
		return array(
			'name'                 => '%s',
			'tagline'              => '%s',
			'short_description'    => '%s',
			'long_description'     => '%s',
			'address'              => '%s',
			'address_public'       => '%d',
			'latitude'             => '%f',
			'longitude'            => '%f',
			'max_guests'           => '%d',
			'adults_max'           => '%d',
			'children_max'         => '%d',
			'infants_max'          => '%d',
			'pets_policy'          => '%s',
			'surface_sqm'          => '%d',
			'bedrooms'             => '%d',
			'bathrooms'            => '%d',
			'wc_separate'          => '%d',
			'levels'               => '%d',
			'beds'                 => '%s',
			'checkin_from'         => '%s',
			'checkin_until'        => '%s',
			'checkout_until'       => '%s',
			'house_rules'          => '%s',
			'registration_number'  => '%s',
			'classification'       => '%d',
			'commune'              => '%s',
			'contact_name'         => '%s',
			'contact_email'        => '%s',
			'contact_phone'        => '%s',
			'spoken_languages'     => '%s',
			'amenities'            => '%s',
			'gallery'              => '%s',
		);
	}

	/** Gallery attachment IDs (validated ints) from a listing row. */
	public static function gallery_ids( $listing ) {
		$decoded = json_decode( (string) $listing->gallery, true );
		if ( ! is_array( $decoded ) ) {
			return array();
		}
		$ids = array();
		foreach ( $decoded as $id ) {
			$id = (int) $id;
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/** The single property row, or a defaults object when none exists yet. */
	public static function get() {
		global $wpdb;
		$equarent_table = EquaRent_DB::table( 'listing' );
		$equarent_cols  = array_merge( array( 'id' ), array_keys( self::columns() ) );
		$equarent_list  = '`' . implode( '`, `', $equarent_cols ) . '`';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- single-row property read; $equarent_list is built only from the hardcoded columns() whitelist and the table name is {prefix}equarent_listing (no user input); identifiers cannot be prepare() placeholders; not a cacheable hot path.
		$equarent_row = $wpdb->get_row( "SELECT {$equarent_list} FROM `{$equarent_table}` ORDER BY id ASC LIMIT 1" );
		return $equarent_row ? self::normalize( $equarent_row ) : self::defaults();
	}

	/** Coerce NULL columns to typed defaults so consumers never pass null to esc_ or string funcs. */
	private static function normalize( $row ) {
		foreach ( self::columns() as $equarent_col => $equarent_format ) {
			if ( null === $row->$equarent_col ) {
				$row->$equarent_col = ( '%d' === $equarent_format || '%f' === $equarent_format ) ? 0 : '';
			}
		}
		return $row;
	}

	/** Upsert the singleton from a sanitised $data array (only owned columns are written). */
	public static function save( array $data ) {
		global $wpdb;
		$equarent_table   = EquaRent_DB::table( 'listing' );
		$equarent_fields  = array();
		$equarent_formats = array();
		foreach ( self::columns() as $equarent_col => $equarent_format ) {
			if ( array_key_exists( $equarent_col, $data ) ) {
				$equarent_fields[ $equarent_col ] = $data[ $equarent_col ];
				$equarent_formats[]               = $equarent_format;
			}
		}
		$equarent_now  = gmdate( 'Y-m-d H:i:s' );
		$equarent_prev = self::get();
		if ( isset( $equarent_prev->id ) && (int) $equarent_prev->id > 0 ) {
			$equarent_fields['updated_at'] = $equarent_now;
			$equarent_formats[]            = '%s';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- single-row property update; $wpdb->update escapes values via the explicit format list.
			$wpdb->update( $equarent_table, $equarent_fields, array( 'id' => (int) $equarent_prev->id ), $equarent_formats, array( '%d' ) );
			return (int) $equarent_prev->id;
		}
		$equarent_fields['created_at'] = $equarent_now;
		$equarent_fields['updated_at'] = $equarent_now;
		$equarent_formats[]            = '%s';
		$equarent_formats[]            = '%s';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- single-row property insert; $wpdb->insert escapes values via the explicit format list.
		$wpdb->insert( $equarent_table, $equarent_fields, $equarent_formats );
		return (int) $wpdb->insert_id;
	}

	/** Bed types EquaRent records (stored as a {type: count} JSON map in the `beds` column). */
	public static function bed_types() {
		return array( 'double', 'queen', 'king', 'single', 'sofa_bed', 'bunk', 'baby_cot' );
	}

	/** Language codes offered for "spoken languages" (stored CSV of codes in `spoken_languages`). */
	public static function language_choices() {
		return array( 'fr', 'en', 'de', 'es', 'it', 'nl', 'pt' );
	}

	/** Decode the beds JSON map ({type: count}); always returns an array. */
	public static function beds_map( $listing ) {
		$equarent_decoded = json_decode( (string) $listing->beds, true );
		return is_array( $equarent_decoded ) ? $equarent_decoded : array();
	}

	/** Defaults object with every owned column, so views can read it safely before the first save. */
	public static function defaults() {
		$equarent_out = array( 'id' => 0 );
		foreach ( self::columns() as $equarent_col => $equarent_format ) {
			$equarent_out[ $equarent_col ] = ( '%d' === $equarent_format || '%f' === $equarent_format ) ? 0 : '';
		}
		$equarent_out['max_guests']     = 2;
		$equarent_out['adults_max']     = 2;
		$equarent_out['levels']         = 1;
		$equarent_out['pets_policy']    = 'no';
		$equarent_out['checkin_from']   = '16:00';
		$equarent_out['checkout_until'] = '11:00';
		return (object) $equarent_out;
	}
}
