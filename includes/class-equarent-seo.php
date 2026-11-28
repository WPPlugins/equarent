<?php
/**
 * SEO + social metadata for the public rental page, plus an optional Google
 * Search Console verification tag.
 *
 * The rich meta (title/description/OG/Twitter/canonical/JSON-LD) is emitted on any
 * singular page that contains [equarent_site], built from the property + the SEO
 * settings. The Google verification meta is emitted on the front-end only when the
 * site owner has entered the verification ID (off by default, no third-party
 * request otherwise).
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Seo {

	const OPTION = 'equarent_seo';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_head', array( $this, 'head' ), 5 );
		add_action( 'wp_head', array( $this, 'head_verification' ), 1 );
		add_filter( 'document_title_parts', array( $this, 'filter_title' ) );
		// Cooperate with WordPress core instead of printing a second canonical / robots tag:
		// core's rel_canonical and wp_robots emit exactly one of each; these filters steer them.
		add_filter( 'get_canonical_url', array( $this, 'filter_canonical' ), 10, 2 );
		add_filter( 'wp_robots', array( $this, 'filter_robots' ) );
	}

	/* ------------------------------------------------------------------ settings */

	/**
	 * SEO settings, defaults-merged.
	 *
	 * @return array
	 */
	public static function settings() {
		$o = get_option( self::OPTION, array() );
		$o = is_array( $o ) ? $o : array();
		return wp_parse_args(
			$o,
			array(
				'meta_title'               => '',
				'meta_description'         => '',
				'og_image_id'              => 0,
				'noindex'                  => false,
				'google_site_verification' => '',
			)
		);
	}

	/**
	 * Sanitises and stores the SEO settings.
	 *
	 * @param array $in Raw input.
	 * @return void
	 */
	public static function update_settings( array $in ) {
		$verif = isset( $in['google_site_verification'] ) ? trim( (string) $in['google_site_verification'] ) : '';
		$verif = preg_replace( '/[^A-Za-z0-9_\-]/', '', $verif );

		update_option(
			self::OPTION,
			array(
				'meta_title'               => isset( $in['meta_title'] ) ? sanitize_text_field( $in['meta_title'] ) : '',
				'meta_description'         => isset( $in['meta_description'] ) ? sanitize_textarea_field( $in['meta_description'] ) : '',
				'og_image_id'              => isset( $in['og_image_id'] ) ? absint( $in['og_image_id'] ) : 0,
				'noindex'                  => ! empty( $in['noindex'] ),
				'google_site_verification' => (string) $verif,
			)
		);
	}

	/* ------------------------------------------------------------------ helpers */

	/** True when the current singular post renders the site shortcode. */
	private function is_site_page() {
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_post();
		return $post && has_shortcode( (string) $post->post_content, 'equarent_site' );
	}

	/** The effective meta description: explicit setting, else trimmed property text. */
	private function description( $l ) {
		$s = self::settings();
		if ( '' !== trim( (string) $s['meta_description'] ) ) {
			return (string) $s['meta_description'];
		}
		$short = (string) $l->short_description;
		return '' !== trim( $short ) ? wp_trim_words( $short, 30 ) : '';
	}

	/** The effective OG/Twitter image URL: explicit setting, else first gallery image. */
	private function image( $context ) {
		$s = self::settings();
		if ( (int) $s['og_image_id'] > 0 ) {
			$url = wp_get_attachment_image_url( (int) $s['og_image_id'], 'large' );
			if ( $url ) {
				return (string) $url;
			}
		}
		if ( ! empty( $context['gallery'] ) ) {
			return (string) wp_get_attachment_image_url( (int) $context['gallery'][0], 'large' );
		}
		return '';
	}

	/* ------------------------------------------------------------------ output */

	/**
	 * Overrides the document <title> on the rental page when a meta title is set.
	 *
	 * @param array $parts Title parts.
	 * @return array
	 */
	public function filter_title( $parts ) {
		if ( ! $this->is_site_page() ) {
			return $parts;
		}
		$s = self::settings();
		if ( '' !== trim( (string) $s['meta_title'] ) ) {
			$parts['title'] = (string) $s['meta_title'];
		}
		return $parts;
	}

	/**
	 * Front-end: the Google Search Console verification meta (when configured).
	 * Emitted site-wide because verification tools inspect the site root.
	 *
	 * @return void
	 */
	public function head_verification() {
		if ( is_admin() ) {
			return;
		}
		$s = self::settings();
		if ( '' !== (string) $s['google_site_verification'] ) {
			echo '<meta name="google-site-verification" content="' . esc_attr( $s['google_site_verification'] ) . '" />' . "\n";
		}
	}

	/**
	 * Feed EquaRent's canonical (the rental page permalink) to core's rel_canonical so a
	 * single canonical link tag is emitted instead of a duplicate.
	 *
	 * @param string       $canonical_url Core-computed canonical URL.
	 * @param WP_Post|null $post          Queried post.
	 * @return string
	 */
	public function filter_canonical( $canonical_url, $post ) {
		return $this->is_site_page() ? get_permalink( $post ) : $canonical_url;
	}

	/**
	 * Fold EquaRent's noindex preference into core's single wp_robots tag instead of
	 * printing a second <meta name="robots">.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public function filter_robots( $robots ) {
		if ( $this->is_site_page() ) {
			$s = self::settings();
			if ( ! empty( $s['noindex'] ) ) {
				$robots['noindex'] = true;
				$robots['follow']  = true;
			}
		}
		return $robots;
	}

	public function head() {
		if ( ! $this->is_site_page() ) {
			return;
		}
		$context = EquaRent_Front::context();
		$l       = $context['listing'];
		if ( '' === trim( (string) $l->name ) ) {
			return;
		}

		$s           = self::settings();
		$title       = '' !== trim( (string) $s['meta_title'] ) ? (string) $s['meta_title'] : (string) $l->name;
		$description = $this->description( $l );
		$image       = $this->image( $context );
		$url         = get_permalink();

		// Robots + canonical are emitted by WordPress core (rel_canonical + wp_robots);
		// EquaRent steers them via the get_canonical_url / wp_robots filters, so the page
		// carries exactly one canonical and one robots tag instead of a duplicate.

		// --- Meta description + Open Graph + Twitter ---
		if ( '' !== trim( $description ) ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
		}
		echo '<meta property="og:type" content="website" />' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
		if ( $url ) {
			echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";
		}
		if ( '' !== trim( $description ) ) {
			echo '<meta property="og:description" content="' . esc_attr( $description ) . '" />' . "\n";
		}
		if ( '' !== $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image ) . '" />' . "\n";
		}
		echo '<meta name="twitter:card" content="' . esc_attr( '' !== $image ? 'summary_large_image' : 'summary' ) . '" />' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
		if ( '' !== trim( $description ) ) {
			echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '" />' . "\n";
		}
		if ( '' !== $image ) {
			echo '<meta name="twitter:image" content="' . esc_url( $image ) . '" />' . "\n";
		}

		// --- JSON-LD ---
		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => 'LodgingBusiness',
			'name'     => $l->name,
		);
		if ( '' !== trim( (string) $l->short_description ) ) {
			$data['description'] = (string) $l->short_description;
		}
		if ( '' !== $image ) {
			$data['image'] = array( $image );
		}
		$address = array( '@type' => 'PostalAddress' );
		if ( '' !== trim( (string) $l->commune ) ) {
			$address['addressLocality'] = $l->commune;
		}
		if ( (int) $l->address_public && '' !== trim( (string) $l->address ) ) {
			$address['streetAddress'] = $l->address;
		}
		if ( count( $address ) > 1 ) {
			$data['address'] = $address;
		}
		$lat = (float) $l->latitude;
		$lng = (float) $l->longitude;
		if ( 0.0 !== $lat || 0.0 !== $lng ) {
			$data['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $lat,
				'longitude' => $lng,
			);
		}
		if ( '' !== trim( (string) $l->contact_phone ) ) {
			$data['telephone'] = $l->contact_phone;
		}
		if ( (int) $l->bedrooms > 0 ) {
			$data['numberOfRooms'] = (int) $l->bedrooms;
		}
		$data['petsAllowed'] = ( 'yes' === $l->pets_policy );
		$features            = array();
		$index               = EquaRent_Amenities::index();
		foreach ( (array) $context['amenities'] as $key ) {
			if ( isset( $index[ $key ] ) ) {
				$features[] = array(
					'@type' => 'LocationFeatureSpecification',
					'name'  => $index[ $key ]['label'],
					'value' => true,
				);
			}
		}
		if ( ! empty( $features ) ) {
			$data['amenityFeature'] = $features;
		}
		$base = (int) $context['settings']['base_price'];
		if ( $base > 0 ) {
			$data['priceRange'] = EquaRent_Pricing::to_display( $base ) . ' ' . $context['settings']['currency'];
		}

		// JSON-LD structured data. It is emitted through the core helper wp_print_inline_script_tag()
		// (so the plugin prints no literal script tag of its own); wp_json_encode() with
		// JSON_HEX_TAG|JSON_HEX_AMP hex-escapes <, > and & so the encoded payload can never break out of
		// the script tag. JSON_UNESCAPED_SLASHES only keeps URLs readable.
		wp_print_inline_script_tag(
			(string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ),
			array( 'type' => 'application/ld+json' )
		);
	}
}
