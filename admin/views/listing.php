<?php
/**
 * "My property" — the property editor (Lot 1: Identity + Capacity).
 *
 * @package EquaRent
 *
 * @var object $equarent_listing The current property row (or defaults).
 * @var bool   $equarent_saved   Whether we just redirected after a save.
 */

defined( 'ABSPATH' ) || exit;

$equarent_pets_options = array(
	'no'         => __( 'Not allowed', 'equarent' ),
	'on_request' => __( 'On request', 'equarent' ),
	'yes'        => __( 'Allowed', 'equarent' ),
);

$equarent_bed_labels = array(
	'double'   => __( 'Double bed', 'equarent' ),
	'queen'    => __( 'Queen bed', 'equarent' ),
	'king'     => __( 'King bed', 'equarent' ),
	'single'   => __( 'Single bed', 'equarent' ),
	'sofa_bed' => __( 'Sofa bed', 'equarent' ),
	'bunk'     => __( 'Bunk bed', 'equarent' ),
	'baby_cot' => __( 'Baby cot', 'equarent' ),
);

$equarent_lang_labels = array(
	'fr' => __( 'French', 'equarent' ),
	'en' => __( 'English', 'equarent' ),
	'de' => __( 'German', 'equarent' ),
	'es' => __( 'Spanish', 'equarent' ),
	'it' => __( 'Italian', 'equarent' ),
	'nl' => __( 'Dutch', 'equarent' ),
	'pt' => __( 'Portuguese', 'equarent' ),
);

