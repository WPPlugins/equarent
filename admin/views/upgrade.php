<?php
/**
 * "Upgrade to Pro" information screen.
 *
 * A plain information screen describing what EquaRent Pro adds, with a single
 * outbound call to action to the public "how to install" page. No network call,
 * no installation (WordPress.org disallows a plugin installing an external
 * premium package).
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

$equarent_upgrade_features = array(
	__( 'Several properties, each with its own calendar, content and settings.', 'equarent' ),
	__( 'Additional custom front languages.', 'equarent' ),
	__( 'Flexible deposits (a percentage, or a fixed amount per night) and advanced discount rules.', 'equarent' ),
	__( 'Import of reviews from other platforms (Google, Booking.com…), shown with an origin badge.', 'equarent' ),
	__( 'Google Analytics & Ads (gtag) for traffic and ad-campaign conversion tracking.', 'equarent' ),
	__( 'Advanced page-builder blocks for the site layout: HTML, shortcode, and link/anchor button blocks.', 'equarent' ),
	__( 'Per-property iCal calendars, plus two-way channel sync through a channel manager such as Smoobu — syncing bookings and rates as well as the availability that iCal exchanges.', 'equarent' ),
	__( 'Premium section blocks.', 'equarent' ),
);

$equarent_upgrade_url = (string) apply_filters( 'equarent_upgrade_url', 'https://equasuite.equadev.fr/pro/how-to-install?plugin=equarent' );
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>
	<h1 class="equarent-settings-title"><?php esc_html_e( 'Upgrade to EquaRent Pro', 'equarent' ); ?></h1>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'What EquaRent Pro adds', 'equarent' ); ?></h2>
		<p class="equarent-muted"><?php esc_html_e( 'EquaRent Pro extends the free plugin with the following features:', 'equarent' ); ?></p>
		<ul class="equarent-pro-list">
			<?php foreach ( $equarent_upgrade_features as $equarent_feature ) : ?>
				<li>&#10003; <?php echo esc_html( $equarent_feature ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p><?php esc_html_e( 'The button below opens the page where you can get EquaRent Pro and follow the installation steps.', 'equarent' ); ?></p>
		<p class="equarent-actions">
			<a class="button button-primary button-hero" href="<?php echo esc_url( $equarent_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get EquaRent Pro', 'equarent' ); ?></a>
		</p>
		<p class="equarent-muted"><?php esc_html_e( 'The free edition stays fully functional — Pro is an optional upgrade, installed separately.', 'equarent' ); ?></p>
	</div>
</div>
