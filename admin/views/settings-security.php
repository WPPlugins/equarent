<?php
/**
 * Settings tab (body partial): Encryption key (assisted KEK management).
 *
 * @package EquaRent
 *
 * @var bool   $equarent_has_kek      EQUARENT_KEK configured.
 * @var bool   $equarent_kek_writable wp-config.php writable.
 * @var int    $equarent_kek_backed   Last backup timestamp (0 if none).
 * @var string $equarent_kek_flag     Result flag from the last KEK action.
 */

defined( 'ABSPATH' ) || exit;

$equarent_kek_messages = array(
	'generated'   => array( 'success', __( 'Your encryption key is now in wp-config.php. Download your backup below and store it off-site.', 'equarent' ) ),
	'restored'    => array( 'success', __( 'Encryption key written to wp-config.php. Reload to activate.', 'equarent' ) ),
	'identical'   => array( 'success', __( 'The imported key is identical to the active key — nothing changed.', 'equarent' ) ),
	'exists'      => array( 'error', __( 'A key is already configured. Use Restore to change it.', 'equarent' ) ),
	'nofile'      => array( 'error', __( 'Please choose a backup file to import.', 'equarent' ) ),
	'badfile'     => array( 'error', __( 'That file is not a valid EquaRent key backup.', 'equarent' ) ),
	'badword'     => array( 'error', __( 'Confirmation word incorrect — the key was NOT changed.', 'equarent' ) ),
	'needconfirm' => array( 'error', __( 'Please tick the confirmation box before EquaRent can write the key. You can also add the line to wp-config.php yourself.', 'equarent' ) ),
	'badkey'      => array( 'error', __( 'The key could not be read — please generate it again.', 'equarent' ) ),
);
$equarent_post = admin_url( 'admin-post.php' );
?>
<?php if ( isset( $equarent_kek_messages[ $equarent_kek_flag ] ) ) : ?>
	<div class="notice notice-<?php echo esc_attr( $equarent_kek_messages[ $equarent_kek_flag ][0] ); ?> is-dismissible"><p><?php echo esc_html( $equarent_kek_messages[ $equarent_kek_flag ][1] ); ?></p></div>
<?php endif; ?>

<div class="equarent-card">
	<h2 class="equarent-admin__title"><?php esc_html_e( 'Encryption key (EQUARENT_KEK)', 'equarent' ); ?></h2>
	<p class="equarent-muted"><?php esc_html_e( 'This key encrypts your payment secrets at rest. It lives only in wp-config.php — never in the database. Keep a backup off-site: if it is lost, encrypted secrets cannot be read.', 'equarent' ); ?></p>
	<p>
		<?php if ( $equarent_has_kek ) : ?>
			<span class="equarent-badge equarent-badge--confirmed"><?php esc_html_e( 'Configured', 'equarent' ); ?></span>
		<?php else : ?>
			<span class="equarent-badge equarent-badge--cancelled"><?php esc_html_e( 'Not configured', 'equarent' ); ?></span>
		<?php endif; ?>
	</p>
	<?php if ( ! $equarent_kek_writable ) : ?>
		<p class="equarent-hint"><?php esc_html_e( 'wp-config.php is not writable, so the optional one-click button is unavailable — generating the key will show you the exact line to add to wp-config.php by hand.', 'equarent' ); ?></p>
	<?php endif; ?>

	<?php if ( ! $equarent_has_kek ) : ?>
		<form method="post" action="<?php echo esc_url( $equarent_post ); ?>">
			<input type="hidden" name="action" value="equarent_kek_generate" />
			<?php wp_nonce_field( 'equarent_kek_generate' ); ?>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Generate my encryption key', 'equarent' ); ?></button>
				<p class="equarent-hint"><?php esc_html_e( 'EquaRent shows you the exact line to add to wp-config.php and where to put it. You can paste it yourself, or let EquaRent add it for you after you confirm — nothing is written to wp-config.php without your explicit go-ahead.', 'equarent' ); ?></p>
		</form>
	<?php else : ?>
		<p>
			<?php if ( $equarent_kek_backed ) : ?>
				<span class="equarent-badge equarent-badge--confirmed"><?php esc_html_e( 'Backed up', 'equarent' ); ?></span>
				<?php echo esc_html( sprintf( /* translators: %s: UTC date/time. */ __( 'Last backup: %s UTC.', 'equarent' ), gmdate( 'Y-m-d H:i', $equarent_kek_backed ) ) ); ?>
			<?php else : ?>
				<span class="equarent-badge equarent-badge--pending"><?php esc_html_e( 'Not backed up', 'equarent' ); ?></span> <strong><?php esc_html_e( 'Do this now.', 'equarent' ); ?></strong>
			<?php endif; ?>
		</p>
		<form method="post" action="<?php echo esc_url( $equarent_post ); ?>">
			<input type="hidden" name="action" value="equarent_kek_backup" />
			<?php wp_nonce_field( 'equarent_kek_backup' ); ?>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Download my key backup', 'equarent' ); ?></button>
		</form>
	<?php endif; ?>

	<hr style="margin:16px 0;border:0;border-top:1px solid #eef3f8;" />
	<p class="equarent-muted"><?php esc_html_e( 'Restore a key from a backup file (.json). If it differs from the active key, a strong confirmation is required.', 'equarent' ); ?></p>
	<form method="post" action="<?php echo esc_url( $equarent_post ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="action" value="equarent_kek_restore" />
		<?php wp_nonce_field( 'equarent_kek_restore' ); ?>
		<p><input type="file" name="backup" accept="application/json,.json" required /></p>
		<button type="submit" class="button"><?php esc_html_e( 'Import key backup', 'equarent' ); ?></button>
	</form>
</div>