$equarent_beds_map      = EquaRent_Listing::beds_map( $equarent_listing );
$equarent_lang_current  = array_filter( array_map( 'trim', explode( ',', (string) $equarent_listing->spoken_languages ) ) );
$equarent_amenities_sel = EquaRent_Amenities::selection_for( $equarent_listing );
?>
<div class="wrap equarent-admin">
	<div class="equarent-admin__head">
		<img class="equarent-admin__logo" src="<?php echo esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ); ?>" alt="EquaRent" width="233" height="56" />
	</div>

	<?php if ( ! empty( $equarent_saved ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Property saved.', 'equarent' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="equarent-form">
		<input type="hidden" name="action" value="equarent_save_listing" />
		<?php wp_nonce_field( 'equarent_save_listing' ); ?>

		<nav class="equarent-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Property sections', 'equarent' ); ?>">
			<button type="button" class="equarent-tab" data-equarent-tab="identity" role="tab"><?php esc_html_e( 'Identity', 'equarent' ); ?></button>
			<button type="button" class="equarent-tab" data-equarent-tab="capacity" role="tab"><?php esc_html_e( 'Capacity', 'equarent' ); ?></button>
			<button type="button" class="equarent-tab" data-equarent-tab="photos" role="tab"><?php esc_html_e( 'Photos', 'equarent' ); ?></button>
			<button type="button" class="equarent-tab" data-equarent-tab="location" role="tab"><?php esc_html_e( 'Location', 'equarent' ); ?></button>
			<button type="button" class="equarent-tab" data-equarent-tab="beds" role="tab"><?php esc_html_e( 'Beds', 'equarent' ); ?></button>
			<button type="button" class="equarent-tab" data-equarent-tab="rules" role="tab"><?php esc_html_e( 'Stay rules', 'equarent' ); ?></button>
			<button type="button" class="equarent-tab" data-equarent-tab="contact" role="tab"><?php esc_html_e( 'Contact', 'equarent' ); ?></button>
			<button type="button" class="equarent-tab" data-equarent-tab="amenities" role="tab"><?php esc_html_e( 'Amenities', 'equarent' ); ?></button>
		</nav>

		<div class="equarent-card equarent-tabpanel" data-equarent-panel="identity" role="tabpanel">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Identity', 'equarent' ); ?></h2>

			<p class="equarent-muted"><?php esc_html_e( 'Pick a language to enter its content. The default language is marked with an asterisk; a green dot means that language is complete, an orange dot that something is missing.', 'equarent' ); ?></p>
			<?php
			$equarent_identity_fields = array(
				array( 'field' => 'listing.name', 'name' => 'name', 'label' => __( 'Property name', 'equarent' ), 'type' => 'text', 'base' => $equarent_listing->name ),
				array( 'field' => 'listing.tagline', 'name' => 'tagline', 'label' => __( 'Tagline', 'equarent' ), 'type' => 'text', 'base' => $equarent_listing->tagline, 'hint' => __( 'A short line shown under the name.', 'equarent' ) ),
				array( 'field' => 'listing.short_description', 'name' => 'short_description', 'label' => __( 'Short description', 'equarent' ), 'type' => 'textarea', 'rows' => 3, 'base' => $equarent_listing->short_description ),
				array( 'field' => 'listing.long_description', 'name' => 'long_description', 'label' => __( 'Full description', 'equarent' ), 'type' => 'textarea', 'rows' => 8, 'base' => $equarent_listing->long_description ),
			);
			echo wp_kses( EquaRent_Admin::i18n_content_group( $equarent_identity_fields ), EquaRent_Admin::content_group_allowed() );
			?>

			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-commune"><?php esc_html_e( 'Town / commune', 'equarent' ); ?></label>
					<input type="text" id="equarent-commune" name="commune" value="<?php echo esc_attr( $equarent_listing->commune ); ?>" maxlength="190" />
				</div>
				<div class="equarent-field">
					<label for="equarent-registration"><?php esc_html_e( 'Registration number', 'equarent' ); ?></label>
					<input type="text" id="equarent-registration" name="registration_number" value="<?php echo esc_attr( $equarent_listing->registration_number ); ?>" maxlength="120" />
					<p class="equarent-hint"><?php esc_html_e( 'Where your local rules require one to be displayed.', 'equarent' ); ?></p>
				</div>
				<div class="equarent-field">
					<label for="equarent-classification"><?php esc_html_e( 'Star classification', 'equarent' ); ?></label>
					<select id="equarent-classification" name="classification">
						<option value="0" <?php selected( (int) $equarent_listing->classification, 0 ); ?>><?php esc_html_e( 'None', 'equarent' ); ?></option>
						<?php for ( $equarent_star = 1; $equarent_star <= 5; $equarent_star++ ) : ?>
							<option value="<?php echo esc_attr( (string) $equarent_star ); ?>" <?php selected( (int) $equarent_listing->classification, $equarent_star ); ?>>
								<?php
								/* translators: %d: number of stars. */
								echo esc_html( sprintf( _n( '%d star', '%d stars', $equarent_star, 'equarent' ), $equarent_star ) );
								?>
							</option>
						<?php endfor; ?>
					</select>
				</div>
			</div>
		</div>

		<div class="equarent-card equarent-tabpanel" data-equarent-panel="capacity" role="tabpanel">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Capacity &amp; layout', 'equarent' ); ?></h2>

			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-max-guests"><?php esc_html_e( 'Maximum guests', 'equarent' ); ?></label>
					<input type="number" id="equarent-max-guests" name="max_guests" value="<?php echo esc_attr( (string) $equarent_listing->max_guests ); ?>" min="1" max="99" />
				</div>
				<div class="equarent-field">
					<label for="equarent-adults"><?php esc_html_e( 'Adults', 'equarent' ); ?></label>
					<input type="number" id="equarent-adults" name="adults_max" value="<?php echo esc_attr( (string) $equarent_listing->adults_max ); ?>" min="0" max="99" />
				</div>
				<div class="equarent-field">
					<label for="equarent-children"><?php esc_html_e( 'Children', 'equarent' ); ?></label>
					<input type="number" id="equarent-children" name="children_max" value="<?php echo esc_attr( (string) $equarent_listing->children_max ); ?>" min="0" max="99" />
				</div>
				<div class="equarent-field">
					<label for="equarent-infants"><?php esc_html_e( 'Infants', 'equarent' ); ?></label>
					<input type="number" id="equarent-infants" name="infants_max" value="<?php echo esc_attr( (string) $equarent_listing->infants_max ); ?>" min="0" max="99" />
				</div>
				<div class="equarent-field">
					<label for="equarent-bedrooms"><?php esc_html_e( 'Bedrooms', 'equarent' ); ?></label>
					<input type="number" id="equarent-bedrooms" name="bedrooms" value="<?php echo esc_attr( (string) $equarent_listing->bedrooms ); ?>" min="0" max="99" />
				</div>
				<div class="equarent-field">
					<label for="equarent-bathrooms"><?php esc_html_e( 'Bathrooms', 'equarent' ); ?></label>
					<input type="number" id="equarent-bathrooms" name="bathrooms" value="<?php echo esc_attr( (string) $equarent_listing->bathrooms ); ?>" min="0" max="99" />
				</div>
				<div class="equarent-field">
					<label for="equarent-wc"><?php esc_html_e( 'Separate toilets', 'equarent' ); ?></label>
					<input type="number" id="equarent-wc" name="wc_separate" value="<?php echo esc_attr( (string) $equarent_listing->wc_separate ); ?>" min="0" max="99" />
				</div>
				<div class="equarent-field">
					<label for="equarent-surface"><?php esc_html_e( 'Surface (m²)', 'equarent' ); ?></label>
					<input type="number" id="equarent-surface" name="surface_sqm" value="<?php echo esc_attr( (string) $equarent_listing->surface_sqm ); ?>" min="0" max="9999" />
				</div>
				<div class="equarent-field">
					<label for="equarent-levels"><?php esc_html_e( 'Levels', 'equarent' ); ?></label>
					<input type="number" id="equarent-levels" name="levels" value="<?php echo esc_attr( (string) $equarent_listing->levels ); ?>" min="1" max="20" />
				</div>
				<div class="equarent-field">
					<label for="equarent-pets"><?php esc_html_e( 'Pets', 'equarent' ); ?></label>
					<select id="equarent-pets" name="pets_policy">
						<?php foreach ( $equarent_pets_options as $equarent_val => $equarent_label ) : ?>
							<option value="<?php echo esc_attr( $equarent_val ); ?>" <?php selected( $equarent_listing->pets_policy, $equarent_val ); ?>><?php echo esc_html( $equarent_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		</div>

		<div class="equarent-card equarent-tabpanel" data-equarent-panel="photos" role="tabpanel">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Photos', 'equarent' ); ?></h2>
			<p class="equarent-muted"><?php esc_html_e( 'Add your best photos. The first one is used as the hero background.', 'equarent' ); ?></p>
			<?php $equarent_gallery_ids = EquaRent_Listing::gallery_ids( $equarent_listing ); ?>
			<div class="equarent-gallery-manager" data-equarent-gallery>
				<div class="equarent-gallery-grid" data-equarent-gallery-thumbs>
					<?php foreach ( $equarent_gallery_ids as $equarent_gid ) : ?>
						<span class="equarent-gthumb" data-id="<?php echo esc_attr( (string) $equarent_gid ); ?>">
							<?php echo wp_get_attachment_image( $equarent_gid, 'thumbnail', false, array( 'alt' => '' ) ); ?>
							<button type="button" class="equarent-gthumb__x" data-equarent-gallery-remove aria-label="<?php esc_attr_e( 'Remove', 'equarent' ); ?>">&times;</button>
						</span>
					<?php endforeach; ?>
				</div>
				<input type="hidden" name="gallery" value="<?php echo esc_attr( implode( ',', $equarent_gallery_ids ) ); ?>" data-equarent-gallery-input />
				<p><button type="button" class="button" data-equarent-gallery-add><?php esc_html_e( 'Add photos', 'equarent' ); ?></button></p>
			</div>
			<?php
			$equarent_app        = EquaRent_Front::appearance();
			$equarent_gmode_cur  = $equarent_app['gallery_mode'];
			$equarent_gmode_opts = array(
				'grid'     => __( 'Grid', 'equarent' ),
				'masonry'  => __( 'Masonry', 'equarent' ),
				'mosaic'   => __( 'Mosaic (featured)', 'equarent' ),
				'carousel' => __( 'Carousel', 'equarent' ),
				'fade'     => __( 'Slideshow (fade)', 'equarent' ),
			);
			?>
			<div class="equarent-field" style="margin-top:14px;">
				<label for="equarent-gallery-mode"><?php esc_html_e( 'Gallery style', 'equarent' ); ?></label>
				<select id="equarent-gallery-mode" name="gallery_mode">
					<?php foreach ( $equarent_gmode_opts as $equarent_gm => $equarent_gm_label ) : ?>
						<option value="<?php echo esc_attr( $equarent_gm ); ?>" <?php selected( $equarent_gmode_cur, $equarent_gm ); ?>><?php echo esc_html( $equarent_gm_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="equarent-hint"><?php esc_html_e( 'How your photos are presented on the front (all modes support full-screen view on click).', 'equarent' ); ?></p>
			</div>
		</div>

		<div class="equarent-card equarent-tabpanel" data-equarent-panel="location" role="tabpanel">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Location', 'equarent' ); ?></h2>

			<div class="equarent-field">
				<label for="equarent-address"><?php esc_html_e( 'Full address', 'equarent' ); ?></label>
				<input type="text" id="equarent-address" name="address" value="<?php echo esc_attr( $equarent_listing->address ); ?>" maxlength="255" class="large-text" />
			</div>

			<label class="equarent-toggle-row">
				<span class="lbl">
					<?php esc_html_e( 'Show the full address publicly', 'equarent' ); ?>
					<small><?php esc_html_e( 'When off, only the town is shown.', 'equarent' ); ?></small>
				</span>
				<span class="equarent-switch-wrap"><input type="checkbox" class="equarent-switch__cb" id="equarent-address-public" name="address_public" value="1" <?php checked( (int) $equarent_listing->address_public, 1 ); ?> /><span class="equarent-switch"></span></span>
			</label>

			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-latitude"><?php esc_html_e( 'Latitude', 'equarent' ); ?></label>
					<input type="text" inputmode="decimal" id="equarent-latitude" name="latitude" value="<?php echo esc_attr( $equarent_listing->latitude ? (string) $equarent_listing->latitude : '' ); ?>" />
				</div>
				<div class="equarent-field">
					<label for="equarent-longitude"><?php esc_html_e( 'Longitude', 'equarent' ); ?></label>
					<input type="text" inputmode="decimal" id="equarent-longitude" name="longitude" value="<?php echo esc_attr( $equarent_listing->longitude ? (string) $equarent_listing->longitude : '' ); ?>" />
				</div>
			</div>
			<p class="equarent-hint"><?php esc_html_e( 'Coordinates are used to place the map. You can fill them later.', 'equarent' ); ?></p>
		</div>

		<div class="equarent-card equarent-tabpanel" data-equarent-panel="beds" role="tabpanel">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Beds', 'equarent' ); ?></h2>
			<p class="equarent-muted"><?php esc_html_e( 'How many of each bed type across the property.', 'equarent' ); ?></p>
			<div class="equarent-grid">
				<?php foreach ( $equarent_bed_labels as $equarent_bt => $equarent_bt_label ) : ?>
					<div class="equarent-field">
						<label for="equarent-bed-<?php echo esc_attr( $equarent_bt ); ?>"><?php echo esc_html( $equarent_bt_label ); ?></label>
						<input type="number" id="equarent-bed-<?php echo esc_attr( $equarent_bt ); ?>" name="beds[<?php echo esc_attr( $equarent_bt ); ?>]" value="<?php echo esc_attr( isset( $equarent_beds_map[ $equarent_bt ] ) ? (string) (int) $equarent_beds_map[ $equarent_bt ] : '0' ); ?>" min="0" max="99" />
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="equarent-card equarent-tabpanel" data-equarent-panel="rules" role="tabpanel">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Stay rules', 'equarent' ); ?></h2>
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-checkin-from"><?php esc_html_e( 'Check-in from', 'equarent' ); ?></label>
					<input type="time" id="equarent-checkin-from" name="checkin_from" value="<?php echo esc_attr( $equarent_listing->checkin_from ); ?>" />
				</div>
				<div class="equarent-field">
					<label for="equarent-checkin-until"><?php esc_html_e( 'Check-in until', 'equarent' ); ?></label>
					<input type="time" id="equarent-checkin-until" name="checkin_until" value="<?php echo esc_attr( $equarent_listing->checkin_until ); ?>" />
				</div>
				<div class="equarent-field">
					<label for="equarent-checkout-until"><?php esc_html_e( 'Check-out until', 'equarent' ); ?></label>
					<input type="time" id="equarent-checkout-until" name="checkout_until" value="<?php echo esc_attr( $equarent_listing->checkout_until ); ?>" />
				</div>
			</div>
			<?php
			$equarent_rules_fields = array(
				array( 'field' => 'listing.house_rules', 'name' => 'house_rules', 'label' => __( 'House rules', 'equarent' ), 'type' => 'textarea', 'rows' => 5, 'base' => $equarent_listing->house_rules, 'hint' => __( 'One rule per line.', 'equarent' ) ),
			);
			echo wp_kses( EquaRent_Admin::i18n_content_group( $equarent_rules_fields ), EquaRent_Admin::content_group_allowed() );
			?>
		</div>

		<div class="equarent-card equarent-tabpanel" data-equarent-panel="contact" role="tabpanel">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Contact &amp; languages', 'equarent' ); ?></h2>
			<div class="equarent-grid">
				<div class="equarent-field">
					<label for="equarent-contact-name"><?php esc_html_e( 'Contact name', 'equarent' ); ?></label>
					<input type="text" id="equarent-contact-name" name="contact_name" value="<?php echo esc_attr( $equarent_listing->contact_name ); ?>" maxlength="190" />
				</div>
				<div class="equarent-field">
					<label for="equarent-contact-email"><?php esc_html_e( 'Contact email', 'equarent' ); ?></label>
					<input type="email" id="equarent-contact-email" name="contact_email" value="<?php echo esc_attr( $equarent_listing->contact_email ); ?>" maxlength="190" />
				</div>
				<div class="equarent-field">
					<label for="equarent-contact-phone"><?php esc_html_e( 'Contact phone', 'equarent' ); ?></label>
					<input type="text" id="equarent-contact-phone" name="contact_phone" value="<?php echo esc_attr( $equarent_listing->contact_phone ); ?>" maxlength="40" />
				</div>
			</div>
			<div class="equarent-field">
				<span class="equarent-field__legend"><?php esc_html_e( 'Languages spoken', 'equarent' ); ?></span>
				<div class="equarent-checks">
					<?php foreach ( $equarent_lang_labels as $equarent_lc => $equarent_lc_label ) : ?>
						<label class="equarent-check">
							<input type="checkbox" name="spoken_languages[]" value="<?php echo esc_attr( $equarent_lc ); ?>" <?php checked( in_array( $equarent_lc, $equarent_lang_current, true ) ); ?> />
							<?php echo esc_html( $equarent_lc_label ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<div class="equarent-card equarent-tabpanel" data-equarent-panel="amenities" role="tabpanel">
			<h2 class="equarent-admin__title"><?php esc_html_e( 'Amenities', 'equarent' ); ?></h2>
			<p class="equarent-muted"><?php esc_html_e( 'Tick everything your property offers. These appear on your website and help guests find you.', 'equarent' ); ?></p>

			<?php foreach ( EquaRent_Amenities::catalog() as $equarent_cat => $equarent_items ) : ?>
				<div class="equarent-amenity-group">
					<h3 class="equarent-amenity-group__title"><?php echo esc_html( EquaRent_Amenities::category_label( $equarent_cat ) ); ?></h3>
					<div class="equarent-amenity-grid">
						<?php foreach ( $equarent_items as $equarent_item ) : ?>
							<?php $equarent_key = $equarent_item[0]; ?>
							<label class="equarent-amenity">
								<input type="checkbox" name="amenities[]" value="<?php echo esc_attr( $equarent_key ); ?>" <?php checked( in_array( $equarent_key, $equarent_amenities_sel, true ) ); ?> />
								<img class="equarent-amenity__icon" src="<?php echo esc_url( EquaRent_Amenities::icon_url( $equarent_item[1] ) ); ?>" alt="" width="18" height="18" aria-hidden="true" />
								<span class="equarent-amenity__label"><?php echo esc_html( $equarent_item[2] ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>

			<div class="equarent-custom-amenities">
				<h3 class="equarent-amenity-group__title"><?php esc_html_e( 'Your custom amenities', 'equarent' ); ?></h3>
				<?php $equarent_custom = EquaRent_Amenities::custom(); ?>
				<?php if ( ! empty( $equarent_custom ) ) : ?>
					<ul class="equarent-custom-list">
						<?php foreach ( $equarent_custom as $equarent_cu ) : ?>
							<li>
								<span class="equarent-custom-list__label"><?php echo esc_html( $equarent_cu['label'] ); ?> <em>(<?php echo esc_html( EquaRent_Amenities::category_label( $equarent_cu['category'] ) ); ?>)</em></span>
								<label class="equarent-custom-list__rm"><input type="checkbox" name="custom_remove[]" value="<?php echo esc_attr( $equarent_cu['key'] ); ?>" /> <?php esc_html_e( 'Remove', 'equarent' ); ?></label>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<h4 class="equarent-field__legend"><?php esc_html_e( 'Add a custom amenity', 'equarent' ); ?></h4>
				<div class="equarent-grid">
					<?php
					$equarent_add_default = EquaRent_I18n::default_code();
					foreach ( EquaRent_I18n::active() as $equarent_al ) :
						$equarent_is_def = ( $equarent_al['code'] === $equarent_add_default );
						?>
						<div class="equarent-field">
							<label for="equarent-custom-label-<?php echo esc_attr( $equarent_al['code'] ); ?>">
								<?php echo esc_html( $equarent_al['label'] ); ?><?php echo $equarent_is_def ? ' <em>*</em>' : ''; ?>
							</label>
							<input type="text" id="equarent-custom-label-<?php echo esc_attr( $equarent_al['code'] ); ?>" name="custom_add_i18n[<?php echo esc_attr( $equarent_al['code'] ); ?>]" maxlength="80" placeholder="<?php echo $equarent_is_def ? esc_attr__( 'e.g. Wine cellar', 'equarent' ) : ''; ?>" />
						</div>
					<?php endforeach; ?>
					<div class="equarent-field">
						<label for="equarent-custom-cat"><?php esc_html_e( 'Category', 'equarent' ); ?></label>
						<select id="equarent-custom-cat" name="custom_add_category">
							<?php foreach ( array_keys( EquaRent_Amenities::base_catalog() ) as $equarent_bc ) : ?>
								<option value="<?php echo esc_attr( $equarent_bc ); ?>"><?php echo esc_html( EquaRent_Amenities::category_label( $equarent_bc ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<p class="equarent-hint"><?php esc_html_e( 'Enter the name in each language (the default language, marked *, is required). Custom amenities show with a + icon. Save to apply, then tick them above.', 'equarent' ); ?></p>
			</div>
		</div>

		<p class="equarent-actions">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save property', 'equarent' ); ?></button>
		</p>
	</form>
</div>
