<?php
/**
 * The one source of business facts. Change them here and the schema and /llms.txt follow.
 * Facts taken from the live site (contact and services pages), Dec 2026.
 *
 * @package mm-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Business facts.
 *
 * @return array
 */
function mm_business() {
	$defaults = array(
		'name'       => 'MM Landscaping & Hardscaping',
		'legal_name' => 'MM Landscaping & Hardscaping LLC',
		'phone'      => '(856) 417-5339',
		'phone_e164' => '+18564175339',
		'email'      => '',              // Not published on the site yet.
		'hic'        => '13VH13149600',  // NJ Home Improvement Contractor number.
		'locality'   => 'Monroeville',
		'region'     => 'NJ',
		'postal'     => '',              // Fill in to complete the address in schema.
		'street'     => '',
		'country'    => 'US',
		'hours'      => array(),         // e.g. array( 'days' => array( 'Monday', ... ), 'opens' => '07:00', 'closes' => '17:00' ).
		'same_as'    => array(),         // Google Business Profile, Facebook, Instagram, Houzz URLs.
		'counties'   => array( 'Gloucester County', 'Camden County', 'Salem County', 'Burlington County' ),
		'towns'      => array( 'Harrison Township', 'Logan Township', 'Mantua', 'Mullica Hill', 'Swedesboro', 'Washington Township', 'Woolwich Township', 'Franklinville', 'Monroeville', 'Cherry Hill', 'Haddon Heights', 'Haddonfield', 'Voorhees' ),
		// Page path => service name. Used for Service schema and /llms.txt.
		'services'   => array(
			'hardscaping/paver-patios-walkways'      => 'Paver patios and walkways',
			'hardscaping/retaining-walls'            => 'Retaining and sitting walls',
			'hardscaping/paver-driveways'            => 'Paver driveways',
			'landscape-design'                       => 'Landscape design',
			'pool-decks'                             => 'Pool decks',
			'outdoor-living/outdoor-kitchens'        => 'Outdoor kitchens',
			'outdoor-living/fire-pits'               => 'Fire pits',
			'outdoor-living/water-features'          => 'Water features',
			'outdoor-living/pergolas-pavilions'      => 'Pergolas and pavilions',
			'custom-decks'                           => 'Custom decks',
			'sod-installation'                       => 'Sod installation',
			'aeration-overseeding'                   => 'Aeration and overseeding',
			'sprinkler-installation'                 => 'Sprinkler installation',
			'snow-removal'                           => 'Snow removal',
			'christmas-lighting'                     => 'Christmas lighting',
		),
	);
	return apply_filters( 'mm_business', $defaults );
}

/**
 * True when Yoast SEO or Rank Math is handling titles, meta and the main schema graph.
 */
function mm_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
}

/**
 * Plain-text description for a post: the excerpt, else the start of the content. Max ~155 characters.
 */
function mm_page_description( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return get_bloginfo( 'description' );
	}
	$text = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) );
	$text = trim( preg_replace( '/\s+/', ' ', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) );
	if ( mb_strlen( $text ) > 155 ) {
		$text = rtrim( mb_substr( $text, 0, 152 ), ' ,.;:' ) . '...';
	}
	return $text;
}

/** Areas served, as schema.org places. */
function mm_areas_served() {
	$b     = mm_business();
	$areas = array();
	foreach ( $b['counties'] as $county ) {
		$areas[] = array( '@type' => 'AdministrativeArea', 'name' => $county . ', ' . $b['region'] );
	}
	foreach ( $b['towns'] as $town ) {
		$areas[] = array( '@type' => 'City', 'name' => $town . ', ' . $b['region'] );
	}
	return $areas;
}

/** Logo URL: the Customizer logo, else the theme's logo file. */
function mm_logo_url() {
	$logo = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
	if ( ! $logo && file_exists( get_template_directory() . '/assets/img/logo-full.png' ) ) {
		$logo = get_template_directory_uri() . '/assets/img/logo-full.png';
	}
	return $logo ? $logo : '';
}
