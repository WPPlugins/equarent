<?php
/**
 * Appearance settings — ambiance, accent, logo, footer, social links.
 *
 * @package EquaRent
 *
 * @var array $equarent_appearance Current appearance settings.
 * @var array $equarent_ambiances  Allowed ambiance keys.
 * @var bool  $equarent_saved      Just saved.
 */

defined( 'ABSPATH' ) || exit;

$equarent_gallery_mode_labels = array(
	'grid'     => __( 'Grid', 'equarent' ),
	'masonry'  => __( 'Masonry', 'equarent' ),
	'mosaic'   => __( 'Mosaic (featured)', 'equarent' ),
	'carousel' => __( 'Carousel', 'equarent' ),
	'fade'     => __( 'Fade slideshow', 'equarent' ),
);
$equarent_social_labels = array(
	'website'   => __( 'Website', 'equarent' ),
	'instagram' => __( 'Instagram', 'equarent' ),
	'facebook'  => __( 'Facebook', 'equarent' ),
	'airbnb'    => __( 'Airbnb', 'equarent' ),
	'booking'   => __( 'Booking.com', 'equarent' ),
);
$equarent_social = is_array( $equarent_appearance['social'] ) ? $equarent_appearance['social'] : array();
$equarent_logo   = (int) $equarent_appearance['logo_id'];
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>

	<?php if ( ! empty( $equarent_saved ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Appearance saved.', 'equarent' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="equarent_save_appearance" />
		<?php wp_nonce_field( 'equarent_save_appearance' ); ?>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Theme', 'equarent' ); ?></h2>
			<div class="equarent-grid">
				<?php $equarent_colors = EquaRent_Front::resolved_colors( $equarent_appearance ); ?>
				<div class="equarent-field">
					<label for="equarent-accent"><?php esc_html_e( 'Accent colour', 'equarent' ); ?></label>
					<input type="color" id="equarent-accent" name="accent" value="<?php echo esc_attr( $equarent_colors['accent'] ); ?>" data-equarent-ambiance-accent />
					<p class="equarent-hint"><?php esc_html_e( 'The main brand colour used across your site.', 'equarent' ); ?></p>
				</div>
				<div class="equarent-field">
					<label for="equarent-deep"><?php esc_html_e( 'Deep colour', 'equarent' ); ?></label>
					<input type="color" id="equarent-deep" name="deep" value="<?php echo esc_attr( $equarent_colors['deep'] ); ?>" data-equarent-ambiance-deep />
					<p class="equarent-hint"><?php esc_html_e( 'The dark colour used for the hero and footer.', 'equarent' ); ?></p>
				</div>
				<p class="equarent-hint" style="grid-column:1/-1;margin:0;"><?php esc_html_e( 'Gallery style is set under My property → Photos; review display under Reviews → Settings.', 'equarent' ); ?></p>
			</div>

			<div class="equarent-field">
				<span class="equarent-field__legend"><?php esc_html_e( 'Logo', 'equarent' ); ?></span>
				<div class="equarent-logo-picker">
					<div class="equarent-logo-preview" data-equarent-logo-preview>
						<?php
						if ( $equarent_logo > 0 ) {
							echo wp_get_attachment_image( $equarent_logo, 'medium', false, array( 'alt' => '' ) );
						}
						?>
					</div>
					<input type="hidden" name="logo_id" value="<?php echo esc_attr( (string) $equarent_logo ); ?>" data-equarent-logo-id />
					<button type="button" class="button" data-equarent-logo-select><?php esc_html_e( 'Select logo', 'equarent' ); ?></button>
					<button type="button" class="button-link delete" data-equarent-logo-remove <?php echo $equarent_logo > 0 ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'equarent' ); ?></button>
				</div>
			</div>
		</div>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Social links', 'equarent' ); ?></h2>
			<p class="equarent-muted">
				<?php esc_html_e( 'Build your footer (columns, links, images) visually under', 'equarent' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=equarent-footer' ) ); ?>"><?php esc_html_e( 'EquaRent → Footer', 'equarent' ); ?></a>.
			</p>
			<div class="equarent-grid">
				<?php foreach ( $equarent_social_labels as $equarent_net => $equarent_net_label ) : ?>
					<div class="equarent-field">
						<label for="equarent-social-<?php echo esc_attr( $equarent_net ); ?>"><?php echo esc_html( $equarent_net_label ); ?></label>
						<input type="url" id="equarent-social-<?php echo esc_attr( $equarent_net ); ?>" name="social[<?php echo esc_attr( $equarent_net ); ?>]" value="<?php echo esc_attr( isset( $equarent_social[ $equarent_net ] ) ? $equarent_social[ $equarent_net ] : '' ); ?>" />
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<p class="equarent-actions">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save appearance', 'equarent' ); ?></button>
		</p>
	</form>
</div>
