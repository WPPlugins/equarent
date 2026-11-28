<?php
/**
 * Emails tab: sender identity + per-language templates (accordions) + preview.
 *
 * @package EquaRent
 *
 * @var array  $equarent_brevo        Sender settings (sender_name/sender_email).
 * @var array  $equarent_tpl_labels   Template labels.
 * @var array  $equarent_placeholders Available placeholders.
 * @var array  $equarent_langs        Active languages (registry rows).
 * @var string $equarent_elang        Currently edited language code.
 * @var string $equarent_default_lang Default/fallback language code.
 * @var bool   $equarent_saved        Just saved.
 */

defined( 'ABSPATH' ) || exit;

$equarent_over_all = get_option( EquaRent_Email_Templates::OPTION, array() );
$equarent_over_all = is_array( $equarent_over_all ) ? $equarent_over_all : array();
$equarent_ajax     = admin_url( 'admin-ajax.php' );
$equarent_pv_nonce = wp_create_nonce( 'equarent_preview_email' );
?>
<?php if ( ! empty( $equarent_saved ) ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Emails saved.', 'equarent' ); ?></p></div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="equarent_save_emails" />
	<input type="hidden" name="language_code" value="<?php echo esc_attr( $equarent_elang ); ?>" />
	<?php wp_nonce_field( 'equarent_save_emails' ); ?>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Sender', 'equarent' ); ?></h2>
		<p class="equarent-muted"><?php esc_html_e( 'EquaRent sends through WordPress (wp_mail). For reliable, rich HTML delivery, install the free Brevo plugin (or any SMTP plugin) on your site — it will route these emails automatically. Here you only set the “from” identity guests see.', 'equarent' ); ?></p>
		<div class="equarent-grid">
			<div class="equarent-field">
				<label for="equarent-sender-name"><?php esc_html_e( 'Sender name', 'equarent' ); ?></label>
				<input type="text" id="equarent-sender-name" name="sender_name" value="<?php echo esc_attr( $equarent_brevo['sender_name'] ); ?>" />
			</div>
			<div class="equarent-field">
				<label for="equarent-sender-email"><?php esc_html_e( 'Sender email', 'equarent' ); ?></label>
				<input type="email" id="equarent-sender-email" name="sender_email" value="<?php echo esc_attr( $equarent_brevo['sender_email'] ); ?>" />
			</div>
		</div>
	</div>

	<div class="equarent-card">
		<h2 class="equarent-admin__title"><?php esc_html_e( 'Templates', 'equarent' ); ?></h2>
		<p class="equarent-muted">
			<?php esc_html_e( 'Edit each message per language. Available placeholders:', 'equarent' ); ?>
			<?php foreach ( $equarent_placeholders as $equarent_ph ) : ?>
				<code>{{<?php echo esc_html( $equarent_ph ); ?>}}</code>
			<?php endforeach; ?>
		</p>

		<div class="equarent-langpills">
			<?php
			foreach ( $equarent_langs as $equarent_l ) :
				$equarent_is_cur = ( $equarent_l['code'] === $equarent_elang );
				$equarent_custom = ! empty( $equarent_over_all[ $equarent_l['code'] ] );
				$equarent_url    = add_query_arg(
					array( 'page' => 'equarent-settings', 'tab' => 'emails', 'elang' => $equarent_l['code'] ),
					admin_url( 'admin.php' )
				);
				?>
				<a class="equarent-langpill<?php echo $equarent_is_cur ? ' is-active' : ''; ?>" href="<?php echo esc_url( $equarent_url ); ?>">
					<?php echo esc_html( strtoupper( $equarent_l['code'] ) ); ?><?php echo $equarent_l['code'] === $equarent_default_lang ? ' <em>*</em>' : ''; ?>
					<span class="equarent-langpill__dot<?php echo $equarent_custom ? '' : ' is-default'; ?>"></span>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="equarent-acc">
			<?php foreach ( EquaRent_Email_Templates::keys() as $equarent_i => $equarent_tk ) : ?>
				<?php $equarent_eff = EquaRent_Email_Templates::get( $equarent_tk, $equarent_elang ); ?>
				<details class="equarent-acc__item"<?php echo 0 === $equarent_i ? ' open' : ''; ?>>
					<summary class="equarent-acc__head">
						<span class="equarent-acc__title"><?php echo esc_html( isset( $equarent_tpl_labels[ $equarent_tk ] ) ? $equarent_tpl_labels[ $equarent_tk ] : $equarent_tk ); ?></span>
						<svg class="equarent-acc__chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>
					</summary>
					<div class="equarent-acc__body">
						<div class="equarent-field">
							<label for="equarent-subj-<?php echo esc_attr( $equarent_tk ); ?>"><?php esc_html_e( 'Subject', 'equarent' ); ?></label>
							<input type="text" id="equarent-subj-<?php echo esc_attr( $equarent_tk ); ?>" name="tpl[<?php echo esc_attr( $equarent_tk ); ?>][subject]" value="<?php echo esc_attr( $equarent_eff['subject'] ); ?>" class="large-text" />
						</div>
						<div class="equarent-field">
							<label for="equarent-body-<?php echo esc_attr( $equarent_tk ); ?>"><?php esc_html_e( 'Body (HTML; wrapped in the branded shell)', 'equarent' ); ?></label>
							<textarea id="equarent-body-<?php echo esc_attr( $equarent_tk ); ?>" name="tpl[<?php echo esc_attr( $equarent_tk ); ?>][body]" rows="9" class="large-text equarent-code"><?php echo esc_textarea( $equarent_eff['body'] ); ?></textarea>
						</div>
						<p>
							<button type="button" class="button" data-equarent-preview-email data-key="<?php echo esc_attr( $equarent_tk ); ?>" data-lang="<?php echo esc_attr( $equarent_elang ); ?>" data-ajax="<?php echo esc_url( $equarent_ajax ); ?>" data-nonce="<?php echo esc_attr( $equarent_pv_nonce ); ?>"><?php esc_html_e( 'Preview', 'equarent' ); ?></button>
						</p>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>

	<p class="equarent-actions">
		<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save emails', 'equarent' ); ?></button>
	</p>
</form>

<div class="equarent-modal" data-equarent-modal hidden>
	<div class="equarent-modal__backdrop" data-equarent-modal-close></div>
	<div class="equarent-modal__dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Email preview', 'equarent' ); ?>">
		<div class="equarent-modal__head">
			<strong class="equarent-modal__subject" data-equarent-modal-subject></strong>
			<button type="button" class="button-link equarent-modal__close" data-equarent-modal-close aria-label="<?php esc_attr_e( 'Close', 'equarent' ); ?>">&times;</button>
		</div>
		<div class="equarent-modal__body" data-equarent-modal-body></div>
	</div>
</div>
