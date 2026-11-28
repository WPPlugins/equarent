<?php
/**
 * Assisted management of the encryption key (EQUARENT_KEK) for non-technical operators.
 *
 * Invariants:
 *  - The KEK lives ONLY in wp-config.php — never in the database, an option or a file under
 *    uploads/. wp-config.php is where WordPress itself keeps its secrets (AUTH_KEY and the other
 *    salts); it is outside the database, loaded before plugins, and preserved across updates — the
 *    only place a key-encryption key can live safely. Backups are streamed to the browser on the fly
 *    and never persisted server-side.
 *  - The KEK is never logged; it is only emitted on the dedicated, explicitly-triggered screens
 *    (generate / manual-paste / backup / restore).
 *  - Generation NEVER overwrites an existing key (restore is the only overwrite path, behind a
 *    confirmation word). The plugin writes wp-config.php only on a deliberate, confirmed operator
 *    action (a ticked opt-in box + button click, capability- and nonce-checked); otherwise it shows
 *    the exact define() line for the operator to paste by hand. The write is a single in-place
 *    WP_Filesystem->put_contents() — no temporary file, no rename. It never runs on activation,
 *    update or cron.
 *
 * The key is base64 of 32 random bytes, matching EquaRent_Crypto's key derivation.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Kek {

	const CONFIRM_WORD  = 'EQUARENT';
	const BACKUP_SCHEMA = 1;

	/** A strong random KEK: base64 of 32 random bytes (what EquaRent_Crypto expects). */
	public static function generate() {
		return base64_encode( random_bytes( 32 ) );
	}

	/** The exact wp-config.php line, value escaped for a single-quoted PHP string. */
	public static function define_line( $kek ) {
		$escaped = str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), (string) $kek );
		return "define( 'EQUARENT_KEK', '" . $escaped . "' );";
	}

	public static function is_configured() {
		return EquaRent_Crypto::has_key();
	}

	public static function current() {
		return ( defined( 'EQUARENT_KEK' ) ) ? (string) EQUARENT_KEK : '';
	}

	public static function matches_current( $kek ) {
		return defined( 'EQUARENT_KEK' ) && hash_equals( (string) EQUARENT_KEK, (string) $kek );
	}

	/** A valid KEK is base64 that decodes to exactly 32 bytes, no control characters. */
	public static function valid_kek( $kek ) {
		if ( ! is_string( $kek ) || strlen( $kek ) < 8 || strlen( $kek ) > 512 ) {
			return false;
		}
		if ( preg_match( '/[\x00-\x1f\x7f]/', $kek ) ) {
			return false;
		}
		$raw = base64_decode( $kek, true );
		return is_string( $raw ) && 32 === strlen( $raw );
	}

	/** Locate wp-config.php (ABSPATH, then one level up when that copy isn't another install). */
	public static function wpconfig_path() {
		if ( ! defined( 'ABSPATH' ) ) {
			return '';
		}
		if ( is_file( ABSPATH . 'wp-config.php' ) ) {
			return ABSPATH . 'wp-config.php';
		}
		$up = dirname( ABSPATH ) . '/wp-config.php';
		if ( is_file( $up ) && ! is_file( dirname( ABSPATH ) . '/wp-settings.php' ) ) {
			return $up;
		}
		return '';
	}

	public static function wpconfig_writable() {
		$p = self::wpconfig_path();
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- reading writability of wp-config.php to decide auto-write vs manual-paste; WP_Filesystem cannot test wp-config writability without credentials.
		return '' !== $p && is_writable( $p );
	}

	/**
	 * Insert or replace the EQUARENT_KEK define in wp-config.php with a single in-place write.
	 * Refuses rather than risk a duplicate or a corrupted file. Returns true on success.
	 */
	public static function write_to_wpconfig( $kek, $path = null ) {
		if ( ! self::valid_kek( $kek ) ) {
			return false;
		}
		$path = ( null !== $path ) ? $path : self::wpconfig_path();
		if ( '' === $path || ! is_file( $path ) ) {
			return false;
		}
		// Edit wp-config.php through WordPress's own filesystem API, and ONLY when it reports a DIRECT
		// (unmediated) writable backend. On an FTP/SSH backend — or when the file is not writable — return
		// false so the caller shows the exact define() line for the admin to add by hand; the plugin never
		// writes where it was not explicitly granted.
		if ( ! function_exists( 'WP_Filesystem' ) || ! function_exists( 'get_filesystem_method' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		// Determine the backend for the target directory WITHOUT side effects first: only a DIRECT
		// (unmediated) backend may be written unattended. Any credentialed backend (FTP/SSH) → return
		// false so the caller shows the exact define() line for the admin to paste by hand.
		if ( 'direct' !== get_filesystem_method( array(), dirname( $path ) ) ) {
			return false;
		}
		if ( ! WP_Filesystem() ) {
			return false;
		}
		global $wp_filesystem;
		if ( ! is_object( $wp_filesystem ) || 'direct' !== $wp_filesystem->method || ! $wp_filesystem->is_writable( $path ) ) {
			return false;
		}
		$src = $wp_filesystem->get_contents( $path );
		if ( ! is_string( $src ) || '' === $src ) {
			return false;
		}
		$line    = self::define_line( $kek );
		$pattern = '/^[ \t]*define\(\s*([\'"])EQUARENT_KEK\1\s*,.*?\);[ \t]*$/m';
		$found   = preg_match_all( $pattern, $src );
		if ( $found > 1 ) {
			return false; // More than one single-line define already present — refuse rather than leave a stale one.
		}
		if ( 1 === $found ) {
			$new = preg_replace_callback(
				$pattern,
				static function () use ( $line ) {
					return $line;
				},
				$src,
				1
			);
		} elseif ( false !== strpos( $src, 'EQUARENT_KEK' ) ) {
			return false; // non-standard existing define — refuse.
		} else {
			$pos = strpos( $src, 'stop editing' );
			if ( false !== $pos ) {
				$nl        = strrpos( substr( $src, 0, $pos ), "\n" );
				$insert_at = ( false === $nl ) ? 0 : $nl + 1;
				$new       = substr( $src, 0, $insert_at ) . $line . "\n\n" . substr( $src, $insert_at );
			} elseif ( preg_match( '/^<\?php[ \t]*\r?\n/', $src, $m ) ) {
				$new = $m[0] . $line . "\n" . substr( $src, strlen( $m[0] ) );
			} else {
				return false;
			}
		}
		if ( ! is_string( $new ) || 0 !== strpos( $new, '<?php' ) || false === strpos( $new, $line ) ) {
			return false;
		}
		// Write the updated configuration straight to wp-config.php in a SINGLE WP_Filesystem call — no
		// temporary file and no rename() — so no copy of wp-config.php is ever left behind on disk. The
		// file's original permissions are preserved by passing them back as the write mode (falling back to
		// FS_CHMOD_FILE
		// only if they could not be read). This path runs ONLY on the explicit, capability- and
		// nonce-checked button click (never on activation, update or cron); when wp-config.php is not
		// writable the guard above has already returned false and the caller shows the exact define() line
		// for manual addition.
		$orig = fileperms( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fileperms -- read current perms to preserve them on the in-place write.
		$mode = ( false !== $orig ) ? ( $orig & 0777 ) : FS_CHMOD_FILE;
		return false !== $wp_filesystem->put_contents( $path, $new, $mode );
	}

	/** Downloadable backup payload as a data array (streamed, never stored). Carries an origin marker. */
	public static function backup_data( $kek ) {
		return array(
			'product'     => 'EquaRent',
			'schema'      => self::BACKUP_SCHEMA,
			'site'        => home_url(),
			'hostname'    => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			'exported_at' => gmdate( 'c' ),
			'kek'         => (string) $kek,
		);
	}

	/** Same payload, JSON-encoded (kept for callers that need the string form). */
	public static function backup_json( $kek ) {
		return (string) wp_json_encode(
			self::backup_data( $kek ),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
	}

	public static function backup_filename() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = $host ? $host : 'site';
		return 'equarent-kek-' . sanitize_file_name( $host ) . '-' . gmdate( 'Ymd-His' ) . '.json';
	}

	/** Parse an uploaded backup; returns normalized fields or null. */
	public static function parse_backup( $raw ) {
		$d = json_decode( (string) $raw, true );
		if ( ! is_array( $d ) || empty( $d['kek'] ) || ! is_string( $d['kek'] ) || ! self::valid_kek( $d['kek'] ) ) {
			return null;
		}
		return array(
			'kek'      => $d['kek'],
			'site'     => isset( $d['site'] ) ? (string) $d['site'] : '',
			'hostname' => isset( $d['hostname'] ) ? (string) $d['hostname'] : '',
			'product'  => isset( $d['product'] ) ? (string) $d['product'] : '',
		);
	}

	/** Whether a backup marker points at a DIFFERENT site than this one. */
	public static function is_foreign( $marker_hostname ) {
		$here = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return '' !== (string) $marker_hostname && '' !== $here && ! hash_equals( $here, (string) $marker_hostname );
	}
}
