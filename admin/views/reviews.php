<?php
/**
 * Reviews moderation + settings.
 *
 * @package EquaRent
 *
 * @var array  $equarent_reviews        Review rows.
 * @var string $equarent_filter         Active status filter.
 * @var string $equarent_notice         Notice flag.
 * @var string $equarent_view           'list' | 'settings'.
 * @var array  $equarent_rev_settings   Plugin settings (reviews_moderation…).
 * @var array  $equarent_rev_appearance Appearance (reviews_mode).
 */

defined( 'ABSPATH' ) || exit;

$equarent_status_labels = array(
	'pending'  => __( 'Pending', 'equarent' ),
	'approved' => __( 'Approved', 'equarent' ),
	'rejected' => __( 'Rejected', 'equarent' ),
);
$equarent_filters = array_merge( array( '' => __( 'All', 'equarent' ) ), $equarent_status_labels );
$equarent_base    = admin_url( 'admin.php?page=equarent-reviews' );
$equarent_post    = admin_url( 'admin-post.php' );

/** Inline action icons. */
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>

	<?php if ( '' !== $equarent_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo 'settings' === $equarent_notice ? esc_html__( 'Review settings saved.', 'equarent' ) : esc_html__( 'Reviews updated.', 'equarent' ); ?></p></div>
	<?php endif; ?>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Reviews', 'equarent' ); ?></h2>
		<p class="equarent-res-filters">
			<?php foreach ( $equarent_filters as $equarent_key => $equarent_label ) : ?>
				<?php
				$equarent_url = '' === $equarent_key ? $equarent_base : add_query_arg( 'status', $equarent_key, $equarent_base );
				$equarent_on  = ( 'list' === $equarent_view && $equarent_filter === $equarent_key );
				?>
				<a class="<?php echo $equarent_on ? 'equarent-res-filter is-active' : 'equarent-res-filter'; ?>" href="<?php echo esc_url( $equarent_url ); ?>"><?php echo esc_html( $equarent_label ); ?></a>
			<?php endforeach; ?>
			<a class="equarent-res-filter equarent-res-filter--settings<?php echo 'settings' === $equarent_view ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'view', 'settings', $equarent_base ) ); ?>"><?php esc_html_e( 'Settings', 'equarent' ); ?></a>
		</p>

		<?php if ( 'settings' === $equarent_view ) : ?>
			<form method="post" action="<?php echo esc_url( $equarent_post ); ?>" class="equarent-rev-settings">
				<input type="hidden" name="action" value="equarent_save_review_settings" />
				<?php wp_nonce_field( 'equarent_save_review_settings' ); ?>
				<label class="equarent-toggle-row">
					<span class="lbl">
						<?php esc_html_e( 'Moderate reviews before publishing', 'equarent' ); ?>
						<small><?php esc_html_e( 'When off, guest reviews are published immediately. When on, they wait for your approval here.', 'equarent' ); ?></small>
					</span>
					<span class="equarent-switch-wrap"><input type="checkbox" class="equarent-switch__cb" name="reviews_moderation" value="1" <?php checked( ! empty( $equarent_rev_settings['reviews_moderation'] ) ); ?> /><span class="equarent-switch"></span></span>
				</label>
				<p class="equarent-actions"><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save review settings', 'equarent' ); ?></button></p>
			</form>
		<?php elseif ( empty( $equarent_reviews ) ) : ?>
			<p class="equarent-muted"><em><?php esc_html_e( 'No reviews yet.', 'equarent' ); ?></em></p>
		<?php else : ?>
			<table class="widefat striped equarent-rev-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Rating', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Review', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Author', 'equarent' ); ?></th>
						<th><?php esc_html_e( 'Status', 'equarent' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $equarent_reviews as $equarent_r ) : ?>
						<tr>
							<td><?php echo esc_html( str_repeat( '★', (int) $equarent_r->rating ) . str_repeat( '☆', 5 - (int) $equarent_r->rating ) ); ?></td>
							<td>
								<?php if ( '' !== trim( (string) $equarent_r->title ) ) : ?><strong><?php echo esc_html( $equarent_r->title ); ?></strong><br /><?php endif; ?>
								<?php echo esc_html( wp_trim_words( (string) $equarent_r->body, 20 ) ); ?>
							</td>
							<td><?php echo esc_html( $equarent_r->author_name ); ?></td>
							<td><span class="equarent-badge equarent-badge--<?php echo esc_attr( 'approved' === $equarent_r->status ? 'confirmed' : ( 'rejected' === $equarent_r->status ? 'cancelled' : 'pending' ) ); ?>"><?php echo esc_html( isset( $equarent_status_labels[ $equarent_r->status ] ) ? $equarent_status_labels[ $equarent_r->status ] : $equarent_r->status ); ?></span></td>
							<td>
								<div class="equarent-rev-actions">
									<button type="button" class="equarent-iconbtn equarent-iconbtn--eye" data-equarent-peek title="<?php esc_attr_e( 'View', 'equarent' ); ?>" aria-label="<?php esc_attr_e( 'View', 'equarent' ); ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
									<?php
									foreach ( array(
										'approve' => array( __( 'Approve', 'equarent' ), 'ok' ),
										'reject'  => array( __( 'Reject', 'equarent' ), 'no' ),
										'delete'  => array( __( 'Delete', 'equarent' ), 'del' ),
									) as $equarent_op => $equarent_meta ) :
										?>
										<form method="post" action="<?php echo esc_url( $equarent_post ); ?>" <?php echo 'delete' === $equarent_op ? 'data-equarent-confirm="' . esc_attr( __( 'Delete this review?', 'equarent' ) ) . '"' : ''; ?>>
											<input type="hidden" name="action" value="equarent_review_action" />
											<input type="hidden" name="op" value="<?php echo esc_attr( $equarent_op ); ?>" />
											<input type="hidden" name="id" value="<?php echo esc_attr( (string) (int) $equarent_r->id ); ?>" />
											<?php wp_nonce_field( 'equarent_review_action' ); ?>
											<button type="submit" class="equarent-iconbtn equarent-iconbtn--<?php echo esc_attr( $equarent_meta[1] ); ?>" title="<?php echo esc_attr( $equarent_meta[0] ); ?>" aria-label="<?php echo esc_attr( $equarent_meta[0] ); ?>"><?php
										switch ( $equarent_op ) {
											case 'approve': ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6L9 17l-5-5"/></svg><?php break;
											case 'reject': ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6L6 18M6 6l12 12"/></svg><?php break;
											case 'delete': ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg><?php break;
										}
										?></button>
										</form>
									<?php endforeach; ?>
								</div>
							</td>
						</tr>
						<tr class="equarent-rev-peek" hidden>
							<td colspan="5">
								<?php if ( '' !== trim( (string) $equarent_r->title ) ) : ?><strong><?php echo esc_html( $equarent_r->title ); ?></strong><br /><?php endif; ?>
								<?php echo nl2br( esc_html( (string) $equarent_r->body ) ); ?>
								<p class="equarent-muted">
									<?php echo esc_html( $equarent_r->author_name ); ?>
									<?php $equarent_rd = '' !== trim( (string) $equarent_r->stay_month ) ? $equarent_r->stay_month : substr( (string) $equarent_r->created_at, 0, 10 ); ?>
									<?php if ( '' !== $equarent_rd ) : ?>· <?php echo esc_html( $equarent_rd ); endif; ?>
								</p>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>
