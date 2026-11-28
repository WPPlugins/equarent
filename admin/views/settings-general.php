<?php
/**
 * Settings tab (body partial): General — data retention + review requests.
 * (The EquaSuite content opt-in lives on its own "EquaSuite" tab.)
 *
 * @package EquaRent
 *
 * @var array $equarent_settings Current settings.
 * @var bool  $equarent_saved    Just saved.
 */

defined( 'ABSPATH' ) || exit;
?>
<?php if ( ! empty( $equarent_saved ) ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'equarent' ); ?></p></div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="equarent_save_settings" />
	<?php wp_nonce_field( 'equarent_save_settings' ); ?>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Reservation validation', 'equarent' ); ?></h2>
		<label class="equarent-toggle-row">
			<span class="lbl">
				<?php esc_html_e( 'Require owner validation', 'equarent' ); ?>
				<small><?php esc_html_e( 'When on, each booking stays pending until you validate it in Reservations. When off, bookings are validated automatically (except those awaiting online payment).', 'equarent' ); ?></small>
			</span>
			<span class="equarent-switch-wrap"><input type="checkbox" class="equarent-switch__cb" name="equarent_booking_validation_manual" value="1" <?php checked( 'manual' === get_option( 'equarent_booking_validation', 'manual' ) ); ?> /><span class="equarent-switch"></span></span>
		</label>
	</div>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Data', 'equarent' ); ?></h2>
		<label class="equarent-toggle-row">
			<span class="lbl">
				<?php esc_html_e( 'Keep my data if the plugin is deleted', 'equarent' ); ?>
				<small><?php esc_html_e( 'Otherwise everything EquaRent created is removed on uninstall — except the encryption-key line (EQUARENT_KEK) in wp-config.php, which you remove by hand if you no longer need it.', 'equarent' ); ?></small>
			</span>
			<span class="equarent-switch-wrap"><input type="checkbox" class="equarent-switch__cb" name="keep_data_on_uninstall" value="1" <?php checked( ! empty( $equarent_settings['keep_data_on_uninstall'] ) ); ?> /><span class="equarent-switch"></span></span>
		</label>
	</div>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Review requests', 'equarent' ); ?></h2>
		<label class="equarent-toggle-row">
			<span class="lbl">
				<?php esc_html_e( 'Ask guests for a review after their stay', 'equarent' ); ?>
				<small><?php esc_html_e( 'Sends one automatic email a set number of days after check-out.', 'equarent' ); ?></small>
			</span>
			<span class="equarent-switch-wrap"><input type="checkbox" class="equarent-switch__cb" name="review_request_enabled" value="1" <?php checked( ! empty( $equarent_settings['review_request_enabled'] ) ); ?> /><span class="equarent-switch"></span></span>
		</label>
		<div class="equarent-field">
			<label for="equarent-review-delay"><?php esc_html_e( 'Days after check-out', 'equarent' ); ?></label>
			<input type="number" id="equarent-review-delay" name="review_request_delay" value="<?php echo esc_attr( (string) (int) $equarent_settings['review_request_delay'] ); ?>" min="0" max="90" />
		</div>
	</div>

	<p class="equarent-actions">
		<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save settings', 'equarent' ); ?></button>
	</p>
</form>
