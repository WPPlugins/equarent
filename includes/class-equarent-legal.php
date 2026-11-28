<?php
/**
 * Legal / custom HTML pages (terms, privacy, cookie policy…).
 *
 * Each page is a small record { id, title, slug, content }. The content is
 * free HTML (sanitised with wp_kses_post) shown on the front either via the
 * [equarent_legal slug="…"] shortcode or on the site page through the
 * ?equarent_legal=<slug> query argument. Stored in one owned option.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Legal {

	const OPTION = 'equarent_legal_pages';

	/**
	 * All legal pages.
	 *
	 * @return array<int,array{id:string,title:string,slug:string,content:string}>
	 */
	public static function all() {
		$raw = get_option( self::OPTION, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( $raw as $p ) {
			if ( ! is_array( $p ) || empty( $p['id'] ) ) {
				continue;
			}
			$i18n = array();
			if ( isset( $p['i18n'] ) && is_array( $p['i18n'] ) ) {
				foreach ( $p['i18n'] as $lc => $tr ) {
					if ( is_array( $tr ) ) {
						$i18n[ (string) $lc ] = array(
							'title'   => isset( $tr['title'] ) ? (string) $tr['title'] : '',
							'content' => isset( $tr['content'] ) ? (string) $tr['content'] : '',
						);
					}
				}
			}
			$out[] = array(
				'id'      => (string) $p['id'],
				'title'   => isset( $p['title'] ) ? (string) $p['title'] : '',
				'slug'    => isset( $p['slug'] ) ? (string) $p['slug'] : '',
				'content' => isset( $p['content'] ) ? (string) $p['content'] : '',
				'i18n'    => $i18n,
			);
		}
		return $out;
	}

	/**
	 * A legal page's title + content for a language, falling back to the base
	 * (default-language) values when a translation is empty.
	 *
	 * @param array  $page A page record from all()/get().
	 * @param string $lang Language code (defaults to the current front language).
	 * @return array{title:string,content:string}
	 */
	public static function localized( $page, $lang = '' ) {
		if ( '' === $lang && class_exists( 'EquaRent_I18n' ) ) {
			$lang = EquaRent_I18n::current_language();
		}
		$title   = isset( $page['title'] ) ? (string) $page['title'] : '';
		$content = isset( $page['content'] ) ? (string) $page['content'] : '';
		if ( isset( $page['i18n'][ $lang ] ) ) {
			if ( '' !== trim( (string) $page['i18n'][ $lang ]['title'] ) ) {
				$title = (string) $page['i18n'][ $lang ]['title'];
			}
			if ( '' !== trim( (string) $page['i18n'][ $lang ]['content'] ) ) {
				$content = (string) $page['i18n'][ $lang ]['content'];
			}
		}
		return array( 'title' => $title, 'content' => $content );
	}

	/**
	 * One legal page by slug.
	 *
	 * @param string $slug Page slug.
	 * @return array|null
	 */
	public static function get( $slug ) {
		$slug = sanitize_title( (string) $slug );
		foreach ( self::all() as $p ) {
			if ( $p['slug'] === $slug ) {
				return $p;
			}
		}
		return null;
	}

	/**
	 * Options suitable for a select / link picker: slug => title.
	 *
	 * @return array<string,string>
	 */
	public static function choices() {
		$out = array();
		foreach ( self::all() as $p ) {
			if ( '' !== $p['slug'] ) {
				$out[ $p['slug'] ] = '' !== trim( $p['title'] ) ? $p['title'] : $p['slug'];
			}
		}
		return $out;
	}

	/**
	 * The front URL of a legal page, relative to a given site-page permalink.
	 *
	 * @param string $slug      Page slug.
	 * @param string $permalink The [equarent_site] page permalink (defaults to the current one).
	 * @return string
	 */
	public static function front_url( $slug, $permalink = '' ) {
		$slug = sanitize_title( (string) $slug );
		if ( '' === $permalink ) {
			$permalink = (string) get_permalink();
		}
		if ( '' === $permalink ) {
			$permalink = home_url( '/' );
		}
		return add_query_arg( 'equarent_legal', $slug, $permalink );
	}

	/**
	 * Creates a new (empty) legal page and returns its id.
	 *
	 * @param string $title Optional initial title.
	 * @return string New page id.
	 */
	public static function add( $title = '' ) {
		$pages = self::all();
		$id    = 'lp_' . substr( md5( uniqid( '', true ) ), 0, 10 );
		$title = '' !== trim( (string) $title ) ? sanitize_text_field( $title ) : __( 'Untitled page', 'equarent' );
		$pages[] = array(
			'id'      => $id,
			'title'   => $title,
			'slug'    => self::unique_slug( sanitize_title( $title ), '' ),
			'content' => '',
		);
		update_option( self::OPTION, $pages );
		return $id;
	}

	/**
	 * Deletes a legal page by id.
	 *
	 * @param string $id Page id.
	 * @return void
	 */
	public static function delete( $id ) {
		$id    = (string) $id;
		$pages = array();
		foreach ( self::all() as $p ) {
			if ( $p['id'] !== $id ) {
				$pages[] = $p;
			}
		}
		update_option( self::OPTION, $pages );
	}

	/**
	 * Updates a single legal page's title + content (regenerating its slug).
	 *
	 * @param string $id      Page id.
	 * @param string $title   New title (unsanitised).
	 * @param string $content New HTML content (unsanitised).
	 * @return void
	 */
	public static function update_one( $id, $title, $content, $i18n = array() ) {
		$id    = (string) $id;
		$title = sanitize_text_field( $title );
		$body  = wp_kses_post( $content );
		$default = class_exists( 'EquaRent_I18n' ) ? EquaRent_I18n::default_code() : 'en';
		$active  = class_exists( 'EquaRent_I18n' ) ? EquaRent_I18n::active_codes() : array();
		$clean_i18n = array();
		foreach ( (array) $i18n as $lc => $tr ) {
			$lc = class_exists( 'EquaRent_I18n' ) ? EquaRent_I18n::normalize_code( $lc ) : sanitize_key( $lc );
			if ( '' === $lc || $lc === $default || ( ! empty( $active ) && ! in_array( $lc, $active, true ) ) || ! is_array( $tr ) ) {
				continue;
			}
			$t = isset( $tr['title'] ) ? sanitize_text_field( $tr['title'] ) : '';
			$c = isset( $tr['content'] ) ? wp_kses_post( $tr['content'] ) : '';
			if ( '' !== trim( $t ) || '' !== trim( $c ) ) {
				$clean_i18n[ $lc ] = array( 'title' => $t, 'content' => $c );
			}
		}
		$pages = self::all();
		foreach ( $pages as &$p ) {
			if ( $p['id'] === $id ) {
				$p['title']   = $title;
				$p['content'] = $body;
				$p['slug']    = self::unique_slug( sanitize_title( '' !== trim( $title ) ? $title : $id ), $id );
				$p['i18n']    = $clean_i18n;
				break;
			}
		}
		unset( $p );
		update_option( self::OPTION, $pages );
	}

	/**
	 * Replaces the whole set from a submitted map: id => [ title, content ].
	 * Slugs are regenerated from titles and kept unique.
	 *
	 * @param array $input id => array{title,content}.
	 * @return void
	 */
	public static function save_all( array $input ) {
		$pages = array();
		$seen  = array();
		foreach ( self::all() as $p ) {
			if ( ! isset( $input[ $p['id'] ] ) ) {
				continue; // removed.
			}
			$row     = $input[ $p['id'] ];
			$title   = isset( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '';
			$content = isset( $row['content'] ) ? wp_kses_post( $row['content'] ) : '';
			$base    = sanitize_title( '' !== trim( $title ) ? $title : $p['id'] );
			$slug    = self::unique_slug( $base, '', $seen );
			$seen[]  = $slug;
			$pages[] = array(
				'id'      => $p['id'],
				'title'   => $title,
				'slug'    => $slug,
				'content' => $content,
			);
		}
		update_option( self::OPTION, $pages );
	}

	/**
	 * Builds a slug unique against existing pages (and an optional running set).
	 *
	 * @param string   $base    Base slug.
	 * @param string   $self_id Page id to ignore when checking existing pages.
	 * @param string[] $extra   Already-used slugs in the current batch.
	 * @return string
	 */
	private static function unique_slug( $base, $self_id = '', array $extra = array() ) {
		$base = '' !== $base ? $base : 'page';
		$used = $extra;
		foreach ( self::all() as $p ) {
			if ( $p['id'] !== $self_id ) {
				$used[] = $p['slug'];
			}
		}
		$slug = $base;
		$i    = 2;
		while ( in_array( $slug, $used, true ) ) {
			$slug = $base . '-' . $i;
			++$i;
		}
		return $slug;
	}
}
