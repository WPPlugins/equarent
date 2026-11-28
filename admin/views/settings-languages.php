<?php
/**
 * Settings tab body: Languages registry.
 *
 * @package EquaRent
 *
 * @var array $equarent_registry { default:string, languages:[{code,label,active,native}] }
 */

defined( 'ABSPATH' ) || exit;

$equarent_default = $equarent_registry['default'];
$equarent_post    = admin_url( 'admin-post.php' );
?>
<div class="equarent-card">
	<h2 class="equarent-admin__title"><?php esc_html_e( 'Front languages', 'equarent' ); ?></h2>
	<p class="equarent-muted"><?php esc_html_e( 'Your public site can be served in the built-in languages: French, English, German, Spanish and Portuguese. Enable the ones you use (they can be switched off but not deleted). The default language is the fallback shown when a translation is missing — set it to the language your base content is written in.', 'equarent' ); ?></p>

	<table class="widefat striped equarent-lang-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Code', 'equarent' ); ?></th>
				<th><?php esc_html_e( 'Label', 'equarent' ); ?></th>
				<th><?php esc_html_e( 'Default', 'equarent' ); ?></th>
				<th><?php esc_html_e( 'Active', 'equarent' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $equarent_registry['languages'] as $equarent_l ) : ?>
				<?php $equarent_is_default = ( $equarent_l['code'] === $equarent_default ); ?>
				<tr>
					<td><code><?php echo esc_html( $equarent_l['code'] ); ?></code></td>
					<td><?php echo esc_html( $equarent_l['label'] ); ?></td>
					<td>
						<?php if ( $equarent_is_default ) : ?>
							<strong><?php esc_html_e( 'Default', 'equarent' ); ?></strong>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( $equarent_post ); ?>" style="display:inline">
								<input type="hidden" name="action" value="equarent_language_default" />
								<input type="hidden" name="code" value="<?php echo esc_attr( $equarent_l['code'] ); ?>" />
								<?php wp_nonce_field( 'equarent_language_default' ); ?>
								<button type="submit" class="button-link"><?php esc_html_e( 'Set default', 'equarent' ); ?></button>
							</form>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( $equarent_is_default ) : ?>
							<span class="equarent-muted"><?php esc_html_e( 'Always on', 'equarent' ); ?></span>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( $equarent_post ); ?>" style="display:inline">
								<input type="hidden" name="action" value="equarent_language_active" />
								<input type="hidden" name="code" value="<?php echo esc_attr( $equarent_l['code'] ); ?>" />
								<input type="hidden" name="active" value="<?php echo $equarent_l['active'] ? '0' : '1'; ?>" />
								<?php wp_nonce_field( 'equarent_language_active' ); ?>
								<button type="submit" class="button"><?php echo $equarent_l['active'] ? esc_html__( 'Disable', 'equarent' ) : esc_html__( 'Enable', 'equarent' ); ?></button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="equarent-hint"><?php esc_html_e( 'Translate each language’s interface texts under “Custom texts”, and your property content under each content field.', 'equarent' ); ?></p>
</div>
