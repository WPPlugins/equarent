<?php
/**
 * FRONT payment-result page (basic).
 *
 * After a Stripe Checkout session the integration redirects the guest back to home_url('/') with the
 * query args equarent_payment=success|cancel and ref=REFERENCE (see EquaRent_Stripe::return_url). Without
 * this, the guest would just land on the home page with no feedback. This renders a clear confirmation
 * (or a reassuring "not completed" panel) with the booking reference and a short stay recap.
 *
 * The return is rendered as a STANDALONE page: on template_redirect (early), when a valid ?equarent_payment
 * return is on the request, a self-contained HTML document is emitted and the request exits — so none of
 * the theme/site renders below it. The [equarent_payment_result] shortcode stays available for an owner who
 * prefers to embed just the inner panel on a page of their own.
 *
 * PRIVACY: only the ONE reservation whose REFERENCE is in the URL is read and shown — no listing, no
 * enumeration, no other guest's data, and no amounts. Every value is escaped at output. All copy is
 * localized to the current front language (fr/en/de/es/pt) via EquaRent_I18n::t(); non-English text lives
 * only in that translation DATA.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the Stripe-return page: the outcome of a payment when the guest comes back from Stripe.
 */
final class EquaRent_Payment_Result {

	/**
	 * Rendered-once guard: the panel is emitted at most once per request.
	 *
	 * @var bool
	 */
	private static $rendered = false;

	/**
	 * Memoised current-request parameters: ['type' => 'success'|'cancel', 'ref' => string] or null.
	 *
	 * @var array|null
	 */
	private static $params = null;

	/**
	 * Whether we have already resolved the memoised params for this request.
	 *
	 * @var bool
	 */
	private static $params_resolved = false;

