<?php
/**
 * EquaSuite Content Client — embeddable loader.
 *
 * This is the ONLY file a host plugin includes. Copy the whole `client/` folder
 * into your plugin (e.g. `your-plugin/equasuite-content-client/`) and, at your plugin
 * bootstrap (top-level, before `plugins_loaded`), do:
 *
 *     require_once __DIR__ . '/equasuite-content-client/equasuite-content-client.php';
 *
 * Several plugins may embed this content client on the same site (EquaShop + EquaSign…).
 * The loader is collision-safe: every embedded copy registers its version, and
 * the HIGHEST version boots ONCE (shared class `EquaSuite_Content_Client`), so
 * all hosts share a single, newest implementation. No host-specific state leaks:
 * every call is scoped by the host's own `product_id`.
 *
 * The content client talks to the EquaMarket content server over HTTPS only. It never
 * shares PHP with EquaMarket and does not require EquaMarket to be installed.
 *
 * @package EquaSuite\ContentClient
 */

defined( 'ABSPATH' ) || exit;

/**
 * Version of THIS embedded copy. Bump on every content client change. Kept as a local
 * variable (not a constant) so multiple embedded copies never collide on define().
 */
$equasuite_cc_this_version = '1.0.2';

if ( ! function_exists( 'equasuite_cc_register_candidate' ) ) {

	// First copy to load defines the registry + the picker. Guarded so a second
	// copy (another host plugin) reuses them instead of redeclaring.
	$GLOBALS['equasuite_cc_candidates'] = array();

	/**
	 * Registers an embedded copy as a boot candidate.
	 *
	 * @param string $version Copy version.
	 * @param string $dir     Absolute directory of the copy.
	 * @return void
	 */
	function equasuite_cc_register_candidate( $version, $dir ) {
		$GLOBALS['equasuite_cc_candidates'][ wp_normalize_path( $dir ) ] = (string) $version;
	}

	/**
	 * Boots the highest-versioned embedded copy exactly once.
	 *
	 * @return void
	 */
	function equasuite_cc_boot() {
		$candidates = isset( $GLOBALS['equasuite_cc_candidates'] ) ? $GLOBALS['equasuite_cc_candidates'] : array();
		if ( empty( $candidates ) ) {
			return;
		}
		uasort( $candidates, 'version_compare' ); // ascending by version.
		end( $candidates );
		$dir     = key( $candidates );
		$version = $candidates[ $dir ];
		if ( ! class_exists( 'EquaSuite_Content_Client' ) ) {
			require_once $dir . '/class-equasuite-content-client.php';
		}
		EquaSuite_Content_Client::boot( $dir, $version );
	}

	add_action( 'plugins_loaded', 'equasuite_cc_boot', 20 );
}

equasuite_cc_register_candidate( $equasuite_cc_this_version, __DIR__ );
