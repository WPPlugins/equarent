<?php
/**
 * Core bootstrap.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		EquaRent_DB::maybe_upgrade();
		// No load_plugin_textdomain(): WordPress.org-hosted plugins have their translations
		// auto-loaded by WordPress (>= 4.6) under the plugin slug.

		if ( is_admin() ) {
			require_once EQUARENT_DIR . 'admin/class-equarent-admin.php';
			EquaRent_Admin::instance();
		}

		// Front multi-language engine: translate equarent-domain strings to the
		// current front language (admin stays English) + persist the chosen language.
		EquaRent_I18n::register_front_filters();
		add_action( 'init', array( 'EquaRent_I18n', 'maybe_persist_language' ) );

		// Front site renderer (shortcode + assets), needed on front and admin (shortcode registration).
		EquaRent_Front::instance();
		EquaRent_Payment_Result::init();
		EquaRent_Rest::instance();
		EquaRent_Stripe::instance();
		EquaRent_Emails::instance();
		EquaRent_Channels::instance();
		EquaRent_Seo::instance();

		// EquaSuite content connector (admin banner + "EquaSuite" showcase page over HTTPS).
		EquaRent_Content::init();

		// Release nights held by abandoned pending bookings, hourly (alongside the channel sync).
		add_action( EquaRent_Channels::CRON_HOOK, array( 'EquaRent_Reservation', 'expire_stale' ) );

		// Neutral, generic extension point: the core has finished loading its own units.
		do_action( 'equarent_loaded' );
	}
}
