<?php
/**
 * Stripe payments via the REST API (wp_remote_post) — no vendored SDK, which keeps the plugin
 * lightweight and free of third-party vendor-conformity risk. Secrets are stored through EquaRent_Crypto.
 *
 * Flow: when configured, the equarent_reservation_pay_url filter turns a pending reservation into a
 * Stripe Checkout Session and returns its URL; the signed webhook confirms the reservation when the
 * payment completes (the redirect is never trusted for confirmation).
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Stripe {

	const OPTION      = 'equarent_stripe';
	const CONN_OPTION = 'equarent_stripe_conn';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'equarent_reservation_pay_url', array( $this, 'pay_url' ), 10, 3 );
		add_action( 'rest_api_init', array( $this, 'register_webhook' ) );
	}

	/* --- Settings ---------------------------------------------------------------------------- */

	public static function settings() {
		$opt = get_option( self::OPTION, array() );
		return is_array( $opt ) ? $opt : array();
	}

	public static function publishable_key() {
		$s = self::settings();
		return isset( $s['publishable_key'] ) ? (string) $s['publishable_key'] : '';
	}

	public static function secret_key() {
		$s = self::settings();
		return isset( $s['secret_key'] ) ? EquaRent_Crypto::reveal( $s['secret_key'] ) : '';
	}

	public static function webhook_secret() {
		$s = self::settings();
		return isset( $s['webhook_secret'] ) ? EquaRent_Crypto::reveal( $s['webhook_secret'] ) : '';
	}

	public static function is_configured() {
		return '' !== self::secret_key();
	}

	/** True when a secret is stored but cannot be decrypted (EQUARENT_KEK missing or changed). */
	public static function secrets_unreadable() {
		$s      = self::settings();
		$stored = ( ! empty( $s['secret_key'] ) || ! empty( $s['webhook_secret'] ) );
		return $stored && '' === self::secret_key() && '' === self::webhook_secret();
	}

	public static function webhook_url() {
		return rest_url( 'equarent/v1/stripe-webhook' );
	}

	/* --- Connection test (admin reliability) ------------------------------------------------- */

	/**
	 * Test the stored Stripe credentials with a lightweight GET /v1/account and record the outcome in
	 * CONN_OPTION. Called when the owner saves the payment settings, so the "Stripe" card can show a green
	 * check and the pricing page can grey the online-payment mode when the key is missing or rejected.
	 * Never throws; a transport failure is recorded as "unreachable". Returns the boolean connection state.
	 *
	 * @return bool True when Stripe answered with a valid account for the stored secret.
	 */
	public static function refresh_connection() {
		if ( ! self::is_configured() ) {
			self::store_connection( false, 0, 'not_configured' );
			return false;
		}
		$response = wp_remote_get(
			'https://api.stripe.com/v1/account',
			array(
				'headers' => array( 'Authorization' => 'Bearer ' . self::secret_key() ),
				'timeout' => 20,
			)
		);
		$code = 0;
		$ok   = false;
		if ( is_wp_error( $response ) ) {
			$reason = 'unreachable';
		} else {
			$code = (int) wp_remote_retrieve_response_code( $response );
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			$ok   = ( $code >= 200 && $code < 300 && is_array( $data ) && ! empty( $data['id'] ) );
			if ( $ok ) {
				$reason = '';
			} elseif ( 401 === $code || 403 === $code ) {
				$reason = 'invalid_key';
			} else {
				$reason = 'http_' . $code;
			}
		}
		self::store_connection( $ok, $code, $reason );
		return $ok;
	}

	/**
	 * Persist the last connectivity outcome.
	 *
	 * @param bool   $ok     Whether the test succeeded.
	 * @param int    $code   HTTP status code (0 when unreachable / not tested).
	 * @param string $reason Machine reason ('', 'not_configured', 'unreachable', 'invalid_key', 'http_<code>').
	 * @return void
	 */
	private static function store_connection( $ok, $code, $reason ) {
		update_option(
			self::CONN_OPTION,
			array(
				'ok'     => (bool) $ok,
				'tested' => true,
				'code'   => (int) $code,
				'reason' => (string) $reason,
				'ts'     => time(),
			),
			false
		);
	}

	/**
	 * The last recorded connectivity outcome, with safe defaults (never tested yet).
	 *
	 * @return array{ok:bool,tested:bool,code:int,reason:string,ts:int}
	 */
	public static function connection_status() {
		$s = get_option( self::CONN_OPTION, array() );
		if ( ! is_array( $s ) ) {
			$s = array();
		}
		return wp_parse_args(
			$s,
			array(
				'ok'     => false,
				'tested' => false,
				'code'   => 0,
				'reason' => '',
				'ts'     => 0,
			)
		);
	}

	/**
	 * Whether online payment is VERIFIED (a test actually succeeded). Drives the green check — a positive
	 * confirmation, shown only after a real successful save-time test.
	 *
	 * @return bool
	 */
	public static function connection_verified() {
		$s = self::connection_status();
		return ! empty( $s['tested'] ) && ! empty( $s['ok'] );
	}

	/**
	 * Whether to BLOCK (grey out) the online-payment mode. True only on evidence online payment cannot
	 * work: no usable secret key, or a save-time test that Stripe actively REJECTED (unauthorized/bad key,
	 * or a 4xx). A site whose key is present but never tested (e.g. configured before this version) is NOT
	 * blocked, so an upgrade never disables a working configuration. A transport-level failure ('unreachable'
	 * — Stripe momentarily down, a DNS/firewall blip at save) is NOT treated as blocking either: the key is
	 * probably valid and checkout still works (the money path uses is_configured(), not this cache), so a
	 * transient blip must not strand a working site in a greyed state. The green check still requires a real
	 * successful verification (connection_verified()).
	 *
	 * @return bool
	 */
	public static function payments_blocked() {
		if ( ! self::is_configured() ) {
			return true;
		}
		$s = self::connection_status();
		if ( empty( $s['tested'] ) || ! empty( $s['ok'] ) ) {
			return false;
		}
		$reason = isset( $s['reason'] ) ? (string) $s['reason'] : '';
		return ( 'invalid_key' === $reason || 0 === strpos( $reason, 'http_4' ) );
	}

	/* --- Checkout ---------------------------------------------------------------------------- */

	/** equarent_reservation_pay_url filter: create a Checkout Session and return its URL. */
	public function pay_url( $url, $reference, $quote ) {
		if ( '' !== $url || ! self::is_configured() ) {
			return $url;
		}
		$reservation = EquaRent_Reservation::get( $reference );
		if ( ! $reservation ) {
			return $url;
		}
		// Nothing due online (payment mode "none") → stay a pending request, no checkout.
		if ( (int) $reservation->deposit <= 0 ) {
			return $url;
		}
		$session = $this->create_checkout_session( $reservation );
		return ( $session && ! empty( $session['url'] ) ) ? (string) $session['url'] : $url;
	}

	/** Create a Stripe Checkout Session for a reservation. Returns the decoded session or null. */
	public function create_checkout_session( $reservation ) {
		$secret = self::secret_key();
		if ( '' === $secret ) {
			return null;
		}
		$listing = EquaRent_Listing::get();
		/* translators: %s: booking reference. */
		$product = trim( (string) $listing->name ) !== '' ? $listing->name : sprintf( __( 'Booking %s', 'equarent' ), $reservation->reference );
		// Amount due online now. Payment is all-or-nothing, so this is the full stay total.
		$amount = (int) $reservation->deposit;

		$body = array(
			'mode'                                        => 'payment',
			// Card only: a synchronous method that captures during the session. This avoids asynchronous
			// methods (e.g. bank debits) that could confirm long after the pending hold has been swept and
			// the nights released — which would capture money against an expired reservation.
			'payment_method_types[0]'                     => 'card',
			// Expire the Checkout session 15 minutes BEFORE the pending hold is swept (expire_stale, 60 min),
			// so the session is already closed when the sweep runs and no payment can land on freed nights.
			'expires_at'                                  => time() + 45 * MINUTE_IN_SECONDS,
			'success_url'                                 => self::return_url( 'success', $reservation->reference ),
			'cancel_url'                                  => self::return_url( 'cancel', $reservation->reference ),
			'client_reference_id'                         => $reservation->reference,
			'metadata[reference]'                         => $reservation->reference,
			'line_items[0][quantity]'                     => 1,
			'line_items[0][price_data][currency]'         => strtolower( (string) $reservation->currency ),
			'line_items[0][price_data][unit_amount]'      => $amount,
			'line_items[0][price_data][product_data][name]' => $product,
		);
		if ( is_email( $reservation->guest_email ) ) {
			$body['customer_email'] = $reservation->guest_email;
		}

		$response = wp_remote_post(
			'https://api.stripe.com/v1/checkout/sessions',
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $secret,
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'    => $body,
				'timeout' => 20,
			)
		);
		if ( is_wp_error( $response ) ) {
			EquaRent_DB::log( 'stripe', 'checkout session error: ' . $response->get_error_message() );
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 200 && $code < 300 && is_array( $data ) && ! empty( $data['url'] ) ) {
			return $data;
		}
		EquaRent_DB::log( 'stripe', 'checkout session rejected (HTTP ' . $code . ')' );
		return null;
	}

	/** success/cancel return URL (display only; confirmation is done by the webhook). */
	private static function return_url( $type, $reference ) {
		return add_query_arg(
			array(
				'equarent_payment' => $type,
				'ref'              => rawurlencode( $reference ),
				// Guest access token: the result page shows the booking's details only to the guest returning
				// on this signed URL. The reference is not a secret (it appears in the shared iCal feed), so it
				// cannot, on its own, reveal the booking.
				't'                => EquaRent_Reservation::access_token( $reference ),
			),
			home_url( '/' )
		);
	}

	/* --- Webhook ----------------------------------------------------------------------------- */

	public function register_webhook() {
		register_rest_route(
			'equarent/v1',
			'/stripe-webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_webhook' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function handle_webhook( WP_REST_Request $request ) {
		$payload = $request->get_body();
		$sig     = $request->get_header( 'stripe_signature' );
		$secret  = self::webhook_secret();

		// A signing secret is REQUIRED: without it (or if it cannot be decrypted) an unsigned POST
		// could confirm a reservation for free. Refuse to act on any event we cannot authenticate.
		if ( '' === $secret ) {
			return new WP_REST_Response(
				array(
					'ok'     => false,
					'reason' => 'no_webhook_secret',
				),
				400
			);
		}
		if ( ! self::verify_signature( $payload, (string) $sig, $secret ) ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}

		$event = json_decode( $payload, true );
		if ( ! is_array( $event ) || empty( $event['type'] ) ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}

		// Confirm only on a captured payment. 'checkout.session.completed' can arrive BEFORE capture for
		// asynchronous payment methods (payment_status 'unpaid'); the matching 'async_payment_succeeded'
		// event carries payment_status 'paid'. Either event confirms, but only once payment_status is 'paid'.
		if ( in_array( (string) $event['type'], array( 'checkout.session.completed', 'checkout.session.async_payment_succeeded' ), true ) ) {
			$object = isset( $event['data']['object'] ) && is_array( $event['data']['object'] ) ? $event['data']['object'] : array();
			$equarent_pstatus = isset( $object['payment_status'] ) ? (string) $object['payment_status'] : '';
			if ( 'paid' !== $equarent_pstatus ) {
				return new WP_REST_Response( array( 'ok' => true, 'ignored' => 'unpaid' ), 200 ); // awaiting capture; no confirm yet.
			}
			$reference = '';
			if ( ! empty( $object['metadata']['reference'] ) ) {
				$reference = (string) $object['metadata']['reference'];
			} elseif ( ! empty( $object['client_reference_id'] ) ) {
				$reference = (string) $object['client_reference_id'];
			}
			$payment_ref = ! empty( $object['payment_intent'] ) ? (string) $object['payment_intent'] : ( ! empty( $object['id'] ) ? (string) $object['id'] : '' );
			if ( '' !== $reference ) {
				EquaRent_Reservation::confirm( $reference, $payment_ref );
			}
		}

		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	/** Verify a Stripe webhook signature (t + v1 scheme, HMAC-SHA256). */
	public static function verify_signature( $payload, $sig_header, $secret ) {
		$t   = '';
		$v1s = array();
		foreach ( explode( ',', (string) $sig_header ) as $part ) {
			$kv = explode( '=', trim( $part ), 2 );
			if ( 2 !== count( $kv ) ) {
				continue;
			}
			if ( 't' === $kv[0] ) {
				$t = $kv[1];
			} elseif ( 'v1' === $kv[0] && '' !== $kv[1] ) {
				// A header may carry several v1 signatures during a secret rotation (one per active secret).
				$v1s[] = $kv[1];
			}
		}
		if ( '' === $t || empty( $v1s ) ) {
			return false;
		}
		// Reject a stale/replayed signature: the signed timestamp must be within a 5-minute window of now.
		if ( ! ctype_digit( (string) $t ) || abs( time() - (int) $t ) > 5 * MINUTE_IN_SECONDS ) {
			return false;
		}
		$expected = hash_hmac( 'sha256', $t . '.' . $payload, $secret );
		// Accept if ANY provided v1 matches the secret (constant-time per candidate); reject otherwise.
		$ok = false;
		foreach ( $v1s as $v1 ) {
			if ( hash_equals( $expected, (string) $v1 ) ) {
				$ok = true;
			}
		}
		return $ok;
	}
}
