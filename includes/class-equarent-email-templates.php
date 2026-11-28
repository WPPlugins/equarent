<?php
/**
 * Editable email templates with {{placeholders}}, per front language.
 *
 * Rich default templates ship in code (includes/equarent-email-defaults.php,
 * keyed [key][lang]); the owner can override each template's subject + HTML body
 * per language from the Emails screen (stored in equarent_email_templates, keyed
 * [lang][key]). The mailer wrap() adds the branded outer shell around the body.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Email_Templates {

	const OPTION = 'equarent_email_templates';

	public static function keys() {
		return array( 'created_guest', 'created_owner', 'confirmed_guest', 'confirmed_owner', 'cancelled_guest', 'review_request' );
	}

	public static function labels() {
		return array(
			'created_guest'   => __( 'Request received (to guest)', 'equarent' ),
			'created_owner'   => __( 'New request (to owner)', 'equarent' ),
			'confirmed_guest' => __( 'Booking confirmed (to guest)', 'equarent' ),
			'confirmed_owner' => __( 'Booking confirmed (to owner)', 'equarent' ),
			'cancelled_guest' => __( 'Booking cancelled (to guest)', 'equarent' ),
			'review_request'  => __( 'Review request (to guest)', 'equarent' ),
		);
	}

	/** Placeholders available in every template. */
	public static function placeholders() {
		return array( 'property', 'guest_name', 'reference', 'checkin', 'checkout', 'guests', 'total', 'review_link', 'site_url' );
	}

	/**
	 * Bundled default templates, keyed [key][lang] => [subject, body].
	 *
	 * @return array
	 */
	public static function defaults() {
		$file = EQUARENT_DIR . 'includes/equarent-email-defaults.php';
		if ( ! is_readable( $file ) ) {
			return array();
		}
		$data = include $file;
		return is_array( $data ) ? $data : array();
	}

	/** Stored overrides ([lang][key] => [subject, body]). */
	private static function overrides() {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * A template's subject+body for one language, with fallback:
	 * override(lang) → default(lang) → default(default language) → default(en).
	 *
	 * @param string $key  Template key.
	 * @param string $lang Language code (defaults to the current one).
	 * @return array{subject:string,body:string}
	 */
	public static function get( $key, $lang = '' ) {
		if ( '' === $lang ) {
			$lang = EquaRent_I18n::current_language();
		}
		$default  = EquaRent_I18n::default_code();
		$defaults = self::defaults();
		$over     = self::overrides();

		$pick = static function ( $field ) use ( $key, $lang, $default, $defaults, $over ) {
			if ( isset( $over[ $lang ][ $key ][ $field ] ) && '' !== trim( (string) $over[ $lang ][ $key ][ $field ] ) ) {
				return (string) $over[ $lang ][ $key ][ $field ];
			}
			if ( isset( $defaults[ $key ][ $lang ][ $field ] ) ) {
				return (string) $defaults[ $key ][ $lang ][ $field ];
			}
			if ( isset( $over[ $default ][ $key ][ $field ] ) && '' !== trim( (string) $over[ $default ][ $key ][ $field ] ) ) {
				return (string) $over[ $default ][ $key ][ $field ];
			}
			if ( isset( $defaults[ $key ][ $default ][ $field ] ) ) {
				return (string) $defaults[ $key ][ $default ][ $field ];
			}
			return isset( $defaults[ $key ]['en'][ $field ] ) ? (string) $defaults[ $key ]['en'][ $field ] : '';
		};

		return array( 'subject' => $pick( 'subject' ), 'body' => $pick( 'body' ) );
	}

	/** The raw stored override for one key+lang (no fallback) — for admin inputs. */
	public static function override( $key, $lang ) {
		$over = self::overrides();
		return array(
			'subject' => isset( $over[ $lang ][ $key ]['subject'] ) ? (string) $over[ $lang ][ $key ]['subject'] : '',
			'body'    => isset( $over[ $lang ][ $key ]['body'] ) ? (string) $over[ $lang ][ $key ]['body'] : '',
		);
	}

	/** The bundled default for one key+lang (shown as placeholder). */
	public static function default_for( $key, $lang ) {
		$defaults = self::defaults();
		if ( isset( $defaults[ $key ][ $lang ] ) ) {
			return $defaults[ $key ][ $lang ];
		}
		$def = EquaRent_I18n::default_code();
		if ( isset( $defaults[ $key ][ $def ] ) ) {
			return $defaults[ $key ][ $def ];
		}
		return isset( $defaults[ $key ]['en'] ) ? $defaults[ $key ]['en'] : array( 'subject' => '', 'body' => '' );
	}

	/**
	 * Saves overrides for one language (empty fields are dropped → fall back).
	 *
	 * @param string $lang   Language code.
	 * @param array  $values key => [subject, body] (unsanitised).
	 * @return void
	 */
	public static function save_language( $lang, array $values ) {
		$lang = EquaRent_I18n::normalize_code( $lang );
		if ( '' === $lang ) {
			return;
		}
		$over = self::overrides();
		$lang_over = array();
		foreach ( self::keys() as $key ) {
			$def     = self::default_for( $key, $lang );
			$subject = isset( $values[ $key ]['subject'] ) ? sanitize_text_field( $values[ $key ]['subject'] ) : '';
			$body    = isset( $values[ $key ]['body'] ) ? wp_kses_post( $values[ $key ]['body'] ) : '';
			$row = array();
			// Store only what differs from the bundled default, so untouched templates
			// keep following the (translatable, improvable) defaults.
			if ( '' !== trim( $subject ) && $subject !== (string) $def['subject'] ) {
				$row['subject'] = $subject;
			}
			if ( '' !== trim( $body ) && $body !== wp_kses_post( (string) $def['body'] ) ) {
				$row['body'] = $body;
			}
			if ( ! empty( $row ) ) {
				$lang_over[ $key ] = $row;
			}
		}
		if ( empty( $lang_over ) ) {
			unset( $over[ $lang ] );
		} else {
			$over[ $lang ] = $lang_over;
		}
		update_option( self::OPTION, $over );
	}

	/** Render a template to [ subject, body-html ] with {{placeholders}} replaced. */
	public static function render( $key, array $vars, $lang = '' ) {
		$tpl    = self::get( $key, $lang );
		$search = array();
		$repl   = array();
		foreach ( $vars as $k => $v ) {
			$search[] = '{{' . $k . '}}';
			$repl[]   = $v;
		}
		// A template customised before 1.0.14 may still carry the retired {{deposit}}/{{balance}} merge
		// tags; blank them after substitution so they never render as literal text.
		$retired = array( '{{deposit}}', '{{balance}}' );
		$subject = str_replace( $retired, '', str_replace( $search, $repl, $tpl['subject'] ) );
		$body    = str_replace( $retired, '', str_replace( $search, $repl, $tpl['body'] ) );
		return array(
			'subject' => trim( wp_strip_all_tags( $subject ) ),
			'body'    => $body,
		);
	}
}
