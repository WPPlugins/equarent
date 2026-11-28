<?php
/**
 * Front site renderer. Renders the rental's public page as an ordered list of sections
 * (the frozen section contract), exposed through the [equarent_site] shortcode.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Front {

	const LAYOUT_OPTION = 'equarent_layout';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_shortcode( 'equarent_site', array( $this, 'shortcode' ) );
		add_shortcode( 'equarent_page', array( $this, 'shortcode_page' ) );
		add_shortcode( 'equarent_legal', array( $this, 'shortcode_legal' ) );
		add_shortcode( 'equarent_language_switcher', array( $this, 'shortcode_language_switcher' ) );
		add_shortcode( 'equarent_reviews', array( $this, 'shortcode_reviews' ) );
		add_shortcode( 'equarent_reviews_list', array( $this, 'shortcode_reviews_list' ) );
		add_shortcode( 'equarent_review_form', array( $this, 'shortcode_review_form' ) );
	}

	/**
	 * Localises the front script (REST URL + UI strings). Runs once per request, but ONLY once the
	 * script is registered: a page builder (e.g. Kubio) may render the page content during an early
	 * pass, before wp_enqueue_scripts, which would otherwise call this on an unregistered handle,
	 * silently drop the data, and leave window.equarentSite undefined (dead calendar + booking form).
	 * Guarding on 'registered' lets register_assets() attach it at the canonical time instead.
	 */
	public static function localize() {
		static $done = false;
		if ( $done || ! wp_script_is( 'equarent-site', 'registered' ) ) {
			return;
		}
		// Payment policy for the booking button label: "Book and pay" only when online full payment is
		// actually active (mode 'full' AND a Stripe key is stored); otherwise the stay is a request → "Book".
		$equarent_pricing = class_exists( 'EquaRent_Rates' ) ? EquaRent_Rates::settings_normalized() : array();
		$equarent_pay     = ( isset( $equarent_pricing['payment_mode'] ) && 'full' === $equarent_pricing['payment_mode'] )
			&& class_exists( 'EquaRent_Stripe' ) && EquaRent_Stripe::is_configured();
		// Free cancellation: an explicit on/off flag kept separate from the day count, so "on with 0 days"
		// (free cancellation right up to the check-in day) is distinct from "off" — the front computes the
		// deadline date from the chosen check-in (check-in minus N days) and shows it with the price.
		$equarent_free_cancel      = ! empty( $equarent_pricing['free_cancellation'] );
		$equarent_free_cancel_days = isset( $equarent_pricing['free_cancellation_days'] ) ? (int) $equarent_pricing['free_cancellation_days'] : 0;

		wp_localize_script(
			'equarent-site',
			'equarentSite',
			array(
				'rest'                 => esc_url_raw( rest_url( 'equarent/v1/' ) ),
				'locale'               => class_exists( 'EquaRent_I18n' ) ? (string) EquaRent_I18n::current_language() : 'en',
				'pay'                  => (bool) $equarent_pay,
				'freeCancellation'     => (bool) $equarent_free_cancel,
				'freeCancellationDays' => $equarent_free_cancel_days,
				'i18n' => array(
					'quoteError'        => __( 'Please choose valid dates.', 'equarent' ),
					'minNights'         => __( 'The minimum stay is not met for these dates.', 'equarent' ),
					'unavailable'       => __( 'Sorry, those dates are no longer available.', 'equarent' ),
					'contact'           => __( 'Please enter your name and a valid email.', 'equarent' ),
					'total'             => __( 'Total', 'equarent' ),
					'book'              => __( 'Book', 'equarent' ),
					'bookAndPay'        => __( 'Book and pay', 'equarent' ),
					/* translators: %s: the date until which a free cancellation is possible. */
					'freeCancellation'  => __( 'Free cancellation until %s', 'equarent' ),
					'checkAvailability' => __( 'Check availability', 'equarent' ),
					'booked'            => __( 'Thank you! Your booking reference is', 'equarent' ),
					'pending'           => __( 'We have recorded your request and will be in touch shortly.', 'equarent' ),
					'genericError'      => __( 'Something went wrong. Please try again.', 'equarent' ),
					'reviewThanks'      => __( 'Thank you! Your review will appear once approved.', 'equarent' ),
					'reviewError'       => __( 'Please add your name, a rating and a few words.', 'equarent' ),
					'reviewConsent'     => __( 'Please tick the consent box to publish your review.', 'equarent' ),
					'consent'           => __( 'Please accept the data-processing consent to continue.', 'equarent' ),
					'terms'             => __( 'Please accept the booking and rental conditions to continue.', 'equarent' ),
					'close'             => __( 'Close', 'equarent' ),
					'previous'          => __( 'Previous', 'equarent' ),
					'next'              => __( 'Next', 'equarent' ),
					'map'               => __( 'Map', 'equarent' ),
				),
			)
		);
		$done = true;
	}

	/** Renders one section type inside a lightweight embed wrapper (for shortcodes). */
	private function embed_section( $type ) {
		if ( ! EquaRent_Sections::has( $type ) ) {
			return '';
		}
		wp_enqueue_style( 'equarent-site' );
		wp_enqueue_script( 'equarent-site' );
		self::localize();
		$html = EquaRent_Sections::render( array( 'type' => $type ), self::context() );
		if ( '' === $html ) {
			return '';
		}
		return '<div class="equarent-site equarent-site--embed" data-equarent-ambiance="' . esc_attr( self::ambiance() ) . '" style="' . esc_attr( self::palette_vars( self::appearance() ) ) . '">' . $html . '</div>';
	}

	/** [equarent_reviews] — the auto-scrolling reviews preview band. */
	public function shortcode_reviews( $atts ) {
		return $this->embed_section( 'reviews' );
	}

	/** [equarent_reviews_list] — the full, paginated reviews list. */
	public function shortcode_reviews_list( $atts ) {
		return $this->embed_section( 'reviews_list' );
	}

	/** [equarent_review_form] — the review collection form. */
	public function shortcode_review_form( $atts ) {
		return $this->embed_section( 'review_form' );
	}

	/** [equarent_page slug="rooms"] — render a single page's sections anywhere. */
	public function shortcode_page( $atts ) {
		$atts = shortcode_atts( array( 'slug' => '' ), is_array( $atts ) ? $atts : array(), 'equarent_page' );
		$slug = sanitize_title( $atts['slug'] );
		if ( '' === $slug ) {
			return '';
		}
		$context = self::context();
		if ( '' === trim( (string) $context['listing']->name ) ) {
			return '';
		}
		foreach ( self::structure()['pages'] as $page ) {
			if ( $page['slug'] === $slug ) {
				wp_enqueue_style( 'equarent-site' );
				wp_enqueue_script( 'equarent-site' );
				$out = '<div class="equarent-site equarent-site--embed" data-equarent-ambiance="' . esc_attr( self::ambiance() ) . '">';
				foreach ( $page['sections'] as $entry ) {
					$out .= EquaRent_Sections::render( self::section_instance( $entry ), $context );
				}
				return $out . '</div>';
			}
		}
		return '';
	}

	/** Normalise a stored section entry (plain type string, or { type, params }) to a render instance. */
	private static function section_instance( $entry ) {
		if ( is_array( $entry ) ) {
			$type = isset( $entry['type'] ) ? sanitize_key( $entry['type'] ) : '';
			return array(
				'type'   => $type,
				'params' => isset( $entry['params'] ) ? EquaRent_Sections::sanitize_params( $type, $entry['params'] ) : array(),
			);
		}
		return array( 'type' => sanitize_key( $entry ), 'params' => array() );
	}

	const STRUCTURE_OPTION = 'equarent_structure';

	/** The site structure: { pages:[{id,title,slug,sections[]}], menu:[{kind,label,target}] }. */
	public static function structure() {
		$saved = get_option( self::STRUCTURE_OPTION );
		if ( is_array( $saved ) && ! empty( $saved['pages'] ) && is_array( $saved['pages'] ) ) {
			return self::sanitize_structure( $saved );
		}
		return self::default_structure();
	}

	/** Default structure: one "Home" page carrying the current layout, no menu (= legacy behaviour). */
	public static function default_structure() {
		$sections = array();
		foreach ( self::layout() as $instance ) {
			$sections[] = $instance['type'];
		}
		return array(
			'pages' => array(
				array(
					'id'       => 'home',
					'title'    => __( 'Home', 'equarent' ),
					'slug'     => 'home',
					'sections' => $sections,
				),
			),
			'menu'  => array(),
		);
	}

	/** Validate a structure array (drop unknown section types, enforce slugs/kinds). */
	public static function sanitize_structure( $raw ) {
		$pages = array();
		$seen  = array();
		foreach ( (array) ( isset( $raw['pages'] ) ? $raw['pages'] : array() ) as $i => $page ) {
			if ( ! is_array( $page ) ) {
				continue;
			}
			$title = isset( $page['title'] ) ? sanitize_text_field( $page['title'] ) : '';
			$slug  = sanitize_title( isset( $page['slug'] ) && '' !== $page['slug'] ? $page['slug'] : $title );
			if ( '' === $slug ) {
				$slug = 'page-' . ( $i + 1 );
			}
			while ( in_array( $slug, $seen, true ) ) {
				$slug .= '-x';
			}
			$seen[]   = $slug;
			$sections = array();
			foreach ( (array) ( isset( $page['sections'] ) ? $page['sections'] : array() ) as $entry ) {
				$type   = sanitize_key( is_array( $entry ) ? ( isset( $entry['type'] ) ? $entry['type'] : '' ) : $entry );
				$params = ( is_array( $entry ) && isset( $entry['params'] ) ) ? EquaRent_Sections::sanitize_params( $type, $entry['params'] ) : array();
				if ( ! EquaRent_Sections::has( $type ) ) {
					continue;
				}
				// Param-less types stay plain strings; primitives keep their clean params.
				$sections[] = empty( $params ) ? $type : array( 'type' => $type, 'params' => $params );
			}
			$pages[] = array(
				'id'       => $slug,
				'title'    => '' !== $title ? $title : $slug,
				'slug'     => $slug,
				'sections' => $sections,
			);
		}
		if ( empty( $pages ) ) {
			return self::default_structure();
		}
		$menu = array();
		foreach ( (array) ( isset( $raw['menu'] ) ? $raw['menu'] : array() ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$kind  = ( isset( $item['kind'] ) && 'url' === $item['kind'] ) ? 'url' : 'page';
			$label = isset( $item['label'] ) ? sanitize_text_field( $item['label'] ) : '';
			$target = isset( $item['target'] ) ? (string) $item['target'] : '';
			$target = 'url' === $kind ? esc_url_raw( $target ) : sanitize_title( $target );
			if ( '' === $label || '' === $target ) {
				continue;
			}
			$menu[] = array(
				'kind'   => $kind,
				'label'  => $label,
				'target' => $target,
			);
		}
		return array(
			'pages' => $pages,
			'menu'  => $menu,
		);
	}

	public function register_assets() {
		wp_register_style( 'equarent-site', EQUARENT_URL . 'assets/css/equarent-site.css', array(), equarent_asset_ver( 'assets/css/equarent-site.css' ) );
		wp_register_script( 'equarent-site', EQUARENT_URL . 'assets/js/equarent-site.js', array(), equarent_asset_ver( 'assets/js/equarent-site.js' ), true );
		// Attach the config here, at the canonical wp_enqueue_scripts time, so window.equarentSite is
		// defined whenever the script prints — even if the content was rendered during an earlier pass.
		self::localize();
	}

	/** Shortcode entry point. */
	public function shortcode( $atts ) {
		return $this->render_site();
	}

	/** Render the whole site into the .equarent-site wrapper. */
	public function render_site() {
		$context = self::context();
		if ( '' === trim( (string) $context['listing']->name ) ) {
			// Nothing configured yet: render nothing on the front rather than an empty shell.
			return '';
		}
		wp_enqueue_style( 'equarent-site' );
		wp_enqueue_script( 'equarent-site' );
		self::localize();

		$appearance = self::appearance();
		$vars       = self::palette_vars( $appearance );
		$style      = '' !== $vars ? ' style="' . esc_attr( $vars ) . '"' : '';

		$structure = self::structure();
		$html      = '<div class="equarent-site" data-equarent-ambiance="' . esc_attr( self::ambiance() ) . '"' . $style . '>';
		$html     .= self::render_header( $appearance, $context, $structure['menu'] );

		// Legal-page route: ?equarent_legal=<slug> shows just that page inside the site chrome.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display routing by public slug, like a permalink.
		$legal_slug = isset( $_GET['equarent_legal'] ) ? sanitize_title( wp_unslash( $_GET['equarent_legal'] ) ) : '';
		$legal_page = '' !== $legal_slug ? EquaRent_Legal::get( $legal_slug ) : null;

		// Review-request route: ?equarent_review=<token> shows a prefilled review form.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display routing by a signed token (verified below).
		$review_token = isset( $_GET['equarent_review'] ) ? sanitize_text_field( wp_unslash( $_GET['equarent_review'] ) ) : '';
		$review_ref   = '' !== $review_token ? EquaRent_Reviews::verify_token( $review_token ) : '';

		if ( '' !== $review_ref ) {
			$reservation = EquaRent_Reservation::get( $review_ref );
			$first       = '';
			$dates       = '';
			if ( $reservation ) {
				$parts = preg_split( '/\s+/', trim( (string) $reservation->guest_name ) );
				$first = $parts ? $parts[0] : '';
				$dates = trim( (string) $reservation->checkin . ' – ' . (string) $reservation->checkout, ' –' );
			}
			$html .= '<div class="equarent-site__page">' . EquaRent_Sections::render_review_form( array(), $context, array( 'name' => $first, 'token' => $review_token, 'dates' => $dates ) ) . '</div>';
		} elseif ( $legal_page ) {
			$html .= self::render_legal_body( $legal_page );
		} else {
			foreach ( $structure['pages'] as $page ) {
				$html .= '<div class="equarent-site__page" id="equarent-page-' . esc_attr( $page['slug'] ) . '">';
				foreach ( $page['sections'] as $entry ) {
					$html .= EquaRent_Sections::render( self::section_instance( $entry ), $context );
				}
				$html .= '</div>';
			}
		}
		$html .= self::render_footer( $appearance, $context );
		$html .= '</div>';
		return $html;
	}

	/** Render a single legal page body (title + sanitised HTML + back link) inside the site. */
	private static function render_legal_body( $page ) {
		$loc  = EquaRent_Legal::localized( $page );
		$back = remove_query_arg( 'equarent_legal' );
		$html = '<div class="equarent-site__page equarent-legal" id="equarent-legal-' . esc_attr( $page['slug'] ) . '">';
		$html .= '<div class="equarent-legal__inner">';
		if ( '' !== trim( (string) $loc['title'] ) ) {
			$html .= '<h1 class="equarent-legal__title">' . esc_html( $loc['title'] ) . '</h1>';
		}
		$html .= '<div class="equarent-legal__content">' . wp_kses_post( $loc['content'] ) . '</div>';
		$html .= '<p class="equarent-legal__back"><a href="' . esc_url( $back ) . '">&larr; ' . esc_html__( 'Back', 'equarent' ) . '</a></p>';
		$html .= '</div></div>';
		return $html;
	}

	/** [equarent_legal slug="…"] — embed one legal page's content anywhere. */
	public function shortcode_legal( $atts ) {
		$atts = shortcode_atts( array( 'slug' => '' ), $atts, 'equarent_legal' );
		$page = EquaRent_Legal::get( (string) $atts['slug'] );
		if ( ! $page ) {
			return '';
		}
		wp_enqueue_style( 'equarent-site' );
		$loc  = EquaRent_Legal::localized( $page );
		$html = '<div class="equarent-site equarent-site--embed equarent-legal" data-equarent-ambiance="' . esc_attr( self::ambiance() ) . '">';
		$html .= '<div class="equarent-legal__inner">';
		if ( '' !== trim( (string) $loc['title'] ) ) {
			$html .= '<h1 class="equarent-legal__title">' . esc_html( $loc['title'] ) . '</h1>';
		}
		$html .= '<div class="equarent-legal__content">' . wp_kses_post( $loc['content'] ) . '</div>';
		$html .= '</div></div>';
		return $html;
	}

	/** Build the nav markup from a menu array ([ {kind:'page'|'url', label, target} ]). */
	private static function render_nav( $menu ) {
		if ( empty( $menu ) || ! is_array( $menu ) ) {
			return '';
		}
		$items = '';
		foreach ( $menu as $item ) {
			$label = isset( $item['label'] ) ? (string) $item['label'] : '';
			if ( '' === trim( $label ) ) {
				continue;
			}
			$kind   = isset( $item['kind'] ) ? $item['kind'] : 'page';
			$target = isset( $item['target'] ) ? (string) $item['target'] : '';
			if ( 'url' === $kind ) {
				$href = esc_url( $target );
				if ( '' === $href ) {
					continue;
				}
				$items .= '<a class="equarent-site__navlink" href="' . $href . '">' . esc_html( $label ) . '</a>';
			} else {
				$items .= '<a class="equarent-site__navlink" href="#equarent-page-' . esc_attr( sanitize_title( $target ) ) . '">' . esc_html( $label ) . '</a>';
			}
		}
		return '' === $items ? '' : '<nav class="equarent-site__nav">' . $items . '</nav>';
	}

	/** Site header: logo or name + nav + a booking link. */
	private static function render_header( $appearance, $context, $menu = array() ) {
		$name = EquaRent_I18n::content( 'listing.name', (string) $context['listing']->name );
		$brand = '';
		if ( (int) $appearance['logo_id'] > 0 ) {
			$img = wp_get_attachment_image( (int) $appearance['logo_id'], 'medium', false, array( 'class' => 'equarent-site__logo', 'alt' => $name ) );
			if ( $img ) {
				$brand = $img;
			}
		}
		if ( '' === $brand ) {
			$brand = '<span class="equarent-site__brandname">' . esc_html( $name ) . '</span>';
		}
		$out  = '<header class="equarent-site__header"><div class="equarent-site__header-inner">';
		$out .= '<a class="equarent-site__brand" href="#top">' . $brand . '</a>';
		$out .= self::render_nav( $menu );
		$out .= self::render_switcher();
		$out .= '<a class="equarent-btn equarent-btn--primary equarent-site__book" href="#equarent-section-booking">' . esc_html__( 'Book', 'equarent' ) . '</a>';
		$out .= '</div></header>';
		return $out;
	}

	/** Language switcher markup (empty when fewer than two active languages). */
	public static function render_switcher() {
		if ( ! class_exists( 'EquaRent_I18n' ) ) {
			return '';
		}
		$active = EquaRent_I18n::active();
		if ( count( $active ) < 2 ) {
			return '';
		}
		$current = EquaRent_I18n::current_language();
		$items   = '';
		foreach ( $active as $l ) {
			$short = strtoupper( substr( $l['code'], 0, 2 ) );
			if ( $l['code'] === $current ) {
				$items .= '<li class="equarent-langsw__item"><span class="equarent-langsw__current" aria-current="true" title="' . esc_attr( $l['label'] ) . '">' . esc_html( $short ) . '</span></li>';
			} else {
				$href   = esc_url( add_query_arg( 'equarent_lang', $l['code'] ) );
				$items .= '<li class="equarent-langsw__item"><a class="equarent-langsw__link" hreflang="' . esc_attr( $l['code'] ) . '" href="' . $href . '" title="' . esc_attr( $l['label'] ) . '">' . esc_html( $short ) . '</a></li>';
			}
		}
		return '<nav class="equarent-site__langsw equarent-langsw" aria-label="' . esc_attr__( 'Language', 'equarent' ) . '"><ul class="equarent-langsw__list">' . $items . '</ul></nav>';
	}

	/** [equarent_language_switcher] — the language switcher for any page. */
	public function shortcode_language_switcher( $atts ) {
		$sw = self::render_switcher();
		if ( '' === $sw ) {
			return '';
		}
		wp_enqueue_style( 'equarent-site' );
		return '<div class="equarent-site equarent-site--embed">' . $sw . '</div>';
	}

	/** Site footer: contact line, socials, registration/commune. */
	private static function render_footer( $appearance, $context ) {
		$l   = $context['listing'];
		$out = '<footer class="equarent-site__footer"><div class="equarent-site__footer-inner">';
		$out .= EquaRent_Footer::render();
		if ( '' !== trim( (string) $appearance['footer_text'] ) ) {
			$out .= '<p class="equarent-site__footer-text">' . esc_html( EquaRent_I18n::content( 'appearance.footer_text', (string) $appearance['footer_text'] ) ) . '</p>';
		}
		$socials = is_array( $appearance['social'] ) ? $appearance['social'] : array();
		$links   = array();
		foreach ( $socials as $network => $url ) {
			$url = esc_url( $url );
			if ( '' !== $url ) {
				$links[] = '<a href="' . $url . '" rel="noopener noreferrer" target="_blank">' . esc_html( ucfirst( $network ) ) . '</a>';
			}
		}
		if ( ! empty( $links ) ) {
			$out .= '<p class="equarent-site__social">' . implode( ' · ', $links ) . '</p>';
		}
		$meta = array_filter( array( (string) $l->commune, '' !== trim( (string) $l->registration_number ) ? $l->registration_number : '' ) );
		if ( ! empty( $meta ) ) {
			$out .= '<p class="equarent-site__meta">' . esc_html( implode( ' — ', $meta ) ) . '</p>';
		}
		$out .= '</div></footer>';
		return $out;
	}

	/** Permalink of the page that hosts [equarent_site] (for emails/links), cached. */
	public static function site_url() {
		$cached = get_transient( 'equarent_site_url' );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}
		$url   = home_url( '/' );
		$found = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				'numberposts'    => 1,
				'fields'         => 'ids',
				's'              => '[equarent_site',
			)
		);
		foreach ( $found as $pid ) {
			if ( has_shortcode( (string) get_post_field( 'post_content', $pid ), 'equarent_site' ) ) {
				$url = (string) get_permalink( $pid );
				break;
			}
		}
		set_transient( 'equarent_site_url', $url, HOUR_IN_SECONDS );
		return $url;
	}

	/** Shared data handed to every section. */
	public static function context() {
		$listing    = EquaRent_Listing::get();
		$appearance = self::appearance();
		$mode       = in_array( $appearance['gallery_mode'], self::gallery_modes(), true ) ? $appearance['gallery_mode'] : 'grid';
		return array(
			'listing'      => $listing,
			'amenities'    => EquaRent_Amenities::selection_for( $listing ),
			'settings'     => EquaRent_Rates::settings_normalized(),
			'gallery'      => EquaRent_Listing::gallery_ids( $listing ),
			'gallery_mode' => $mode,
			'reviews_mode' => in_array( $appearance['reviews_mode'], self::reviews_modes(), true ) ? $appearance['reviews_mode'] : 'cards',
		);
	}

	/** Appearance settings with defaults. */
	public static function appearance() {
		$a = get_option( 'equarent_appearance', array() );
		$a = is_array( $a ) ? $a : array();
		return wp_parse_args(
			$a,
			array(
				'ambiance'     => 'signature',
				'accent'       => '',
				'deep'         => '',
				'logo_id'      => 0,
				'footer_text'  => '',
				'social'       => array(),
				'gallery_mode' => 'grid',
				'reviews_mode' => 'cards',
			)
		);
	}

	/** Allowed reviews display modes. */
	public static function reviews_modes() {
		return array( 'cards', 'list', 'carousel' );
	}

	/**
	 * Allowed ambiance keys. Only the signature palette is bundled; the owner personalises the look
	 * through the accent/deep colour pickers and logo.
	 */
	public static function ambiances() {
		return array( 'signature' );
	}

	/** Each ambiance's palette (accent, deep, sky). Drives the front colours. */
	public static function ambiance_palettes() {
		return array(
			'signature' => array( 'accent' => '#1981de', 'deep' => '#0c3a66', 'sky' => '#34bfff' ),
		);
	}

	/**
	 * Inline CSS custom properties for the current appearance: the ambiance palette,
	 * with the accent/deep overridden only when the owner set a valid custom colour.
	 *
	 * @param array $appearance Appearance settings.
	 * @return string
	 */
	public static function palette_vars( $appearance ) {
		$palettes = self::ambiance_palettes();
		$amb      = self::ambiance();
		$pal      = isset( $palettes[ $amb ] ) ? $palettes[ $amb ] : $palettes['signature'];
		$accent   = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $appearance['accent'] ) ? $appearance['accent'] : $pal['accent'];
		$deep     = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $appearance['deep'] ) ? $appearance['deep'] : $pal['deep'];
		return '--equarent-accent:' . $accent . ';--equarent-blue:' . $accent . ';--equarent-navy:' . $deep . ';--equarent-sky:' . $pal['sky'] . ';';
	}

	/** The ambiance palette resolved for a given appearance (accent/deep effective colours). */
	public static function resolved_colors( $appearance ) {
		$palettes = self::ambiance_palettes();
		$amb      = self::ambiance();
		$pal      = isset( $palettes[ $amb ] ) ? $palettes[ $amb ] : $palettes['signature'];
		return array(
			'accent' => preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $appearance['accent'] ) ? $appearance['accent'] : $pal['accent'],
			'deep'   => preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $appearance['deep'] ) ? $appearance['deep'] : $pal['deep'],
		);
	}

	/** Allowed gallery display modes. */
	public static function gallery_modes() {
		return array( 'grid', 'masonry', 'mosaic', 'carousel', 'fade' );
	}

	/** The current ambiance key. */
	public static function ambiance() {
		$a   = self::appearance();
		$amb = sanitize_key( $a['ambiance'] );
		return in_array( $amb, self::ambiances(), true ) ? $amb : 'signature';
	}

	/** The saved layout (validated against known section types) or the default layout. */
	public static function layout() {
		$saved = get_option( self::LAYOUT_OPTION );
		if ( is_array( $saved ) && ! empty( $saved ) ) {
			$valid = array();
			foreach ( $saved as $instance ) {
				if ( is_array( $instance ) && isset( $instance['type'] ) && EquaRent_Sections::has( $instance['type'] ) ) {
					$valid[] = array(
						'type'   => sanitize_key( $instance['type'] ),
						'params' => isset( $instance['params'] ) && is_array( $instance['params'] ) ? $instance['params'] : array(),
					);
				}
			}
			if ( ! empty( $valid ) ) {
				return $valid;
			}
		}
		return self::default_layout();
	}

	/** Default ordering, derived from the sections the property can fill. */
	public static function default_layout() {
		$layout = array();
		foreach ( array( 'hero', 'gallery', 'facts', 'about', 'amenities', 'booking', 'reviews', 'location', 'rules', 'contact' ) as $type ) {
			$layout[] = array(
				'type'   => $type,
				'params' => array(),
			);
		}
		return $layout;
	}
}
