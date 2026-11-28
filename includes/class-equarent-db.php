<?php
/**
 * Schema + table registry for EquaRent's own tables.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_DB {

	/** Fully-qualified table name for a suffix (always {prefix}equarent_*). */
	public static function table( $suffix ) {
		global $wpdb;
		return $wpdb->prefix . 'equarent_' . $suffix;
	}

	/**
	 * Tables this plugin OWNS. uninstall drops ONLY these — preservation by ignorance:
	 * a table this plugin does not own is unknown here and is never read, altered or
	 * dropped, so anything else sharing the database keeps its data intact.
	 */
	public static function owned_tables() {
		return array( 'event_log', 'listing', 'rate_rule', 'night', 'reservation', 'review' );
	}

	/** Options EquaRent OWNS — the single source of truth for a clean uninstall. */
	public static function owned_options() {
		return array(
			'equarent_db_version',
			'equarent_version',
			'equarent_pricing',
			'equarent_appearance',
			'equarent_layout',
			'equarent_channels',
			'equarent_ical_token',
			'equarent_stripe',
			'equarent_stripe_conn',
			'equarent_settings',
			'equarent_custom_amenities',
			'equarent_structure',
			'equarent_brevo',
			'equarent_email_templates',
			'equarent_content_optin',
			'equarent_kek_backed_up',
			'equarent_seo',
			'equarent_legal_pages',
			'equarent_languages',
			'equarent_strings',
			'equarent_content_i18n',
			'equarent_sync_interval',
			'equarent_footer',
			'equarent_booking_validation',
		);
	}

	/**
	 * Per-user meta keys EquaRent creates (dismissal flags). Removed on uninstall.
	 *
	 * @return string[]
	 */
	public static function owned_user_meta() {
		return array(
			'equarent_content_banner_dismissed',
			'equarent_incite_dismissed',
		);
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$equarent_charset = $wpdb->get_charset_collate();
		$equarent_log     = self::table( 'event_log' );
		dbDelta(
			"CREATE TABLE {$equarent_log} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				created_at DATETIME NOT NULL,
				channel VARCHAR(40) NOT NULL DEFAULT '',
				message VARCHAR(255) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY equarent_log_created (created_at)
			) {$equarent_charset};"
		);

		$equarent_listing = self::table( 'listing' );
		dbDelta(
			"CREATE TABLE {$equarent_listing} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(190) NOT NULL DEFAULT '',
				tagline VARCHAR(255) NOT NULL DEFAULT '',
				short_description TEXT NULL,
				long_description LONGTEXT NULL,
				address VARCHAR(255) NOT NULL DEFAULT '',
				address_public TINYINT(1) NOT NULL DEFAULT 0,
				latitude DECIMAL(10,7) NULL,
				longitude DECIMAL(10,7) NULL,
				max_guests SMALLINT UNSIGNED NOT NULL DEFAULT 2,
				adults_max SMALLINT UNSIGNED NOT NULL DEFAULT 2,
				children_max SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				infants_max SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				pets_policy VARCHAR(20) NOT NULL DEFAULT 'no',
				surface_sqm SMALLINT UNSIGNED NULL,
				bedrooms SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				bathrooms SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				wc_separate SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				levels SMALLINT UNSIGNED NOT NULL DEFAULT 1,
				beds LONGTEXT NULL,
				checkin_from VARCHAR(5) NOT NULL DEFAULT '16:00',
				checkin_until VARCHAR(5) NOT NULL DEFAULT '',
				checkout_until VARCHAR(5) NOT NULL DEFAULT '11:00',
				house_rules LONGTEXT NULL,
				registration_number VARCHAR(120) NOT NULL DEFAULT '',
				classification TINYINT NOT NULL DEFAULT 0,
				commune VARCHAR(190) NOT NULL DEFAULT '',
				contact_name VARCHAR(190) NOT NULL DEFAULT '',
				contact_email VARCHAR(190) NOT NULL DEFAULT '',
				contact_phone VARCHAR(40) NOT NULL DEFAULT '',
				spoken_languages VARCHAR(190) NOT NULL DEFAULT '',
				amenities LONGTEXT NULL,
				gallery LONGTEXT NULL,
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY  (id)
			) {$equarent_charset};"
		);

		$equarent_rate = self::table( 'rate_rule' );
		dbDelta(
			"CREATE TABLE {$equarent_rate} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				label VARCHAR(190) NOT NULL DEFAULT '',
				date_start DATE NOT NULL,
				date_end DATE NOT NULL,
				price BIGINT NOT NULL DEFAULT 0,
				min_nights SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				priority SMALLINT NOT NULL DEFAULT 0,
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY equarent_rate_range (date_start, date_end)
			) {$equarent_charset};"
		);

		// ENGINE=InnoDB is REQUIRED, not incidental: the anti-double-booking guarantee relies on the
		// multi-row INSERT being one atomic statement that inserts nothing on a unique conflict.
		// MyISAM would insert the rows up to the duplicate (a partial claim) and allow double-booking,
		// so the engine is forced here instead of trusting the server default.
		// UNIQUE(night_date) is the guarantee (one night = one row), so a double booking cannot be
		// written even under a concurrent insert.
		$equarent_night = self::table( 'night' );
		dbDelta(
			"CREATE TABLE {$equarent_night} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				night_date DATE NOT NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'booked',
				source VARCHAR(40) NOT NULL DEFAULT '',
				ref VARCHAR(190) NOT NULL DEFAULT '',
				note VARCHAR(255) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY equarent_night_date (night_date),
				KEY equarent_night_ref (ref)
			) ENGINE=InnoDB {$equarent_charset};"
		);
		self::ensure_innodb( $equarent_night );

		$equarent_reservation = self::table( 'reservation' );
		dbDelta(
			"CREATE TABLE {$equarent_reservation} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				reference VARCHAR(32) NOT NULL DEFAULT '',
				status VARCHAR(20) NOT NULL DEFAULT 'pending',
				checkin DATE NOT NULL,
				checkout DATE NOT NULL,
				guests SMALLINT UNSIGNED NOT NULL DEFAULT 1,
				currency VARCHAR(3) NOT NULL DEFAULT 'EUR',
				total BIGINT NOT NULL DEFAULT 0,
				deposit BIGINT NOT NULL DEFAULT 0,
				quote LONGTEXT NULL,
				guest_name VARCHAR(190) NOT NULL DEFAULT '',
				guest_email VARCHAR(190) NOT NULL DEFAULT '',
				guest_phone VARCHAR(40) NOT NULL DEFAULT '',
				guest_message TEXT NULL,
				payment_ref VARCHAR(190) NOT NULL DEFAULT '',
				consent_marketing TINYINT(1) NOT NULL DEFAULT 0,
				review_requested_at DATETIME NULL,
				lang VARCHAR(8) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY equarent_reservation_ref (reference),
				KEY equarent_reservation_status (status)
			) {$equarent_charset};"
		);

		$equarent_review = self::table( 'review' );
		dbDelta(
			"CREATE TABLE {$equarent_review} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				author_name VARCHAR(190) NOT NULL DEFAULT '',
				rating TINYINT UNSIGNED NOT NULL DEFAULT 0,
				title VARCHAR(190) NOT NULL DEFAULT '',
				body TEXT NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'pending',
				source VARCHAR(40) NOT NULL DEFAULT 'direct',
				source_label VARCHAR(80) NOT NULL DEFAULT '',
				reservation_ref VARCHAR(32) NOT NULL DEFAULT '',
				stay_month VARCHAR(20) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY equarent_review_status (status)
			) {$equarent_charset};"
		);

		update_option( 'equarent_db_version', EQUARENT_DB_VERSION );
	}

	/** Guarantee a table is InnoDB (convert if a host created it on another engine). */
	private static function ensure_innodb( $table ) {
		global $wpdb;
		// InnoDB and information_schema are MySQL/MariaDB concepts. On a non-MySQL backend (e.g. the
		// SQLite driver used by WP Playground) there is no information_schema / DATABASE() / storage
		// engine, so the probe below would be meaningless and could surface a warning under WP_DEBUG
		// during activation. Skip it cleanly there; the CREATE TABLE's ENGINE clause is simply ignored
		// by such drivers.
		if ( ! $wpdb->is_mysql ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- reads the engine of a plugin-owned table; table name bound via prepare, no user input.
		$equarent_engine = $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table ) );
		if ( $equarent_engine && 0 !== strcasecmp( $equarent_engine, 'InnoDB' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- one-off engine conversion of a plugin-owned table; name is {prefix}equarent_<hardcoded suffix>, no user input; ALTER cannot use a placeholder.
			$wpdb->query( "ALTER TABLE `{$table}` ENGINE=InnoDB" );
			// Re-read: if the host cannot provide InnoDB, the ALTER is substituted away silently.
			// Record it so the (now un-guaranteed) atomic-claim assumption is not invisible.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- re-reads the engine of a plugin-owned table; name bound via prepare, no user input.
			$equarent_after = $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table ) );
			if ( $equarent_after && 0 !== strcasecmp( $equarent_after, 'InnoDB' ) ) {
				self::log( 'schema', 'night table is ' . $equarent_after . ', not InnoDB: anti-double-booking atomicity is NOT guaranteed on this host.' );
			}
		}
	}

	public static function maybe_upgrade() {
		if ( (string) get_option( 'equarent_db_version' ) !== (string) EQUARENT_DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Append a line to the event log, writing EXPLICIT columns only — so it never touches,
	 * nor overwrites, a column it does not declare.
	 */
	public static function log( $channel, $message ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- append-only event log; $wpdb->insert escapes values; a write, not a cacheable read.
		$wpdb->insert(
			self::table( 'event_log' ),
			array(
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
				'channel'    => substr( (string) $channel, 0, 40 ),
				'message'    => substr( (string) $message, 0, 255 ),
			),
			array( '%s', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/** Drops ONLY the tables EquaRent owns. Shared by uninstall.php and the preservation test. */
	public static function drop_owned_tables() {
		global $wpdb;
		foreach ( self::owned_tables() as $equarent_suffix ) {
			$equarent_table = self::table( $equarent_suffix );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- DDL DROP of a plugin-owned table; a table identifier cannot be a prepare() placeholder and the name is {prefix}equarent_<hardcoded suffix>, no user input; not cacheable.
			$wpdb->query( "DROP TABLE IF EXISTS `{$equarent_table}`" );
		}
	}
}
