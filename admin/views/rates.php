<?php
/**
 * Pricing screen — base settings, seasonal rules, and a read-only quote simulator.
 *
 * @package EquaRent
 *
 * @var array      $equarent_settings Normalised pricing settings.
 * @var array      $equarent_rules    Seasonal rate rules.
 * @var string     $equarent_notice   Notice flag from the last redirect.
 * @var array|null $equarent_sim      Simulator result, or null.
 */

defined( 'ABSPATH' ) || exit;

$equarent_currency = $equarent_settings['currency'];

$equarent_day_labels = array(
	1 => __( 'Mon', 'equarent' ),
	2 => __( 'Tue', 'equarent' ),
	3 => __( 'Wed', 'equarent' ),
	4 => __( 'Thu', 'equarent' ),
	5 => __( 'Fri', 'equarent' ),
	6 => __( 'Sat', 'equarent' ),
	0 => __( 'Sun', 'equarent' ),
);

$equarent_tax_modes = array(
	'none'             => __( 'None', 'equarent' ),
	'per_person_night' => __( 'Per person, per night', 'equarent' ),
	'percent'          => __( 'Percentage of accommodation', 'equarent' ),
);

$equarent_line_labels = array(
	'accommodation' => __( 'Accommodation', 'equarent' ),
	'cleaning'      => __( 'Cleaning fee', 'equarent' ),
	'extra_guest'   => __( 'Extra guests', 'equarent' ),
	'tourist_tax'   => __( 'Tourist tax', 'equarent' ),
);

