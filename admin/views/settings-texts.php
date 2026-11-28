<?php
/**
 * Settings tab body: Custom texts (UI-string overrides, one language at a time).
 *
 * @package EquaRent
 *
 * @var string $equarent_tlang Currently edited language code.
 */

defined( 'ABSPATH' ) || exit;

$equarent_dict    = EquaRent_I18n::strings();
$equarent_full    = EquaRent_I18n::dict();
$equarent_default = EquaRent_I18n::default_code();
$equarent_choices = EquaRent_I18n::choices();
$equarent_over    = get_option( EquaRent_I18n::OPT_STRINGS, array() );
$equarent_over    = is_array( $equarent_over ) ? $equarent_over : array();
$equarent_curover = isset( $equarent_over[ $equarent_tlang ] ) && is_array( $equarent_over[ $equarent_tlang ] ) ? $equarent_over[ $equarent_tlang ] : array();

/**
 * Placeholder (= the default value shown, never saved unless typed):
 * English source for 'en'; the bundled native value for a native language;
 * otherwise the default language's resolved value.
 */
$equarent_placeholder = static function ( $source ) use ( $equarent_full, $equarent_tlang, $equarent_default ) {
	if ( 'en' === $equarent_tlang ) {
		return $source;
	}
	if ( isset( $equarent_full[ $source ][ $equarent_tlang ] ) ) {
		return (string) $equarent_full[ $source ][ $equarent_tlang ];
	}
	return EquaRent_I18n::t( $source, $equarent_default );
};
?>
<div class="equarent-card">
	<h2 class="equarent-admin__title"><?php esc_html_e( 'Custom texts', 'equarent' ); ?></h2>
	<p class="equarent-muted"><?php esc_html_e( 'Override the interface texts shown on your public site, per language. Leave a field empty to keep the built-in wording (shown as a placeholder). The reference English wording is on the left.', 'equarent' ); ?></p>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<input type="hidden" name="page" value="equarent-settings" />
		<input type="hidden" name="tab" value="texts" />
		<div class="equarent-field">
			<label for="equarent-texts-lang"><?php esc_html_e( 'Language', 'equarent' ); ?></label>
			<select id="equarent-texts-lang" name="language" data-equarent-autosubmit>
				<?php foreach ( $equarent_choices as $equarent_c => $equarent_cl ) : ?>
					<option value="<?php echo esc_attr( $equarent_c ); ?>" <?php selected( $equarent_c, $equarent_tlang ); ?>>
						<?php echo esc_html( $equarent_cl . ' (' . $equarent_c . ')' . ( $equarent_c === $equarent_default ? ' — ' . __( 'default', 'equarent' ) : '' ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<noscript><button type="submit" class="button"><?php esc_html_e( 'Load', 'equarent' ); ?></button></noscript>
		</div>
	</form>
</div>

<div class="equarent-card">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="equarent_texts_save" />
		<input type="hidden" name="language_code" value="<?php echo esc_attr( $equarent_tlang ); ?>" />
		<?php wp_nonce_field( 'equarent_texts_save' ); ?>
		<?php
		$equarent_lang_label = EquaRent_I18n::label( $equarent_tlang );
		/**
		 * Renders one override table for a source=>translations map.
		 *
		 * @param array $map Source => translations.
		 */
		$equarent_render_table = static function ( $map ) use ( $equarent_curover, $equarent_placeholder, $equarent_lang_label ) {
			echo '<table class="widefat striped equarent-texts-table"><thead><tr>';
			echo '<th style="width:40%">' . esc_html__( 'English (reference)', 'equarent' ) . '</th>';
			echo '<th>' . esc_html( sprintf( /* translators: %s: language label. */ __( 'Text for %s', 'equarent' ), $equarent_lang_label ) ) . '</th>';
			echo '</tr></thead><tbody>';
			foreach ( $map as $equarent_src => $equarent_unused ) {
				echo '<tr><td><span class="equarent-muted">' . esc_html( $equarent_src ) . '</span></td><td>';
				printf(
					'<input type="text" class="large-text" name="t[%s]" value="%s" placeholder="%s" />',
					esc_attr( md5( $equarent_src ) ),
					esc_attr( isset( $equarent_curover[ $equarent_src ] ) ? $equarent_curover[ $equarent_src ] : '' ),
					esc_attr( $equarent_placeholder( $equarent_src ) )
				);
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		};
		$equarent_amenity_dict = EquaRent_I18n::amenity_strings();
		?>
		<h3 class="equarent-amenity-group__title"><?php esc_html_e( 'Interface', 'equarent' ); ?></h3>
		<?php $equarent_render_table( $equarent_dict ); ?>

		<?php if ( ! empty( $equarent_amenity_dict ) ) : ?>
			<details class="equarent-acc__item" style="margin-top:14px;">
				<summary class="equarent-acc__head"><span class="equarent-acc__title"><?php esc_html_e( 'Amenities & categories', 'equarent' ); ?></span></summary>
				<div class="equarent-acc__body">
					<?php $equarent_render_table( $equarent_amenity_dict ); ?>
				</div>
			</details>
		<?php endif; ?>

		<p class="equarent-actions">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save texts', 'equarent' ); ?></button>
		</p>
	</form>
</div>
