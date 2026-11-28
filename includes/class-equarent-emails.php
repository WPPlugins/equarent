<?php
/**
 * Transactional emails, rendered from editable templates and sent via EquaRent_Mailer
 * (Brevo or wp_mail). Placeholder values are escaped before substitution (guest-supplied
 * fields are attacker-controlled).
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Emails {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'equarent_reservation_created', array( $this, 'on_created' ), 10, 2 );
		add_action( 'equarent_reservation_confirmed', array( $this, 'on_confirmed' ), 10, 2 );
		add_action( 'equarent_reservation_cancelled', array( $this, 'on_cancelled' ), 10, 2 );
		add_action( EquaRent_Channels::CRON_HOOK, array( $this, 'send_review_requests' ) );
	}

	/** Escaped placeholder values for a reservation. */
	private static function vars( $reservation ) {
		$listing = EquaRent_Listing::get();
		$place   = trim( (string) $listing->name ) !== '' ? $listing->name : get_bloginfo( 'name' );
		$cur     = $reservation->currency;
		$total   = (int) $reservation->total;
		return array(
			'property'    => esc_html( $place ),
			'guest_name'  => esc_html( $reservation->guest_name ),
			'reference'   => esc_html( $reservation->reference ),
			'checkin'     => esc_html( $reservation->checkin ),
			'checkout'    => esc_html( $reservation->checkout ),
			'guests'      => (int) $reservation->guests,
			'total'       => esc_html( EquaRent_Pricing::to_display( $total ) . ' ' . $cur ),
			'review_link' => esc_url( add_query_arg( 'equarent_review', EquaRent_Reviews::make_token( $reservation->reference ), EquaRent_Front::site_url() ) ),
			'site_url'    => esc_url( home_url( '/' ) ),
		);
	}

	private static function owner_email() {
		$listing = EquaRent_Listing::get();
		return is_email( $listing->contact_email ) ? $listing->contact_email : get_option( 'admin_email' );
	}

	private static function send( $to, $key, $vars, $lang ) {
		if ( ! is_email( $to ) ) {
			return;
		}
		$r = EquaRent_Email_Templates::render( $key, $vars, $lang );
		EquaRent_Mailer::send( $to, $r['subject'], $r['body'] );
	}

	/** The guest's booking language, falling back to the default front language. */
	private static function guest_lang( $reservation ) {
		$lang = isset( $reservation->lang ) ? EquaRent_I18n::normalize_code( $reservation->lang ) : '';
		return ( '' !== $lang && in_array( $lang, EquaRent_I18n::active_codes(), true ) ) ? $lang : EquaRent_I18n::default_code();
	}

	public function on_created( $reference, $reservation ) {
		if ( ! $reservation ) {
			return;
		}
		// Booking validation mode. 'auto' confirms a no-payment booking straight away — the confirmed
		// emails (on_confirmed) then cover it, so the "request received" pair below is skipped. A booking
		// awaiting online payment (deposit > 0) always waits for the payment regardless of this setting.
		// 'manual' (the default) leaves every booking pending for the owner to validate in Reservations.
		if ( 0 === (int) $reservation->deposit && 'auto' === get_option( 'equarent_booking_validation', 'manual' ) ) {
			EquaRent_Reservation::confirm( (string) $reference );
			return;
		}
		$vars  = self::vars( $reservation );
		$guest = self::guest_lang( $reservation );
		self::send( self::owner_email(), 'created_owner', $vars, EquaRent_I18n::default_code() );
		self::send( $reservation->guest_email, 'created_guest', $vars, $guest );
	}

	public function on_confirmed( $reference, $reservation ) {
		if ( ! $reservation ) {
			return;
		}
		$vars  = self::vars( $reservation );
		$guest = self::guest_lang( $reservation );
		self::send( $reservation->guest_email, 'confirmed_guest', $vars, $guest );
		self::send( self::owner_email(), 'confirmed_owner', $vars, EquaRent_I18n::default_code() );
	}

	public function on_cancelled( $reference, $reservation ) {
		if ( ! $reservation ) {
			return;
		}
		self::send( $reservation->guest_email, 'cancelled_guest', self::vars( $reservation ), self::guest_lang( $reservation ) );
	}

	/** On the recurring cron: ask recent guests for a review (once), per the Settings delay. */
	public function send_review_requests() {
		$s = EquaRent_Settings::get();
		if ( empty( $s['review_request_enabled'] ) ) {
			return;
		}
		foreach ( EquaRent_Reservation::due_for_review_request( (int) $s['review_request_delay'] ) as $reservation ) {
			if ( ! $reservation ) {
				continue;
			}
			self::send( $reservation->guest_email, 'review_request', self::vars( $reservation ), self::guest_lang( $reservation ) );
			EquaRent_Reservation::mark_review_requested( $reservation->reference );
		}
	}
}
