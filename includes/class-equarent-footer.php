<?php
/**
 * Footer builder — columns of link/image/legal/switcher items shown in the site footer.
 *
 * Stored in one owned option (equarent_footer). Each column has an optional title
 * and a list of items; each item is a typed cell:
 *   - text     : a text link to a URL
 *   - image    : an image (media) linking to a URL
 *   - legal    : a link to one of the legal/custom-HTML pages
 *   - switcher : the language switcher
 * Links open in the same tab or a new tab.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Footer {

	const OPTION = 'equarent_footer';

	const TYPES = array( 'text', 'image', 'legal', 'switcher', 'html' );

	/**
	 * The stored footer structure (sanitised), or an empty columns list.
	 *
	 * @return array{columns:array<int,array{title:string,items:array}>}
	 */
	public static function get() {
		$raw = get_option( self::OPTION, array() );
		if ( ! is_array( $raw ) || empty( $raw['columns'] ) || ! is_array( $raw['columns'] ) ) {
			return array( 'columns' => array() );
		}
		return array( 'columns' => self::sanitize_columns( $raw['columns'] ) );
	}

	/** True when at least one column holds at least one item. */
	public static function has() {
		foreach ( self::get()['columns'] as $col ) {
			if ( ! empty( $col['items'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Sanitises + stores a submitted footer structure.
	 *
	 * @param array $columns Raw columns (from the form).
	 * @return void
	 */
	public static function save( $columns ) {
		update_option( self::OPTION, array( 'columns' => self::sanitize_columns( is_array( $columns ) ? $columns : array() ) ) );
	}

	/**
	 * @param array $columns Raw columns.
	 * @return array
	 */
	private static function sanitize_columns( $columns ) {
		$out = array();
		foreach ( (array) $columns as $col ) {
			if ( ! is_array( $col ) ) {
				continue;
			}
			$items = array();
			if ( isset( $col['items'] ) && is_array( $col['items'] ) ) {
				foreach ( $col['items'] as $item ) {
					$clean = self::sanitize_item( is_array( $item ) ? $item : array() );
					if ( null !== $clean ) {
						$items[] = $clean;
					}
				}
			}
			$title = isset( $col['title'] ) ? sanitize_text_field( $col['title'] ) : '';
			if ( '' !== $title || ! empty( $items ) ) {
				$out[] = array( 'title' => $title, 'items' => $items );
			}
		}
		return $out;
	}

	/**
	 * @param array $item Raw item.
	 * @return array|null Clean item, or null to drop it.
	 */
	private static function sanitize_item( $item ) {
		$type = isset( $item['type'] ) && in_array( $item['type'], self::TYPES, true ) ? $item['type'] : 'text';
		$target = ( isset( $item['target'] ) && '_blank' === $item['target'] ) ? '_blank' : '_self';
		$label  = isset( $item['label'] ) ? sanitize_text_field( $item['label'] ) : '';
		$url    = isset( $item['url'] ) ? esc_url_raw( $item['url'] ) : '';

		if ( 'switcher' === $type ) {
			return array( 'type' => 'switcher', 'label' => $label, 'url' => '', 'target' => $target, 'image_id' => 0, 'legal' => '', 'rounded' => false, 'html' => '' );
		}
		if ( 'html' === $type ) {
			$html = isset( $item['html'] ) ? wp_kses_post( $item['html'] ) : '';
			if ( '' === trim( $html ) ) {
				return null;
			}
			return array( 'type' => 'html', 'label' => '', 'url' => '', 'target' => $target, 'image_id' => 0, 'legal' => '', 'rounded' => false, 'html' => $html );
		}
		if ( 'legal' === $type ) {
			$slug = isset( $item['legal'] ) ? sanitize_title( $item['legal'] ) : '';
			if ( '' === $slug ) {
				return null;
			}
			return array( 'type' => 'legal', 'label' => $label, 'url' => '', 'target' => $target, 'image_id' => 0, 'legal' => $slug, 'rounded' => false, 'html' => '' );
		}
		if ( 'image' === $type ) {
			$img = isset( $item['image_id'] ) ? absint( $item['image_id'] ) : 0;
			if ( $img <= 0 ) {
				return null;
			}
			return array( 'type' => 'image', 'label' => $label, 'url' => $url, 'target' => $target, 'image_id' => $img, 'legal' => '', 'rounded' => ! empty( $item['rounded'] ), 'html' => '' );
		}
		// text.
		if ( '' === $label || '' === $url ) {
			return null;
		}
		return array( 'type' => 'text', 'label' => $label, 'url' => $url, 'target' => $target, 'image_id' => 0, 'legal' => '', 'rounded' => false, 'html' => '' );
	}

	/**
	 * Renders the configured footer columns (front). Empty string when nothing is configured.
	 *
	 * @return string
	 */
	public static function render() {
		$columns = self::get()['columns'];
		if ( empty( $columns ) ) {
			return '';
		}
		$out = '<div class="equarent-site__footer-cols">';
		foreach ( $columns as $col ) {
			if ( empty( $col['items'] ) && '' === $col['title'] ) {
				continue;
			}
			$out .= '<div class="equarent-site__footer-col">';
			if ( '' !== $col['title'] ) {
				$out .= '<h3 class="equarent-site__footer-coltitle">' . esc_html( $col['title'] ) . '</h3>';
			}
			$out .= '<ul class="equarent-site__footer-list">';
			foreach ( $col['items'] as $item ) {
				$out .= '<li>' . self::render_item( $item ) . '</li>';
			}
			$out .= '</ul></div>';
		}
		$out .= '</div>';
		return $out;
	}

	/**
	 * @param array $item Clean item.
	 * @return string
	 */
	private static function render_item( $item ) {
		$rel    = '_blank' === $item['target'] ? ' rel="noopener noreferrer"' : '';
		$target = '_blank' === $item['target'] ? ' target="_blank"' : '';

		if ( 'switcher' === $item['type'] ) {
			return EquaRent_Front::render_switcher();
		}
		if ( 'html' === $item['type'] ) {
			return '<div class="equarent-site__footer-html">' . wp_kses_post( (string) $item['html'] ) . '</div>';
		}
		if ( 'legal' === $item['type'] ) {
			$page = EquaRent_Legal::get( $item['legal'] );
			if ( ! $page ) {
				return '';
			}
			$loc   = EquaRent_Legal::localized( $page );
			$label = '' !== trim( $item['label'] ) ? $item['label'] : $loc['title'];
			$href  = EquaRent_Legal::front_url( $item['legal'] );
			return '<a class="equarent-site__footer-link" href="' . esc_url( $href ) . '"' . $target . $rel . '>' . esc_html( $label ) . '</a>';
		}
		if ( 'image' === $item['type'] ) {
			$cls = 'equarent-site__footer-img' . ( ! empty( $item['rounded'] ) ? ' equarent-site__footer-img--round' : '' );
			$img = wp_get_attachment_image( (int) $item['image_id'], 'medium', false, array( 'class' => $cls, 'alt' => $item['label'] ) );
			if ( ! $img ) {
				return '';
			}
			if ( '' !== $item['url'] ) {
				return '<a href="' . esc_url( $item['url'] ) . '"' . $target . $rel . '>' . $img . '</a>';
			}
			return $img;
		}
		// text.
		return '<a class="equarent-site__footer-link" href="' . esc_url( $item['url'] ) . '"' . $target . $rel . '>' . esc_html( $item['label'] ) . '</a>';
	}
}
