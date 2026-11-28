<?php
/**
 * Front multi-language engine.
 *
 * Three concerns, mirroring the EquaShop model but stored in options (EquaRent is
 * a single-property site — tiny data, no extra tables):
 *
 *   1. Language registry (option equarent_languages): the five native languages
 *      (fr/en/de/es/pt — disableable but never deletable). Exactly one language is
 *      the default (= fallback).
 *   2. Native UI strings: a bundled dictionary (English source => per-language
 *      value) with an override layer (option equarent_strings). Applied on the
 *      FRONT via the gettext/ngettext filters so section renderers keep their
 *      __( …, 'equarent' ) calls untouched; the admin stays English.
 *   3. Per-language CONTENT (option equarent_content_i18n): owner-entered content
 *      (property name, descriptions…) in each front language, with fallback to the
 *      default language then to the base value.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_I18n {

	const OPT_LANGUAGES = 'equarent_languages';
	const OPT_STRINGS   = 'equarent_strings';
	const OPT_CONTENT   = 'equarent_content_i18n';

	/** The five native front languages; always present, each can be enabled or disabled. */
	const NATIVE = array( 'fr', 'en', 'de', 'es', 'pt' );

	/** Runtime cache of the current front language. */
	private static $current = null;

	/* ================================================================ registry */

	/**
	 * Native language native-name labels.
	 *
	 * @return array<string,string>
	 */
	public static function native_labels() {
		return array(
			'fr' => 'Français',
			'en' => 'English',
			'de' => 'Deutsch',
			'es' => 'Español',
			'pt' => 'Português',
		);
	}

	/**
	 * The full registry, defaults-seeded on first read.
	 *
	 * @return array{default:string,languages:array<int,array{code:string,label:string,active:bool,native:bool}>}
	 */
	public static function registry() {
		$raw = get_option( self::OPT_LANGUAGES, array() );
		if ( ! is_array( $raw ) || empty( $raw['languages'] ) || ! is_array( $raw['languages'] ) ) {
			return self::default_registry();
		}
		$langs = array();
		foreach ( $raw['languages'] as $l ) {
			if ( ! is_array( $l ) || empty( $l['code'] ) ) {
				continue;
			}
			$code = self::normalize_code( $l['code'] );
			if ( '' === $code ) {
				continue;
			}
			$langs[ $code ] = array(
				'code'   => $code,
				'label'  => isset( $l['label'] ) && '' !== trim( (string) $l['label'] ) ? (string) $l['label'] : $code,
				'active' => ! empty( $l['active'] ),
				'native' => in_array( $code, self::NATIVE, true ),
			);
		}
		// Guarantee every native language is always present (never deletable).
		foreach ( self::NATIVE as $code ) {
			if ( ! isset( $langs[ $code ] ) ) {
				$labels          = self::native_labels();
				$langs[ $code ] = array(
					'code'   => $code,
					'label'  => $labels[ $code ],
					'active' => false,
					'native' => true,
				);
			}
		}
		$default = isset( $raw['default'] ) ? self::normalize_code( $raw['default'] ) : '';
		if ( ! isset( $langs[ $default ] ) || ! $langs[ $default ]['active'] ) {
			$default = self::first_active_code( $langs );
		}
		// The default is always active.
		if ( isset( $langs[ $default ] ) ) {
			$langs[ $default ]['active'] = true;
		}
		return array(
			'default'   => $default,
			'languages' => array_values( $langs ),
		);
	}

	/**
	 * The seeded default registry: five native languages active, English default.
	 *
	 * @return array
	 */
	private static function default_registry() {
		$labels = self::native_labels();
		$langs  = array();
		foreach ( self::NATIVE as $code ) {
			$langs[] = array(
				'code'   => $code,
				'label'  => $labels[ $code ],
				'active' => true,
				'native' => true,
			);
		}
		return array(
			'default'   => 'en',
			'languages' => $langs,
		);
	}

	/** First active code in a code-keyed map, else 'en'. */
	private static function first_active_code( $langs ) {
		foreach ( $langs as $code => $l ) {
			if ( ! empty( $l['active'] ) ) {
				return $code;
			}
		}
		return 'en';
	}

	/** Persists a registry (languages re-keyed to a plain list). */
	private static function save_registry( $registry ) {
		update_option( self::OPT_LANGUAGES, $registry );
	}

	/** All registered languages (active and inactive), in order. */
	public static function all() {
		return self::registry()['languages'];
	}

	/** Active languages only, in order. */
	public static function active() {
		return array_values(
			array_filter(
				self::all(),
				static function ( $l ) {
					return ! empty( $l['active'] );
				}
			)
		);
	}

	/** Active language codes. */
	public static function active_codes() {
		return array_map(
			static function ( $l ) {
				return $l['code'];
			},
			self::active()
		);
	}

	/** The default / fallback language code. */
	public static function default_code() {
		return self::registry()['default'];
	}

	/** code => label for the active languages. */
	public static function choices() {
		$out = array();
		foreach ( self::active() as $l ) {
			$out[ $l['code'] ] = $l['label'];
		}
		return $out;
	}

	/** Label for a code (falls back to the code). */
	public static function label( $code ) {
		foreach ( self::all() as $l ) {
			if ( $l['code'] === $code ) {
				return $l['label'];
			}
		}
		return (string) $code;
	}

	/** Normalises a language code (2-8 chars, lowercase, [a-z0-9_-]). */
	public static function normalize_code( $code ) {
		$code = strtolower( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $code ) );
		$len  = strlen( $code );
		return ( $len >= 2 && $len <= 8 ) ? $code : '';
	}

	/* ---------------------------------------------------- registry mutations */

	// NOTE: the five native front languages (fr/en/de/es/pt) are always present.
	// registry() seeds the defaults and normalizes the stored 'equarent_languages' option on every read.

	/**
	 * Enables/disables a language. The default language can never be disabled.
	 *
	 * @param string $code   Language code.
	 * @param bool   $active Target state.
	 * @return void
	 */
	public static function set_active( $code, $active ) {
		$code     = self::normalize_code( $code );
		$registry = self::registry();
		if ( $code === $registry['default'] && ! $active ) {
			return; // can't disable the default.
		}
		foreach ( $registry['languages'] as &$l ) {
			if ( $l['code'] === $code ) {
				$l['active'] = (bool) $active;
				break;
			}
		}
		unset( $l );
		self::save_registry( $registry );
	}

	/**
	 * Sets the default/fallback language (which is force-activated).
	 *
	 * @param string $code Language code.
	 * @return void
	 */
	public static function set_default( $code ) {
		$code     = self::normalize_code( $code );
		$registry = self::registry();
		$found    = false;
		foreach ( $registry['languages'] as &$l ) {
			if ( $l['code'] === $code ) {
				$l['active'] = true;
				$found       = true;
				break;
			}
		}
		unset( $l );
		if ( $found ) {
			$registry['default'] = $code;
			self::save_registry( $registry );
		}
	}

	/* ============================================================ UI strings */

	/**
	 * The current front language, resolved once per request.
	 *
	 * Cascade: ?equarent_lang → cookie → WP locale base → default. Each candidate
	 * must be an active registered language.
	 *
	 * @return string
	 */
	public static function current_language() {
		if ( null !== self::$current ) {
			return self::$current;
		}
		$active = self::active_codes();
		$pick   = static function ( $code ) use ( $active ) {
			$code = EquaRent_I18n::normalize_code( $code );
			return ( '' !== $code && in_array( $code, $active, true ) ) ? $code : '';
		};

		$lang = '';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- language selection by public code (like a locale switch); the value is validated against the active languages.
		if ( isset( $_GET['equarent_lang'] ) ) {
			$lang = $pick( sanitize_text_field( wp_unslash( $_GET['equarent_lang'] ) ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( '' === $lang && isset( $_COOKIE['equarent_lang'] ) ) {
			$lang = $pick( sanitize_text_field( wp_unslash( $_COOKIE['equarent_lang'] ) ) );
		}
		if ( '' === $lang ) {
			$lang = $pick( substr( (string) get_locale(), 0, 2 ) );
		}
		if ( '' === $lang ) {
			$lang = self::default_code();
		}
		self::$current = $lang;
		return $lang;
	}

	/** Persists the chosen language in a 30-day cookie (front, on init). */
	public static function maybe_persist_language() {
		if ( is_admin() ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- language selection by public code; validated against active languages below.
		if ( ! isset( $_GET['equarent_lang'] ) ) {
			return;
		}
		$code = self::normalize_code( sanitize_text_field( wp_unslash( $_GET['equarent_lang'] ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( '' === $code || ! in_array( $code, self::active_codes(), true ) ) {
			return;
		}
		$secure = is_ssl();
		setcookie(
			'equarent_lang',
			$code,
			array(
				'expires'  => time() + 30 * DAY_IN_SECONDS,
				'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
				'secure'   => $secure,
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		$_COOKIE['equarent_lang'] = $code;
	}

	/**
	 * Translates an English-source UI string to a language, honouring overrides.
	 *
	 * Resolution: override(lang) → bundled(lang) → override(default) →
	 * bundled(default) → English source.
	 *
	 * @param string $source English source string.
	 * @param string $lang   Target language (defaults to the current one).
	 * @return string
	 */
	public static function t( $source, $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::current_language();
		}
		$default = self::default_code();
		$dict    = self::dict();
		$over    = get_option( self::OPT_STRINGS, array() );
		$over    = is_array( $over ) ? $over : array();

		// 1. override for the requested language.
		if ( isset( $over[ $lang ][ $source ] ) && '' !== $over[ $lang ][ $source ] ) {
			return (string) $over[ $lang ][ $source ];
		}
		// 2. bundled translation for the requested language.
		if ( isset( $dict[ $source ][ $lang ] ) ) {
			return (string) $dict[ $source ][ $lang ];
		}
		// English source is itself the English value.
		if ( 'en' === $lang ) {
			return $source;
		}
		// 3. override for the default language.
		if ( isset( $over[ $default ][ $source ] ) && '' !== $over[ $default ][ $source ] ) {
			return (string) $over[ $default ][ $source ];
		}
		// 4. bundled translation for the default language.
		if ( isset( $dict[ $source ][ $default ] ) ) {
			return (string) $dict[ $source ][ $default ];
		}
		// 5. English source.
		return $source;
	}

	/**
	 * Plural variant of t() for _n() strings.
	 *
	 * @param string $single English singular source.
	 * @param string $plural English plural source.
	 * @param int    $number Count.
	 * @param string $lang   Target language.
	 * @return string
	 */
	public static function tn( $single, $plural, $number, $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::current_language();
		}
		$default = self::default_code();
		$plurals = self::plurals();
		$idx     = ( 1 === (int) $number ) ? 0 : 1;

		if ( isset( $plurals[ $single ][ $lang ][ $idx ] ) ) {
			return (string) $plurals[ $single ][ $lang ][ $idx ];
		}
		if ( 'en' === $lang ) {
			return $idx ? $plural : $single;
		}
		if ( isset( $plurals[ $single ][ $default ][ $idx ] ) ) {
			return (string) $plurals[ $single ][ $default ][ $idx ];
		}
		return $idx ? $plural : $single;
	}

	/* ------------------------------------------------------- gettext filters */

	/**
	 * Registers the front-only gettext/ngettext filters. Admin keeps English.
	 *
	 * @return void
	 */
	public static function register_front_filters() {
		if ( is_admin() ) {
			return;
		}
		add_filter( 'gettext', array( __CLASS__, 'filter_gettext' ), 10, 3 );
		add_filter( 'ngettext', array( __CLASS__, 'filter_ngettext' ), 10, 5 );
	}

	/**
	 * @param string $translation Current translation.
	 * @param string $text        Source text.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public static function filter_gettext( $translation, $text, $domain ) {
		if ( 'equarent' !== $domain ) {
			return $translation;
		}
		$lang = self::current_language();
		// 1. An owner override for this language always wins — the intentional,
		// fully-overridable customization layer (Settings -> Custom texts).
		$over = get_option( self::OPT_STRINGS, array() );
		if ( is_array( $over ) && isset( $over[ $lang ][ $text ] ) && '' !== $over[ $lang ][ $text ] ) {
			return (string) $over[ $lang ][ $text ];
		}
		// 2. Honour a translate.wordpress.org language pack only when WordPress actually
		// loaded it for THIS language. WordPress loads a single .mo (the site locale), while
		// the front language is chosen per visitor, so a pack for another locale must not leak
		// into a visitor who selected a different language.
		if ( $translation !== $text && substr( (string) get_locale(), 0, 2 ) === $lang ) {
			return $translation;
		}
		// 3. No override and no pack: fall back to our bundled native dictionary.
		return self::t( $text, $lang );
	}

	/**
	 * @param string $translation Current plural translation.
	 * @param string $single      Source singular.
	 * @param string $plural      Source plural.
	 * @param int    $number      Count.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public static function filter_ngettext( $translation, $single, $plural, $number, $domain ) {
		if ( 'equarent' !== $domain ) {
			return $translation;
		}
		$number = (int) $number;
		$source = ( 1 === $number ) ? $single : $plural;
		$lang   = self::current_language();
		// Honour a real plural pack only when WordPress loaded it for THIS language
		// (the single loaded .mo is the site locale's); see filter_gettext.
		if ( $translation !== $source && substr( (string) get_locale(), 0, 2 ) === $lang ) {
			return $translation;
		}
		return self::tn( $single, $plural, $number, $lang );
	}

	/* ============================================================ content */

	/**
	 * A translatable content value for the current (or given) language, with
	 * fallback to the default language then to the supplied base value.
	 *
	 * @param string $field Field key (e.g. 'listing.name').
	 * @param string $base  Base value (the default-language source, e.g. the property column).
	 * @param string $lang  Target language (defaults to the current one).
	 * @return string
	 */
	public static function content( $field, $base = '', $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::current_language();
		}
		$store   = get_option( self::OPT_CONTENT, array() );
		$store   = is_array( $store ) ? $store : array();
		$default = self::default_code();

		if ( $lang === $default ) {
			return $base;
		}
		if ( isset( $store[ $lang ][ $field ] ) && '' !== trim( (string) $store[ $lang ][ $field ] ) ) {
			return (string) $store[ $lang ][ $field ];
		}
		return $base;
	}

	/**
	 * The stored per-language content value (no fallback) — for admin inputs.
	 *
	 * @param string $field Field key.
	 * @param string $lang  Language.
	 * @return string
	 */
	public static function content_raw( $field, $lang ) {
		$store = get_option( self::OPT_CONTENT, array() );
		return ( is_array( $store ) && isset( $store[ $lang ][ $field ] ) ) ? (string) $store[ $lang ][ $field ] : '';
	}

	/**
	 * Stores per-language content for one field across several languages.
	 * The default language is NOT stored here (it lives in the base column);
	 * empty values are removed so content() falls back cleanly.
	 *
	 * @param string               $field  Field key.
	 * @param array<string,string> $values lang => value (unsanitised).
	 * @param bool                 $html   Allow post HTML (wp_kses_post) instead of text.
	 * @return void
	 */
	public static function set_content( $field, array $values, $html = false ) {
		$store   = get_option( self::OPT_CONTENT, array() );
		$store   = is_array( $store ) ? $store : array();
		$default = self::default_code();
		foreach ( self::active_codes() as $code ) {
			if ( $code === $default ) {
				continue;
			}
			$val = isset( $values[ $code ] ) ? ( $html ? wp_kses_post( $values[ $code ] ) : sanitize_textarea_field( $values[ $code ] ) ) : '';
			if ( '' === trim( $val ) ) {
				unset( $store[ $code ][ $field ] );
			} else {
				if ( ! isset( $store[ $code ] ) || ! is_array( $store[ $code ] ) ) {
					$store[ $code ] = array();
				}
				$store[ $code ][ $field ] = $val;
			}
		}
		update_option( self::OPT_CONTENT, $store );
	}

	/* ============================================================ dictionary */

	/** Runtime cache of the merged dictionary. */
	private static $dict_cache = null;

	/**
	 * The full translation dictionary used for resolution: the interface strings
	 * plus the amenity/category labels (both keyed by English source).
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function dict() {
		if ( null === self::$dict_cache ) {
			self::$dict_cache = array_merge( self::strings(), self::amenity_strings() );
		}
		return self::$dict_cache;
	}

	/**
	 * Amenity + category label translations (English source => [fr,de,es,pt]),
	 * loaded from the bundled data file.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function amenity_strings() {
		$file = EQUARENT_DIR . 'includes/equarent-amenity-i18n.php';
		if ( ! is_readable( $file ) ) {
			return array();
		}
		$data = include $file;
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Bundled UI-string dictionary: English source => [ fr, de, es, pt ].
	 * English is the source (no 'en' entry). These are the keys exposed in the
	 * Custom texts override screen.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function strings() {
		return array(
			'Payment received' => array( 'fr' => 'Paiement reçu', 'de' => 'Zahlung erhalten', 'es' => 'Pago recibido', 'pt' => 'Pagamento recebido' ),
			'Payment not completed' => array( 'fr' => 'Paiement non abouti', 'de' => 'Zahlung nicht abgeschlossen', 'es' => 'Pago no completado', 'pt' => 'Pagamento não concluído' ),
			'Booking reference' => array( 'fr' => 'Référence de réservation', 'de' => 'Buchungsnummer', 'es' => 'Referencia de reserva', 'pt' => 'Referência da reserva' ),
			'Property' => array( 'fr' => 'Logement', 'de' => 'Unterkunft', 'es' => 'Alojamiento', 'pt' => 'Alojamento' ),
			'Status' => array( 'fr' => 'Statut', 'de' => 'Status', 'es' => 'Estado', 'pt' => 'Estado' ),
			'Confirmed' => array( 'fr' => 'Confirmée', 'de' => 'Bestätigt', 'es' => 'Confirmada', 'pt' => 'Confirmada' ),
			'Pending' => array( 'fr' => 'En attente', 'de' => 'Ausstehend', 'es' => 'Pendiente', 'pt' => 'Pendente' ),
			'Cancelled' => array( 'fr' => 'Annulée', 'de' => 'Storniert', 'es' => 'Cancelada', 'pt' => 'Cancelada' ),
			'Expired' => array( 'fr' => 'Expirée', 'de' => 'Abgelaufen', 'es' => 'Caducada', 'pt' => 'Expirada' ),
			'Back to booking' => array( 'fr' => 'Retour à la réservation', 'de' => 'Zurück zur Buchung', 'es' => 'Volver a la reserva', 'pt' => 'Voltar à reserva' ),
			'Questions about your booking? Contact us at %s.' => array( 'fr' => 'Des questions sur votre réservation ? Écrivez-nous à %s.', 'de' => 'Fragen zu Ihrer Buchung? Schreiben Sie uns an %s.', 'es' => '¿Preguntas sobre su reserva? Escríbanos a %s.', 'pt' => 'Dúvidas sobre a sua reserva? Contacte-nos em %s.' ),
			'Thank you — your payment has been received and your booking is confirmed.' => array( 'fr' => 'Merci — votre paiement a bien été reçu et votre réservation est confirmée.', 'de' => 'Vielen Dank — Ihre Zahlung ist eingegangen und Ihre Buchung ist bestätigt.', 'es' => 'Gracias — hemos recibido su pago y su reserva está confirmada.', 'pt' => 'Obrigado — o seu pagamento foi recebido e a sua reserva está confirmada.' ),
			'Thank you — your payment has been received. Your booking is being finalized and you will receive a confirmation email shortly.' => array( 'fr' => 'Merci — votre paiement a bien été reçu. Votre réservation est en cours de finalisation et vous recevrez un e-mail de confirmation sous peu.', 'de' => 'Vielen Dank — Ihre Zahlung ist eingegangen. Ihre Buchung wird gerade abgeschlossen und Sie erhalten in Kürze eine Bestätigungs-E-Mail.', 'es' => 'Gracias — hemos recibido su pago. Su reserva se está finalizando y recibirá un correo de confirmación en breve.', 'pt' => 'Obrigado — o seu pagamento foi recebido. A sua reserva está a ser finalizada e receberá um e-mail de confirmação em breve.' ),
			'Your payment was not completed, so your booking has not been confirmed. No charge has been made.' => array( 'fr' => "Votre paiement n'a pas abouti, votre réservation n'a donc pas été confirmée. Aucun montant n'a été débité.", 'de' => 'Ihre Zahlung wurde nicht abgeschlossen, daher wurde Ihre Buchung nicht bestätigt. Es wurde nichts abgebucht.', 'es' => 'Su pago no se completó, por lo que su reserva no ha sido confirmada. No se ha realizado ningún cargo.', 'pt' => 'O seu pagamento não foi concluído, pelo que a sua reserva não foi confirmada. Não foi efetuada qualquer cobrança.' ),
			'You can return to the booking page to try again whenever you are ready.' => array( 'fr' => 'Vous pouvez revenir à la page de réservation pour réessayer quand vous le souhaitez.', 'de' => 'Sie können jederzeit zur Buchungsseite zurückkehren und es erneut versuchen.', 'es' => 'Puede volver a la página de reserva para intentarlo de nuevo cuando quiera.', 'pt' => 'Pode voltar à página de reserva para tentar novamente quando quiser.' ),
			'About'                                                   => array( 'fr' => 'À propos', 'de' => 'Überblick', 'es' => 'Acerca de', 'pt' => 'Sobre' ),
			'About this place'                                          => array( 'fr' => 'À propos du logement', 'de' => 'Über die Unterkunft', 'es' => 'Sobre el alojamiento', 'pt' => 'Sobre o alojamento' ),
			'Amenities'                                                 => array( 'fr' => 'Équipements', 'de' => 'Ausstattung', 'es' => 'Servicios', 'pt' => 'Comodidades' ),
			'Availability &amp; booking'                                => array( 'fr' => 'Disponibilité &amp; réservation', 'de' => 'Verfügbarkeit &amp; Buchung', 'es' => 'Disponibilidad y reserva', 'pt' => 'Disponibilidade e reserva' ),
			'Available'                                                 => array( 'fr' => 'Disponible', 'de' => 'Verfügbar', 'es' => 'Disponible', 'pt' => 'Disponível' ),
			'Unavailable'                                               => array( 'fr' => 'Indisponible', 'de' => 'Nicht verfügbar', 'es' => 'No disponible', 'pt' => 'Indisponível' ),
			'Previous month'                                            => array( 'fr' => 'Mois précédent', 'de' => 'Vorheriger Monat', 'es' => 'Mes anterior', 'pt' => 'Mês anterior' ),
			'Next month'                                                => array( 'fr' => 'Mois suivant', 'de' => 'Nächster Monat', 'es' => 'Mes siguiente', 'pt' => 'Mês seguinte' ),
			'I agree to share the data above so that my booking can be processed and to receive the host\'s communications strictly related to the booked stay.' => array( 'fr' => "J'accepte de transmettre les données ci-dessus afin de permettre le traitement de ma réservation et de recevoir les communications de l'hôte strictement liées au séjour réservé.", 'de' => 'Ich stimme der Übermittlung der oben genannten Daten zu, damit meine Buchung bearbeitet werden kann, und dem Erhalt der Mitteilungen des Gastgebers in striktem Zusammenhang mit dem gebuchten Aufenthalt.', 'es' => 'Acepto transmitir los datos anteriores para permitir el tratamiento de mi reserva y recibir las comunicaciones del anfitrión, estrictamente relacionadas con la estancia reservada.', 'pt' => 'Aceito transmitir os dados acima para permitir o processamento da minha reserva e receber as comunicações do locador, estritamente relacionadas com a estadia reservada.' ),
			'Please accept the data-processing consent to continue.'    => array( 'fr' => 'Veuillez accepter le consentement au traitement des données pour continuer.', 'de' => 'Bitte stimmen Sie der Datenverarbeitung zu, um fortzufahren.', 'es' => 'Acepte el consentimiento para el tratamiento de datos para continuar.', 'pt' => 'Aceite o consentimento para o tratamento de dados para continuar.' ),
			'I have read and accept the %1$s and the %2$s.'           => array( 'fr' => 'J\'ai lu et j\'accepte les %1$s et les %2$s.', 'de' => 'Ich habe die %1$s und die %2$s gelesen und akzeptiere sie.', 'es' => 'He leído y acepto las %1$s y las %2$s.', 'pt' => 'Li e aceito as %1$s e as %2$s.' ),
			'View full screen' => array( 'fr' => 'Voir en plein écran', 'de' => 'Vollbild anzeigen', 'es' => 'Ver a pantalla completa', 'pt' => 'Ver em ecrã inteiro' ),
			'Please tick the consent box to publish your review.' => array( 'fr' => 'Veuillez cocher la case de consentement pour publier votre avis.', 'de' => 'Bitte aktivieren Sie das Einwilligungskästchen, um Ihre Bewertung zu veröffentlichen.', 'es' => 'Marque la casilla de consentimiento para publicar su opinión.', 'pt' => 'Assinale a caixa de consentimento para publicar a sua avaliação.' ),
			'booking and rental conditions'                             => array( 'fr' => 'conditions de réservation et de location', 'de' => 'Buchungs- und Mietbedingungen', 'es' => 'condiciones de reserva y alquiler', 'pt' => 'condições de reserva e aluguer' ),
			'site general terms'                                        => array( 'fr' => 'Conditions Générales du site', 'de' => 'Allgemeinen Geschäftsbedingungen der Website', 'es' => 'condiciones generales del sitio', 'pt' => 'condições gerais do site' ),
			'Please accept the booking and rental conditions to continue.' => array( 'fr' => 'Veuillez accepter les conditions de réservation et de location pour continuer.', 'de' => 'Bitte akzeptieren Sie die Buchungs- und Mietbedingungen, um fortzufahren.', 'es' => 'Acepte las condiciones de reserva y alquiler para continuar.', 'pt' => 'Aceite as condições de reserva e aluguer para continuar.' ),
			'Back'                                                      => array( 'fr' => 'Retour', 'de' => 'Zurück', 'es' => 'Volver', 'pt' => 'Voltar' ),
			'Book'                                                      => array( 'fr' => 'Réserver', 'de' => 'Buchen', 'es' => 'Reservar', 'pt' => 'Reservar' ),
			'Booking'                                                   => array( 'fr' => 'Réservation', 'de' => 'Buchung', 'es' => 'Reserva', 'pt' => 'Reserva' ),
			'Check availability'                                        => array( 'fr' => 'Vérifier les disponibilités', 'de' => 'Verfügbarkeit prüfen', 'es' => 'Comprobar disponibilidad', 'pt' => 'Verificar disponibilidade' ),
			'Check-in'                                                  => array( 'fr' => 'Arrivée', 'de' => 'Anreise', 'es' => 'Entrada', 'pt' => 'Check-in' ),
			'Check-in from %s'                                          => array( 'fr' => 'Arrivée à partir de %s', 'de' => 'Anreise ab %s', 'es' => 'Entrada desde las %s', 'pt' => 'Check-in a partir das %s' ),
			'Check-out'                                                 => array( 'fr' => 'Départ', 'de' => 'Abreise', 'es' => 'Salida', 'pt' => 'Check-out' ),
			'Check-out by %s'                                           => array( 'fr' => 'Départ avant %s', 'de' => 'Abreise bis %s', 'es' => 'Salida antes de las %s', 'pt' => 'Check-out até às %s' ),
			'Email'                                                     => array( 'fr' => 'E-mail', 'de' => 'E-Mail', 'es' => 'Correo electrónico', 'pt' => 'E-mail' ),
			'Good to know'                                              => array( 'fr' => 'Bon à savoir', 'de' => 'Gut zu wissen', 'es' => 'Información útil', 'pt' => 'Bom saber' ),
			'Guest reviews'                                             => array( 'fr' => 'Avis des voyageurs', 'de' => 'Gästebewertungen', 'es' => 'Opiniones de huéspedes', 'pt' => 'Avaliações de hóspedes' ),
			'Guests'                                                    => array( 'fr' => 'Voyageurs', 'de' => 'Gäste', 'es' => 'Huéspedes', 'pt' => 'Hóspedes' ),
			'Home'                                                      => array( 'fr' => 'Accueil', 'de' => 'Startseite', 'es' => 'Inicio', 'pt' => 'Início' ),
			'Host / contact'                                            => array( 'fr' => 'Hôte / contact', 'de' => 'Gastgeber / Kontakt', 'es' => 'Anfitrión / contacto', 'pt' => 'Anfitrião / contacto' ),
			'Key facts'                                                 => array( 'fr' => 'En bref', 'de' => 'Auf einen Blick', 'es' => 'Datos clave', 'pt' => 'Resumo' ),
			'Leave a review'                                            => array( 'fr' => 'Laisser un avis', 'de' => 'Bewertung abgeben', 'es' => 'Dejar una opinión', 'pt' => 'Deixar uma avaliação' ),
			'Load the map'                                              => array( 'fr' => 'Charger la carte', 'de' => 'Karte laden', 'es' => 'Cargar el mapa', 'pt' => 'Carregar o mapa' ),
			'Location'                                                  => array( 'fr' => 'Emplacement', 'de' => 'Lage', 'es' => 'Ubicación', 'pt' => 'Localização' ),
			'Message (optional)'                                        => array( 'fr' => 'Message (facultatif)', 'de' => 'Nachricht (optional)', 'es' => 'Mensaje (opcional)', 'pt' => 'Mensagem (opcional)' ),
			'Next'                                                      => array( 'fr' => 'Suivant', 'de' => 'Weiter', 'es' => 'Siguiente', 'pt' => 'Seguinte' ),
			'No payment required — send a booking request and the host will confirm.' => array( 'fr' => 'Aucun paiement requis — envoyez une demande de réservation et l’hôte confirmera.', 'de' => 'Keine Zahlung erforderlich — senden Sie eine Buchungsanfrage, der Gastgeber bestätigt.', 'es' => 'No se requiere pago: envíe una solicitud de reserva y el anfitrión la confirmará.', 'pt' => 'Nenhum pagamento necessário — envie um pedido de reserva e o anfitrião confirmará.' ),
			'Payment in full at booking.'                               => array( 'fr' => 'Paiement intégral à la réservation.', 'de' => 'Vollständige Zahlung bei der Buchung.', 'es' => 'Pago completo en la reserva.', 'pt' => 'Pagamento integral na reserva.' ),
			'per night'                                                 => array( 'fr' => 'par nuit', 'de' => 'pro Nacht', 'es' => 'por noche', 'pt' => 'por noite' ),
			'Pets allowed'                                              => array( 'fr' => 'Animaux acceptés', 'de' => 'Haustiere erlaubt', 'es' => 'Se admiten mascotas', 'pt' => 'Animais permitidos' ),
			'Pets are not allowed'                                      => array( 'fr' => 'Animaux non admis', 'de' => 'Haustiere nicht erlaubt', 'es' => 'No se admiten mascotas', 'pt' => 'Animais não permitidos' ),
			'Pets on request'                                           => array( 'fr' => 'Animaux sur demande', 'de' => 'Haustiere auf Anfrage', 'es' => 'Mascotas bajo petición', 'pt' => 'Animais sob consulta' ),
			'Phone'                                                     => array( 'fr' => 'Téléphone', 'de' => 'Telefon', 'es' => 'Teléfono', 'pt' => 'Telefone' ),
			'Photo gallery'                                             => array( 'fr' => 'Galerie photos', 'de' => 'Fotogalerie', 'es' => 'Galería de fotos', 'pt' => 'Galeria de fotos' ),
			'Please add your name, a rating and a few words.'           => array( 'fr' => 'Veuillez indiquer votre nom, une note et quelques mots.', 'de' => 'Bitte geben Sie Ihren Namen, eine Bewertung und ein paar Worte an.', 'es' => 'Indique su nombre, una valoración y unas palabras.', 'pt' => 'Indique o seu nome, uma classificação e algumas palavras.' ),
			'Please choose valid dates.'                                => array( 'fr' => 'Veuillez choisir des dates valides.', 'de' => 'Bitte wählen Sie einen gültigen Zeitraum.', 'es' => 'Elija fechas válidas.', 'pt' => 'Escolha datas válidas.' ),
			'Please enter your name and a valid email.'                 => array( 'fr' => 'Veuillez indiquer votre nom et un e-mail valide.', 'de' => 'Bitte geben Sie Ihren Namen und eine gültige E-Mail an.', 'es' => 'Indique su nombre y un correo válido.', 'pt' => 'Indique o seu nome e um e-mail válido.' ),
			'Previous'                                                  => array( 'fr' => 'Précédent', 'de' => 'Zurück', 'es' => 'Anterior', 'pt' => 'Anterior' ),
			'Rating'                                                    => array( 'fr' => 'Note', 'de' => 'Bewertung', 'es' => 'Valoración', 'pt' => 'Classificação' ),
			'Something went wrong. Please try again.'                   => array( 'fr' => 'Une erreur s’est produite. Veuillez réessayer.', 'de' => 'Etwas ist schiefgelaufen. Bitte versuchen Sie es erneut.', 'es' => 'Algo salió mal. Inténtelo de nuevo.', 'pt' => 'Algo correu mal. Tente novamente.' ),
			'Sorry, those dates are no longer available.'               => array( 'fr' => 'Désolé, ces dates ne sont plus disponibles.', 'de' => 'Leider ist dieser Zeitraum nicht mehr verfügbar.','es' => 'Lo sentimos, esas fechas ya no están disponibles.', 'pt' => 'Lamentamos, essas datas já não estão disponíveis.' ),
			'Thank you! Your booking reference is'                      => array( 'fr' => 'Merci ! Votre référence de réservation est', 'de' => 'Danke! Ihre Buchungsnummer lautet', 'es' => '¡Gracias! Su referencia de reserva es', 'pt' => 'Obrigado! A sua referência de reserva é' ),
			'Thank you! Your review will appear once approved.'         => array( 'fr' => 'Merci ! Votre avis sera publié après validation.', 'de' => 'Danke! Ihre Bewertung erscheint nach der Freigabe.', 'es' => '¡Gracias! Su opinión aparecerá tras ser aprobada.', 'pt' => 'Obrigado! A sua avaliação aparecerá após aprovação.' ),
			'The map is loaded from OpenStreetMap only when you click.' => array( 'fr' => 'La carte est chargée depuis OpenStreetMap uniquement lorsque vous cliquez.', 'de' => 'Die Karte wird nur beim Klicken von OpenStreetMap geladen.', 'es' => 'El mapa se carga desde OpenStreetMap solo al hacer clic.', 'pt' => 'O mapa é carregado do OpenStreetMap apenas quando clica.' ),
			'The minimum stay is not met for these dates.'             => array( 'fr' => 'La durée minimale de séjour n’est pas atteinte pour ces dates.', 'de' => 'Die Mindestaufenthaltsdauer wird für diesen Zeitraum nicht erreicht.','es' => 'No se alcanza la estancia mínima para estas fechas.', 'pt' => 'A estadia mínima não é atingida para estas datas.' ),
			'Title'                                                     => array( 'fr' => 'Titre', 'de' => 'Titel', 'es' => 'Título', 'pt' => 'Título' ),
			'Total'                                                     => array( 'fr' => 'Total', 'de' => 'Gesamt', 'es' => 'Total', 'pt' => 'Total' ),
			// Quote line labels: the front price breakdown sends these as DATA (not through __()), so
			// EquaRent_REST::public_quote() localizes each via t() against these keys before the response.
			'Accommodation'                                             => array( 'fr' => 'Hébergement', 'de' => 'Unterkunft', 'es' => 'Alojamiento', 'pt' => 'Alojamento' ),
			'Length-of-stay discount'                                   => array( 'fr' => 'Remise long séjour', 'de' => 'Langzeitrabatt', 'es' => 'Descuento por estancia larga', 'pt' => 'Desconto de longa estadia' ),
			'Cleaning fee'                                              => array( 'fr' => 'Frais de ménage', 'de' => 'Reinigungsgebühr', 'es' => 'Gastos de limpieza', 'pt' => 'Taxa de limpeza' ),
			'Extra guests'                                              => array( 'fr' => 'Voyageurs supplémentaires', 'de' => 'Zusätzliche Gäste', 'es' => 'Huéspedes adicionales', 'pt' => 'Hóspedes adicionais' ),
			'Tourist tax'                                               => array( 'fr' => 'Taxe de séjour', 'de' => 'Kurtaxe', 'es' => 'Tasa turística', 'pt' => 'Taxa turística' ),
			'Book and pay'                                              => array( 'fr' => 'Réserver et payer', 'de' => 'Buchen und bezahlen', 'es' => 'Reservar y pagar', 'pt' => 'Reservar e pagar' ),
			/* translators: %s: the date (in the visitor's language) until which a free cancellation is possible. */
			'Free cancellation until %s'                                => array( 'fr' => 'Annulation gratuite jusqu’au %s', 'de' => 'Kostenlose Stornierung bis zum %s', 'es' => 'Cancelación gratuita hasta el %s', 'pt' => 'Cancelamento gratuito até %s' ),
			'We have recorded your request and will be in touch shortly.' => array( 'fr' => 'Nous avons enregistré votre demande et vous recontacterons rapidement.', 'de' => 'Wir haben Ihre Anfrage erfasst und melden uns in Kürze.', 'es' => 'Hemos registrado su solicitud y nos pondremos en contacto pronto.', 'pt' => 'Registámos o seu pedido e entraremos em contacto em breve.' ),
			'Where you will be'                                         => array( 'fr' => 'Où vous serez', 'de' => 'Wo Sie wohnen werden', 'es' => 'Dónde estará', 'pt' => 'Onde vai ficar' ),
			'Your host'                                                 => array( 'fr' => 'Votre hôte', 'de' => 'Ihr Gastgeber', 'es' => 'Su anfitrión', 'pt' => 'O seu anfitrião' ),
			'Your name'                                                 => array( 'fr' => 'Votre nom', 'de' => 'Ihr Name', 'es' => 'Su nombre', 'pt' => 'O seu nome' ),
			'Your review'                                               => array( 'fr' => 'Votre avis', 'de' => 'Ihre Bewertung', 'es' => 'Su opinión', 'pt' => 'A sua avaliação' ),
			'First name'                                                => array( 'fr' => 'Prénom', 'de' => 'Vorname', 'es' => 'Nombre', 'pt' => 'Nome próprio' ),
			'Your stay'                                                 => array( 'fr' => 'Votre séjour', 'de' => 'Ihr Aufenthalt', 'es' => 'Su estancia', 'pt' => 'A sua estadia' ),
			'Show my first name in my review'                           => array( 'fr' => 'Afficher mon prénom dans mon avis', 'de' => 'Meinen Vornamen in meiner Bewertung anzeigen', 'es' => 'Mostrar mi nombre en mi opinión', 'pt' => 'Mostrar o meu nome próprio na minha avaliação' ),
			'Send'                                                      => array( 'fr' => 'Envoyer', 'de' => 'Senden', 'es' => 'Enviar', 'pt' => 'Enviar' ),
			'Cancel'                                                    => array( 'fr' => 'Annuler', 'de' => 'Abbrechen', 'es' => 'Cancelar', 'pt' => 'Cancelar' ),
			'A guest'                                                   => array( 'fr' => 'Un voyageur', 'de' => 'Ein Gast', 'es' => 'Un huésped', 'pt' => 'Um hóspede' ),
			'I consent to my review being published on this website for promotional purposes. I have been informed of the privacy policy and I have a right to access, amend and delete this published review on simple request to the site owner.' => array(
				'fr' => 'Je consens à ce que mon avis soit publié sur le site à des fins de promotion. J’ai été informé de la politique de confidentialité et je dispose d’un droit d’accès, de modification et de suppression de cet avis publié, sur simple demande au propriétaire du site.',
				'de' => 'Ich stimme zu, dass meine Bewertung zu Werbezwecken auf dieser Website veröffentlicht wird. Ich wurde über die Datenschutzerklärung informiert und habe das Recht, auf diese veröffentlichte Bewertung zuzugreifen, sie zu ändern und zu löschen, auf einfache Anfrage beim Websitebetreiber.',
				'es' => 'Consiento que mi opinión se publique en este sitio web con fines promocionales. He sido informado de la política de privacidad y dispongo de un derecho de acceso, modificación y supresión de esta opinión publicada, con una simple solicitud al propietario del sitio.',
				'pt' => 'Consinto que a minha avaliação seja publicada neste site para fins promocionais. Fui informado da política de privacidade e disponho de um direito de acesso, alteração e eliminação desta avaliação publicada, mediante simples pedido ao proprietário do site.',
			),
		);
	}

	/**
	 * Plural dictionary: English singular => [ lang => [ one, many ] ].
	 *
	 * @return array<string,array<string,array{0:string,1:string}>>
	 */
	public static function plurals() {
		return array(
			'%d guest'          => array(
				'fr' => array( '%d voyageur', '%d voyageurs' ),
				'de' => array( '%d Gast', '%d Gäste' ),
				'es' => array( '%d huésped', '%d huéspedes' ),
				'pt' => array( '%d hóspede', '%d hóspedes' ),
			),
			'%d bedroom'        => array(
				'fr' => array( '%d chambre', '%d chambres' ),
				'de' => array( '%d Schlafzimmer', '%d Schlafzimmer' ),
				'es' => array( '%d dormitorio', '%d dormitorios' ),
				'pt' => array( '%d quarto', '%d quartos' ),
			),
			'%d bathroom'       => array(
				'fr' => array( '%d salle de bain', '%d salles de bain' ),
				'de' => array( '%d Badezimmer', '%d Badezimmer' ),
				'es' => array( '%d baño', '%d baños' ),
				'pt' => array( '%d casa de banho', '%d casas de banho' ),
			),
			'Minimum stay: %d night' => array(
				'fr' => array( 'Séjour minimum : %d nuit', 'Séjour minimum : %d nuits' ),
				'de' => array( 'Mindestaufenthalt: %d Nacht', 'Mindestaufenthalt: %d Nächte' ),
				'es' => array( 'Estancia mínima: %d noche', 'Estancia mínima: %d noches' ),
				'pt' => array( 'Estadia mínima: %d noite', 'Estadia mínima: %d noites' ),
			),
			'(%d review)'       => array(
				'fr' => array( '(%d avis)', '(%d avis)' ),
				'de' => array( '(%d Bewertung)', '(%d Bewertungen)' ),
				'es' => array( '(%d opinión)', '(%d opiniones)' ),
				'pt' => array( '(%d avaliação)', '(%d avaliações)' ),
			),
		);
	}
}
