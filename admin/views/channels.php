<?php
/**
 * Channels — iCal import feeds + our export feed.
 *
 * EquaRent imports every iCal feed you connect: "Add a channel" stores a feed, "Remove" clears a feed and
 * its imported blocks.
 *
 * @package EquaRent
 *
 * @var array  $equarent_feeds      Channel records.
 * @var string $equarent_export_url Our .ics export URL.
 * @var string $equarent_notice     Notice flag.
 */

defined( 'ABSPATH' ) || exit;

$equarent_notices = array(
	'saved'    => __( 'Channel added.', 'equarent' ),
	'removed'  => __( 'Channel removed.', 'equarent' ),
	'synced'   => __( 'Channels synced.', 'equarent' ),
	'interval' => __( 'Sync frequency saved.', 'equarent' ),
);
$equarent_errors = array(
	'invalid' => __( 'That does not look like a valid feed URL, or it is already connected. Paste the full http(s):// (or webcal://) address your platform gives you; local or private addresses are not accepted.', 'equarent' ),
);
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>

	<?php if ( isset( $equarent_errors[ $equarent_notice ] ) ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $equarent_errors[ $equarent_notice ] ); ?></p></div>
	<?php elseif ( isset( $equarent_notices[ $equarent_notice ] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $equarent_notices[ $equarent_notice ] ); ?></p></div>
	<?php endif; ?>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Import calendars', 'equarent' ); ?></h2>
		<p class="equarent-muted"><?php esc_html_e( 'Connect the iCal feed URLs your platforms (Airbnb, Booking.com, Vrbo…) give you. Each feed\'s booked dates are blocked automatically, imported on the schedule you set below.', 'equarent' ); ?></p>

		<?php if ( ! empty( $equarent_feeds ) ) : ?>
			<table class="widefat striped equarent-seasons">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Channel', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Feed URL', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Last sync', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Status', 'equarent' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $equarent_feeds as $equarent_feed ) : ?>
						<tr>
							<td><?php echo esc_html( isset( $equarent_feed['label'] ) ? $equarent_feed['label'] : '' ); ?></td>
							<td class="equarent-break"><?php echo esc_html( isset( $equarent_feed['url'] ) ? $equarent_feed['url'] : '' ); ?></td>
							<td><?php echo esc_html( isset( $equarent_feed['last_sync'] ) && '' !== $equarent_feed['last_sync'] ? $equarent_feed['last_sync'] : '—' ); ?></td>
							<td>
								<?php $equarent_st = isset( $equarent_feed['last_status'] ) ? $equarent_feed['last_status'] : ''; ?>
								<span class="equarent-badge equarent-badge--<?php echo 'ok' === $equarent_st ? 'confirmed' : ( 'error' === $equarent_st ? 'cancelled' : 'expired' ); ?>">
									<?php echo esc_html( 'ok' === $equarent_st ? __( 'OK', 'equarent' ) : ( 'error' === $equarent_st ? __( 'Error', 'equarent' ) : __( 'Not synced', 'equarent' ) ) ); ?>
								</span>
							</td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-equarent-confirm="<?php echo esc_attr( __( 'Remove this channel? Its imported blocks will be cleared.', 'equarent' ) ); ?>">
									<input type="hidden" name="action" value="equarent_remove_channel" />
									<input type="hidden" name="id" value="<?php echo esc_attr( isset( $equarent_feed['id'] ) ? $equarent_feed['id'] : '' ); ?>" />
									<?php wp_nonce_field( 'equarent_remove_channel' ); ?>
									<button type="submit" class="button-link delete"><?php esc_html_e( 'Remove', 'equarent' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;">
				<input type="hidden" name="action" value="equarent_sync_channels" />
				<?php wp_nonce_field( 'equarent_sync_channels' ); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Sync now', 'equarent' ); ?></button>
			</form>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="equarent-season-add">
			<input type="hidden" name="action" value="equarent_add_channel" />
			<?php wp_nonce_field( 'equarent_add_channel' ); ?>
			<h3 class="equarent-amenity-group__title"><?php esc_html_e( 'Add a channel', 'equarent' ); ?></h3>
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-ch-label"><?php esc_html_e( 'Label', 'equarent' ); ?></label>
					<input type="text" id="equarent-ch-label" name="label" maxlength="190" placeholder="Airbnb" />
				</div>
				<div class="equarent-field">
					<label for="equarent-ch-url"><?php esc_html_e( 'iCal feed URL', 'equarent' ); ?></label>
					<input type="url" id="equarent-ch-url" name="url" class="regular-text" required />
				</div>
			</div>
			<p class="equarent-channel-actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Add channel', 'equarent' ); ?></button>
			</p>
		</form>
	</div>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Sync frequency', 'equarent' ); ?></h2>
		<p class="equarent-muted"><?php esc_html_e( 'How often EquaRent imports the platform feeds. Note: effective freshness is also bound by how often each platform republishes its feed and by your site’s traffic (WordPress schedules run on page visits).', 'equarent' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="equarent_save_sync_interval" />
			<?php wp_nonce_field( 'equarent_save_sync_interval' ); ?>
			<div class="equarent-field">
				<label for="equarent-sync-interval"><?php esc_html_e( 'Import every', 'equarent' ); ?></label>
				<select id="equarent-sync-interval" name="sync_interval">
					<?php foreach ( $equarent_intervals as $equarent_ik => $equarent_idef ) : ?>
						<option value="<?php echo esc_attr( $equarent_ik ); ?>" <?php selected( $equarent_ik, $equarent_interval ); ?>><?php echo esc_html( $equarent_idef[2] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<p class="equarent-actions"><button type="submit" class="button button-primary"><?php esc_html_e( 'Save frequency', 'equarent' ); ?></button></p>
		</form>
	</div>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Export calendar', 'equarent' ); ?></h2>
		<p class="equarent-muted"><?php esc_html_e( 'Give this URL to each platform so they block the dates booked directly on your site.', 'equarent' ); ?></p>
		<div class="equarent-field">
			<input type="text" value="<?php echo esc_attr( $equarent_export_url ); ?>" class="large-text" readonly data-equarent-select-on-focus />
		</div>
	</div>
</div>
