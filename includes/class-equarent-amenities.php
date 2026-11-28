<?php
/**
 * Amenities catalog — the fixed taxonomy of equipment a property can offer.
 *
 * Each amenity names a Lucide icon (see assets/img/amenities/ and its LICENSE file). The property's
 * selection is stored as a JSON array of amenity keys in the listing's `amenities` column; unknown
 * keys are dropped on save, so the catalog is the single source of truth.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Amenities {

	const CUSTOM_OPTION = 'equarent_custom_amenities';

	/** Owner-defined custom amenities: list of [ 'key', 'category', 'label' ]. */
	public static function custom() {
		$opt = get_option( self::CUSTOM_OPTION, array() );
		$out = array();
		if ( is_array( $opt ) ) {
			foreach ( $opt as $item ) {
				if ( is_array( $item ) && ! empty( $item['key'] ) && ! empty( $item['label'] ) ) {
					$out[] = array(
						'key'      => sanitize_key( $item['key'] ),
						'category' => sanitize_key( isset( $item['category'] ) ? $item['category'] : 'essentials' ),
						'label'    => (string) $item['label'],
					);
				}
			}
		}
		return $out;
	}

	/** Add a custom amenity to a category; returns its generated key. */
	public static function add_custom( $label, $category ) {
		$label = trim( (string) $label );
		if ( '' === $label ) {
			return '';
		}
		$categories = array_keys( self::base_catalog() );
		$category   = sanitize_key( $category );
		if ( ! in_array( $category, $categories, true ) ) {
			$category = 'essentials';
		}
		$key    = 'custom_' . substr( md5( $label . $category . wp_rand() ), 0, 10 );
		$custom = self::custom();
		$custom[] = array(
			'key'      => $key,
			'category' => $category,
			'label'    => $label,
		);
		update_option( self::CUSTOM_OPTION, $custom );
		return $key;
	}

	/** Remove custom amenities by key. */
	public static function remove_custom( array $keys ) {
		$keys = array_map( 'sanitize_key', $keys );
		$kept = array();
		foreach ( self::custom() as $item ) {
			if ( ! in_array( $item['key'], $keys, true ) ) {
				$kept[] = $item;
			}
		}
		update_option( self::CUSTOM_OPTION, $kept );
	}

	/** Ordered catalog (base + owner custom amenities), category => list of [ key, icon, label ]. */
	public static function catalog() {
		$catalog = self::base_catalog();
		foreach ( self::custom() as $item ) {
			$cat = isset( $catalog[ $item['category'] ] ) ? $item['category'] : 'essentials';
			// Custom labels are owner content: translated per front language (base in admin / default language).
			$label = class_exists( 'EquaRent_I18n' )
				? EquaRent_I18n::content( 'amenity.custom.' . $item['key'], (string) $item['label'] )
				: $item['label'];
			$catalog[ $cat ][] = array( $item['key'], 'plus', $label );
		}
		return $catalog;
	}

	/** The fixed, shipped catalog: category => list of [ key, lucide-icon, label ]. */
	public static function base_catalog() {
		return array(
			'essentials'    => array(
				array( 'wifi', 'wifi', __( 'Wi-Fi', 'equarent' ) ),
				array( 'heating', 'heater', __( 'Heating', 'equarent' ) ),
				array( 'air_conditioning', 'snowflake', __( 'Air conditioning', 'equarent' ) ),
				array( 'fan', 'fan', __( 'Fan', 'equarent' ) ),
				array( 'hot_water', 'droplet', __( 'Hot water', 'equarent' ) ),
				array( 'fireplace', 'flame', __( 'Fireplace', 'equarent' ) ),
				array( 'iron', 'shirt', __( 'Iron', 'equarent' ) ),
				array( 'safe', 'lock-keyhole', __( 'Safe', 'equarent' ) ),
				array( 'air_purifier', 'air-vent', __( 'Air purifier', 'equarent' ) ),
			),
			'kitchen'       => array(
				array( 'kitchen', 'utensils-crossed', __( 'Kitchen', 'equarent' ) ),
				array( 'kitchenette', 'cooking-pot', __( 'Kitchenette', 'equarent' ) ),
				array( 'refrigerator', 'refrigerator', __( 'Refrigerator', 'equarent' ) ),
				array( 'freezer', 'thermometer-snowflake', __( 'Freezer', 'equarent' ) ),
				array( 'oven', 'flame', __( 'Oven', 'equarent' ) ),
				array( 'microwave', 'microwave', __( 'Microwave', 'equarent' ) ),
				array( 'dishwasher', 'washing-machine', __( 'Dishwasher', 'equarent' ) ),
				array( 'coffee_maker', 'coffee', __( 'Coffee maker', 'equarent' ) ),
				array( 'kettle', 'coffee', __( 'Kettle', 'equarent' ) ),
				array( 'dishes', 'utensils', __( 'Dishes & cutlery', 'equarent' ) ),
				array( 'dining_table', 'table', __( 'Dining table', 'equarent' ) ),
				array( 'bbq', 'flame-kindling', __( 'Barbecue', 'equarent' ) ),
				array( 'wine_glasses', 'wine', __( 'Wine glasses', 'equarent' ) ),
				array( 'high_chair', 'baby', __( 'High chair', 'equarent' ) ),
				array( 'blender', 'soup', __( 'Blender', 'equarent' ) ),
			),
			'bathroom'      => array(
				array( 'bathtub', 'bath', __( 'Bathtub', 'equarent' ) ),
				array( 'shower', 'shower-head', __( 'Shower', 'equarent' ) ),
				array( 'hairdryer', 'wind', __( 'Hair dryer', 'equarent' ) ),
				array( 'separate_toilet', 'toilet', __( 'Separate toilet', 'equarent' ) ),
				array( 'toiletries', 'sparkles', __( 'Toiletries', 'equarent' ) ),
				array( 'washer', 'washing-machine', __( 'Washing machine', 'equarent' ) ),
				array( 'bidet', 'droplet', __( 'Bidet', 'equarent' ) ),
			),
			'bedroom'       => array(
				array( 'double_bed', 'bed-double', __( 'Double bed', 'equarent' ) ),
				array( 'single_bed', 'bed-single', __( 'Single bed', 'equarent' ) ),
				array( 'bed_linen', 'bed-double', __( 'Bed linen provided', 'equarent' ) ),
				array( 'wardrobe', 'shirt', __( 'Wardrobe', 'equarent' ) ),
				array( 'hangers', 'shirt', __( 'Hangers', 'equarent' ) ),
				array( 'travel_crib', 'baby', __( 'Travel crib', 'equarent' ) ),
				array( 'blackout_curtains', 'sun', __( 'Blackout curtains', 'equarent' ) ),
			),
			'entertainment' => array(
				array( 'tv', 'tv', __( 'TV', 'equarent' ) ),
				array( 'smart_tv', 'tv', __( 'Smart TV', 'equarent' ) ),
				array( 'streaming', 'monitor', __( 'Streaming services', 'equarent' ) ),
				array( 'sound_system', 'speaker', __( 'Sound system', 'equarent' ) ),
				array( 'bluetooth_speaker', 'volume-2', __( 'Bluetooth speaker', 'equarent' ) ),
				array( 'radio', 'radio', __( 'Radio', 'equarent' ) ),
				array( 'books', 'book', __( 'Books', 'equarent' ) ),
				array( 'board_games', 'dices', __( 'Board games', 'equarent' ) ),
				array( 'video_games', 'gamepad-2', __( 'Video games', 'equarent' ) ),
				array( 'game_console', 'joystick', __( 'Game console', 'equarent' ) ),
				array( 'piano', 'piano', __( 'Piano', 'equarent' ) ),
				array( 'guitar', 'guitar', __( 'Guitar', 'equarent' ) ),
				array( 'puzzles', 'puzzle', __( 'Puzzles', 'equarent' ) ),
			),
			'outdoor'       => array(
				array( 'garden', 'trees', __( 'Garden', 'equarent' ) ),
				array( 'terrace', 'armchair', __( 'Terrace', 'equarent' ) ),
				array( 'balcony', 'building-2', __( 'Balcony', 'equarent' ) ),
				array( 'patio', 'sofa', __( 'Patio', 'equarent' ) ),
				array( 'outdoor_furniture', 'armchair', __( 'Outdoor furniture', 'equarent' ) ),
				array( 'outdoor_dining', 'table', __( 'Outdoor dining area', 'equarent' ) ),
				array( 'sun_loungers', 'sun', __( 'Sun loungers', 'equarent' ) ),
				array( 'parasol', 'umbrella', __( 'Parasol', 'equarent' ) ),
				array( 'bbq_area', 'flame-kindling', __( 'Barbecue area', 'equarent' ) ),
				array( 'fire_pit', 'flame', __( 'Fire pit', 'equarent' ) ),
				array( 'hammock', 'palmtree', __( 'Hammock', 'equarent' ) ),
				array( 'outdoor_shower', 'shower-head', __( 'Outdoor shower', 'equarent' ) ),
			),
			'wellness'      => array(
				array( 'private_pool', 'waves-ladder', __( 'Private pool', 'equarent' ) ),
				array( 'shared_pool', 'waves', __( 'Shared pool', 'equarent' ) ),
				array( 'heated_pool', 'thermometer-sun', __( 'Heated pool', 'equarent' ) ),
				array( 'hot_tub', 'waves', __( 'Hot tub', 'equarent' ) ),
				array( 'sauna', 'thermometer', __( 'Sauna', 'equarent' ) ),
				array( 'jacuzzi', 'waves-ladder', __( 'Jacuzzi', 'equarent' ) ),
				array( 'gym', 'dumbbell', __( 'Gym', 'equarent' ) ),
				array( 'spa', 'sparkles', __( 'Spa', 'equarent' ) ),
			),
			'facilities'    => array(
				array( 'free_parking', 'square-parking', __( 'Free parking', 'equarent' ) ),
				array( 'paid_parking', 'parking-meter', __( 'Paid parking', 'equarent' ) ),
				array( 'garage', 'warehouse', __( 'Garage', 'equarent' ) ),
				array( 'ev_charger', 'battery-charging', __( 'EV charger', 'equarent' ) ),
				array( 'elevator', 'move-vertical', __( 'Elevator', 'equarent' ) ),
				array( 'bike_storage', 'bike', __( 'Bike storage', 'equarent' ) ),
				array( 'generator', 'zap', __( 'Backup generator', 'equarent' ) ),
				array( 'luggage_storage', 'luggage', __( 'Luggage storage', 'equarent' ) ),
			),
			'family'        => array(
				array( 'crib', 'baby', __( 'Crib', 'equarent' ) ),
				array( 'baby_bath', 'bath', __( 'Baby bath', 'equarent' ) ),
				array( 'toys', 'blocks', __( 'Toys', 'equarent' ) ),
				array( 'bottle_warmer', 'milk', __( 'Bottle warmer', 'equarent' ) ),
				array( 'stair_gates', 'shield', __( 'Stair gates', 'equarent' ) ),
				array( 'changing_table', 'table', __( 'Changing table', 'equarent' ) ),
			),
			'services'      => array(
				array( 'self_checkin', 'key-round', __( 'Self check-in', 'equarent' ) ),
				array( 'keypad_entry', 'lock-keyhole', __( 'Keypad entry', 'equarent' ) ),
				array( 'lockbox', 'key', __( 'Lockbox', 'equarent' ) ),
				array( 'breakfast', 'hand-platter', __( 'Breakfast available', 'equarent' ) ),
				array( 'concierge', 'concierge-bell', __( 'Concierge', 'equarent' ) ),
				array( 'airport_shuttle', 'plane', __( 'Airport shuttle', 'equarent' ) ),
				array( 'housekeeping', 'sparkles', __( 'Housekeeping', 'equarent' ) ),
				array( 'long_stays', 'bell', __( 'Long stays allowed', 'equarent' ) ),
			),
			'safety'        => array(
				array( 'smoke_alarm', 'alarm-smoke', __( 'Smoke alarm', 'equarent' ) ),
				array( 'co_alarm', 'bell-ring', __( 'Carbon monoxide alarm', 'equarent' ) ),
				array( 'fire_extinguisher', 'fire-extinguisher', __( 'Fire extinguisher', 'equarent' ) ),
				array( 'first_aid_kit', 'briefcase-medical', __( 'First aid kit', 'equarent' ) ),
				array( 'security_cameras', 'cctv', __( 'Exterior security cameras', 'equarent' ) ),
				array( 'alarm_system', 'siren', __( 'Alarm system', 'equarent' ) ),
			),
			'accessibility' => array(
				array( 'step_free_access', 'accessibility', __( 'Step-free access', 'equarent' ) ),
				array( 'wide_doorway', 'move-horizontal', __( 'Wide doorway', 'equarent' ) ),
				array( 'ground_floor', 'door-open', __( 'Ground-floor bedroom', 'equarent' ) ),
				array( 'accessible_parking', 'square-parking', __( 'Accessible parking', 'equarent' ) ),
			),
			'location'      => array(
				array( 'beachfront', 'palmtree', __( 'Beachfront', 'equarent' ) ),
				array( 'sea_view', 'waves', __( 'Sea view', 'equarent' ) ),
				array( 'lake_view', 'sailboat', __( 'Lake view', 'equarent' ) ),
				array( 'mountain_view', 'mountain', __( 'Mountain view', 'equarent' ) ),
				array( 'ski_in_out', 'mountain-snow', __( 'Ski-in/ski-out', 'equarent' ) ),
				array( 'city_center', 'building-2', __( 'City center', 'equarent' ) ),
				array( 'countryside', 'tree-pine', __( 'Countryside', 'equarent' ) ),
				array( 'near_port', 'anchor', __( 'Near the port', 'equarent' ) ),
			),
			'work'          => array(
				array( 'workspace', 'laptop', __( 'Dedicated workspace', 'equarent' ) ),
				array( 'monitor', 'monitor', __( 'External monitor', 'equarent' ) ),
				array( 'printer', 'printer', __( 'Printer', 'equarent' ) ),
				array( 'desk_lamp', 'lamp-desk', __( 'Desk lamp', 'equarent' ) ),
			),
			'pets'          => array(
				array( 'pets_allowed', 'paw-print', __( 'Pets allowed', 'equarent' ) ),
				array( 'dog_friendly', 'dog', __( 'Dog friendly', 'equarent' ) ),
				array( 'cat_friendly', 'cat', __( 'Cat friendly', 'equarent' ) ),
				array( 'fenced_yard', 'footprints', __( 'Fenced yard', 'equarent' ) ),
			),
			'smoking'       => array(
				array( 'smoking_allowed', 'cigarette', __( 'Smoking allowed', 'equarent' ) ),
				array( 'non_smoking', 'cigarette-off', __( 'Non-smoking', 'equarent' ) ),
			),
		);
	}

	/** Human label for a category key. */
	public static function category_label( $key ) {
		$equarent_labels = array(
			'essentials'    => __( 'Essentials', 'equarent' ),
			'kitchen'       => __( 'Kitchen & dining', 'equarent' ),
			'bathroom'      => __( 'Bathroom', 'equarent' ),
			'bedroom'       => __( 'Bedroom & laundry', 'equarent' ),
			'entertainment' => __( 'Entertainment', 'equarent' ),
			'outdoor'       => __( 'Outdoor', 'equarent' ),
			'wellness'      => __( 'Pool & wellness', 'equarent' ),
			'facilities'    => __( 'Parking & facilities', 'equarent' ),
			'family'        => __( 'Family', 'equarent' ),
			'services'      => __( 'Services', 'equarent' ),
			'safety'        => __( 'Safety', 'equarent' ),
			'accessibility' => __( 'Accessibility', 'equarent' ),
			'location'      => __( 'Location', 'equarent' ),
			'work'          => __( 'Work', 'equarent' ),
			'pets'          => __( 'Pets', 'equarent' ),
			'smoking'       => __( 'Smoking', 'equarent' ),
		);
		return isset( $equarent_labels[ $key ] ) ? $equarent_labels[ $key ] : $key;
	}

	/** Flat lookup: amenity key => [ 'category', 'icon', 'label' ]. */
	public static function index() {
		$equarent_index = array();
		foreach ( self::catalog() as $equarent_cat => $equarent_items ) {
			foreach ( $equarent_items as $equarent_item ) {
				$equarent_index[ $equarent_item[0] ] = array(
					'category' => $equarent_cat,
					'icon'     => $equarent_item[1],
					'label'    => $equarent_item[2],
				);
			}
		}
		return $equarent_index;
	}

	/** All valid amenity keys. */
	public static function keys() {
		return array_keys( self::index() );
	}

	/** Keep only known amenity keys, de-duplicated and in catalog order. */
	public static function sanitize_selection( array $keys ) {
		$equarent_valid = array();
		foreach ( self::keys() as $equarent_key ) {
			if ( in_array( $equarent_key, $keys, true ) ) {
				$equarent_valid[] = $equarent_key;
			}
		}
		return $equarent_valid;
	}

	/** Decode a listing's amenities JSON to a validated array of keys. */
	public static function selection_for( $listing ) {
		$equarent_decoded = json_decode( (string) $listing->amenities, true );
		return is_array( $equarent_decoded ) ? self::sanitize_selection( $equarent_decoded ) : array();
	}

	/** Public URL of a vendored Lucide amenity icon. */
	public static function icon_url( $icon ) {
		return EQUARENT_URL . 'assets/img/amenities/' . $icon . '.svg';
	}
}
