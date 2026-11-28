<?php
/**
 * Secret-at-rest encryption for stored API secrets (Stripe keys, webhook secret).
 *
 * When the EQUARENT_KEK key-encryption-key is defined in wp-config.php, secrets are sealed with
 * libsodium (secretbox) before they touch the options table. When it is not, the value is kept in a
 * clearly-marked "raw" envelope and the admin UI warns and shows the line to paste. This class itself
 * never touches wp-config.php; the KEK can be written there only from the dedicated key screen, on an
 * explicit operator action (see EquaRent_Kek::write_to_wpconfig()), and never automatically.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Crypto {

	const ENC_PREFIX = 'eqrk1:';
	const RAW_PREFIX = 'raw:';

	/** True when a usable KEK is configured and libsodium is available. */
	public static function has_key() {
		return defined( 'EQUARENT_KEK' ) && '' !== (string) EQUARENT_KEK && function_exists( 'sodium_crypto_secretbox' ) && '' !== self::key();
	}

	/** Raw 32-byte key decoded from EQUARENT_KEK, or '' if unusable. */
	private static function key() {
		if ( ! defined( 'EQUARENT_KEK' ) ) {
			return '';
		}
		$raw = base64_decode( (string) EQUARENT_KEK, true );
		if ( ! is_string( $raw ) || ! defined( 'SODIUM_CRYPTO_SECRETBOX_KEYBYTES' ) || strlen( $raw ) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES ) {
			return '';
		}
		return $raw;
	}

	/** Seal a secret for storage (encrypted when a KEK is present, else a marked raw envelope). */
	public static function protect( $plain ) {
		$plain = (string) $plain;
		if ( '' === $plain ) {
			return '';
		}
		if ( self::has_key() ) {
			$key   = self::key();
			$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$out   = self::ENC_PREFIX . base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, $key ) );
			// Only the native sodium extension can wipe memory; WordPress's sodium_compat polyfill throws on
			// sodium_memzero(), so skip the wipe when the extension is not loaded (pure PHP cannot wipe anyway).
			if ( extension_loaded( 'sodium' ) ) {
				sodium_memzero( $key );
			}
			return $out;
		}
		return self::RAW_PREFIX . base64_encode( $plain );
	}

	/** Reveal a stored secret. */
	public static function reveal( $stored ) {
		$stored = (string) $stored;
		if ( '' === $stored ) {
			return '';
		}
		if ( 0 === strpos( $stored, self::ENC_PREFIX ) ) {
			if ( ! self::has_key() ) {
				return '';
			}
			$bin = base64_decode( substr( $stored, strlen( self::ENC_PREFIX ) ), true );
			$nb  = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
			if ( ! is_string( $bin ) || strlen( $bin ) <= $nb ) {
				return '';
			}
			$key   = self::key();
			$plain = sodium_crypto_secretbox_open( substr( $bin, $nb ), substr( $bin, 0, $nb ), $key );
			// Native sodium only; the WordPress polyfill throws on sodium_memzero() (see protect()).
			if ( extension_loaded( 'sodium' ) ) {
				sodium_memzero( $key );
			}
			return false === $plain ? '' : $plain;
		}
		if ( 0 === strpos( $stored, self::RAW_PREFIX ) ) {
			$b = base64_decode( substr( $stored, strlen( self::RAW_PREFIX ) ), true );
			return is_string( $b ) ? $b : '';
		}
		return $stored;
	}

	/** True when a stored value is a marked raw (unencrypted) envelope. */
	public static function is_raw( $stored ) {
		return 0 === strpos( (string) $stored, self::RAW_PREFIX );
	}
}
