<?php
/**
 * Technical settings: uninstall data retention + review-request automation
 * (equarent_settings option), and the EquaSuite content-service opt-in
 * (standalone equarent_content_optin option, non-autoloaded, default OFF).
 *
 * The content opt-in is kept in its own option — not inside equarent_settings —
 * so the transverse content client (client/) can read it without loading the rest
 * of the plugin, exactly as EquaShop/EquaSign do.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Settings {

	const OPTION = 'equarent_settings';

	/** Authorise contacting marketing.equadev.fr for EquaSuite content. Default OFF. */
	const OPT_CONTENT_OPTIN = 'equarent_content_optin';

	public static function get() {
		$opt = get_option( self::OPTION, array() );
		$opt = is_array( $opt ) ? $opt : array();
		return wp_parse_args(
			$opt,
			array(
				'keep_data_on_uninstall' => false,
				'review_request_enabled' => false,
				'review_request_delay'   => 2,
				'reviews_moderation'     => true,
			)
		);
	}

	public static function update( array $in ) {
		// Merge over the current settings so one screen never clobbers another's keys.
		$current = self::get();
		update_option(
			self::OPTION,
			array_merge(
				$current,
				array(
					'keep_data_on_uninstall' => ! empty( $in['keep_data_on_uninstall'] ),
					'review_request_enabled' => ! empty( $in['review_request_enabled'] ),
					'review_request_delay'   => isset( $in['review_request_delay'] ) ? max( 0, min( 90, (int) $in['review_request_delay'] ) ) : 2,
				)
			)
		);
	}

	/** Are guest reviews held for moderation before publishing? (default yes). */
	public static function reviews_moderation() {
		$s = self::get();
		return ! empty( $s['reviews_moderation'] );
	}

	/** Sets the review moderation flag (merges into the settings option). */
	public static function set_reviews_moderation( $on ) {
		$current = self::get();
		$current['reviews_moderation'] = (bool) $on;
		update_option( self::OPTION, $current );
	}

	/**
	 * Has the owner authorised EquaRent to contact the EquaSuite content server
	 * (marketing.equadev.fr)? Default OFF. A technical server-call opt-in, distinct
	 * from any marketing consent, revocable at any time.
	 *
	 * @return bool
	 */
	public static function content_optin() {
		return (bool) get_option( self::OPT_CONTENT_OPTIN, 0 );
	}

	/**
	 * Sets the content-service opt-in flag. Stored non-autoloaded.
	 *
	 * @param bool $on Authorised.
	 * @return void
	 */
	public static function set_content_optin( $on ) {
		update_option( self::OPT_CONTENT_OPTIN, $on ? 1 : 0, false );
	}
}