	/**
	 * Register the front hooks. A no-op in wp-admin. The Stripe return renders as a standalone page on
	 * template_redirect (early) and exits; the shortcode stays available for explicit placement.
	 *
	 * @return void
	 */
	public static function init() {
		if ( is_admin() ) {
			return;
		}
		add_shortcode( 'equarent_payment_result', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_standalone' ), 1 );
	}

	/**
	 * [equarent_payment_result] — render the result panel for the current Stripe return, or '' when there
	 * is no return to show (or it was already rendered).
	 *
	 * @return string
	 */
	public static function shortcode() {
		return self::render();
	}

	/**
	 * Render the Stripe return as a standalone page and exit, when this front request carries a valid
	 * ?equarent_payment return. Otherwise a no-op, so a normal page renders as usual.
	 *
	 * @return void
	 */
	public static function maybe_render_standalone() {
		if ( is_admin() || ( function_exists( 'is_feed' ) && is_feed() ) ) {
			return;
		}
		$params = self::params();
		if ( null === $params ) {
			return;
		}
		self::render_standalone_document( $params );
	}

	/**
	 * Build and emit the self-contained result document for a resolved return, then exit.
	 *
	 * @param array{type:string,ref:string} $params Resolved return parameters.
	 * @return void
	 */
	private static function render_standalone_document( $params ) {
		$is_cancel      = ( 'cancel' === $params['type'] );
		self::$rendered = true;

		$home_url   = home_url( '/' );
		$home_label = EquaRent_I18n::t( 'Home' );
		$deep       = ( class_exists( 'EquaRent_Front' ) && method_exists( 'EquaRent_Front', 'resolved_colors' ) )
			? (string) EquaRent_Front::resolved_colors( EquaRent_Front::appearance() )['deep'] : '';
		$home_css   = '' !== $deep ? 'background:' . $deep . ';border-color:' . $deep : '';
		$title_text = $is_cancel ? EquaRent_I18n::t( 'Payment not completed' ) : EquaRent_I18n::t( 'Payment received' );
		$site_name  = (string) get_bloginfo( 'name' );
		$doc_title  = '' !== $site_name ? $title_text . ' — ' . $site_name : $title_text;

		$lang = class_exists( 'EquaRent_I18n' ) ? (string) EquaRent_I18n::current_language() : '';
		if ( '' === $lang ) {
			$lang = (string) get_bloginfo( 'language' );
		}

		$ambiance = ( class_exists( 'EquaRent_Front' ) && method_exists( 'EquaRent_Front', 'ambiance' ) )
			? (string) EquaRent_Front::ambiance()
			: 'signature';
		$palette  = ( class_exists( 'EquaRent_Front' ) && method_exists( 'EquaRent_Front', 'palette_vars' ) && method_exists( 'EquaRent_Front', 'appearance' ) )
			? (string) EquaRent_Front::palette_vars( EquaRent_Front::appearance() )
			: '';

		$site_css     = EQUARENT_URL . 'assets/css/equarent-site.css';
		$site_css_ver = function_exists( 'equarent_asset_ver' ) ? (string) equarent_asset_ver( 'assets/css/equarent-site.css' ) : '';
		if ( '' === $site_css_ver ) {
			$site_css_ver = EQUARENT_VERSION;
		}

		if ( ! headers_sent() ) {
			if ( function_exists( 'nocache_headers' ) ) {
				nocache_headers();
			}
			header( 'Content-Type: text/html; charset=utf-8' );
		}

		?>
<!doctype html>
<html lang="<?php echo esc_attr( $lang ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html( $doc_title ); ?></title>
<?php
// Print the stylesheet through WordPress's own API rather than a raw stylesheet link tag. This is a self-contained
// document emitted outside the theme/wp_head pipeline (we exit below), so we register the versioned plugin
// asset on the fly and print just this handle.
wp_register_style( 'equarent-payresult', $site_css, array(), $site_css_ver );
wp_print_styles( 'equarent-payresult' );
?>
</head>
<body class="equarent-payresult-body">
<div class="equarent-site equarent-payresult-page" data-equarent-ambiance="<?php echo esc_attr( $ambiance ); ?>"<?php echo '' !== $palette ? ' style="' . esc_attr( $palette ) . '"' : ''; ?>>
		<?php
		// Print the panel in place. render_success()/render_cancel() output directly, escaping every leaf
		// at its insertion point, so there is no intermediate variable to echo (and the inline SVG they
		// contain is emitted verbatim, which wp_kses() would corrupt by lower-casing viewBox).
		if ( $is_cancel ) {
			self::render_cancel( $params['ref'] );
		} else {
			self::render_success( $params['ref'] );
		}
		?>
<a class="equarent-payresult__btn equarent-payresult-page__home"<?php echo '' !== $home_css ? ' style="' . esc_attr( $home_css ) . '"' : ''; ?> href="<?php echo esc_url( $home_url ); ?>"><?php echo esc_html( $home_label ); ?></a>
</div>
</body>
</html>
		<?php
		exit;
	}

	/* ------------------------------------------------------------------ rendering */

	/**
	 * Build the result panel for the current Stripe return, or '' when there is no valid return or it was
	 * already rendered.
	 *
	 * @return string
	 */
	private static function render() {
		if ( self::$rendered ) {
			return '';
		}
		$params = self::params();
		if ( null === $params ) {
			return '';
		}
		self::$rendered = true;
		ob_start();
		if ( 'cancel' === $params['type'] ) {
			self::render_cancel( $params['ref'] );
		} else {
			self::render_success( $params['ref'] );
		}
		return (string) ob_get_clean();
	}

	/**
	 * Success panel: a check, "Payment received", the booking reference and a short recap (property,
	 * dates, guests, status) plus a contact line. No amounts are shown.
	 *
	 * @param string $ref Reservation reference from the URL.
	 * @return void
	 */
	private static function render_success( $ref ) {
		$reservation = self::reservation( $ref );
		$ref_display = $reservation ? (string) $reservation->reference : $ref;

		$is_confirmed = ( $reservation && class_exists( 'EquaRent_Reservation' ) && EquaRent_Reservation::STATUS_CONFIRMED === (string) $reservation->status );
		$lead_text    = $is_confirmed
			? EquaRent_I18n::t( 'Thank you — your payment has been received and your booking is confirmed.' )
			: EquaRent_I18n::t( 'Thank you — your payment has been received. Your booking is being finalized and you will receive a confirmation email shortly.' );

		?>
		<div class="equarent-payresult equarent-payresult--success" role="status">
			<div class="equarent-payresult__inner">
				<div class="equarent-payresult__icon" aria-hidden="true">
					<svg viewBox="0 0 48 48" width="48" height="48" focusable="false"><circle cx="24" cy="24" r="22" fill="currentColor" opacity="0.12"></circle><path d="M14 24.5l6.5 6.5L34 17.5" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
				</div>
				<h2 class="equarent-payresult__title"><?php echo esc_html( EquaRent_I18n::t( 'Payment received' ) ); ?></h2>
				<p class="equarent-payresult__lead"><?php echo esc_html( $lead_text ); ?></p>

				<div class="equarent-payresult__ref">
					<span class="equarent-payresult__ref-label"><?php echo esc_html( EquaRent_I18n::t( 'Booking reference' ) ); ?></span>
					<span class="equarent-payresult__ref-value"><?php echo esc_html( $ref_display ); ?></span>
				</div>

				<?php if ( $reservation ) : ?>
					<dl class="equarent-payresult__recap">
						<?php self::row( EquaRent_I18n::t( 'Property' ), self::property_name() ); ?>
						<?php self::row( EquaRent_I18n::t( 'Check-in' ), self::date_label( $reservation->checkin ) ); ?>
						<?php self::row( EquaRent_I18n::t( 'Check-out' ), self::date_label( $reservation->checkout ) ); ?>
						<?php self::row( EquaRent_I18n::t( 'Guests' ), (string) max( 1, (int) $reservation->guests ) ); ?>
						<?php self::row( EquaRent_I18n::t( 'Status' ), self::status_label( $reservation->status ) ); ?>
					</dl>
				<?php endif; ?>

				<?php $contact = self::contact_line(); ?>
				<?php if ( '' !== $contact ) : ?>
					<p class="equarent-payresult__contact"><?php echo wp_kses( $contact, array( 'a' => array( 'href' => array() ) ) ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Cancel panel: "Payment not completed", the reference, a reassuring message and a link back to the
	 * booking page to retry.
	 *
	 * @param string $ref Reservation reference from the URL.
	 * @return void
	 */
	private static function render_cancel( $ref ) {
		$reservation = self::reservation( $ref );
		$ref_display = $reservation ? (string) $reservation->reference : $ref;
		$back_url    = self::booking_url();

		?>
		<div class="equarent-payresult equarent-payresult--cancel" role="status">
			<div class="equarent-payresult__inner">
				<div class="equarent-payresult__icon" aria-hidden="true">
					<svg viewBox="0 0 48 48" width="48" height="48" focusable="false"><circle cx="24" cy="24" r="22" fill="currentColor" opacity="0.12"></circle><path d="M17 17l14 14M31 17L17 31" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
				</div>
				<h2 class="equarent-payresult__title"><?php echo esc_html( EquaRent_I18n::t( 'Payment not completed' ) ); ?></h2>
				<p class="equarent-payresult__lead"><?php echo esc_html( EquaRent_I18n::t( 'Your payment was not completed, so your booking has not been confirmed. No charge has been made.' ) ); ?></p>

				<?php if ( '' !== $ref_display ) : ?>
					<div class="equarent-payresult__ref">
						<span class="equarent-payresult__ref-label"><?php echo esc_html( EquaRent_I18n::t( 'Booking reference' ) ); ?></span>
						<span class="equarent-payresult__ref-value"><?php echo esc_html( $ref_display ); ?></span>
					</div>
				<?php endif; ?>

				<p class="equarent-payresult__retry-note"><?php echo esc_html( EquaRent_I18n::t( 'You can return to the booking page to try again whenever you are ready.' ) ); ?></p>
				<p class="equarent-payresult__actions">
					<a class="equarent-payresult__btn" href="<?php echo esc_url( $back_url ); ?>"><?php echo esc_html( EquaRent_I18n::t( 'Back to booking' ) ); ?></a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Emit one recap row (a <div> inside the <dl>). $value is plain text and is escaped here.
	 *
	 * @param string $label Localized label.
	 * @param string $value Plain-text value.
	 * @return void
	 */
	private static function row( $label, $value ) {
		echo '<div class="equarent-payresult__row">';
		echo '<dt class="equarent-payresult__dt">' . esc_html( $label ) . '</dt>';
		echo '<dd class="equarent-payresult__dd">' . esc_html( $value ) . '</dd>';
		echo '</div>';
	}

	/* ------------------------------------------------------------------ data access */

	/**
	 * The reservation for a reference, or null. Only ever reads the ONE reservation named in the URL.
	 *
	 * @param string $ref Reference.
	 * @return object|null
	 */
	private static function reservation( $ref ) {
		if ( '' === $ref || ! class_exists( 'EquaRent_Reservation' ) ) {
			return null;
		}
		$reservation = EquaRent_Reservation::get( $ref );
		return $reservation ? $reservation : null;
	}

	/** The property name for the recap, falling back to the site name. */
	private static function property_name() {
		if ( class_exists( 'EquaRent_Listing' ) ) {
			$listing = EquaRent_Listing::get();
			if ( $listing && isset( $listing->name ) && '' !== trim( (string) $listing->name ) ) {
				return trim( (string) $listing->name );
			}
		}
		return (string) get_bloginfo( 'name' );
	}

	/**
	 * A contact line linking the owner's email, or '' when none is configured. Returns a small HTML
	 * fragment (one <a>) which the caller passes through wp_kses with an anchor-only allowlist.
	 *
	 * @return string
	 */
	private static function contact_line() {
		$email = '';
		if ( class_exists( 'EquaRent_Listing' ) ) {
			$listing = EquaRent_Listing::get();
			if ( $listing && isset( $listing->contact_email ) && is_email( $listing->contact_email ) ) {
				$email = (string) $listing->contact_email;
			}
		}
		if ( '' === $email ) {
			return '';
		}
		$label = EquaRent_I18n::t( 'Questions about your booking? Contact us at %s.' );
		$link  = '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
		return sprintf( $label, $link );
	}

	/** The URL to return to for retrying a booking (the site/front page). */
	private static function booking_url() {
		if ( class_exists( 'EquaRent_Front' ) && method_exists( 'EquaRent_Front', 'site_url' ) ) {
			$url = EquaRent_Front::site_url();
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}
		return home_url( '/' );
	}

	/* ------------------------------------------------------------------ formatting */

	/**
	 * A localized human date for a stored Y-m-d value; the raw value when it cannot be parsed.
	 *
	 * @param string $ymd Stored date (Y-m-d).
	 * @return string
	 */
	private static function date_label( $ymd ) {
		$ymd = trim( (string) $ymd );
		if ( '' === $ymd ) {
			return '';
		}
		$ts = strtotime( $ymd . ' 00:00:00 UTC' );
		if ( false === $ts ) {
			return $ymd;
		}
		$format = (string) get_option( 'date_format' );
		if ( '' === $format ) {
			$format = 'Y-m-d';
		}
		return function_exists( 'date_i18n' ) ? date_i18n( $format, $ts ) : gmdate( 'Y-m-d', $ts );
	}

	/**
	 * A localized label for a reservation status.
	 *
	 * @param string $status Raw status.
	 * @return string
	 */
	private static function status_label( $status ) {
		switch ( (string) $status ) {
			case 'confirmed':
				return EquaRent_I18n::t( 'Confirmed' );
			case 'pending':
				return EquaRent_I18n::t( 'Pending' );
			case 'cancelled':
				return EquaRent_I18n::t( 'Cancelled' );
			case 'expired':
				return EquaRent_I18n::t( 'Expired' );
			default:
				return (string) $status;
		}
	}

	/* ------------------------------------------------------------------ request detection */

	/**
	 * Resolve the Stripe return parameters once per request: a valid type (success|cancel), a sanitized
	 * reference, and a matching guest access token, or null.
	 *
	 * No WordPress nonce: this is a public GET that a payment provider redirects a (possibly logged-out)
	 * guest to, so a session-bound nonce cannot apply. Authorization is instead a per-reservation access
	 * token carried in the return URL we built (EquaRent_Stripe::return_url). The booking reference alone is
	 * not a secret — it can appear in the shared iCal export's event identifiers — so the page reveals a
	 * booking's details only when the token matches that reference. A missing or wrong token resolves to null
	 * (no page, no disclosure, no enumeration).
	 *
	 * @return array{type:string,ref:string}|null
	 */
	public static function params() {
		if ( self::$params_resolved ) {
			return self::$params;
		}
		self::$params_resolved = true;
		self::$params          = null;

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public payment-provider return landing (GET); authorization is the per-reservation access token below, and the reference is only ever used to read that one reservation via a prepared statement.
		if ( ! isset( $_GET['equarent_payment'] ) ) {
			return null;
		}
		$type = sanitize_key( wp_unslash( $_GET['equarent_payment'] ) );
		if ( 'success' !== $type && 'cancel' !== $type ) {
			return null;
		}
		$ref   = isset( $_GET['ref'] ) ? sanitize_text_field( wp_unslash( $_GET['ref'] ) ) : '';
		$token = isset( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$ref = substr( trim( $ref ), 0, 64 );
		if ( '' === $ref ) {
			return null;
		}
		// Authorize: the token must match the reference. Without it, do not reveal (or confirm) any booking.
		if ( ! class_exists( 'EquaRent_Reservation' ) || ! EquaRent_Reservation::verify_access_token( $ref, $token ) ) {
			return null;
		}

		self::$params = array(
			'type' => $type,
			'ref'  => $ref,
		);
		return self::$params;
	}
}
