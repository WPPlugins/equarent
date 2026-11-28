<?php
/**
 * Footer builder: columns of link/image/legal/switcher items.
 *
 * @package EquaRent
 *
 * @var array $equarent_footer        { columns: [ { title, items: [...] } ] }
 * @var array $equarent_legal_choices slug => title
 * @var bool  $equarent_saved         Just saved.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders one footer item row. $ci/$ii are index tokens ("__CI__"/"__II__" for templates).
 *
 * @param string $ci    Column index token.
 * @param string $ii    Item index token.
 * @param array  $item  Item data (empty for a template).
 * @param array  $legal slug => title.
 * @return void
 */
function equarent_footer_item_row( $ci, $ii, $item, $legal ) {
	$type    = isset( $item['type'] ) ? $item['type'] : 'text';
	$label   = isset( $item['label'] ) ? $item['label'] : '';
	$url     = isset( $item['url'] ) ? $item['url'] : '';
	$target  = isset( $item['target'] ) ? $item['target'] : '_self';
	$legsel  = isset( $item['legal'] ) ? $item['legal'] : '';
	$imgid   = isset( $item['image_id'] ) ? (int) $item['image_id'] : 0;
	$rounded = ! empty( $item['rounded'] );
	$htmlval = isset( $item['html'] ) ? (string) $item['html'] : '';
	$base    = 'fcol[' . $ci . '][items][' . $ii . ']';
	$imgurl  = $imgid > 0 ? wp_get_attachment_image_url( $imgid, 'thumbnail' ) : '';
	?>
	<div class="equarent-fitem" data-fitem>
		<div class="equarent-fitem__bar">
			<span class="equarent-fitem__handle" data-fdrag draggable="true" title="<?php esc_attr_e( 'Drag to reorder', 'equarent' ); ?>" aria-hidden="true">&#x2630;</span>
			<button type="button" class="equarent-fitem__rm" data-fitem-remove aria-label="<?php esc_attr_e( 'Remove', 'equarent' ); ?>">&times;</button>
		</div>
		<div class="equarent-fitem__row">
			<select name="<?php echo esc_attr( $base ); ?>[type]" data-ftype>
				<option value="text" <?php selected( $type, 'text' ); ?>><?php esc_html_e( 'Text link', 'equarent' ); ?></option>
				<option value="image" <?php selected( $type, 'image' ); ?>><?php esc_html_e( 'Image link', 'equarent' ); ?></option>
				<option value="legal" <?php selected( $type, 'legal' ); ?>><?php esc_html_e( 'Legal page', 'equarent' ); ?></option>
				<option value="switcher" <?php selected( $type, 'switcher' ); ?>><?php esc_html_e( 'Language switcher', 'equarent' ); ?></option>
				<option value="html" <?php selected( $type, 'html' ); ?>><?php esc_html_e( 'Custom HTML', 'equarent' ); ?></option>
			</select>
			<select name="<?php echo esc_attr( $base ); ?>[target]" data-ffield="target">
				<option value="_self" <?php selected( $target, '_self' ); ?>><?php esc_html_e( 'Same tab', 'equarent' ); ?></option>
				<option value="_blank" <?php selected( $target, '_blank' ); ?>><?php esc_html_e( 'New tab', 'equarent' ); ?></option>
			</select>
		</div>
		<div class="equarent-fitem__fields">
			<input type="text" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php esc_attr_e( 'Label', 'equarent' ); ?>" data-ffield="label" />
			<input type="url" name="<?php echo esc_attr( $base ); ?>[url]" value="<?php echo esc_attr( $url ); ?>" placeholder="https://…" data-ffield="url" />
			<select name="<?php echo esc_attr( $base ); ?>[legal]" data-ffield="legal">
				<option value=""><?php esc_html_e( '— choose a page —', 'equarent' ); ?></option>
				<?php foreach ( $legal as $equarent_ls => $equarent_lt ) : ?>
					<option value="<?php echo esc_attr( $equarent_ls ); ?>" <?php selected( $legsel, $equarent_ls ); ?>><?php echo esc_html( $equarent_lt ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="equarent-finline" data-ffield="image" data-equarent-image>
				<span class="equarent-logo-preview" data-equarent-image-preview><?php if ( $imgurl ) : ?><img src="<?php echo esc_url( $imgurl ); ?>" alt="" style="max-height:40px;width:auto;border-radius:6px;" /><?php endif; ?></span>
				<input type="hidden" name="<?php echo esc_attr( $base ); ?>[image_id]" value="<?php echo esc_attr( (string) $imgid ); ?>" data-equarent-image-id />
				<button type="button" class="button" data-equarent-image-select data-title="<?php esc_attr_e( 'Footer image', 'equarent' ); ?>"><?php esc_html_e( 'Choose image', 'equarent' ); ?></button>
				<button type="button" class="button-link" data-equarent-image-remove<?php echo $imgurl ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'equarent' ); ?></button>
				<label class="equarent-finline__round"><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[rounded]" value="1" <?php checked( $rounded ); ?> /> <?php esc_html_e( 'Rounded corners', 'equarent' ); ?></label>
			</span>
			<textarea name="<?php echo esc_attr( $base ); ?>[html]" rows="3" class="large-text equarent-code" placeholder="<?php esc_attr_e( 'Simple formatted HTML, e.g. “Site by <a href=…><img src=…></a>”', 'equarent' ); ?>" data-ffield="html"><?php echo esc_textarea( $htmlval ); ?></textarea>
		</div>
	</div>
	<?php
}

