<?php
/**
 * Calendar channels — import OTA iCal feeds (Airbnb, Booking.com, Vrbo, …) and expose our own feed.
 *
 * Each channel is generic (label + feed URL); the sync rebuilds that channel's imported blocks from
 * its feed (so removed OTA events free up again) and never overwrites a real booking. The design is
 * deliberately channel-neutral. The export feed is served in memory (no file) behind a secret token.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Channels {

	const OPTION     = 'equarent_channels';
	const TOKEN      = 'equarent_ical_token';
	const CRON_HOOK  = 'equarent_cron_sync';
	const MAX_FAILS  = 3;

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	const OPT_INTERVAL = 'equarent_sync_interval';

	private function __construct() {
		add_action( 'template_redirect', array( $this, 'serve_export' ) );
		add_action( self::CRON_HOOK, array( $this, 'sync_all' ) );
		add_filter( 'cron_schedules', array( __CLASS__, 'cron_schedules' ) );
	}

	/* --- Sync schedule ----------------------------------------------------------------------- */

	/**
	 * Allowed sync intervals: setting key => [ schedule name, seconds, label ].
	 * Floor is 15 minutes (shorter is pointless — OTAs cache their feeds and
	 * WP-Cron is traffic-driven). 'hourly'/'daily' are WordPress core schedules.
	 *
	 * @return array<string,array{0:string,1:int,2:string}>
	 */
	public static function intervals() {
		return array(
			'15min'  => array( 'equarent_15min', 15 * MINUTE_IN_SECONDS, __( 'Every 15 minutes', 'equarent' ) ),
			'hourly' => array( 'hourly', HOUR_IN_SECONDS, __( 'Hourly (recommended)', 'equarent' ) ),
			'3hours' => array( 'equarent_3hours', 3 * HOUR_IN_SECONDS, __( 'Every 3 hours', 'equarent' ) ),
			'6hours' => array( 'equarent_6hours', 6 * HOUR_IN_SECONDS, __( 'Every 6 hours', 'equarent' ) ),
			'daily'  => array( 'daily', DAY_IN_SECONDS, __( 'Once a day', 'equarent' ) ),
		);
	}

	/**
	 * Registers EquaRent's non-core cron intervals.
	 *
	 * @param array $schedules Existing schedules.
	 * @return array
	 */
	public static function cron_schedules( $schedules ) {
		foreach ( self::intervals() as $def ) {
			if ( ! isset( $schedules[ $def[0] ] ) ) {
				$schedules[ $def[0] ] = array( 'interval' => $def[1], 'display' => $def[2] );
			}
		}
		return $schedules;
	}

	/** The configured interval key (defaults to hourly). */
	public static function interval() {
		$key = (string) get_option( self::OPT_INTERVAL, 'hourly' );
		return isset( self::intervals()[ $key ] ) ? $key : 'hourly';
	}

	/**
	 * Stores the interval and reschedules the cron accordingly.
	 *
	 * @param string $key Interval key.
	 * @return void
	 */
	public static function set_interval( $key ) {
		$intervals = self::intervals();
		if ( ! isset( $intervals[ $key ] ) ) {
			$key = 'hourly';
		}
		update_option( self::OPT_INTERVAL, $key );
		wp_clear_scheduled_hook( self::CRON_HOOK );
		wp_schedule_event( time() + $intervals[ $key ][1], $intervals[ $key ][0], self::CRON_HOOK );
	}

	/* --- Feeds ------------------------------------------------------------------------------- */

	public static function feeds() {
		$feeds = get_option( self::OPTION, array() );
		return is_array( $feeds ) ? array_values( $feeds ) : array();
	}

	/**
	 * Normalise a user-entered feed URL: trim it and rewrite a webcal(s):// scheme (commonly used to
	 * publish iCal feeds) to https:// so it survives the http(s)-only SSRF validation below.
	 *
	 * @param string $url Raw user input.
	 * @return string Sanitised URL ('' if empty).
	 */
	public static function normalize_feed_url( $url ) {
		$url = trim( (string) $url );
		if ( 0 === stripos( $url, 'webcal://' ) ) {
			$url = 'https://' . substr( $url, 9 );
		} elseif ( 0 === stripos( $url, 'webcals://' ) ) {
			$url = 'https://' . substr( $url, 10 );
		}
		return esc_url_raw( $url );
	}

	public static function remove_feed( $id ) {
		$id    = sanitize_text_field( $id );
		$feeds = array();
		foreach ( self::feeds() as $feed ) {
			if ( isset( $feed['id'] ) && $feed['id'] === $id ) {
				EquaRent_Availability::clear_source( 'ical:' . $id ); // drop its imported blocks.
				continue;
			}
			$feeds[] = $feed;
		}
		update_option( self::OPTION, $feeds );
	}

	/**
	 * Append an iCal import feed. EquaRent imports EVERY stored feed. An empty or invalid URL
	 * (non-http(s) / private host) is rejected (returns
	 * false) and leaves the stored feeds untouched; a URL already imported is a no-op (returns false) so
	 * the same calendar is never added twice. Removing a feed is the Remove button's job (remove_feed).
	 *
	 * @param string $label Human label.
	 * @param string $url   Feed URL.
	 * @return bool True when a new feed was added.
	 */
	public static function add_feed( $label, $url ) {
		$url = self::normalize_feed_url( $url );
		if ( '' === $url || ! wp_http_validate_url( $url ) ) {
			return false;
		}
		$feeds = self::feeds();
		foreach ( $feeds as $equarent_existing ) {
			if ( isset( $equarent_existing['url'] ) && $equarent_existing['url'] === $url ) {
				return false; // Already connected — never duplicate a feed.
			}
		}
		$feeds[] = array(
			'id'          => substr( md5( $url . microtime() ), 0, 12 ),
			'label'       => sanitize_text_field( $label ),
			'url'         => $url,
			'fails'       => 0,
			'notified'    => false,
			'last_sync'   => '',
			'last_status' => '',
		);
		update_option( self::OPTION, array_values( $feeds ) );
		return true;
	}

	/* --- Sync -------------------------------------------------------------------------------- */

	public function sync_all() {
		$feeds = self::feeds();
		if ( empty( $feeds ) ) {
			return;
		}
		foreach ( $feeds as $equarent_i => $equarent_feed ) {
			$feeds[ $equarent_i ] = $this->sync_one( $equarent_feed );
		}
		update_option( self::OPTION, array_values( $feeds ) );
	}

	/** Sync a single feed and return its updated record. */
	private function sync_one( array $feed ) {
		$id  = isset( $feed['id'] ) ? $feed['id'] : '';
		$url = isset( $feed['url'] ) ? $feed['url'] : '';
		// Re-validate on every fetch (SSRF guard), including the cron path.
		if ( '' === $url || ! wp_http_validate_url( $url ) ) {
			$feed['last_status'] = 'error';
			$feed['last_sync']   = gmdate( 'Y-m-d H:i:s' );
			return $feed;
		}
		// wp_safe_remote_get re-validates the host on every redirect hop (SSRF guard holds through redirects),
		// and limit_response_size caps an oversized or malicious feed.
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 20,
				'limit_response_size' => 2 * MB_IN_BYTES,
				'headers'             => array( 'Accept' => 'text/calendar' ),
			)
		);
		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( is_wp_error( $response ) || $code < 200 || $code >= 300 ) {
			$feed['fails']       = (int) ( isset( $feed['fails'] ) ? $feed['fails'] : 0 ) + 1;
			$feed['last_status'] = 'error';
			$feed['last_sync']   = gmdate( 'Y-m-d H:i:s' );
			if ( $feed['fails'] >= self::MAX_FAILS && empty( $feed['notified'] ) ) {
				$this->notify_failure( $feed );
				$feed['notified'] = true;
			}
			return $feed;
		}

		$events = EquaRent_ICal::parse( wp_remote_retrieve_body( $response ) );
		$dates  = array();
		foreach ( $events as $event ) {
			foreach ( EquaRent_Availability::nights_between( $event['start'], $event['end'] ) as $night ) {
				$dates[] = $night;
			}
		}
		// Rebuild this channel's imported blocks from the fresh feed (removed events free up).
		EquaRent_Availability::clear_source( 'ical:' . $id );
		EquaRent_Availability::import_nights( $dates, 'ical:' . $id );

		$feed['fails']       = 0;
		$feed['notified']    = false;
		$feed['last_status'] = 'ok';
		$feed['last_sync']   = gmdate( 'Y-m-d H:i:s' );
		return $feed;
	}

	private function notify_failure( array $feed ) {
		$listing = EquaRent_Listing::get();
		$to      = is_email( $listing->contact_email ) ? $listing->contact_email : get_option( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return;
		}
		$label = isset( $feed['label'] ) && '' !== $feed['label'] ? $feed['label'] : ( isset( $feed['url'] ) ? $feed['url'] : '' );
		/* translators: %s: channel label. */
		$subject = sprintf( __( 'EquaRent: calendar sync failing for %s', 'equarent' ), $label );
		/* translators: 1: channel label, 2: number of attempts. */
		$body = sprintf( __( 'The calendar feed "%1$s" has failed to sync %2$d times in a row. Please check the feed URL in EquaRent → Channels.', 'equarent' ), $label, self::MAX_FAILS );
		wp_mail( $to, $subject, $body );
	}

	/* --- Export feed ------------------------------------------------------------------------- */

	/** Read the stored export token WITHOUT creating one ('' if none yet). Safe on anonymous requests. */
	public static function export_token_peek() {
		$token = get_option( self::TOKEN );
		return is_string( $token ) ? $token : '';
	}

	/** Return the export token, creating (and persisting) it on first use. Call only from an admin context. */
	public static function export_token() {
		$token = self::export_token_peek();
		if ( '' === $token ) {
			$token = substr( bin2hex( wp_generate_password( 16, false, false ) . (string) wp_rand( 1000, 9999 ) ), 0, 32 );
			update_option( self::TOKEN, $token );
		}
		return $token;
	}

	public static function export_url() {
		return add_query_arg( 'equarent_ical', self::export_token(), home_url( '/' ) );
	}

	/** Serve the .ics feed in memory when the secret token matches. */
	public function serve_export() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only feed authenticated by a secret token, not a form submission.
		if ( ! isset( $_GET['equarent_ical'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
		$token  = sanitize_text_field( wp_unslash( $_GET['equarent_ical'] ) );
		$stored = self::export_token_peek();
		// Read-only check: never create the token on an anonymous request. No token yet (feed not set up) or
		// a mismatch both 404 without writing anything. The token is created when the admin opens Channels.
		if ( '' === $stored || ! hash_equals( $stored, $token ) ) {
			status_header( 404 );
			return;
		}
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: inline; filename="equarent.ics"' );
		// text/calendar body (Content-Type set above), emitted then exit()'d. It is built only from fixed
		// keywords, compact dates, uppercase-hex references (bin2hex) and the site host, so it never contains
		// any of < > & " ' . esc_html() therefore escapes at the point of output, as WordPress requires,
		// while leaving the .ics bytes unchanged.
		echo esc_html( EquaRent_ICal::export() );
		exit;
	}
}
