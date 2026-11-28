<?php
/**
 * Settings tab body: EquaSuite content service (server-call opt-in).
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

$equarent_intro = __( 'EquaRent can display EquaSuite offers and news — a banner plus an “EquaSuite” page — inside its admin, loaded over HTTPS from marketing.equadev.fr. The only information transmitted is technical and used solely for this feature: the plugin identifier, a content-set key (which set of news/offers to return), the admin display language, and — as with any web request — your site URL (via the WordPress user-agent) and your IP. None of it is stored or used for any unsolicited communication, and the service is purely passive (it only returns content to display). Contacting the server requires your explicit authorisation — a technical opt-in, distinct from any marketing consent, revocable at any time. Off by default: nothing is fetched.', 'equarent' );
$equarent_optin = EquaRent_Settings::content_optin();
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="equarent_settings_content" />
	<?php wp_nonce_field( 'equarent_settings_content' ); ?>
	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'EquaSuite content service', 'equarent' ); ?></h2>
		<p class="equarent-muted"><?php echo esc_html( $equarent_intro ); ?></p>
		<label class="equarent-toggle-row">
			<span class="lbl">
				<?php esc_html_e( 'Authorise contacting marketing.equadev.fr', 'equarent' ); ?>
				<small><?php esc_html_e( 'Allow EquaRent to contact marketing.equadev.fr to display EquaSuite content. OFF by default. Revocable at any time.', 'equarent' ); ?></small>
			</span>
			<span class="equarent-switch-wrap"><input type="checkbox" class="equarent-switch__cb" name="content_optin" value="1" <?php checked( $equarent_optin, true ); ?> /><span class="equarent-switch"></span></span>
		</label>
	</div>
	<p class="equarent-actions">
		<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save', 'equarent' ); ?></button>
	</p>
</form>
