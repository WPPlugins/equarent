<?php
/**
 * Calendar screen — month grid of availability + manual block / unblock.
 *
 * @package EquaRent
 *
 * @var string            $equarent_month  Displayed month, YYYY-MM.
 * @var string            $equarent_today  Today, Y-m-d (site time).
 * @var DateTimeImmutable $equarent_first  First day of the month.
 * @var DateTimeImmutable $equarent_last   Last day of the month.
 * @var array             $equarent_occ    Occupied days in the month (date => row).
 * @var string            $equarent_prev   Previous month, YYYY-MM.
 * @var string            $equarent_next   Next month, YYYY-MM.
 * @var string            $equarent_notice Notice flag.
 */

defined( 'ABSPATH' ) || exit;

$equarent_weekdays = array(
	__( 'Mon', 'equarent' ),
	__( 'Tue', 'equarent' ),
	__( 'Wed', 'equarent' ),
	__( 'Thu', 'equarent' ),
	__( 'Fri', 'equarent' ),
	__( 'Sat', 'equarent' ),
	__( 'Sun', 'equarent' ),
);

$equarent_status_label = array(
	'available' => __( 'Available', 'equarent' ),
	'booked'    => __( 'Booked', 'equarent' ),
	'blocked'   => __( 'Blocked', 'equarent' ),
);

$equarent_notices = array(
	'blocked'   => __( 'Dates blocked.', 'equarent' ),
	'unblocked' => __( 'Dates unblocked.', 'equarent' ),
);

$equarent_lead      = ( (int) $equarent_first->format( 'N' ) ) - 1; // leading blanks (Mon-start).
$equarent_days      = (int) $equarent_last->format( 'j' );
$equarent_month_lbl = date_i18n( 'F Y', $equarent_first->getTimestamp() );
$equarent_nav_url   = admin_url( 'admin.php?page=equarent-calendar' );
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>

	<?php if ( isset( $equarent_notices[ $equarent_notice ] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $equarent_notices[ $equarent_notice ] ); ?></p></div>
	<?php elseif ( 'range_error' === $equarent_notice ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Please choose a valid date range (end on or after start).', 'equarent' ); ?></p></div>
	<?php endif; ?>

	<div class="equarent-card">
		<div class="equarent-cal-head">
			<a class="button" href="<?php echo esc_url( add_query_arg( 'cal_month', $equarent_prev, $equarent_nav_url ) ); ?>">&larr;</a>
			<h2 class="equarent-admin__title equarent-cal-title"><?php echo esc_html( $equarent_month_lbl ); ?></h2>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'cal_month', $equarent_next, $equarent_nav_url ) ); ?>">&rarr;</a>
		</div>

		<div class="equarent-cal" role="grid">
			<div class="equarent-cal__row equarent-cal__row--head" role="row">
				<?php foreach ( $equarent_weekdays as $equarent_wd ) : ?>
					<div class="equarent-cal__dow" role="columnheader"><?php echo esc_html( $equarent_wd ); ?></div>
				<?php endforeach; ?>
			</div>
			<div class="equarent-cal__grid">
				<?php for ( $equarent_i = 0; $equarent_i < $equarent_lead; $equarent_i++ ) : ?>
					<div class="equarent-cal__cell equarent-cal__cell--empty" role="gridcell" aria-hidden="true"></div>
				<?php endfor; ?>

				<?php
				for ( $equarent_d = 1; $equarent_d <= $equarent_days; $equarent_d++ ) :
					$equarent_date   = sprintf( '%s-%02d', $equarent_month, $equarent_d );
					$equarent_status = isset( $equarent_occ[ $equarent_date ] ) ? $equarent_occ[ $equarent_date ]['status'] : 'available';
					if ( ! isset( $equarent_status_label[ $equarent_status ] ) ) {
						$equarent_status = 'blocked';
					}
					$equarent_past = $equarent_date < $equarent_today;
					$equarent_cls  = 'equarent-cal__cell is-' . $equarent_status . ( $equarent_past ? ' is-past' : '' );
					?>
					<div class="<?php echo esc_attr( $equarent_cls ); ?>" role="gridcell">
						<span class="equarent-cal__num"><?php echo esc_html( (string) $equarent_d ); ?></span>
						<?php if ( 'available' !== $equarent_status ) : ?>
							<span class="equarent-cal__mark" aria-hidden="true"><?php echo 'booked' === $equarent_status ? '&#9679;' : '&#9632;'; ?></span>
						<?php endif; ?>
						<span class="screen-reader-text"><?php echo esc_html( $equarent_status_label[ $equarent_status ] ); ?></span>
					</div>
				<?php endfor; ?>
			</div>
		</div>

		<ul class="equarent-cal-legend">
			<li class="is-available"><span class="equarent-cal-legend__sw"></span><?php esc_html_e( 'Available', 'equarent' ); ?></li>
			<li class="is-booked"><span class="equarent-cal-legend__sw">&#9679;</span><?php esc_html_e( 'Booked', 'equarent' ); ?></li>
			<li class="is-blocked"><span class="equarent-cal-legend__sw">&#9632;</span><?php esc_html_e( 'Blocked', 'equarent' ); ?></li>
		</ul>
	</div>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Block or unblock dates', 'equarent' ); ?></h2>
		<p class="equarent-muted"><?php esc_html_e( 'Blocking marks the free days of the range unavailable. Unblocking only removes manual blocks — it never touches a booking.', 'equarent' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="equarent-cal-form">
			<input type="hidden" name="action" value="equarent_calendar" />
			<?php wp_nonce_field( 'equarent_calendar' ); ?>
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-cal-from"><?php esc_html_e( 'From', 'equarent' ); ?></label>
					<input type="date" id="equarent-cal-from" name="date_from" required />
				</div>
				<div class="equarent-field">
					<label for="equarent-cal-to"><?php esc_html_e( 'To', 'equarent' ); ?></label>
					<input type="date" id="equarent-cal-to" name="date_to" required />
				</div>
				<div class="equarent-field">
					<label for="equarent-cal-note"><?php esc_html_e( 'Note (optional)', 'equarent' ); ?></label>
					<input type="text" id="equarent-cal-note" name="note" maxlength="255" />
				</div>
			</div>
			<p class="equarent-actions">
				<button type="submit" class="button button-primary" name="mode" value="block"><?php esc_html_e( 'Block', 'equarent' ); ?></button>
				<button type="submit" class="button" name="mode" value="unblock"><?php esc_html_e( 'Unblock', 'equarent' ); ?></button>
			</p>
		</form>
	</div>
</div>