/**
 * Renders one column block.
 *
 * @param string $ci    Column index token.
 * @param array  $col   Column data.
 * @param array  $legal slug => title.
 * @return void
 */
function equarent_footer_column( $ci, $col, $legal ) {
	$title = isset( $col['title'] ) ? $col['title'] : '';
	$items = isset( $col['items'] ) && is_array( $col['items'] ) ? $col['items'] : array();
	?>
	<div class="equarent-fcol" data-fcol data-ci="<?php echo esc_attr( $ci ); ?>">
		<div class="equarent-fcol__head">
			<span class="equarent-fcol__handle" data-fcoldrag draggable="true" title="<?php esc_attr_e( 'Drag to reorder', 'equarent' ); ?>" aria-hidden="true">&#x2630;</span>
			<input type="text" name="fcol[<?php echo esc_attr( $ci ); ?>][title]" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php esc_attr_e( 'Column title (optional)', 'equarent' ); ?>" />
			<button type="button" class="button-link equarent-fcol__rm" data-fcol-remove><?php esc_html_e( 'Remove column', 'equarent' ); ?></button>
		</div>
		<div class="equarent-fcol__items" data-fitems>
			<?php foreach ( $items as $equarent_ii => $equarent_item ) : ?>
				<?php equarent_footer_item_row( $ci, (string) $equarent_ii, $equarent_item, $legal ); ?>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button equarent-fcol__additem" data-fadditem><?php esc_html_e( '+ Add item', 'equarent' ); ?></button>
	</div>
	<?php
}
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>
	<h1 class="equarent-settings-title"><?php esc_html_e( 'Footer', 'equarent' ); ?></h1>

	<?php if ( ! empty( $equarent_saved ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Footer saved.', 'equarent' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="equarent_save_footer" />
		<?php wp_nonce_field( 'equarent_save_footer' ); ?>

		<div class="equarent-card">
			<p class="equarent-muted"><?php esc_html_e( 'Build your site footer as columns. In each column add items: a text link, an image link, a link to one of your legal pages, or the language switcher. Links open in the same tab or a new one.', 'equarent' ); ?></p>
			<div class="equarent-fcols" data-equarent-footer id="equarent-footer-cols">
				<?php foreach ( $equarent_footer['columns'] as $equarent_ci => $equarent_col ) : ?>
					<?php equarent_footer_column( (string) $equarent_ci, $equarent_col, $equarent_legal_choices ); ?>
				<?php endforeach; ?>
			</div>
			<p><button type="button" class="button" data-faddcol><?php esc_html_e( '+ Add column', 'equarent' ); ?></button></p>
		</div>

		<p class="equarent-actions">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save footer', 'equarent' ); ?></button>
		</p>
	</form>

	<template id="equarent-footer-col-tpl"><?php equarent_footer_column( '__CI__', array( 'title' => '', 'items' => array() ), $equarent_legal_choices ); ?></template>
	<template id="equarent-footer-item-tpl"><?php equarent_footer_item_row( '__CI__', '__II__', array(), $equarent_legal_choices ); ?></template>
</div>
