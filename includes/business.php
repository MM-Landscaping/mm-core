<?php
/**
 * The one source of business facts. Change them here and the schema and /llms.txt follow.
 * Facts taken from the live site (contact and services pages), Dec 2026.
 *
 * @package mm-seo-fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Business facts.
 *
 * @return array
 */
function mmx_business() {
	$defaults = array(
		'name'       => 'MM Landscaping & Hardscaping',
		'legal_name' => 'MM Landscaping & Hardscaping LLC',
		'phone'      => '(856) 896-4191',
		'phone_e164' => '+18568964191',
		'office'      => '(856) 378-6759',
		'office_e164' => '+18563786759',
		'owner'      => 'Melicas',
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
	return apply_filters( 'mmx_business', $defaults );
}

/**
 * True when the site's original MM Core plugin is active. That plugin runs the theme's page types,
 * phone links, breadcrumbs, lead tracking and /llms.txt, so this plugin stays out of those jobs.
 */
function mmx_old_core_active() {
	return function_exists( 'mm_page_meta' ) || function_exists( 'mm_service_areas' );
}

/**
 * True when Yoast SEO or Rank Math is handling titles, meta and the main schema graph.
 */
function mmx_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
}

/**
 * Plain-text description for a post: the excerpt, else the start of the content. Max ~155 characters.
 */
function mmx_page_description( $post = null ) {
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
function mmx_areas_served() {
	$b     = mmx_business();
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
function mmx_logo_url() {
	$logo = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
	if ( ! $logo && file_exists( get_template_directory() . '/assets/img/logo-full.png' ) ) {
		$logo = get_template_directory_uri() . '/assets/img/logo-full.png';
	}
	return $logo ? $logo : '';
}
