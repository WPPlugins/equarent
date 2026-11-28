<?php
/**
 * Settings tab (body partial): Payments (Stripe).
 *
 * @package EquaRent
 *
 * @var array  $equarent_settings    Raw stored settings.
 * @var bool   $equarent_has_secret  A secret key is stored.
 * @var bool   $equarent_has_webhook A webhook secret is stored.
 * @var bool   $equarent_has_kek     EQUARENT_KEK configured.
 * @var string $equarent_webhook_url Stripe webhook endpoint URL.
 * @var bool   $equarent_unreadable  Secrets unreadable (KEK lost).
 * @var bool   $equarent_needs_whsec Secret set but webhook secret missing.
 * @var bool   $equarent_saved       Just saved.
 * @var bool   $equarent_stripe_verified A save-time Stripe connection test passed.
 * @var bool   $equarent_stripe_blocked  Online payment cannot work (no key / failed test).
 * @var array  $equarent_stripe_conn     Last connection outcome (ok/tested/code/reason/ts).
 */

defined( 'ABSPATH' ) || exit;

$equarent_pub = isset( $equarent_settings['publishable_key'] ) ? (string) $equarent_settings['publishable_key'] : '';

$equarent_verified = ! empty( $equarent_stripe_verified );
$equarent_blocked  = ! empty( $equarent_stripe_blocked );
$equarent_conn     = ( isset( $equarent_stripe_conn ) && is_array( $equarent_stripe_conn ) ) ? $equarent_stripe_conn : array();
// Transient transport failure at the last save (key likely valid): not verified, not blocked — unverified.
$equarent_unreachable = ! $equarent_verified && ! $equarent_blocked && ! empty( $equarent_conn['tested'] ) && empty( $equarent_conn['ok'] ) && 'unreachable' === ( isset( $equarent_conn['reason'] ) ? (string) $equarent_conn['reason'] : '' );
?>
<?php if ( ! empty( $equarent_saved ) ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Payment settings saved.', 'equarent' ); ?></p></div>
<?php endif; ?>

<?php if ( ! empty( $equarent_unreadable ) ) : ?>
	<div class="notice notice-error"><p><?php esc_html_e( 'Your stored payment secrets cannot be read — the encryption key (EQUARENT_KEK) is missing or has changed. Payments are disabled until you restore the key or re-enter the keys.', 'equarent' ); ?></p></div>
<?php elseif ( ! empty( $equarent_needs_whsec ) ) : ?>
	<div class="notice notice-warning"><p><?php esc_html_e( 'Add your webhook signing secret below: until it is set, EquaRent cannot confirm payments (incoming webhooks are refused for security).', 'equarent' ); ?></p></div>
<?php endif; ?>

<?php if ( ! $equarent_has_kek ) : ?>
	<div class="notice notice-warning"><p>
		<?php esc_html_e( 'Your payment secrets are not encrypted at rest yet.', 'equarent' ); ?>
		<?php
		// Inline the "who may manage the key" test (not a class method) so this shared view behaves the
		// same whichever admin class includes it, and links only to a tab the current user can actually open.
		if ( is_multisite() ? is_super_admin() : current_user_can( 'manage_options' ) ) :
			?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=equarent-settings&tab=security' ) ); ?>"><?php esc_html_e( 'Set your encryption key', 'equarent' ); ?></a>.
		<?php else : ?>
			<?php esc_html_e( 'Ask a network administrator to set the encryption key.', 'equarent' ); ?>
		<?php endif; ?>
	</p></div>
<?php endif; ?>

<?php if ( $equarent_blocked && ! empty( $equarent_saved ) ) : ?>
	<div class="notice notice-warning"><p>
		<?php esc_html_e( 'To accept online payments, you must first set up your Stripe account — see the Help for details.', 'equarent' ); ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=equarent-help' ) ); ?>"><?php esc_html_e( 'Open the Help', 'equarent' ); ?></a>.
	</p></div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="equarent_save_payments" />
	<?php wp_nonce_field( 'equarent_save_payments' ); ?>

	<div class="equarent-card">
		<h2 class="equarent-admin__title">
			<?php esc_html_e( 'Stripe', 'equarent' ); ?>
			<?php if ( $equarent_verified ) : ?>
				<span class="equarent-conn-ok" title="<?php esc_attr_e( 'Connection verified', 'equarent' ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="M7 12.5l3 3 7-7" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
				<span class="screen-reader-text"><?php esc_html_e( 'Connection verified', 'equarent' ); ?></span>
				</span>
			<?php endif; ?>
		</h2>
		<?php if ( $equarent_verified ) : ?>
			<p class="equarent-conn-note equarent-conn-note--ok"><?php esc_html_e( 'Online payments are connected and ready.', 'equarent' ); ?></p>
		<?php elseif ( $equarent_blocked ) : ?>
			<p class="equarent-conn-note equarent-conn-note--off"><?php esc_html_e( 'To accept online payments, you must first set up your Stripe account — see the Help for details.', 'equarent' ); ?></p>
		<?php elseif ( $equarent_unreachable ) : ?>
			<p class="equarent-conn-note equarent-conn-note--off"><?php esc_html_e( 'EquaRent could not reach Stripe when you saved. Your keys may be valid — check your connection and save again to verify.', 'equarent' ); ?></p>
		<?php endif; ?>
		<p class="equarent-muted"><?php esc_html_e( 'Enter your Stripe keys to take card payments. Card data never passes through your site — guests pay on Stripe’s hosted checkout.', 'equarent' ); ?></p>

		<div class="equarent-field">
			<label for="equarent-pub"><?php esc_html_e( 'Publishable key', 'equarent' ); ?></label>
			<input type="text" id="equarent-pub" name="publishable_key" value="<?php echo esc_attr( $equarent_pub ); ?>" class="large-text" autocomplete="off" />
		</div>

		<div class="equarent-field">
			<label for="equarent-secret"><?php esc_html_e( 'Secret key', 'equarent' ); ?></label>
			<input type="password" id="equarent-secret" name="secret_key" value="" class="large-text" autocomplete="off" placeholder="<?php echo $equarent_has_secret ? esc_attr__( 'Stored — leave blank to keep', 'equarent' ) : ''; ?>" />
		</div>

		<div class="equarent-field">
			<label for="equarent-webhook"><?php esc_html_e( 'Webhook signing secret', 'equarent' ); ?></label>
			<input type="password" id="equarent-webhook" name="webhook_secret" value="" class="large-text" autocomplete="off" placeholder="<?php echo $equarent_has_webhook ? esc_attr__( 'Stored — leave blank to keep', 'equarent' ) : ''; ?>" />
			<p class="equarent-hint"><?php esc_html_e( 'In Stripe, add a webhook for the event checkout.session.completed pointing at the URL below, then paste its signing secret here.', 'equarent' ); ?></p>
		</div>

		<div class="equarent-field">
			<label for="equarent-webhook-url"><?php esc_html_e( 'Your webhook URL', 'equarent' ); ?></label>
			<input type="text" id="equarent-webhook-url" value="<?php echo esc_attr( $equarent_webhook_url ); ?>" class="large-text" readonly data-equarent-select-on-focus />
		</div>
	</div>

	<p class="equarent-actions">
		<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save payment settings', 'equarent' ); ?></button>
	</p>
</form>
