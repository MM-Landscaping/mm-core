<?php
/**
 * Meta description and Open Graph fallbacks, so no page ships without them.
 * A description typed in Yoast always wins; these only fill empty ones.
 *
 * @package mm-seo-fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Hand-written descriptions for pages that had none. A description typed in Yoast still wins. */
function mmx_description_overrides() {
	return apply_filters( 'mmx_description_overrides', array(
		'/services/'   => 'Paver patios, retaining walls, driveways, pool decks and landscape design in Gloucester and Camden County, NJ. 3D designs, 5-year warranty. Free estimate.',
		'/about-us/'   => 'Meet MM Landscaping & Hardscaping, a Monroeville, NJ crew building paver patios, walls and landscapes in Gloucester and Camden County. 4.8 stars on Google.',
		'/gallery/'    => 'See paver patios, retaining walls, decks, fire pits and landscaping built by MM Landscaping & Hardscaping across Gloucester and Camden County, NJ.',
		'/reviews/'    => '4.8 stars from 18 Google reviews. Read what Gloucester and Camden County homeowners say about their patio, wall or landscape project with MM Landscaping.',
		'/blog/'       => 'Hardscaping and landscaping tips for South Jersey homeowners: patio planning, seasonal care and project ideas from MM Landscaping & Hardscaping.',
	) );
}

/** Fallback description for the current request. */
function mmx_current_description() {
	$over = mmx_description_overrides();
	$path = '/' . trim( strtolower( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ) ), '/' ) . '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( isset( $over[ $path ] ) ) {
		return $over[ $path ];
	}
	if ( is_singular() ) {
		return mmx_page_description();
	}
	if ( is_category() || is_tag() ) {
		$term = get_queried_object();
		$desc = $term ? trim( wp_strip_all_tags( term_description( $term ) ) ) : '';
		return $desc ? $desc : sprintf( '%s articles from %s, landscaping and hardscaping in South Jersey.', single_term_title( '', false ), mmx_business()['name'] );
	}
	if ( is_home() ) {
		return sprintf( 'Paver patio, retaining wall and landscaping guides for South Jersey homeowners from %s.', mmx_business()['name'] );
	}
	return get_bloginfo( 'description' );
}

/** Social image used when a page has no featured image. Filter "mmx_default_share_image" to change it. */
function mmx_default_share_image() {
	$front = (int) get_option( 'page_on_front' );
	$image = $front ? get_the_post_thumbnail_url( $front, 'full' ) : '';
	return apply_filters( 'mmx_default_share_image', $image ? $image : mmx_logo_url() );
}

/* ---------- Yoast ---------- */

$mmx_fill_desc = function ( $desc ) {
	return ( is_string( $desc ) && '' !== trim( $desc ) ) ? $desc : mmx_current_description();
};
add_filter( 'wpseo_metadesc', $mmx_fill_desc, 20 );
add_filter( 'wpseo_opengraph_desc', $mmx_fill_desc, 20 );
add_filter( 'wpseo_twitter_description', $mmx_fill_desc, 20 );

$mmx_fill_image = function ( $image ) {
	return $image ? $image : mmx_default_share_image();
};
add_filter( 'wpseo_opengraph_image', $mmx_fill_image, 20 );
add_filter( 'wpseo_twitter_image', $mmx_fill_image, 20 );

add_action( 'wpseo_add_opengraph_images', function ( $images ) {
	if ( is_object( $images ) && method_exists( $images, 'has_images' ) && method_exists( $images, 'add_image_by_url' ) && ! $images->has_images() ) {
		$url = mmx_default_share_image();
		if ( $url ) {
			$images->add_image_by_url( $url );
		}
	}
}, 20 );

/* ---------- No SEO plugin: print the tags ---------- */

add_action( 'wp_head', function () {
	if ( mmx_seo_plugin_active() ) {
		return;
	}
	$desc  = mmx_current_description();
	$image = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'full' ) : mmx_default_share_image();
	$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	if ( $desc ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
	}
	printf( '<meta property="og:type" content="%s">' . "\n", is_front_page() ? 'website' : 'article' );
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( mmx_business()['name'] ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( wp_get_document_title() ) );
	printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
	if ( $image ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}, 2 );
