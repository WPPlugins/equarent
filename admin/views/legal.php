<?php
/**
 * Legal / custom HTML pages editor.
 *
 * @package EquaRent
 *
 * @var array $equarent_legal_pages All legal pages.
 * @var bool  $equarent_saved       Just saved.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>
	<h1 class="equarent-settings-title"><?php esc_html_e( 'Legal pages', 'equarent' ); ?></h1>

	<?php if ( ! empty( $equarent_saved ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'equarent' ); ?></p></div>
	<?php endif; ?>

	<div class="equarent-card">
		<p class="equarent-muted"><?php esc_html_e( 'Create pages such as your terms of sale, privacy policy or cookie policy. Each page holds free HTML — use the visual editor to format text, or the “Text” tab to paste raw HTML. Link them from the footer builder, or embed one anywhere with its shortcode.', 'equarent' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="equarent-legal-new">
			<input type="hidden" name="action" value="equarent_add_legal" />
			<?php wp_nonce_field( 'equarent_add_legal' ); ?>
			<div class="equarent-field">
				<label for="equarent-new-legal"><?php esc_html_e( 'New page title', 'equarent' ); ?></label>
				<input type="text" id="equarent-new-legal" name="title" placeholder="<?php esc_attr_e( 'e.g. Privacy policy', 'equarent' ); ?>" required />
			</div>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'New page', 'equarent' ); ?></button>
		</form>
	</div>

	<?php if ( empty( $equarent_legal_pages ) ) : ?>
		<p class="equarent-muted"><?php esc_html_e( 'No legal pages yet.', 'equarent' ); ?></p>
	<?php endif; ?>

	<?php foreach ( $equarent_legal_pages as $equarent_lp ) : ?>
		<?php $equarent_eid = 'equarent_legal_' . preg_replace( '/[^a-z0-9_]/', '', (string) $equarent_lp['id'] ); ?>
		<div class="equarent-card">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="equarent_save_legal" />
				<input type="hidden" name="id" value="<?php echo esc_attr( $equarent_lp['id'] ); ?>" />
				<?php wp_nonce_field( 'equarent_save_legal' ); ?>

				<?php if ( '' !== $equarent_lp['slug'] ) : ?>
					<p class="equarent-hint">
						<?php esc_html_e( 'Shortcode:', 'equarent' ); ?>
						<code>[equarent_legal slug="<?php echo esc_html( $equarent_lp['slug'] ); ?>"]</code>
					</p>
				<?php endif; ?>

				<?php
				$equarent_active = EquaRent_I18n::active();
				$equarent_def    = EquaRent_I18n::default_code();
				$equarent_multi  = count( $equarent_active ) > 1;
				$equarent_i18n   = isset( $equarent_lp['i18n'] ) && is_array( $equarent_lp['i18n'] ) ? $equarent_lp['i18n'] : array();
				?>
				<div class="equarent-i18n-group" data-equarent-i18n-group>
					<?php if ( $equarent_multi ) : ?>
						<div class="equarent-langpills" data-equarent-langpills>
							<?php foreach ( $equarent_active as $equarent_al ) :
								$equarent_isd = ( $equarent_al['code'] === $equarent_def );
								$equarent_t   = $equarent_isd ? $equarent_lp['title'] : ( isset( $equarent_i18n[ $equarent_al['code'] ]['title'] ) ? $equarent_i18n[ $equarent_al['code'] ]['title'] : '' );
								$equarent_c   = $equarent_isd ? $equarent_lp['content'] : ( isset( $equarent_i18n[ $equarent_al['code'] ]['content'] ) ? $equarent_i18n[ $equarent_al['code'] ]['content'] : '' );
								$equarent_cpl = ( '' !== trim( (string) $equarent_t ) && '' !== trim( (string) $equarent_c ) );
								?>
								<button type="button" class="equarent-langpill equarent-lang-tab<?php echo $equarent_isd ? ' is-active' : ''; ?>" data-lang="<?php echo esc_attr( $equarent_al['code'] ); ?>"><?php echo esc_html( strtoupper( $equarent_al['code'] ) ); ?><?php echo $equarent_isd ? ' <em>*</em>' : ''; ?><span class="equarent-langpill__dot<?php echo $equarent_cpl ? '' : ' is-default'; ?>" data-equarent-dot></span></button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php foreach ( $equarent_active as $equarent_al ) :
						$equarent_isd = ( $equarent_al['code'] === $equarent_def );
						$equarent_t   = $equarent_isd ? $equarent_lp['title'] : ( isset( $equarent_i18n[ $equarent_al['code'] ]['title'] ) ? $equarent_i18n[ $equarent_al['code'] ]['title'] : '' );
						$equarent_c   = $equarent_isd ? $equarent_lp['content'] : ( isset( $equarent_i18n[ $equarent_al['code'] ]['content'] ) ? $equarent_i18n[ $equarent_al['code'] ]['content'] : '' );
						$equarent_tn  = $equarent_isd ? 'title' : 'i18n[' . $equarent_al['code'] . '][title]';
						$equarent_cn  = $equarent_isd ? 'content' : 'i18n[' . $equarent_al['code'] . '][content]';
						?>
						<div class="equarent-lang-panel" data-lang="<?php echo esc_attr( $equarent_al['code'] ); ?>"<?php echo ( $equarent_multi && ! $equarent_isd ) ? ' hidden' : ''; ?>>
							<div class="equarent-field">
								<label><?php esc_html_e( 'Title', 'equarent' ); ?></label>
								<input type="text" name="<?php echo esc_attr( $equarent_tn ); ?>" value="<?php echo esc_attr( $equarent_t ); ?>" class="large-text" />
							</div>
							<div class="equarent-field">
								<label><?php esc_html_e( 'Content (HTML)', 'equarent' ); ?></label>
								<?php if ( $equarent_isd ) : ?>
									<?php
									wp_editor(
										$equarent_c,
										$equarent_eid,
										array(
											'textarea_name' => 'content',
											'textarea_rows' => 10,
											'media_buttons' => true,
											'teeny'         => false,
											'tinymce'       => true,
											'quicktags'     => true,
										)
									);
									?>
								<?php else : ?>
									<textarea name="<?php echo esc_attr( $equarent_cn ); ?>" rows="10" class="large-text equarent-code"><?php echo esc_textarea( $equarent_c ); ?></textarea>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<p class="equarent-actions">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save page', 'equarent' ); ?></button>
				</p>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-equarent-confirm="<?php echo esc_attr( __( 'Delete this page?', 'equarent' ) ); ?>">
				<input type="hidden" name="action" value="equarent_delete_legal" />
				<input type="hidden" name="id" value="<?php echo esc_attr( $equarent_lp['id'] ); ?>" />
				<?php wp_nonce_field( 'equarent_delete_legal' ); ?>
				<button type="submit" class="button-link equarent-legal-delete"><?php esc_html_e( 'Delete page', 'equarent' ); ?></button>
			</form>
		</div>
	<?php endforeach; ?>
</div>
