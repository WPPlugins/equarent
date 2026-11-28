<?php
/**
 * Public REST endpoints for the booking widget: a read-only quote and a booking request.
 *
 * Routes (namespace equarent/v1):
 *   POST /quote  → price breakdown for dates + guests (no state change).
 *   POST /book   → create a reservation (claim-first); returns the reference and, when online
 *                  payment is configured, a payment URL (wired by the payment layer).
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Rest {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'equarent/v1',
			'/quote',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'quote' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'equarent/v1',
			'/book',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'book' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'equarent/v1',
			'/layout',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_layout' ),
				'permission_callback' => function () {
					return current_user_can( EQUARENT_CAP );
				},
			)
		);
		register_rest_route(
			'equarent/v1',
			'/review',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'submit_review' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'equarent/v1',
			'/structure',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_structure' ),
				'permission_callback' => function () {
					return current_user_can( EQUARENT_CAP );
				},
			)
		);
		// A PUBLIC, read-only availability feed for the front calendar widget. It exposes ONLY the list of
		// occupied date strings for a date window — never guest names, references, notes or statuses.
		register_rest_route(
			'equarent/v1',
			'/availability',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'availability' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * GET /availability — PUBLIC read-only occupied-dates feed for the front availability calendar.
	 *
	 * Reads a 'from'/'to' (Y-m-d) window clamped to a sane span and returns ONLY the occupied date
	 * strings: { "unavailable": [...] }. No guest names, references, notes or statuses are ever exposed.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function availability( WP_REST_Request $request ) {
		$zone  = new DateTimeZone( 'UTC' );
		$today = new DateTimeImmutable( 'today', $zone );

		$from = self::clean_ymd( (string) $request->get_param( 'from' ) );
		$to   = self::clean_ymd( (string) $request->get_param( 'to' ) );

		// Window defaults: today … today + 90 days. An absent/invalid bound falls back to the default.
		$from_dt = '' !== $from ? DateTimeImmutable::createFromFormat( '!Y-m-d', $from, $zone ) : $today;
		if ( ! $from_dt ) {
			$from_dt = $today;
		}
		// Never serve nights before today on the public feed.
		if ( $from_dt < $today ) {
			$from_dt = $today;
		}
		$to_dt = '' !== $to ? DateTimeImmutable::createFromFormat( '!Y-m-d', $to, $zone ) : $from_dt->modify( '+90 days' );
		if ( ! $to_dt || $to_dt < $from_dt ) {
			$to_dt = $from_dt->modify( '+90 days' );
		}
		// Clamp the span to ~400 days so a crafted request cannot scan an unbounded range.
		$max_to = $from_dt->modify( '+400 days' );
		if ( $to_dt > $max_to ) {
			$to_dt = $max_to;
		}

		$unavailable = array();
		if ( class_exists( 'EquaRent_Availability' ) ) {
			$occupied = EquaRent_Availability::occupied( $from_dt->format( 'Y-m-d' ), $to_dt->format( 'Y-m-d' ) );
			// occupied() is keyed by night_date → row; expose ONLY the date keys (as strings).
			foreach ( array_keys( (array) $occupied ) as $equarent_date ) {
				$unavailable[] = (string) $equarent_date;
			}
		}

		return rest_ensure_response( array( 'unavailable' => $unavailable ) );
	}

	/** Validate a single Y-m-d string; '' when it is not a real calendar date. */
	private static function clean_ymd( $value ) {
		$value = trim( (string) $value );
		$dt    = DateTime::createFromFormat( '!Y-m-d', $value );
		return ( $dt && $dt->format( 'Y-m-d' ) === $value ) ? $value : '';
	}

	/** POST /review — public guest review submission (moderated). Honeypot-guarded. */
	public function submit_review( WP_REST_Request $request ) {
		// Honeypot: bots fill hidden fields. A non-empty "website" means spam.
		if ( '' !== (string) $request->get_param( 'website' ) ) {
			return rest_ensure_response( array( 'ok' => true ) ); // pretend success, store nothing.
		}
		// The "ref" field carries a signed token; resolve it to a reservation (and its stay date). A review
		// is accepted ONLY for a valid stay token (the one minted in the post-stay review-request link), so
		// the public endpoint cannot be used to post unsolicited reviews.
		$reference = EquaRent_Reviews::verify_token( (string) $request->get_param( 'ref' ) );
		if ( '' === $reference ) {
			return rest_ensure_response(
				array(
					'ok'     => false,
					'reason' => 'token',
				)
			);
		}
		$stay_month  = '';
		$reservation = EquaRent_Reservation::get( $reference );
		if ( $reservation && '' !== (string) $reservation->checkin ) {
			$stay_month = (string) $reservation->checkin;
		}
		$id = EquaRent_Reviews::submit(
			array(
				'author_name'     => (string) $request->get_param( 'name' ),
				'rating'          => (int) $request->get_param( 'rating' ),
				'title'           => (string) $request->get_param( 'title' ),
				'body'            => (string) $request->get_param( 'body' ),
				'reservation_ref' => $reference,
				'stay_month'      => $stay_month,
				'consent'         => (bool) $request->get_param( 'consent' ),
				'show_name'       => null === $request->get_param( 'show_name' ) ? true : (bool) $request->get_param( 'show_name' ),
			)
		);
		return rest_ensure_response( array( 'ok' => $id > 0 ) );
	}

	/** POST /structure — save the site structure (pages + menu), manager only. */
	public function save_structure( WP_REST_Request $request ) {
		$incoming = $request->get_param( 'structure' );
		if ( ! is_array( $incoming ) ) {
			return rest_ensure_response( array( 'ok' => false ) );
		}
		$clean = EquaRent_Front::sanitize_structure( $incoming );
		update_option( EquaRent_Front::STRUCTURE_OPTION, $clean );
		return rest_ensure_response(
			array(
				'ok'        => true,
				'structure' => $clean,
			)
		);
	}

	/** POST /layout — save the front section layout (manager only). */
	public function save_layout( WP_REST_Request $request ) {
		$incoming = $request->get_param( 'layout' );
		if ( ! is_array( $incoming ) ) {
			return rest_ensure_response( array( 'ok' => false ) );
		}
		$layout = array();
		foreach ( $incoming as $item ) {
			$type = is_array( $item ) && isset( $item['type'] ) ? sanitize_key( $item['type'] ) : '';
			if ( '' !== $type && EquaRent_Sections::has( $type ) ) {
				$layout[] = array(
					'type'   => $type,
					'params' => array(),
				);
			}
		}
		update_option( EquaRent_Front::LAYOUT_OPTION, $layout );
		return rest_ensure_response(
			array(
				'ok'     => true,
				'layout' => $layout,
			)
		);
	}

	/** POST /quote — read-only price breakdown. */
	public function quote( WP_REST_Request $request ) {
		$checkin  = sanitize_text_field( (string) $request->get_param( 'checkin' ) );
		$checkout = sanitize_text_field( (string) $request->get_param( 'checkout' ) );
		$guests   = max( 1, (int) $request->get_param( 'guests' ) );
		$quote    = EquaRent_Rates::quote_for( $checkin, $checkout, $guests );
		// Real-time availability: /quote only prices, so already-booked or blocked dates would read as
		// available. When the quote is otherwise valid but the stay is not all free, mark it unavailable
		// (advisory — book() still claims atomically, this just avoids quoting an unbookable stay).
		if ( ! empty( $quote['valid'] ) && class_exists( 'EquaRent_Availability' ) && ! EquaRent_Availability::is_available( $checkin, $checkout ) ) {
			$quote['valid']  = false;
			$quote['reason'] = 'unavailable';
		}
		return rest_ensure_response( self::public_quote( $quote ) );
	}

	/**
	 * Best-effort per-IP rate limit (transient-backed) for the public endpoints. CHECK ONLY: returns true
	 * when the client is already at/over $max recorded actions for $bucket in the current window. The count
	 * is advanced separately by rate_record(), AFTER a request succeeds, so malformed or rejected attempts
	 * never consume the quota. Keyed on REMOTE_ADDR (hashed).
	 *
	 * @param string $bucket Logical bucket name.
	 * @param int    $max    Allowed successful actions per window.
	 * @return bool
	 */
	private static function rate_limited( $bucket, $max ) {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'equarent_rl_' . $bucket . '_' . md5( $ip );
		return (int) get_transient( $key ) >= (int) $max;
	}

	/**
	 * Record one SUCCESSFUL action against the per-IP window. Called only after a booking is actually
	 * created, so failed/malformed attempts cost nothing. NOTE: behind a reverse proxy or CDN that does
	 * not forward the real client IP, visitors can share a single REMOTE_ADDR and therefore one quota.
	 *
	 * @param string $bucket Logical bucket name.
	 * @param int    $window Window length in seconds.
	 * @return void
	 */
	private static function rate_record( $bucket, $window ) {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'equarent_rl_' . $bucket . '_' . md5( $ip );
		set_transient( $key, (int) get_transient( $key ) + 1, (int) $window );
	}

	/** POST /book — create a reservation. */
	public function book( WP_REST_Request $request ) {
		// Rate-limit this PUBLIC endpoint per client IP to blunt calendar-blocking and e-mail-flood abuse.
		// Only successful bookings are counted (see rate_record below the create() call).
		if ( self::rate_limited( 'book', 10 ) ) {
			return rest_ensure_response(
				array(
					'ok'     => false,
					'reason' => 'rate_limited',
				)
			);
		}

		// Opportunistic sweep: free nights held by abandoned pending bookings (cron-independent).
		EquaRent_Reservation::expire_stale( 60 );

		$name  = sanitize_text_field( (string) $request->get_param( 'name' ) );
		$email = sanitize_email( (string) $request->get_param( 'email' ) );
		if ( '' === $name || ! is_email( $email ) ) {
			return rest_ensure_response(
				array(
					'ok'     => false,
					'reason' => 'contact',
				)
			);
		}

		// Both consents (data-processing + booking/rental conditions) are mandatory; refuse before any
		// nights are claimed if either is missing.
		if ( ! $request->get_param( 'consent' ) || ! $request->get_param( 'terms_consent' ) ) {
			return rest_ensure_response(
				array(
					'ok'     => false,
					'reason' => 'consent',
				)
			);
		}

		$result = EquaRent_Reservation::create(
			array(
				'checkin'       => sanitize_text_field( (string) $request->get_param( 'checkin' ) ),
				'checkout'      => sanitize_text_field( (string) $request->get_param( 'checkout' ) ),
				'guests'        => max( 1, (int) $request->get_param( 'guests' ) ),
				'guest_name'    => $name,
				'guest_email'   => $email,
				'guest_phone'       => sanitize_text_field( (string) $request->get_param( 'phone' ) ),
				'guest_message'     => sanitize_textarea_field( (string) $request->get_param( 'message' ) ),
				'consent_marketing' => (bool) $request->get_param( 'consent' ),
				'lang'              => EquaRent_I18n::current_language(),
			)
		);

		if ( empty( $result['ok'] ) ) {
			return rest_ensure_response(
				array(
					'ok'     => false,
					'reason' => isset( $result['reason'] ) ? $result['reason'] : 'error',
				)
			);
		}

		// The booking succeeded: count it against the per-IP window (failed attempts above cost nothing).
		self::rate_record( 'book', HOUR_IN_SECONDS );

		$total    = (int) $result['quote']['total'];
		$response = array(
			'ok'        => true,
			'reference' => $result['reference'],
			'total'     => $total,
			'currency'  => (string) $result['quote']['currency'],
			'pay_url'   => '',
		);

		/**
		 * Let a payment layer turn a pending reservation into a payable one and supply a redirect URL.
		 * When nothing filters this, the booking stays a pending request the owner follows up on.
		 */
		$response['pay_url'] = (string) apply_filters( 'equarent_reservation_pay_url', '', $result['reference'], $result['quote'] );

		return rest_ensure_response( $response );
	}

	/** Shape a quote for public output (drop nothing sensitive; keep labels + amounts). */
	private static function public_quote( array $quote ) {
		$out = array(
			'valid'    => ! empty( $quote['valid'] ),
			'reason'   => isset( $quote['reason'] ) ? $quote['reason'] : '',
			'currency' => isset( $quote['currency'] ) ? $quote['currency'] : 'EUR',
			'nights'   => isset( $quote['nights'] ) ? (int) $quote['nights'] : 0,
			'total'    => isset( $quote['total'] ) ? (int) $quote['total'] : 0,
			'lines'    => array(),
		);
		if ( isset( $quote['effective_min'] ) ) {
			$out['effective_min'] = (int) $quote['effective_min'];
		}
		if ( ! empty( $quote['lines'] ) && is_array( $quote['lines'] ) ) {
			$lang = class_exists( 'EquaRent_I18n' ) ? EquaRent_I18n::current_language() : 'en';
			foreach ( $quote['lines'] as $line ) {
				$label = isset( $line['label'] ) ? (string) $line['label'] : '';
				$out['lines'][] = array(
					'type'   => isset( $line['type'] ) ? (string) $line['type'] : '',
					// Line labels are built in English in the pricing engine (DATA, not __()), so the
					// front gettext filter never touches them. Localize each to the visitor's language
					// here via the runtime dictionary; an uncovered label keeps its English source.
					'label'  => ( '' !== $label && class_exists( 'EquaRent_I18n' ) ) ? EquaRent_I18n::t( $label, $lang ) : $label,
					'amount' => isset( $line['amount'] ) ? (int) $line['amount'] : 0,
				);
			}
		}
		return $out;
	}
}