$equarent_notices     = array(
	'pricing'        => __( 'Pricing settings saved.', 'equarent' ),
	'season_added'   => __( 'Season added.', 'equarent' ),
	'season_deleted' => __( 'Season deleted.', 'equarent' ),
);
$equarent_tax_display = 'percent' === $equarent_settings['tourist_tax_mode'] ? (string) $equarent_settings['tourist_tax_value'] : EquaRent_Pricing::to_display( $equarent_settings['tourist_tax_value'] );
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>

	<?php if ( isset( $equarent_notices[ $equarent_notice ] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $equarent_notices[ $equarent_notice ] ); ?></p></div>
	<?php elseif ( 'season_error' === $equarent_notice ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The season needs a valid start and end date (end on or after start).', 'equarent' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="equarent-form-plain" id="equarent-pricing-form">
		<input type="hidden" name="action" value="equarent_save_pricing" />
		<?php wp_nonce_field( 'equarent_save_pricing' ); ?>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Base pricing', 'equarent' ); ?></h2>
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-currency"><?php esc_html_e( 'Currency (ISO code)', 'equarent' ); ?></label>
					<input type="text" id="equarent-currency" name="currency" value="<?php echo esc_attr( $equarent_currency ); ?>" maxlength="3" size="4" />
				</div>
				<div class="equarent-field">
					<label for="equarent-base-price"><?php esc_html_e( 'Price per night', 'equarent' ); ?></label>
					<input type="text" inputmode="decimal" id="equarent-base-price" name="base_price" value="<?php echo esc_attr( EquaRent_Pricing::to_display( $equarent_settings['base_price'] ) ); ?>" />
				</div>
				<div class="equarent-field">
					<label for="equarent-weekend-price"><?php esc_html_e( 'Weekend price per night', 'equarent' ); ?></label>
					<input type="text" inputmode="decimal" id="equarent-weekend-price" name="weekend_price" value="<?php echo esc_attr( EquaRent_Pricing::to_display( $equarent_settings['weekend_price'] ) ); ?>" />
					<p class="equarent-hint"><?php esc_html_e( 'Leave at 0 to use the nightly price every day.', 'equarent' ); ?></p>
				</div>
				<div class="equarent-field">
					<label for="equarent-cleaning"><?php esc_html_e( 'Cleaning fee', 'equarent' ); ?></label>
					<input type="text" inputmode="decimal" id="equarent-cleaning" name="cleaning_fee" value="<?php echo esc_attr( EquaRent_Pricing::to_display( $equarent_settings['cleaning_fee'] ) ); ?>" />
				</div>
			</div>

			<div class="equarent-field">
				<span class="equarent-field__legend"><?php esc_html_e( 'Weekend days', 'equarent' ); ?></span>
				<div class="equarent-checks">
					<?php foreach ( $equarent_day_labels as $equarent_dow => $equarent_dow_label ) : ?>
						<label class="equarent-check">
							<input type="checkbox" name="weekend_days[]" value="<?php echo esc_attr( (string) $equarent_dow ); ?>" <?php checked( in_array( $equarent_dow, $equarent_settings['weekend_days'], true ) ); ?> />
							<?php echo esc_html( $equarent_dow_label ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Stay &amp; guests', 'equarent' ); ?></h2>
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-min-nights"><?php esc_html_e( 'Minimum nights', 'equarent' ); ?></label>
					<input type="number" id="equarent-min-nights" name="min_nights" value="<?php echo esc_attr( (string) $equarent_settings['min_nights'] ); ?>" min="1" max="365" />
				</div>
				<div class="equarent-field">
					<label for="equarent-max-nights"><?php esc_html_e( 'Maximum nights (0 = no limit)', 'equarent' ); ?></label>
					<input type="number" id="equarent-max-nights" name="max_nights" value="<?php echo esc_attr( (string) $equarent_settings['max_nights'] ); ?>" min="0" max="365" />
				</div>
				<div class="equarent-field">
					<label for="equarent-included-guests"><?php esc_html_e( 'Guests included in the price', 'equarent' ); ?></label>
					<input type="number" id="equarent-included-guests" name="included_guests" value="<?php echo esc_attr( (string) $equarent_settings['included_guests'] ); ?>" min="1" max="99" />
				</div>
				<div class="equarent-field">
					<label for="equarent-extra-guest"><?php esc_html_e( 'Extra guest fee (per guest, per night)', 'equarent' ); ?></label>
					<input type="text" inputmode="decimal" id="equarent-extra-guest" name="extra_guest_fee" value="<?php echo esc_attr( EquaRent_Pricing::to_display( $equarent_settings['extra_guest_fee'] ) ); ?>" />
				</div>
			</div>
		</div>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Length-of-stay discounts', 'equarent' ); ?></h2>
			<p class="equarent-muted"><?php esc_html_e( 'Reward longer stays with an automatic discount on the accommodation (0 = off). The monthly discount applies from 28 nights and takes precedence over the weekly one from 7 nights.', 'equarent' ); ?></p>
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-los-weekly"><?php esc_html_e( 'Weekly discount (7+ nights) %', 'equarent' ); ?></label>
					<input type="number" id="equarent-los-weekly" name="los_weekly_pct" value="<?php echo esc_attr( (string) $equarent_settings['los_weekly_pct'] ); ?>" min="0" max="100" />
				</div>
				<div class="equarent-field">
					<label for="equarent-los-monthly"><?php esc_html_e( 'Monthly discount (28+ nights) %', 'equarent' ); ?></label>
					<input type="number" id="equarent-los-monthly" name="los_monthly_pct" value="<?php echo esc_attr( (string) $equarent_settings['los_monthly_pct'] ); ?>" min="0" max="100" />
				</div>
			</div>
		</div>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Tourist tax', 'equarent' ); ?></h2>
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-tax-mode"><?php esc_html_e( 'Mode', 'equarent' ); ?></label>
					<select id="equarent-tax-mode" name="tourist_tax_mode">
						<?php foreach ( $equarent_tax_modes as $equarent_mode_key => $equarent_mode_label ) : ?>
							<option value="<?php echo esc_attr( $equarent_mode_key ); ?>" <?php selected( $equarent_settings['tourist_tax_mode'], $equarent_mode_key ); ?>><?php echo esc_html( $equarent_mode_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="equarent-field">
					<label for="equarent-tax-value"><?php esc_html_e( 'Value (amount per person/night, or whole %)', 'equarent' ); ?></label>
					<input type="text" inputmode="decimal" id="equarent-tax-value" name="tourist_tax_value" value="<?php echo esc_attr( $equarent_tax_display ); ?>" />
				</div>
			</div>
		</div>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Payment', 'equarent' ); ?></h2>
			<p class="equarent-muted"><?php esc_html_e( 'Choose how guests pay when they book online (requires Stripe under Payments).', 'equarent' ); ?></p>
			<?php
			// Grey the online "Pay in full" mode when Stripe is not connected (no usable key or a failed
			// test). "No online payment" stays selectable — it needs no Stripe — and the current mode is
			// never disabled, so saving can never silently change a stored mode.
			$equarent_pay_blocked = EquaRent_Stripe::payments_blocked();
			$equarent_pay_modes   = array(
				'full' => __( 'Pay in full', 'equarent' ),
				'none' => __( 'No online payment (booking requests)', 'equarent' ),
			);
			?>
			<?php if ( $equarent_pay_blocked ) : ?>
				<p class="equarent-conn-note equarent-conn-note--off">
					<?php esc_html_e( 'To accept online payments, you must first set up your Stripe account — see the Help for details.', 'equarent' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=equarent-help' ) ); ?>"><?php esc_html_e( 'Open the Help', 'equarent' ); ?></a>.
				</p>
			<?php endif; ?>
			<div class="equarent-pay">
				<div class="equarent-field">
					<label for="equarent-pay-mode"><?php esc_html_e( 'Payment mode', 'equarent' ); ?></label>
					<select id="equarent-pay-mode" name="payment_mode" data-equarent-paymode>
						<?php foreach ( $equarent_pay_modes as $equarent_pm => $equarent_pm_label ) : ?>
							<option value="<?php echo esc_attr( $equarent_pm ); ?>" <?php selected( $equarent_settings['payment_mode'], $equarent_pm ); ?> <?php disabled( $equarent_pay_blocked && 'full' === $equarent_pm && $equarent_settings['payment_mode'] !== $equarent_pm ); ?>><?php echo esc_html( $equarent_pm_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		</div>

		<div class="equarent-card">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Cancellation', 'equarent' ); ?></h2>
			<p class="equarent-muted"><?php esc_html_e( 'Reassure guests with a free-cancellation guarantee shown next to the price.', 'equarent' ); ?></p>
			<label class="equarent-toggle-row">
				<span class="lbl">
					<?php esc_html_e( 'Offer free cancellation', 'equarent' ); ?>
					<small><?php esc_html_e( 'When the stay is paid in full online, a “free cancellation until …” line is shown with the price, with the deadline figured from the chosen check-in. (Refunds stay manual — you issue them from your Stripe dashboard.)', 'equarent' ); ?></small>
				</span>
				<span class="equarent-switch-wrap"><input type="checkbox" class="equarent-switch__cb" name="free_cancellation" value="1" data-equarent-cancel-toggle <?php checked( ! empty( $equarent_settings['free_cancellation'] ) ); ?> /><span class="equarent-switch"></span></span>
			</label>
			<div class="equarent-field" data-equarent-cancel-days <?php echo empty( $equarent_settings['free_cancellation'] ) ? 'hidden' : ''; ?>>
				<label for="equarent-free-cancel-days"><?php esc_html_e( 'Free cancellation up to (days before check-in)', 'equarent' ); ?></label>
				<input type="number" id="equarent-free-cancel-days" name="free_cancellation_days" value="<?php echo esc_attr( (string) (int) $equarent_settings['free_cancellation_days'] ); ?>" min="0" max="365" />
			</div>
		</div>

	</form>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Seasons', 'equarent' ); ?></h2>
		<p class="equarent-muted"><?php esc_html_e( 'A season overrides the nightly price (and optionally the minimum nights) for a date range. Highest priority wins when ranges overlap.', 'equarent' ); ?></p>

		<?php if ( empty( $equarent_rules ) ) : ?>
			<p class="equarent-muted"><em><?php esc_html_e( 'No seasons yet.', 'equarent' ); ?></em></p>
		<?php else : ?>
			<table class="widefat striped equarent-seasons">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Label', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'From', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'To', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Price / night', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Min nights', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Priority', 'equarent' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $equarent_rules as $equarent_rule ) : ?>
						<tr>
							<td><?php echo esc_html( $equarent_rule['label'] ); ?></td>
							<td><?php echo esc_html( $equarent_rule['date_start'] ); ?></td>
							<td><?php echo esc_html( $equarent_rule['date_end'] ); ?></td>
							<td><?php echo esc_html( EquaRent_Pricing::to_display( $equarent_rule['price'] ) . ' ' . $equarent_currency ); ?></td>
							<td><?php echo esc_html( (int) $equarent_rule['min_nights'] > 0 ? (string) (int) $equarent_rule['min_nights'] : '—' ); ?></td>
							<td><?php echo esc_html( (string) (int) $equarent_rule['priority'] ); ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-equarent-confirm="<?php echo esc_attr( __( 'Delete this season?', 'equarent' ) ); ?>">
									<input type="hidden" name="action" value="equarent_delete_season" />
									<input type="hidden" name="rule_id" value="<?php echo esc_attr( (string) (int) $equarent_rule['id'] ); ?>" />
									<?php wp_nonce_field( 'equarent_delete_season' ); ?>
									<button type="submit" class="button-link delete"><?php esc_html_e( 'Delete', 'equarent' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="equarent-season-add">
			<input type="hidden" name="action" value="equarent_add_season" />
			<?php wp_nonce_field( 'equarent_add_season' ); ?>
			<h3 class="equarent-amenity-group__title"><?php esc_html_e( 'Add a season', 'equarent' ); ?></h3>
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-season-label"><?php esc_html_e( 'Label', 'equarent' ); ?></label>
					<input type="text" id="equarent-season-label" name="label" maxlength="190" />
				</div>
				<div class="equarent-field">
					<label for="equarent-season-start"><?php esc_html_e( 'From', 'equarent' ); ?></label>
					<input type="date" id="equarent-season-start" name="date_start" required />
				</div>
				<div class="equarent-field">
					<label for="equarent-season-end"><?php esc_html_e( 'To', 'equarent' ); ?></label>
					<input type="date" id="equarent-season-end" name="date_end" required />
				</div>
				<div class="equarent-field">
					<label for="equarent-season-price"><?php esc_html_e( 'Price / night', 'equarent' ); ?></label>
					<input type="text" inputmode="decimal" id="equarent-season-price" name="price" />
				</div>
				<div class="equarent-field">
					<label for="equarent-season-min"><?php esc_html_e( 'Min nights (0 = base)', 'equarent' ); ?></label>
					<input type="number" id="equarent-season-min" name="min_nights" value="0" min="0" max="365" />
				</div>
				<div class="equarent-field">
					<label for="equarent-season-priority"><?php esc_html_e( 'Priority', 'equarent' ); ?></label>
					<input type="number" id="equarent-season-priority" name="priority" value="0" min="0" max="999" />
				</div>
			</div>
			<p><button type="submit" class="button"><?php esc_html_e( 'Add season', 'equarent' ); ?></button></p>
		</form>
	</div>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Quote simulator', 'equarent' ); ?></h2>
		<form method="get" class="equarent-simulator">
			<input type="hidden" name="page" value="equarent-pricing" />
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-sim-checkin"><?php esc_html_e( 'Check-in', 'equarent' ); ?></label>
					<input type="date" id="equarent-sim-checkin" name="sim_checkin" value="<?php echo isset( $equarent_sim['checkin'] ) ? esc_attr( $equarent_sim['checkin'] ) : ''; ?>" required />
				</div>
				<div class="equarent-field">
					<label for="equarent-sim-checkout"><?php esc_html_e( 'Check-out', 'equarent' ); ?></label>
					<input type="date" id="equarent-sim-checkout" name="sim_checkout" value="<?php echo isset( $equarent_sim['checkout'] ) ? esc_attr( $equarent_sim['checkout'] ) : ''; ?>" required />
				</div>
				<div class="equarent-field">
					<label for="equarent-sim-guests"><?php esc_html_e( 'Guests', 'equarent' ); ?></label>
					<input type="number" id="equarent-sim-guests" name="sim_guests" value="<?php echo isset( $equarent_sim['guests'] ) ? esc_attr( (string) $equarent_sim['guests'] ) : '2'; ?>" min="1" max="99" />
				</div>
			</div>
			<p><button type="submit" class="button"><?php esc_html_e( 'Simulate', 'equarent' ); ?></button></p>
		</form>

		<?php if ( is_array( $equarent_sim ) ) : ?>
			<?php if ( empty( $equarent_sim['valid'] ) ) : ?>
				<p class="equarent-sim-invalid">
					<?php
					if ( 'min_nights' === $equarent_sim['reason'] ) {
						/* translators: %d: required minimum nights. */
						echo esc_html( sprintf( __( 'Minimum stay is %d nights for these dates.', 'equarent' ), isset( $equarent_sim['effective_min'] ) ? (int) $equarent_sim['effective_min'] : (int) $equarent_settings['min_nights'] ) );
					} elseif ( 'max_nights' === $equarent_sim['reason'] ) {
						echo esc_html__( 'The stay exceeds the maximum number of nights.', 'equarent' );
					} else {
						echo esc_html__( 'Please choose a valid date range (check-out after check-in).', 'equarent' );
					}
					?>
				</p>
			<?php else : ?>
				<table class="widefat striped equarent-quote">
					<tbody>
						<?php foreach ( $equarent_sim['lines'] as $equarent_line ) : ?>
							<tr>
								<td>
									<?php
									$equarent_lbl = isset( $equarent_line_labels[ $equarent_line['type'] ] ) ? $equarent_line_labels[ $equarent_line['type'] ] : $equarent_line['label'];
									echo esc_html( $equarent_lbl );
									if ( 'accommodation' === $equarent_line['type'] && isset( $equarent_line['meta']['nights'] ) ) {
										/* translators: %d: number of nights. */
										echo ' <span class="equarent-muted">' . esc_html( sprintf( _n( '(%d night)', '(%d nights)', (int) $equarent_line['meta']['nights'], 'equarent' ), (int) $equarent_line['meta']['nights'] ) ) . '</span>';
									}
									?>
								</td>
								<td class="equarent-quote__amount"><?php echo esc_html( EquaRent_Pricing::to_display( $equarent_line['amount'] ) . ' ' . $equarent_sim['currency'] ); ?></td>
							</tr>
						<?php endforeach; ?>
						<tr class="equarent-quote__total">
							<td><strong><?php esc_html_e( 'Total', 'equarent' ); ?></strong></td>
							<td class="equarent-quote__amount"><strong><?php echo esc_html( EquaRent_Pricing::to_display( $equarent_sim['total'] ) . ' ' . $equarent_sim['currency'] ); ?></strong></td>
						</tr>
					</tbody>
				</table>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<?php // Save button for the main pricing form, placed at the very bottom via the HTML form= attribute
	// (the Seasons and Quote-simulator blocks between them are their own forms, so the button cannot be
	// nested inside #equarent-pricing-form without invalid markup). ?>
	<p class="equarent-actions">
		<button type="submit" form="equarent-pricing-form" class="button button-primary button-hero"><?php esc_html_e( 'Save pricing', 'equarent' ); ?></button>
	</p>
</div>
