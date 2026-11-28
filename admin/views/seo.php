<?php
/**
 * SEO settings page — search metadata + optional Google plumbing.
 *
 * @package EquaRent
 *
 * @var array $equarent_seo   Current SEO settings.
 * @var bool  $equarent_saved Just saved.
 */

defined( 'ABSPATH' ) || exit;

$equarent_og_url = (int) $equarent_seo['og_image_id'] > 0 ? wp_get_attachment_image_url( (int) $equarent_seo['og_image_id'], 'medium' ) : '';
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>
	<h1 class="equarent-settings-title"><?php esc_html_e( 'SEO', 'equarent' ); ?></h1>

	<?php if ( ! empty( $equarent_saved ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'SEO settings saved.', 'equarent' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="equarent_save_seo" />
		<?php wp_nonce_field( 'equarent_save_seo' ); ?>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Search &amp; social', 'equarent' ); ?></h2>
			<p class="equarent-muted"><?php esc_html_e( 'These control how your rental page appears in search engines and when shared on social networks. Leave a field blank to fall back to your property name, description and first photo.', 'equarent' ); ?></p>

			<div class="equarent-field">
				<label for="equarent-meta-title"><?php esc_html_e( 'Page title', 'equarent' ); ?></label>
				<input type="text" id="equarent-meta-title" name="meta_title" value="<?php echo esc_attr( $equarent_seo['meta_title'] ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'Defaults to your property name', 'equarent' ); ?>" />
			</div>

			<div class="equarent-field">
				<label for="equarent-meta-desc"><?php esc_html_e( 'Meta description', 'equarent' ); ?></label>
				<textarea id="equarent-meta-desc" name="meta_description" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'Defaults to a trimmed version of your short description', 'equarent' ); ?>"><?php echo esc_textarea( $equarent_seo['meta_description'] ); ?></textarea>
			</div>

			<div class="equarent-field" data-equarent-image>
				<label><?php esc_html_e( 'Social share image (Open Graph / Twitter)', 'equarent' ); ?></label>
				<div data-equarent-image-preview class="equarent-logo-preview">
					<?php if ( $equarent_og_url ) : ?>
						<img src="<?php echo esc_url( $equarent_og_url ); ?>" alt="" style="max-height:120px;width:auto;border-radius:8px;" />
					<?php endif; ?>
				</div>
				<input type="hidden" name="og_image_id" value="<?php echo esc_attr( (string) (int) $equarent_seo['og_image_id'] ); ?>" data-equarent-image-id />
				<p class="equarent-field-actions">
					<button type="button" class="button" data-equarent-image-select data-title="<?php esc_attr_e( 'Social share image', 'equarent' ); ?>"><?php esc_html_e( 'Choose image', 'equarent' ); ?></button>
					<button type="button" class="button-link" data-equarent-image-remove<?php echo $equarent_og_url ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'equarent' ); ?></button>
				</p>
			</div>

			<label class="equarent-toggle-row">
				<span class="lbl">
					<?php esc_html_e( 'Ask search engines not to index this page', 'equarent' ); ?>
					<small><?php esc_html_e( 'Adds a noindex robots tag. Leave off for a public rental site.', 'equarent' ); ?></small>
				</span>
				<span class="equarent-switch-wrap"><input type="checkbox" class="equarent-switch__cb" name="noindex" value="1" <?php checked( ! empty( $equarent_seo['noindex'] ) ); ?> /><span class="equarent-switch"></span></span>
			</label>
		</div>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Google Search Console', 'equarent' ); ?></h2>
			<p class="equarent-muted"><?php esc_html_e( 'Optional. This only prints a verification meta tag so Google can confirm you own the site — it sends nothing by itself.', 'equarent' ); ?></p>
			<div class="equarent-field">
				<label for="equarent-gsv"><?php esc_html_e( 'Search Console verification token', 'equarent' ); ?></label>
				<input type="text" id="equarent-gsv" name="google_site_verification" value="<?php echo esc_attr( $equarent_seo['google_site_verification'] ); ?>" class="large-text" placeholder="e.g. aBc123…" />
				<p class="equarent-hint"><?php esc_html_e( 'Paste only the token from Google’s “HTML tag” method (the content value), not the whole meta tag.', 'equarent' ); ?></p>
			</div>
		</div>

		<p class="equarent-actions">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save SEO settings', 'equarent' ); ?></button>
		</p>
	</form>
</div>
