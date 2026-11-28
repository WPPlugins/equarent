<?php
/**
 * Help page (accordions) — content from admin/views/help-content.php.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

$equarent_help = require EQUARENT_DIR . 'admin/views/help-content.php';
$equarent_sections = isset( $equarent_help['sections'] ) && is_array( $equarent_help['sections'] ) ? $equarent_help['sections'] : array();
$equarent_fvp      = isset( $equarent_help['free_vs_pro'] ) ? (string) $equarent_help['free_vs_pro'] : '';
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>
	<h1 class="equarent-settings-title"><?php esc_html_e( 'Help', 'equarent' ); ?></h1>

	<div class="equarent-card">
		<div class="equarent-acc">
			<?php foreach ( $equarent_sections as $equarent_i => $equarent_s ) : ?>
				<details class="equarent-acc__item"<?php echo 0 === $equarent_i ? ' open' : ''; ?>>
					<summary class="equarent-acc__head">
						<span class="equarent-acc__title"><?php echo esc_html( $equarent_s['title'] ); ?></span>
						<svg class="equarent-acc__chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>
					</summary>
					<div class="equarent-acc__body equarent-prose">
						<?php echo wp_kses_post( $equarent_s['html'] ); ?>
					</div>
				</details>
			<?php endforeach; ?>

			<?php if ( '' !== trim( $equarent_fvp ) ) : ?>
				<details class="equarent-acc__item equarent-acc__item--fvp">
					<summary class="equarent-acc__head">
						<span class="equarent-acc__title"><?php esc_html_e( 'Free vs Pro — What each plan does', 'equarent' ); ?></span>
						<svg class="equarent-acc__chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>
					</summary>
					<div class="equarent-acc__body equarent-prose">
						<?php echo wp_kses_post( $equarent_fvp ); ?>
					</div>
				</details>
			<?php endif; ?>
		</div>
	</div>
</div>
