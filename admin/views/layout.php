<?php
/**
 * Site layout configurator mount point. The interactive UI (Preact) mounts into the container;
 * without JS the shortcode still renders the default/ saved layout, so the site is never broken.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>
	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Site layout', 'equarent' ); ?></h2>
		<p class="equarent-muted"><?php esc_html_e( 'Build your site as pages: drag elements from the right into each page, arrange the menu, and save. Place [equarent_site] on a page for the whole site, or [equarent_page slug="…"] to embed a single page anywhere.', 'equarent' ); ?></p>
		<div id="equarent-configurator"><p class="equarent-muted"><?php esc_html_e( 'Loading…', 'equarent' ); ?></p></div>
	</div>
</div>
