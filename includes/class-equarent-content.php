<?php
/**
 * EquaSuite content connector — the ONLY EquaRent-side code that wires the
 * embeddable content client (shared class `EquaSuite_Content_Client`, bundled
 * under client/). It displays the EquaSuite admin banner and the "EquaSuite"
 * showcase page, loaded over HTTPS from marketing.equadev.fr. Kept isolated in
 * this one class so the wiring stays identical to the other EquaSuite plugins.
 *
 * Boundaries (per the content-consumer contract):
 *   - HTTPS only; standalone; needs no other plugin to be installed.
 *   - Never tracks the user; it transmits only an opaque content-set key naming
 *     which content set the server should return.
 *   - Server absent / opted-out / timeout ⇒ banner shows nothing, showcase shows
 *     the local gettext fallback. A permanent, legitimate state, never an error.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

class EquaRent_Content {

	/** Host product id (naming which content set the server should return). */
	const PRODUCT = 'equarent';

	/**
	 * Wires the content connector. Filters are registered unconditionally because
	 * the content client's REST proxy runs outside is_admin(); the UI hooks are admin-only.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'equasuite_cc_optin', array( __CLASS__, 'filter_optin' ), 10, 2 );
		add_filter( 'equasuite_cc_fallback_text', array( __CLASS__, 'filter_fallback_text' ), 10, 2 );
		add_filter( 'equasuite_cc_capability', array( __CLASS__, 'filter_capability' ) );

		if ( is_admin() ) {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
			add_action( 'admin_menu', array( __CLASS__, 'register_showcase_menu' ), 99 );
			add_action( 'admin_notices', array( __CLASS__, 'render_bars' ) );
			add_action( 'admin_post_equarent_settings_content', array( __CLASS__, 'h_settings_content' ) );
			add_action( 'admin_post_equarent_content_optin_enable', array( __CLASS__, 'h_content_enable' ) );
			add_action( 'wp_ajax_equarent_dismiss_content_banner', array( __CLASS__, 'ajax_dismiss_content_banner' ) );
			add_action( 'wp_ajax_equarent_dismiss_incite', array( __CLASS__, 'ajax_dismiss_incite' ) );
		}
	}

	/* ---------------------------------------------------------------------- */
	/* Content client host-integration points (filters).                              */
	/* ---------------------------------------------------------------------- */

	/**
	 * Opt-in for EquaRent's own product — reads the owner setting (default off).
	 *
	 * @param bool   $optin      Incoming value.
	 * @param string $product_id Product being rendered.
	 * @return bool
	 */
	public static function filter_optin( $optin, $product_id ) {
		return ( self::PRODUCT === $product_id ) ? EquaRent_Settings::content_optin() : $optin;
	}

	/**
	 * Locally-translated (gettext) showcase fallback for EquaRent's own product.
	 *
	 * @param string $text       Incoming value.
	 * @param string $product_id Product being rendered.
	 * @return string
	 */
	public static function filter_fallback_text( $text, $product_id ) {
		return ( self::PRODUCT === $product_id )
			? __( 'EquaSuite presentation unavailable right now.', 'equarent' )
			: $text;
	}

	/**
	 * Capability gating the content client's local proxy — aligned with EquaRent's own cap.
	 * The content client's proposed default $cap is only a fallback if EQUARENT_CAP is
	 * somehow unavailable.
	 *
	 * @param string $cap Incoming (the content client's proposed capability).
	 * @return string
	 */
	public static function filter_capability( $cap ) {
		return defined( 'EQUARENT_CAP' ) ? EQUARENT_CAP : $cap;
	}

	/* ---------------------------------------------------------------------- */
	/* Content slot resolver (content-set key).                               */
	/* ---------------------------------------------------------------------- */

	/**
	 * The opaque content-set key sent to the content server: only this key travels —
	 * never any identifying data. It names which content set the server should return
	 * and is a display context. Defaults to the product name.
	 *
	 * @return string
	 */
	public static function slot() {
		return (string) apply_filters( 'equarent_content_slot', self::PRODUCT );
	}

	/* ---------------------------------------------------------------------- */
	/* Assets + banners + showcase.                                           */
	/* ---------------------------------------------------------------------- */

	/**
	 * Enqueues the content client assets on EquaRent admin screens.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( false !== strpos( (string) $hook, 'equarent' ) && class_exists( 'EquaSuite_Content_Client' ) ) {
			EquaSuite_Content_Client::enqueue();
		}
	}

	/**
	 * Prints the admin bars at the top of EquaRent screens: the server content
	 * banner when the opt-in is ON, or the local welcome banner when it is OFF.
	 * Restricted to EquaRent screens so it never leaks onto other admin pages.
	 *
	 * @return void
	 */
	public static function render_bars() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, 'equarent' ) ) {
			return;
		}
		self::welcome_banner();
		self::admin_banner();
	}

	/**
	 * Echoes the EquaSuite server banner — but ONLY once the content opt-in is ON.
	 * While it is OFF the content client paints nothing; the local welcome banner takes that
	 * place instead. Admin only, never on the front.
	 *
	 * The banner carries a permanent per-user "Hide" control (nonce + capability);
	 * once hidden it never reappears for that user and the content client is no longer asked
	 * to fetch.
	 *
	 * @return void
	 */
	public static function admin_banner() {
		if ( ! EquaRent_Settings::content_optin() ) {
			return; // OFF → the welcome banner handles this slot.
		}
		if ( get_user_meta( get_current_user_id(), 'equarent_content_banner_dismissed', true ) ) {
			return; // permanently hidden by this user.
		}
		if ( ! class_exists( 'EquaSuite_Content_Client' ) ) {
			return;
		}
		$banner = EquaSuite_Content_Client::render_banner(
			array(
				'product_id' => self::PRODUCT,
				'slot'       => self::slot(),
				'locale'     => get_user_locale(),
			)
		);

		echo '<div class="equarent-contentbar">';
		echo wp_kses_post( $banner );
		printf(
			'<button type="button" class="equarent-contentbar__hide button-link" data-equarent-cbdismiss="%s" data-nonce="%s">%s</button>',
			esc_url( admin_url( 'admin-ajax.php' ) ),
			esc_attr( wp_create_nonce( 'equarent_dismiss_content_banner' ) ),
			esc_html__( 'Hide', 'equarent' )
		);
		echo '</div>'; // .equarent-contentbar
		// The per-user "Hide" behaviour is a delegated listener in the enqueued admin script
		// (assets/js/equarent-admin.js, initBannerDismiss); no inline script is printed here.
	}

	/**
	 * Local, no-network WELCOME banner shown while the content opt-in is OFF, in the
	 * slot the (empty) server banner would occupy. It greets the owner and offers a
	 * one-click activation:
	 *   - « Yes »  → posts the opt-in handler with content_optin=1 (one click,
	 *     nonce + capability) → the server content shows, this banner is gone.
	 *   - « Hide » → permanent per-user dismissal, top banner only.
	 * No email is ever collected. All copy is gettext (English source, translatable).
	 * Never contacts any server.
	 *
	 * @param bool $dismissible Render the « Hide » control and honour the permanent
	 *                          per-user dismissal (top banner). False on the showcase
	 *                          body, where the welcome banner IS the page content.
	 * @return void
	 */
	public static function welcome_banner( $dismissible = true ) {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		if ( EquaRent_Settings::content_optin() ) {
			return; // ON → the server banner (admin_banner) takes this slot.
		}
		if ( $dismissible ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( $screen && false !== strpos( (string) $screen->id, 'equarent-suite' ) ) {
				return; // showcase page: its body carries the welcome banner (non-dismissible).
			}
			if ( get_user_meta( get_current_user_id(), 'equarent_incite_dismissed', true ) ) {
				return; // permanently dismissed by this user.
			}
		}

		$text = __( 'Thank you for installing EquaRent. Would you like to display EquaSuite offers and news here?', 'equarent' );
		$yes  = __( 'Yes', 'equarent' );
		$hide = __( 'Hide', 'equarent' );

		echo '<div class="equarent-welcomebar" role="region" aria-label="' . esc_attr( $text ) . '">';
		echo '<span class="equarent-welcomebar__text">' . esc_html( $text ) . '</span>';
		echo '<span class="equarent-welcomebar__note">' . esc_html__( 'If enabled, EquaRent loads news and offers from marketing.equadev.fr, sending the plugin identifier, a content-set key, your admin display language, and — as with any web request — your site URL and IP address. It stays off until you choose Yes, and is revocable anytime in Settings → EquaSuite.', 'equarent' ) . '</span>';
		echo '<form class="equarent-welcomebar__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="equarent_content_optin_enable" />';
		echo '<input type="hidden" name="content_optin" value="1" />';
		wp_nonce_field( 'equarent_content_optin_enable' );
		echo '<button type="submit" class="equarent-welcomebar__yes">' . esc_html( $yes ) . '</button>';
		echo '</form>';

		if ( $dismissible ) {
			printf(
				'<button type="button" class="equarent-welcomebar__hide" data-equarent-dismiss="%s" data-nonce="%s">%s</button>',
				esc_url( admin_url( 'admin-ajax.php' ) ),
				esc_attr( wp_create_nonce( 'equarent_dismiss_incite' ) ),
				esc_html( $hide )
			);
		}

		echo '</div>'; // .equarent-welcomebar
		// The per-user "Hide" behaviour is a delegated listener in the enqueued admin script
		// (assets/js/equarent-admin.js, initBannerDismiss); no inline script is printed here.
	}

	/**
	 * Registers the "EquaSuite" showcase submenu in LAST position (priority 99),
	 * but ONLY while the content opt-in is ON. When OFF the page would only show the
	 * local fallback, so we hide the entry entirely (no dead/empty menu item); the
	 * welcome banner + its "Yes" button are the entry point to enable it.
	 *
	 * @return void
	 */
	public static function register_showcase_menu() {
		if ( ! EquaRent_Settings::content_optin() ) {
			return;
		}
		add_submenu_page(
			'equarent',
			__( 'EquaSuite', 'equarent' ),
			__( 'EquaSuite', 'equarent' ),
			EQUARENT_CAP,
			'equarent-suite',
			array( __CLASS__, 'page_showcase' )
		);
	}

	/**
	 * Renders the "EquaSuite" showcase page.
	 *
	 * @return void
	 */
	public static function page_showcase() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'equarent' ) );
		}
		echo '<div class="wrap equarent-admin">';
		echo '<div class="equarent-admin__head"><img class="equarent-admin__logo" src="' . esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ) . '" alt="EquaRent" width="233" height="56" /></div>';
		echo '<h1 class="equarent-settings-title">' . esc_html__( 'EquaSuite', 'equarent' ) . '</h1>';
		if ( EquaRent_Settings::content_optin() ) {
			if ( class_exists( 'EquaSuite_Content_Client' ) ) {
				$showcase = EquaSuite_Content_Client::render_showcase(
					array(
						'product_id' => self::PRODUCT,
						'slot'       => self::slot(),
						'locale'     => get_user_locale(),
					)
				);
				// render_showcase() returns a fixed, empty container (its content is fetched client-side); every
				// dynamic value in it is already esc_attr()/esc_html()'d. We escape again at output with wp_kses()
				// and an allow-list that keeps the <noscript> fallback (which wp_kses_post() would strip).
				echo wp_kses(
					$showcase,
					array(
						'div'      => array(
							'class'                      => true,
							'aria-hidden'                => true,
							'data-equasuite-cc-kind'     => true,
							'data-equasuite-cc-product'  => true,
							'data-equasuite-cc-slot'     => true,
							'data-equasuite-cc-locale'   => true,
							'data-equasuite-cc-optin'    => true,
							'data-equasuite-cc-fallback' => true,
						),
						'noscript' => array(),
						'p'        => array( 'class' => true ),
					)
				);
			}
		} else {
			// Opt-in OFF: local welcome banner in place of the server showcase (no
			// network, no error). Non-dismissible here — it IS the page content.
			self::welcome_banner( false );
		}
		echo '</div>';
	}

	/* ---------------------------------------------------------------------- */
	/* Opt-in settings handlers (self-contained).                             */
	/* ---------------------------------------------------------------------- */

	/**
	 * Persists the content-server opt-in from the Settings › EquaSuite tab.
	 *
	 * @return void
	 */
	public static function h_settings_content() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_settings_content' );
		EquaRent_Settings::set_content_optin( ! empty( $_POST['content_optin'] ) );
		wp_safe_redirect( admin_url( 'admin.php?page=equarent-settings&tab=equasuite&updated=1' ) );
		exit;
	}

	/**
	 * One-click content opt-in from the invitation banner. The opt-in is enabled only
	 * when the owner presses the banner's « Yes » button (which posts content_optin=1),
	 * then the owner is returned to the page they came from. Nothing is enabled unless
	 * that button is actively pressed — the opt-in stays off until then.
	 *
	 * @return void
	 */
	public static function h_content_enable() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_content_optin_enable' );
		EquaRent_Settings::set_content_optin( ! empty( $_POST['content_optin'] ) );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=equarent-settings&tab=equasuite' ) );
		exit;
	}

	/**
	 * AJAX: remember (per user, server-side) that the server banner was hidden, so
	 * it stays hidden for that user from then on. Nonce + capability protected.
	 *
	 * @return void
	 */
	public static function ajax_dismiss_content_banner() {
		check_ajax_referer( 'equarent_dismiss_content_banner' );
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_send_json_error( array( 'error' => 'forbidden' ), 403 );
		}
		update_user_meta( get_current_user_id(), 'equarent_content_banner_dismissed', 1 );
		wp_send_json_success();
	}

	/**
	 * AJAX: remember (per user, server-side) that the welcome/invitation banner was
	 * dismissed. Nonce + capability protected.
	 *
	 * @return void
	 */
	public static function ajax_dismiss_incite() {
		check_ajax_referer( 'equarent_dismiss_incite' );
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_send_json_error( array( 'error' => 'forbidden' ), 403 );
		}
		update_user_meta( get_current_user_id(), 'equarent_incite_dismissed', 1 );
		wp_send_json_success();
	}
}
