<?php
/**
 * Admin dashboard — startup checklist + upcoming arrivals.
 *
 * @package EquaRent
 *
 * @var array $equarent_checklist Checklist items (label, done, url).
 * @var array $equarent_upcoming  Upcoming confirmed reservations.
 * @var int   $equarent_pending   Pending reservation count.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Upcoming arrivals', 'equarent' ); ?></h2>
		<?php if ( $equarent_pending > 0 ) : ?>
			<p class="equarent-muted">
				<?php
				/* translators: %d: number of pending reservations. */
				echo esc_html( sprintf( _n( '%d reservation awaiting payment.', '%d reservations awaiting payment.', $equarent_pending, 'equarent' ), $equarent_pending ) );
				?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=equarent-reservations&status=pending' ) ); ?>"><?php esc_html_e( 'View', 'equarent' ); ?></a>
			</p>
		<?php endif; ?>

		<?php if ( empty( $equarent_upcoming ) ) : ?>
			<p class="equarent-muted"><em><?php esc_html_e( 'No upcoming confirmed bookings yet.', 'equarent' ); ?></em></p>
		<?php else : ?>
			<table class="widefat striped equarent-res-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Check-in', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Check-out', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Guest', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Reference', 'equarent' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $equarent_upcoming as $equarent_res ) : ?>
						<tr>
							<td><?php echo esc_html( $equarent_res->checkin ); ?></td>
							<td><?php echo esc_html( $equarent_res->checkout ); ?></td>
							<td><?php echo esc_html( $equarent_res->guest_name ); ?></td>
							<td><code><?php echo esc_html( $equarent_res->reference ); ?></code></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>
