<?php
/**
 * Plugin Name:       EquaRent
 * Plugin URI:        https://equasuite.equadev.fr/shop/equarent
 * Description:       Build the complete website of your holiday rental and take direct, Stripe-paid bookings, kept in sync with the OTA calendars (iCal).
 * Version:           1.0.29
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            EquaDev
 * Author URI:        https://equasuite.equadev.fr
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       equarent
 * Domain Path:       /languages
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

define( 'EQUARENT_VERSION', '1.0.29' );
define( 'EQUARENT_DB_VERSION', '11' );
define( 'EQUARENT_FILE', __FILE__ );
define( 'EQUARENT_DIR', plugin_dir_path( __FILE__ ) );
define( 'EQUARENT_URL', plugin_dir_url( __FILE__ ) );
define( 'EQUARENT_BASENAME', plugin_basename( __FILE__ ) );
define( 'EQUARENT_CAP', 'manage_equarent' );

/**
 * Cache-busting version for a bundled asset: the plugin version plus the file's
 * modification time. This guarantees browsers fetch fresh CSS/JS whenever a file
 * actually changes, even between pre-release builds that keep the same version.
 *
 * @param string $rel Asset path relative to the plugin root (e.g. 'assets/js/foo.js').
 * @return string Version string for wp_enqueue_* / wp_register_*.
 */
function equarent_asset_ver( $rel ) {
	$mtime = @filemtime( EQUARENT_DIR . ltrim( $rel, '/' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- missing file simply falls back to the plugin version.
	return $mtime ? EQUARENT_VERSION . '.' . $mtime : EQUARENT_VERSION;
}

require_once EQUARENT_DIR . 'includes/class-equarent-db.php';
require_once EQUARENT_DIR . 'includes/class-equarent-settings.php';
require_once EQUARENT_DIR . 'includes/class-equarent-i18n.php';
require_once EQUARENT_DIR . 'includes/class-equarent-amenities.php';
require_once EQUARENT_DIR . 'includes/class-equarent-listing.php';
require_once EQUARENT_DIR . 'includes/class-equarent-pricing.php';
require_once EQUARENT_DIR . 'includes/class-equarent-rates.php';
require_once EQUARENT_DIR . 'includes/class-equarent-availability.php';
require_once EQUARENT_DIR . 'includes/class-equarent-crypto.php';
require_once EQUARENT_DIR . 'includes/class-equarent-kek.php';
require_once EQUARENT_DIR . 'includes/class-equarent-reservation.php';
require_once EQUARENT_DIR . 'includes/class-equarent-reviews.php';
require_once EQUARENT_DIR . 'includes/class-equarent-stripe.php';
require_once EQUARENT_DIR . 'includes/class-equarent-email-templates.php';
require_once EQUARENT_DIR . 'includes/class-equarent-mailer.php';
require_once EQUARENT_DIR . 'includes/class-equarent-emails.php';
require_once EQUARENT_DIR . 'includes/class-equarent-ical.php';
require_once EQUARENT_DIR . 'includes/class-equarent-channels.php';
require_once EQUARENT_DIR . 'includes/class-equarent-seo.php';
require_once EQUARENT_DIR . 'includes/class-equarent-legal.php';
require_once EQUARENT_DIR . 'includes/class-equarent-footer.php';
require_once EQUARENT_DIR . 'includes/class-equarent-content.php';
require_once EQUARENT_DIR . 'includes/class-equarent-sections.php';

// Embeddable EquaSuite content client (content client) — bundled under client/, embedded
// top-level before plugins_loaded. Collision-safe across EquaSuite plugins; the
// highest-versioned copy boots once as the shared EquaSuite_Content_Client.
require_once EQUARENT_DIR . 'client/equasuite-content-client.php';
require_once EQUARENT_DIR . 'includes/class-equarent-front.php';
require_once EQUARENT_DIR . 'includes/class-equarent-payment-result.php';
require_once EQUARENT_DIR . 'includes/class-equarent-rest.php';
require_once EQUARENT_DIR . 'includes/class-equarent-activator.php';
require_once EQUARENT_DIR . 'includes/class-equarent.php';

register_activation_hook( __FILE__, array( 'EquaRent_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'EquaRent_Activator', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'EquaRent', 'instance' ) );
