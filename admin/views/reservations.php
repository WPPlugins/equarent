<?php
/**
 * Reservations list.
 *
 * @package EquaRent
 *
 * @var array  $equarent_reservations Reservation rows.
 * @var string $equarent_filter       Active status filter ('' = all).
 * @var string $equarent_notice       Notice flag.
 * @var int    $equarent_total        Total matching reservations (for pagination).
 * @var int    $equarent_per_page     Rows per page.
 * @var int    $equarent_paged        Current page (1-based).
 */

defined( 'ABSPATH' ) || exit;

$equarent_status_labels = array(
	'pending'   => __( 'Pending', 'equarent' ),
	'confirmed' => __( 'Confirmed', 'equarent' ),
	'cancelled' => __( 'Cancelled', 'equarent' ),
	'expired'   => __( 'Expired', 'equarent' ),
);
$equarent_filters       = array(
	''          => __( 'All', 'equarent' ),
	'pending'   => __( 'Pending', 'equarent' ),
	'confirmed' => __( 'Confirmed', 'equarent' ),
	'cancelled' => __( 'Cancelled', 'equarent' ),
	'expired'   => __( 'Expired', 'equarent' ),
);
$equarent_base          = admin_url( 'admin.php?page=equarent-reservations' );
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>

	<?php if ( 'cancelled' === $equarent_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Reservation cancelled.', 'equarent' ); ?></p></div>
	<?php elseif ( 'confirmed' === $equarent_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Reservation validated.', 'equarent' ); ?></p></div>
	<?php elseif ( 'deleted' === $equarent_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Reservation deleted.', 'equarent' ); ?></p></div>
	<?php elseif ( 'delete_active' === $equarent_notice ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'This reservation is still active. Cancel it first, then you can delete it.', 'equarent' ); ?></p></div>
	<?php endif; ?>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Reservations', 'equarent' ); ?></h2>

		<p class="equarent-res-filters">
			<?php foreach ( $equarent_filters as $equarent_key => $equarent_label ) : ?>
				<?php $equarent_url = '' === $equarent_key ? $equarent_base : add_query_arg( 'status', $equarent_key, $equarent_base ); ?>
				<a class="<?php echo $equarent_filter === $equarent_key ? 'equarent-res-filter is-active' : 'equarent-res-filter'; ?>" href="<?php echo esc_url( $equarent_url ); ?>"><?php echo esc_html( $equarent_label ); ?></a>
			<?php endforeach; ?>
		</p>

		<?php if ( empty( $equarent_reservations ) ) : ?>
			<p class="equarent-muted"><em><?php esc_html_e( 'No reservations yet.', 'equarent' ); ?></em></p>
		<?php else : ?>
			<table class="widefat striped equarent-res-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Reference', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Dates', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Guests', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Guest', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Status', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Total', 'equarent' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $equarent_reservations as $equarent_r ) : ?>
						<?php $equarent_st = isset( $equarent_status_labels[ $equarent_r->status ] ) ? $equarent_status_labels[ $equarent_r->status ] : $equarent_r->status; ?>
						<tr>
							<td><code><?php echo esc_html( $equarent_r->reference ); ?></code></td>
							<td><?php echo esc_html( $equarent_r->checkin . ' → ' . $equarent_r->checkout ); ?></td>
							<td><?php echo esc_html( (string) (int) $equarent_r->guests ); ?></td>
							<td>
								<?php echo esc_html( $equarent_r->guest_name ); ?>
								<?php if ( is_email( $equarent_r->guest_email ) ) : ?>
									<br /><a href="<?php echo esc_url( 'mailto:' . $equarent_r->guest_email ); ?>"><?php echo esc_html( $equarent_r->guest_email ); ?></a>
								<?php endif; ?>
							</td>
							<td><span class="equarent-badge equarent-badge--<?php echo esc_attr( $equarent_r->status ); ?>"><?php echo esc_html( $equarent_st ); ?></span></td>
							<td><?php echo esc_html( EquaRent_Pricing::to_display( $equarent_r->total ) . ' ' . $equarent_r->currency ); ?></td>
							<td>
								<?php if ( 'pending' === $equarent_r->status && (int) $equarent_r->deposit <= 0 ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
										<input type="hidden" name="action" value="equarent_confirm_reservation" />
										<input type="hidden" name="reference" value="<?php echo esc_attr( $equarent_r->reference ); ?>" />
										<?php wp_nonce_field( 'equarent_confirm_reservation' ); ?>
										<button type="submit" class="button-link"><?php esc_html_e( 'Validate', 'equarent' ); ?></button>
									</form>
								<?php endif; ?>
								<?php if ( 'cancelled' !== $equarent_r->status && 'expired' !== $equarent_r->status ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" data-equarent-confirm="<?php echo esc_attr( __( 'Cancel this reservation? Its dates will be freed.', 'equarent' ) ); ?>">
										<input type="hidden" name="action" value="equarent_cancel_reservation" />
										<input type="hidden" name="reference" value="<?php echo esc_attr( $equarent_r->reference ); ?>" />
										<?php wp_nonce_field( 'equarent_cancel_reservation' ); ?>
										<button type="submit" class="button-link delete"><?php esc_html_e( 'Cancel', 'equarent' ); ?></button>
									</form>
								<?php endif; ?>
								<?php if ( EquaRent_Reservation::is_deletable( $equarent_r ) ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" data-equarent-confirm="<?php echo esc_attr( __( 'Delete this reservation permanently? This cannot be undone.', 'equarent' ) ); ?>">
										<input type="hidden" name="action" value="equarent_delete_reservation" />
										<input type="hidden" name="reference" value="<?php echo esc_attr( $equarent_r->reference ); ?>" />
										<?php wp_nonce_field( 'equarent_delete_reservation' ); ?>
										<button type="submit" class="button-link delete"><?php esc_html_e( 'Delete', 'equarent' ); ?></button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( (int) $equarent_total > (int) $equarent_per_page ) : ?>
				<?php
				$equarent_pages   = (int) ceil( $equarent_total / $equarent_per_page );
				$equarent_pg_base = '' === $equarent_filter ? $equarent_base : add_query_arg( 'status', $equarent_filter, $equarent_base );
				?>
				<div class="equarent-res-pagination">
					<?php if ( $equarent_paged > 1 ) : ?>
						<a class="button" href="<?php echo esc_url( add_query_arg( 'paged', $equarent_paged - 1, $equarent_pg_base ) ); ?>"><?php esc_html_e( '← Previous', 'equarent' ); ?></a>
					<?php endif; ?>
					<span class="equarent-res-pageinfo">
						<?php
						/* translators: 1: current page number, 2: total number of pages. */
						echo esc_html( sprintf( __( 'Page %1$s of %2$s', 'equarent' ), number_format_i18n( $equarent_paged ), number_format_i18n( $equarent_pages ) ) );
						?>
					</span>
					<?php if ( $equarent_paged < $equarent_pages ) : ?>
						<a class="button" href="<?php echo esc_url( add_query_arg( 'paged', $equarent_paged + 1, $equarent_pg_base ) ); ?>"><?php esc_html_e( 'Next →', 'equarent' ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
