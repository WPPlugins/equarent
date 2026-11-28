<?php
/**
 * Section contract — the neutral rendering contract for the rental's public site.
 *
 * A section is a registered renderer: register( type, callable( $params, $context ) : string ).
 * The front renderer walks an ordered layout of section instances and asks each registered renderer
 * for its HTML, wrapped in a predictable <section> envelope. The registry is generic and additive:
 * further section types can be registered through the SAME API (the neutral
 * `equarent_register_sections` action).
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Sections {

	/** @var array<string,callable> type => renderer */
	private static $registry = array();

	/** @var bool */
	private static $booted = false;

	/** Register (or replace) a section renderer. */
	public static function register( $type, $renderer ) {
		$type = sanitize_key( $type );
		if ( '' !== $type && is_callable( $renderer ) ) {
			self::$registry[ $type ] = $renderer;
		}
	}

	/** Is a section type known? */
	public static function has( $type ) {
		self::boot();
		return isset( self::$registry[ sanitize_key( $type ) ] );
	}

	/** All registered section types. */
	public static function types() {
		self::boot();
		return array_keys( self::$registry );
	}

	/** Human label for a section type (for the configurator UI). */
	public static function labels() {
		return array(
			'hero'      => __( 'Hero', 'equarent' ),
			'gallery'   => __( 'Photo gallery', 'equarent' ),
			'facts'     => __( 'Key facts', 'equarent' ),
			'about'     => __( 'About', 'equarent' ),
			'amenities' => __( 'Amenities', 'equarent' ),
			'booking'   => __( 'Booking', 'equarent' ),
			'reviews'   => __( 'Guest reviews', 'equarent' ),
			'location'  => __( 'Location', 'equarent' ),
			'rules'     => __( 'Good to know', 'equarent' ),
			'contact'   => __( 'Host / contact', 'equarent' ),
			'reviews_list'      => __( 'Reviews — full list', 'equarent' ),
			'review_form'       => __( 'Review — collection form', 'equarent' ),
			'language_switcher' => __( 'Language switcher', 'equarent' ),
			'spacer'            => __( 'Spacer', 'equarent' ),
			'separator'         => __( 'Separator', 'equarent' ),
		);
	}

	public static function label( $type ) {
		$labels = self::labels();
		return isset( $labels[ $type ] ) ? $labels[ $type ] : $type;
	}

	/**
	 * Whitelist and clamp the editable parameters a section instance may carry.
	 * Only the layout primitives (spacer, separator) expose parameters; every other
	 * section type is parameter-less, so its stored params are discarded here.
	 *
	 * @param string $type Section type.
	 * @param array  $raw  Raw params from storage/request.
	 * @return array Clean params, safe to persist and render.
	 */
	public static function sanitize_params( $type, $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		if ( 'spacer' === $type ) {
			$h = isset( $raw['height'] ) ? (int) $raw['height'] : 48;
			return array( 'height' => max( 8, min( 400, $h ) ) );
		}
		if ( 'separator' === $type ) {
			$style = isset( $raw['style'] ) ? sanitize_key( $raw['style'] ) : 'solid';
			if ( ! in_array( $style, array( 'solid', 'dashed', 'dotted', 'double' ), true ) ) {
				$style = 'solid';
			}
			$thickness = isset( $raw['thickness'] ) ? (int) $raw['thickness'] : 1;
			$width     = isset( $raw['width'] ) ? (int) $raw['width'] : 100;
			$color     = isset( $raw['color'] ) ? sanitize_hex_color( $raw['color'] ) : '';
			return array(
				'style'     => $style,
				'thickness' => max( 1, min( 12, $thickness ) ),
				'width'     => max( 10, min( 100, $width ) ),
				'color'     => $color ? $color : '',
			);
		}
		return array();
	}

	/** A blank vertical spacer of a configurable height. */
	public static function render_spacer( $params, $context ) {
		$params = self::sanitize_params( 'spacer', $params );
		return '<div class="equarent-site__spacer" style="height:' . (int) $params['height'] . 'px" aria-hidden="true"></div>';
	}

	/** A horizontal rule with configurable style, thickness, length and colour. */
	public static function render_separator( $params, $context ) {
		$params = self::sanitize_params( 'separator', $params );
		$style  = 'border-top-style:' . $params['style'] . ';border-top-width:' . (int) $params['thickness'] . 'px;width:' . (int) $params['width'] . '%;';
		if ( '' !== $params['color'] ) {
			$style .= 'border-top-color:' . $params['color'] . ';';
		}
		return '<hr class="equarent-site__separator" style="' . esc_attr( $style ) . '" />';
	}

	/** Render one section instance ([ 'type' => ..., 'params' => [...] ]) to its <section> envelope. */
	public static function render( array $instance, array $context ) {
		self::boot();
		$type = isset( $instance['type'] ) ? sanitize_key( $instance['type'] ) : '';
		if ( '' === $type || ! isset( self::$registry[ $type ] ) ) {
			return '';
		}
		$params = isset( $instance['params'] ) && is_array( $instance['params'] ) ? $instance['params'] : array();
		$inner  = (string) call_user_func( self::$registry[ $type ], $params, $context );
		if ( '' === trim( $inner ) ) {
			return '';
		}
		return sprintf(
			'<section id="equarent-section-%1$s" class="equarent-section equarent-section--%1$s">%2$s</section>',
			esc_attr( $type ),
			$inner
		);
	}

	/** Register the core reference sections once, then let extensions register more. */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		self::register( 'hero', array( __CLASS__, 'render_hero' ) );
		self::register( 'gallery', array( __CLASS__, 'render_gallery' ) );
		self::register( 'facts', array( __CLASS__, 'render_facts' ) );
		self::register( 'about', array( __CLASS__, 'render_about' ) );
		self::register( 'amenities', array( __CLASS__, 'render_amenities' ) );
		self::register( 'booking', array( __CLASS__, 'render_booking' ) );
		self::register( 'reviews', array( __CLASS__, 'render_reviews' ) );
		self::register( 'location', array( __CLASS__, 'render_location' ) );
		self::register( 'rules', array( __CLASS__, 'render_rules' ) );
		self::register( 'contact', array( __CLASS__, 'render_contact' ) );
		self::register( 'reviews_list', array( __CLASS__, 'render_reviews_list' ) );
		self::register( 'review_form', array( __CLASS__, 'render_review_form' ) );
		self::register( 'language_switcher', array( __CLASS__, 'render_language_switcher' ) );
		self::register( 'spacer', array( __CLASS__, 'render_spacer' ) );
		self::register( 'separator', array( __CLASS__, 'render_separator' ) );

		/**
		 * Neutral extension point: the core has registered its own sections; third-party code may register more
		 * on the same registry. The core names none of them.
		 */
		do_action( 'equarent_register_sections' );
	}

	/** A section heading, consistent across sections. */
	private static function heading( $title ) {
		return '' === trim( (string) $title ) ? '' : '<h2 class="equarent-section__title">' . esc_html( $title ) . '</h2>';
	}

	/* --- Reference sections ------------------------------------------------------------------ */

	public static function render_hero( $params, $context ) {
		$l = $context['listing'];
		if ( '' === trim( (string) $l->name ) ) {
			return '';
		}
		// Use the first gallery image as the hero background when available.
		$style   = '';
		$has_img = false;
		if ( ! empty( $context['gallery'] ) ) {
			$url = wp_get_attachment_image_url( (int) $context['gallery'][0], 'large' );
			if ( $url ) {
				$style   = ' style="background-image:url(' . esc_url( $url ) . ')"';
				$has_img = true;
			}
		}
		$out  = '<div class="equarent-hero__inner' . ( $has_img ? ' equarent-hero__inner--image' : '' ) . '"' . $style . '>';
		$out .= '<h1 class="equarent-hero__name">' . esc_html( EquaRent_I18n::content( 'listing.name', (string) $l->name ) ) . '</h1>';
		if ( '' !== trim( (string) $l->tagline ) ) {
			$out .= '<p class="equarent-hero__tagline">' . esc_html( EquaRent_I18n::content( 'listing.tagline', (string) $l->tagline ) ) . '</p>';
		}
		if ( '' !== trim( (string) $l->commune ) ) {
			$out .= '<p class="equarent-hero__place">' . esc_html( $l->commune ) . '</p>';
		}
		$out .= '<a class="equarent-btn equarent-btn--primary" href="#equarent-section-booking">' . esc_html__( 'Check availability', 'equarent' ) . '</a>';
		$out .= '</div>';
		return $out;
	}

	public static function render_gallery( $params, $context ) {
		$ids = isset( $context['gallery'] ) ? $context['gallery'] : array();
		if ( empty( $ids ) ) {
			return '';
		}
		$mode = isset( $context['gallery_mode'] ) ? $context['gallery_mode'] : 'grid';
		$chev = static function ( $dir ) {
			$d = 'prev' === $dir ? 'M15 18l-6-6 6-6' : 'M9 18l6-6-6-6';
			return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
		};
		$out  = '<div class="equarent-gallery equarent-gallery--' . esc_attr( $mode ) . '" data-equarent-gallery-mode="' . esc_attr( $mode ) . '" data-equarent-gallery>';
		$out .= '<div class="equarent-gallery__viewport"><div class="equarent-gallery__track">';
		foreach ( $ids as $id ) {
			$img  = wp_get_attachment_image( (int) $id, 'large', false, array( 'class' => 'equarent-gallery__img', 'loading' => 'lazy', 'alt' => '' ) );
			$full = wp_get_attachment_image_url( (int) $id, 'full' );
			if ( $img ) {
				$out .= '<figure class="equarent-gallery__item"><button type="button" class="equarent-gallery__open" data-equarent-lightbox="' . esc_url( (string) $full ) . '" aria-label="' . esc_attr__( 'View full screen', 'equarent' ) . '">' . $img . '</button></figure>'; // wp_get_attachment_image returns safe markup.
			}
		}
		$out .= '</div>';
		if ( 'carousel' === $mode || 'fade' === $mode ) {
			$out .= '<button type="button" class="equarent-gallery__nav equarent-gallery__prev" aria-label="' . esc_attr__( 'Previous', 'equarent' ) . '">' . $chev( 'prev' ) . '</button>';
			$out .= '<button type="button" class="equarent-gallery__nav equarent-gallery__next" aria-label="' . esc_attr__( 'Next', 'equarent' ) . '">' . $chev( 'next' ) . '</button>';
		}
		$out .= '</div>'; // .equarent-gallery__viewport
		$out .= '</div>';
		return $out;
	}

	public static function render_facts( $params, $context ) {
		$l     = $context['listing'];
		$facts = array();
		if ( (int) $l->max_guests > 0 ) {
			/* translators: %d: number of guests. */
			$facts[] = array( 'users', sprintf( _n( '%d guest', '%d guests', (int) $l->max_guests, 'equarent' ), (int) $l->max_guests ) );
		}
		if ( (int) $l->bedrooms > 0 ) {
			/* translators: %d: number of bedrooms. */
			$facts[] = array( 'bed-double', sprintf( _n( '%d bedroom', '%d bedrooms', (int) $l->bedrooms, 'equarent' ), (int) $l->bedrooms ) );
		}
		if ( (int) $l->bathrooms > 0 ) {
			/* translators: %d: number of bathrooms. */
			$facts[] = array( 'bath', sprintf( _n( '%d bathroom', '%d bathrooms', (int) $l->bathrooms, 'equarent' ), (int) $l->bathrooms ) );
		}
		if ( (int) $l->surface_sqm > 0 ) {
			/* translators: %d: surface in square metres. */
			$facts[] = array( 'maximize', sprintf( __( '%d m²', 'equarent' ), (int) $l->surface_sqm ) );
		}
		if ( empty( $facts ) ) {
			return '';
		}
		$out = '<div class="equarent-facts">';
		foreach ( $facts as $fact ) {
			$out .= '<div class="equarent-fact"><img class="equarent-fact__icon" src="' . esc_url( EquaRent_Amenities::icon_url( $fact[0] ) ) . '" alt="" width="22" height="22" aria-hidden="true" /><span>' . esc_html( $fact[1] ) . '</span></div>';
		}
		$out .= '</div>';
		return $out;
	}

	public static function render_about( $params, $context ) {
		$l   = $context['listing'];
		$out = self::heading( __( 'About this place', 'equarent' ) );
		if ( '' !== trim( (string) $l->short_description ) ) {
			$out .= '<p class="equarent-lead">' . esc_html( EquaRent_I18n::content( 'listing.short_description', (string) $l->short_description ) ) . '</p>';
		}
		if ( '' !== trim( (string) $l->long_description ) ) {
			$out .= '<div class="equarent-prose">' . wp_kses_post( wpautop( EquaRent_I18n::content( 'listing.long_description', (string) $l->long_description ) ) ) . '</div>';
		}
		return '' === trim( str_replace( self::heading( __( 'About this place', 'equarent' ) ), '', $out ) ) ? '' : $out;
	}

	/** A standalone language switcher (a first-class element, placeable in the layout). */
	public static function render_language_switcher( $params, $context ) {
		$sw = EquaRent_Front::render_switcher();
		return '' === $sw ? '' : '<div class="equarent-section__switcher">' . $sw . '</div>';
	}

	public static function render_amenities( $params, $context ) {
		$selection = $context['amenities'];
		if ( empty( $selection ) ) {
			return '';
		}
		$index = EquaRent_Amenities::index();
		$out   = self::heading( __( 'Amenities', 'equarent' ) ) . '<ul class="equarent-amenities-list">';
		foreach ( $selection as $key ) {
			if ( ! isset( $index[ $key ] ) ) {
				continue;
			}
			$out .= '<li class="equarent-amenity-item"><img class="equarent-amenity-item__icon" src="' . esc_url( EquaRent_Amenities::icon_url( $index[ $key ]['icon'] ) ) . '" alt="" width="20" height="20" aria-hidden="true" /><span>' . esc_html( $index[ $key ]['label'] ) . '</span></li>';
		}
		$out .= '</ul>';
		return $out;
	}

	public static function render_booking( $params, $context ) {
		$settings = $context['settings'];
		$out      = self::heading( __( 'Availability &amp; booking', 'equarent' ) );
		$out     .= '<div class="equarent-booking" data-equarent-booking="1">';
		if ( (int) $settings['base_price'] > 0 ) {
			$out .= '<p class="equarent-booking__price"><strong>' . esc_html( EquaRent_Pricing::to_display( $settings['base_price'] ) . ' ' . $settings['currency'] ) . '</strong> <span>' . esc_html__( 'per night', 'equarent' ) . '</span></p>';
		}
		if ( (int) $settings['min_nights'] > 1 ) {
			/* translators: %d: minimum number of nights. */
			$out .= '<p class="equarent-booking__min">' . esc_html( sprintf( _n( 'Minimum stay: %d night', 'Minimum stay: %d nights', (int) $settings['min_nights'], 'equarent' ), (int) $settings['min_nights'] ) ) . '</p>';
		}

		// Payment policy line, from the configured mode (all-or-nothing: full or none).
		if ( 'none' === $settings['payment_mode'] ) {
			$policy = __( 'No payment required — send a booking request and the host will confirm.', 'equarent' );
		} else {
			$policy = __( 'Payment in full at booking.', 'equarent' );
		}
		$out .= '<p class="equarent-booking__policy">' . esc_html( $policy ) . '</p>';

		// Interactive booking widget (progressively enhanced by equarent-site.js). Without JS the
		// visitor still sees the price and can reach the host via the contact section.
		// novalidate: suppress the browser's native (browser-locale) required-field popup so the two-stage
		// quote/book flow validates in JS and shows EquaRent's own localised messages instead. Dates keep
		// `required` for accessibility; empty dates are caught by the quote step (localised "choose dates").
		$out .= '<form class="equarent-book" data-equarent-book="1" novalidate>';
		// A front availability calendar (green = free, grey = taken) above the date inputs, so a visitor
		// sees open dates at a glance. Container only; the availability script fetches the occupied feed
		// and paints + (optionally) fills the inputs. Enqueued here so the asset ships only where the
		// booking section renders.
		self::enqueue_availability_calendar();
		$equarent_cal_locale = class_exists( 'EquaRent_I18n' ) ? (string) EquaRent_I18n::current_language() : 'en';
		$out .= '<div class="equarent-availcal" data-equarent-availability-calendar'
			. ' data-locale="' . esc_attr( $equarent_cal_locale ) . '"'
			. ' data-label-available="' . esc_attr__( 'Available', 'equarent' ) . '"'
			. ' data-label-unavailable="' . esc_attr__( 'Unavailable', 'equarent' ) . '"'
			. ' data-label-prev="' . esc_attr__( 'Previous month', 'equarent' ) . '"'
			. ' data-label-next="' . esc_attr__( 'Next month', 'equarent' ) . '"></div>';
		$out .= '<div class="equarent-book__row">';
		$out .= '<label class="equarent-book__field"><span>' . esc_html__( 'Check-in', 'equarent' ) . '</span><input type="date" name="checkin" required /></label>';
		$out .= '<label class="equarent-book__field"><span>' . esc_html__( 'Check-out', 'equarent' ) . '</span><input type="date" name="checkout" required /></label>';
		$out .= '<label class="equarent-book__field"><span>' . esc_html__( 'Guests', 'equarent' ) . '</span><input type="number" name="guests" value="2" min="1" max="99" /></label>';
		$out .= '</div>';
		$out .= '<div class="equarent-book__quote" data-equarent-quote hidden></div>';
		$out .= '<div class="equarent-book__details" data-equarent-details hidden>';
		$out .= '<div class="equarent-book__row">';
		$out .= '<label class="equarent-book__field"><span>' . esc_html__( 'Your name', 'equarent' ) . '</span><input type="text" name="name" /></label>';
		$out .= '<label class="equarent-book__field"><span>' . esc_html__( 'Email', 'equarent' ) . '</span><input type="email" name="email" /></label>';
		$out .= '<label class="equarent-book__field"><span>' . esc_html__( 'Phone', 'equarent' ) . '</span><input type="text" name="phone" /></label>';
		$out .= '</div>';
		$out .= '<label class="equarent-book__field equarent-book__field--wide"><span>' . esc_html__( 'Message (optional)', 'equarent' ) . '</span><textarea name="message" rows="3"></textarea></label>';
		// Two mandatory consents (data-processing + booking/rental conditions). Both are enforced in JS at
		// the book stage and re-checked server-side — NOT via the HTML `required` attribute, which would
		// break the two-stage submit from inside this hidden block.
		$out .= '<label class="equarent-book__consent equarent-book__consent--required"><input type="checkbox" name="consent" value="1" data-equarent-consent /> ' . esc_html__( 'I agree to share the data above so that my booking can be processed and to receive the host\'s communications strictly related to the booked stay.', 'equarent' ) . '</label>';
		$equarent_terms_consent_text = sprintf(
			/* translators: 1: the phrase "booking and rental conditions", 2: the phrase "site general terms". */
			esc_html__( 'I have read and accept the %1$s and the %2$s.', 'equarent' ),
			esc_html__( 'booking and rental conditions', 'equarent' ),
			esc_html__( 'site general terms', 'equarent' )
		);
		$out .= '<label class="equarent-book__consent equarent-book__consent--required"><input type="checkbox" name="terms_consent" value="1" data-equarent-terms-consent /> ' . $equarent_terms_consent_text . '</label>';
		$out .= '</div>';
		$out .= '<div class="equarent-book__actions">';
		$out .= '<button type="submit" class="equarent-btn equarent-btn--primary">' . esc_html__( 'Check availability', 'equarent' ) . '</button>';
		$out .= '</div>';
		$out .= '<p class="equarent-book__status" data-equarent-status role="status" aria-live="polite"></p>';
		$out .= '</form>';
		$out .= '</div>';
		return $out;
	}

	/**
	 * Enqueue the front availability-calendar script (shipped only where the booking section renders).
	 * Depends on 'equarent-site' so it reuses window.equarentSite.rest.
	 */
	private static function enqueue_availability_calendar() {
		if ( ! function_exists( 'wp_enqueue_script' ) || ! defined( 'EQUARENT_URL' ) ) {
			return;
		}
		$equarent_handle = 'equarent-availability';
		$equarent_rel    = 'assets/js/equarent-availability.js';
		if ( ! wp_script_is( $equarent_handle, 'registered' ) && ! wp_script_is( $equarent_handle, 'enqueued' ) ) {
			wp_register_script(
				$equarent_handle,
				EQUARENT_URL . $equarent_rel,
				array( 'equarent-site' ),
				function_exists( 'equarent_asset_ver' ) ? equarent_asset_ver( $equarent_rel ) : ( defined( 'EQUARENT_VERSION' ) ? EQUARENT_VERSION : false ),
				true
			);
		}
		wp_enqueue_script( $equarent_handle );
	}

	/** Star row markup for a 0-5 rating. */
	private static function stars( $rating ) {
		$rating = max( 0, min( 5, (int) $rating ) );
		$out    = '<span class="equarent-stars" aria-hidden="true">';
		for ( $i = 1; $i <= 5; $i++ ) {
			$out .= $i <= $rating ? '&#9733;' : '&#9734;';
		}
		return $out . '</span>';
	}

	/** A review card showing the title only (for the auto-scrolling preview band). */
	private static function review_card( $r, $with_body = false ) {
		$out  = '<figure class="equarent-rev">';
		$out .= '<div class="equarent-rev__head">' . self::stars( $r->rating ) . '</div>';
		if ( '' !== trim( (string) $r->title ) ) {
			$out .= '<h3 class="equarent-rev__title">' . esc_html( $r->title ) . '</h3>';
		}
		if ( $with_body && '' !== trim( (string) $r->body ) ) {
			$out .= '<blockquote class="equarent-rev__body">' . esc_html( $r->body ) . '</blockquote>';
		}
		$date = '' !== trim( (string) $r->stay_month ) ? $r->stay_month : ( isset( $r->created_at ) ? substr( (string) $r->created_at, 0, 10 ) : '' );
		$out .= '<figcaption class="equarent-rev__by">' . esc_html( $r->author_name );
		if ( '' !== $date ) {
			$out .= ' <span class="equarent-muted">· ' . esc_html( $date ) . '</span>';
		}
		$out .= '</figcaption></figure>';
		return $out;
	}

	/** Reviews summary line (stars + average + count). */
	private static function reviews_summary() {
		$stats = EquaRent_Reviews::stats();
		if ( $stats['count'] <= 0 ) {
			return '';
		}
		/* translators: %d: number of reviews. */
		$count = sprintf( _n( '(%d review)', '(%d reviews)', $stats['count'], 'equarent' ), $stats['count'] );
		return '<div class="equarent-rev-summary">' . self::stars( (int) round( $stats['average'] ) )
			. ' <strong>' . esc_html( number_format_i18n( $stats['average'], 1 ) ) . '</strong>/5 '
			. '<span class="equarent-muted">' . esc_html( $count ) . '</span></div>';
	}

	/** Preview band: a single row of title-only cards, best-rated first, slow auto-scroll. */
	public static function render_reviews( $params, $context ) {
		$reviews = EquaRent_Reviews::top_rated( 20 );
		$out     = self::heading( __( 'Guest reviews', 'equarent' ) );
		$out    .= self::reviews_summary();
		if ( empty( $reviews ) ) {
			return $out;
		}
		$out .= '<div class="equarent-reviews equarent-reviews--band" data-equarent-reviews-band><div class="equarent-reviews__track">';
		foreach ( $reviews as $r ) {
			$out .= self::review_card( $r, false );
		}
		$out .= '</div></div>';
		return $out;
	}

	/** Full list: full-width cards, newest first, paginated. */
	public static function render_reviews_list( $params, $context ) {
		$per   = 10;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination index.
		$page  = isset( $_GET['equarent_rev_page'] ) ? max( 1, (int) $_GET['equarent_rev_page'] ) : 1;
		$total = EquaRent_Reviews::count_approved();
		$rows  = EquaRent_Reviews::approved_page( $per, ( $page - 1 ) * $per );
		$out   = self::heading( __( 'Guest reviews', 'equarent' ) );
		$out  .= self::reviews_summary();
		if ( empty( $rows ) ) {
			return $out;
		}
		$out .= '<div class="equarent-reviews equarent-reviews--list">';
		foreach ( $rows as $r ) {
			$out .= self::review_card( $r, true );
		}
		$out .= '</div>';
		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			$out .= '<nav class="equarent-reviews__pager">';
			for ( $i = 1; $i <= $pages; $i++ ) {
				if ( $i === $page ) {
					$out .= '<span class="equarent-reviews__page is-current">' . esc_html( (string) $i ) . '</span>';
				} else {
					$out .= '<a class="equarent-reviews__page" href="' . esc_url( add_query_arg( 'equarent_rev_page', $i ) ) . '#equarent-section-reviews_list">' . esc_html( (string) $i ) . '</a>';
				}
			}
			$out .= '</nav>';
		}
		return $out;
	}

	/** A visual 1–5 star rating input (pure-CSS radios). */
	private static function stars_input() {
		// Unique id prefix per rendered form, so two review forms on one page never share input ids.
		static $seq = 0;
		++$seq;
		$uid = 'equarent-star-' . $seq . '-';
		$out = '<span class="equarent-stars-input" role="radiogroup" aria-label="' . esc_attr__( 'Rating', 'equarent' ) . '">';
		for ( $i = 5; $i >= 1; $i-- ) {
			$out .= '<input type="radio" name="rating" id="' . esc_attr( $uid . $i ) . '" value="' . $i . '"' . ( 5 === $i ? ' required' : '' ) . ' />';
			$out .= '<label for="' . esc_attr( $uid . $i ) . '" aria-label="' . esc_attr( (string) $i ) . '">&#9733;</label>';
		}
		$out .= '</span>';
		return $out;
	}

	/** Review collection form. $prefill: name, token, dates (when reached via a tokenised link). */
	public static function render_review_form( $params, $context, $prefill = array() ) {
		$name  = isset( $prefill['name'] ) ? (string) $prefill['name'] : '';
		$token = isset( $prefill['token'] ) ? (string) $prefill['token'] : '';
		$dates = isset( $prefill['dates'] ) ? (string) $prefill['dates'] : '';
		// A review is accepted only from the personal link emailed after a stay (it carries a signed token).
		// When rendered as the standalone section or [equarent_review_form] shortcode, no prefill token is
		// passed, so recover it from that link (?equarent_review=<token>) and prefill the form; this makes
		// both surfaces work when opened from the link.
		if ( '' === $token ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display gated by a signed token, not a form submission.
			$equarent_rtok = isset( $_GET['equarent_review'] ) ? sanitize_text_field( wp_unslash( $_GET['equarent_review'] ) ) : '';
			$equarent_rref = '' !== $equarent_rtok ? EquaRent_Reviews::verify_token( $equarent_rtok ) : '';
			if ( '' !== $equarent_rref ) {
				$token               = $equarent_rtok;
				$equarent_reservation = EquaRent_Reservation::get( $equarent_rref );
				if ( $equarent_reservation ) {
					$equarent_parts = preg_split( '/\s+/', trim( (string) $equarent_reservation->guest_name ) );
					$name           = $equarent_parts ? $equarent_parts[0] : '';
					$dates          = trim( (string) $equarent_reservation->checkin . ' – ' . (string) $equarent_reservation->checkout, ' –' );
				}
			}
		}
		// Still no valid token (form placed on a public page, opened without the link) — show guidance
		// instead of a form that would reject every submission.
		if ( '' === $token ) {
			return '<div class="equarent-review-collect">'
				. self::heading( __( 'Leave a review', 'equarent' ) )
				. '<p class="equarent-muted">' . esc_html__( 'Reviews are collected through the personal link we email you after your stay.', 'equarent' ) . '</p>'
				. '</div>';
		}
		$consent = __( 'I consent to my review being published on this website for promotional purposes. I have been informed of the privacy policy and I have a right to access, amend and delete this published review on simple request to the site owner.', 'equarent' );

		$out  = '<div class="equarent-review-collect">';
		$out .= self::heading( __( 'Leave a review', 'equarent' ) );
		$out .= '<form class="equarent-review-form" data-equarent-review="1">';
		if ( '' !== $dates ) {
			$out .= '<p class="equarent-muted">' . esc_html__( 'Your stay', 'equarent' ) . ' : ' . esc_html( $dates ) . '</p>';
		}
		$out .= '<label class="equarent-book__field"><span>' . esc_html__( 'Rating', 'equarent' ) . '</span>' . self::stars_input() . '</label>';
		$out .= '<div class="equarent-book__row">';
		$out .= '<label class="equarent-book__field"><span>' . esc_html__( 'First name', 'equarent' ) . '</span><input type="text" name="name" value="' . esc_attr( $name ) . '" /></label>';
		$out .= '<label class="equarent-book__field"><span>' . esc_html__( 'Title', 'equarent' ) . '</span><input type="text" name="title" /></label>';
		$out .= '</div>';
		$out .= '<label class="equarent-review-form__check"><input type="checkbox" name="show_name" value="1" checked /> ' . esc_html__( 'Show my first name in my review', 'equarent' ) . '</label>';
		$out .= '<label class="equarent-book__field equarent-book__field--wide"><span>' . esc_html__( 'Your review', 'equarent' ) . '</span><textarea name="body" rows="4"></textarea></label>';
		$out .= '<label class="equarent-review-form__check equarent-review-form__consent"><input type="checkbox" name="consent" value="1" required /> <span>' . esc_html( $consent ) . '</span></label>';
		// Honeypot (hidden from humans).
		$out .= '<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off" /></label></div>';
		$out .= '<input type="hidden" name="ref" value="' . esc_attr( $token ) . '" data-equarent-review-ref />';
		$out .= '<p class="equarent-review-form__actions"><button type="submit" class="equarent-btn equarent-btn--primary">' . esc_html__( 'Send', 'equarent' ) . '</button> <a class="equarent-btn equarent-review-form__cancel" href="' . esc_url( remove_query_arg( 'equarent_review' ) ) . '">' . esc_html__( 'Cancel', 'equarent' ) . '</a> <span class="equarent-review-form__status" role="status" aria-live="polite"></span></p>';
		$out .= '</form></div>';
		return $out;
	}

	public static function render_location( $params, $context ) {
		$l   = $context['listing'];
		$out = self::heading( __( 'Where you will be', 'equarent' ) );
		$has = false;
		if ( '' !== trim( (string) $l->commune ) ) {
			$out .= '<p class="equarent-lead">' . esc_html( $l->commune ) . '</p>';
			$has  = true;
		}
		if ( (int) $l->address_public && '' !== trim( (string) $l->address ) ) {
			$out .= '<p class="equarent-muted">' . esc_html( $l->address ) . '</p>';
			$has  = true;
		}
		$lat = (float) $l->latitude;
		$lng = (float) $l->longitude;
		if ( 0.0 !== $lat || 0.0 !== $lng ) {
			// Click-to-load (GDPR): nothing is requested from OpenStreetMap until the visitor opts in.
			$out .= '<div class="equarent-map" data-equarent-map="1" data-lat="' . esc_attr( (string) $lat ) . '" data-lng="' . esc_attr( (string) $lng ) . '">';
			$out .= '<button type="button" class="equarent-btn equarent-map__load">' . esc_html__( 'Load the map', 'equarent' ) . '</button>';
			$out .= '<p class="equarent-map__hint">' . esc_html__( 'The map is loaded from OpenStreetMap only when you click.', 'equarent' ) . '</p>';
			$out .= '</div>';
			$has  = true;
		}
		return $has ? $out : '';
	}

	public static function render_rules( $params, $context ) {
		$l     = $context['listing'];
		$items = array();
		if ( '' !== trim( (string) $l->checkin_from ) ) {
			/* translators: %s: time, e.g. 16:00. */
			$items[] = sprintf( __( 'Check-in from %s', 'equarent' ), $l->checkin_from );
		}
		if ( '' !== trim( (string) $l->checkout_until ) ) {
			/* translators: %s: time, e.g. 11:00. */
			$items[] = sprintf( __( 'Check-out by %s', 'equarent' ), $l->checkout_until );
		}
		$pets = array(
			'no'         => __( 'Pets are not allowed', 'equarent' ),
			'on_request' => __( 'Pets on request', 'equarent' ),
			'yes'        => __( 'Pets allowed', 'equarent' ),
		);
		if ( isset( $pets[ $l->pets_policy ] ) ) {
			$items[] = $pets[ $l->pets_policy ];
		}
		$out  = self::heading( __( 'Good to know', 'equarent' ) );
		$has  = ! empty( $items ) || '' !== trim( (string) $l->house_rules );
		if ( ! empty( $items ) ) {
			$out .= '<ul class="equarent-rules">';
			foreach ( $items as $item ) {
				$out .= '<li>' . esc_html( $item ) . '</li>';
			}
			$out .= '</ul>';
		}
		if ( '' !== trim( (string) $l->house_rules ) ) {
			$out .= '<div class="equarent-prose">' . wp_kses_post( wpautop( EquaRent_I18n::content( 'listing.house_rules', (string) $l->house_rules ) ) ) . '</div>';
		}
		return $has ? $out : '';
	}

	public static function render_contact( $params, $context ) {
		$l     = $context['listing'];
		$lines = array();
		if ( '' !== trim( (string) $l->contact_name ) ) {
			$lines[] = esc_html( $l->contact_name );
		}
		if ( '' !== trim( (string) $l->contact_phone ) ) {
			$lines[] = '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $l->contact_phone ) ) . '">' . esc_html( $l->contact_phone ) . '</a>';
		}
		if ( is_email( $l->contact_email ) ) {
			$lines[] = '<a href="' . esc_url( 'mailto:' . $l->contact_email ) . '">' . esc_html( $l->contact_email ) . '</a>';
		}
		if ( empty( $lines ) ) {
			return '';
		}
		$out  = self::heading( __( 'Your host', 'equarent' ) );
		$out .= '<p class="equarent-contact">' . implode( '<br />', $lines ) . '</p>';
		return $out;
	}
}
