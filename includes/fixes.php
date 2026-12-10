<?php
/**
 * Fixes for the Ahrefs site audit (Dec 2026): links that point at redirects or a 404, pages that must be
 * indexable (or must not), sitemap entries that redirect or are noindex, titles over 60 characters,
 * and the lead-tracking script.
 *
 * Every list is filterable and lives at the top of its function, so a change is a one-line edit.
 *
 * @package mm-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Current request path, lower case, with leading and trailing slash. */
function mm_current_path() {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return '/';
	}
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return '/' . trim( strtolower( $path ), '/' ) . '/';
}

/* ---------- 1. Internal links go straight to the final page ---------- */

/** Old address => final address. Links to the old one are rewritten in the page, and the old one redirects. */
function mm_link_rewrites() {
	return apply_filters( 'mm_link_rewrites', array(
		'/request-a-quote/'                                 => '/free-estimate/',
		'/contact-us/'                                      => '/free-estimate/',
		'/guides/belgard-vs-techo-bloc-vs-unilock/'         => '/guides/belgard-vs-techo-bloc-vs-cambridge/', // Was a 404; the guide lives at the cambridge address.
	) );
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_robots() || is_trackback() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
		return;
	}
	ob_start( function ( $html ) {
		if ( false === stripos( $html, '<html' ) ) {
			return $html;
		}
		$map  = mm_link_rewrites();
		$host = preg_quote( wp_parse_url( home_url(), PHP_URL_HOST ), '#' );
		return preg_replace_callback(
			'#(\shref=)(["\'])(?:https?:)?(?://(?:www\.)?' . $host . ')?(/[^"\'\#?]*)([^"\']*)\2#i',
			function ( $m ) use ( $map ) {
				$path = strtolower( $m[3] );
				return isset( $map[ $path ] ) ? $m[1] . $m[2] . home_url( $map[ $path ] ) . $m[4] . $m[2] : $m[0];
			},
			$html
		);
	} );
}, 1 );

/* Old addresses still redirect, for bookmarks and other sites' links. */
add_filter( 'mm_redirect_map', function ( $map ) {
	return array_merge( $map, mm_link_rewrites(), array(
		'/seo-homepage/'                   => '/',
		'/seo-homepage/seasonal-services/' => '/',
		'/seo-homepage/services-areas/'    => '/service-areas/',
		'/seo-homepage/hardscaping-service/' => '/hardscaping/',
		'/seo-homepage/landscaping-service/' => '/landscape-design/',
		'/seo-homepage/outdoor-living/'    => '/outdoor-living/',
		'/seo-homepage/pool-decking/'      => '/pool-decks/',
		'/seo-homepage/decking/'           => '/custom-decks/',
		'/seo-homepage/seo-services/'      => '/services/',
	) );
} );

/* ---------- 2. Which pages Google may index ---------- */

/** Pages that must be indexable. Snow removal and Christmas lighting were set to noindex by mistake. */
function mm_force_index_paths() {
	return apply_filters( 'mm_force_index_paths', array(
		'/snow-removal/',
		'/christmas-lighting/',
		'/guides/belgard-vs-techo-bloc-vs-cambridge/',
	) );
}

/** Pages that must not be indexed: shop leftovers, sample content, duplicates of real pages, the thank-you page. */
function mm_force_noindex_paths() {
	return apply_filters( 'mm_force_noindex_paths', array(
		'/thank-you/', '/sample-page/', '/shop/', '/cart/', '/checkout/', '/my-account/',
		'/homepage/', '/services-copy/', '/inquiry/',
	) );
}

add_filter( 'wp_robots', function ( $robots ) {
	$path = mm_current_path();
	if ( in_array( $path, mm_force_index_paths(), true ) ) {
		unset( $robots['noindex'], $robots['nofollow'] );
		$robots['index']  = true;
		$robots['follow'] = true;
	} elseif ( in_array( $path, mm_force_noindex_paths(), true ) ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}, 99 );

add_filter( 'wpseo_robots', function ( $robots ) {
	$path = mm_current_path();
	if ( in_array( $path, mm_force_index_paths(), true ) ) {
		return 'index, follow';
	}
	if ( in_array( $path, mm_force_noindex_paths(), true ) ) {
		return 'noindex, follow';
	}
	return $robots;
}, 99 );

/* Yoast sitemap: leave out redirecting, retired and noindex pages. */
add_filter( 'wpseo_sitemap_entry', function ( $url, $type = '', $object = null ) {
	if ( empty( $url['loc'] ) ) {
		return $url;
	}
	$path    = '/' . trim( strtolower( (string) wp_parse_url( $url['loc'], PHP_URL_PATH ) ), '/' ) . '/';
	$retired = array_keys( array_change_key_case( mm_redirect_map(), CASE_LOWER ) );
	if ( in_array( $path, $retired, true ) || in_array( $path, mm_force_noindex_paths(), true ) ) {
		return false;
	}
	return $url;
}, 10, 3 );

/* ---------- 3. Titles: 60 characters or fewer ---------- */

/** Full title for a page that needs a hand-written one. Key is the page path. */
function mm_title_overrides() {
	$b = ' | MM Landscaping';
	return apply_filters( 'mm_title_overrides', array(
		'/fall-hardscaping-projects-to-complete-before-winter/'            => 'Fall Hardscaping Projects Before Winter' . $b,
		'/preparing-your-landscape-for-winter/'                            => 'Preparing Your Landscape for Winter' . $b,
		'/before-after-transforming-a-monroeville-backyard-with-paver-patios/' => 'Monroeville Paver Patio Transformation' . $b,
		'/creating-a-magical-outdoor-space-for-christmas/'                 => 'Magical Outdoor Space for Christmas' . $b,
		'/winter-landscaping-tips-that-set-your-yard-up-for-spring/'       => 'Winter Landscaping Tips for Spring' . $b,
		'/spring-landscape-planning-south-jersey/'                         => 'Spring Landscape Planning in South Jersey' . $b,
		'/garden-design-south-jersey-experts/'                             => 'Garden Design in South Jersey' . $b,
		'/seasonal-cleanup-and-landscape-refresh/'                         => 'Seasonal Cleanup & Landscape Refresh' . $b,
		'/irrigation-and-drainage-systems-in-south-jersey/'                => 'Irrigation & Drainage in South Jersey' . $b,
		'/blog/'                                                           => 'Hardscaping & Landscaping Blog | MM Landscaping',
	) );
}

/** Override first; otherwise shorten the long brand suffix on titles over 60 characters. */
function mm_fix_title( $title ) {
	$over = mm_title_overrides();
	$path = mm_current_path();
	if ( isset( $over[ $path ] ) ) {
		return $over[ $path ];
	}
	if ( is_string( $title ) && mb_strlen( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) > 60 ) {
		$short = preg_replace( '#\s[-|\x{2013}\x{2014}]\sMM Landscaping( &(?:amp;)? Hardscaping)?( LLC)?$#u', ' | MM Landscaping', $title );
		return $short ? $short : $title;
	}
	return $title;
}
add_filter( 'wpseo_title', 'mm_fix_title', 99 );
add_filter( 'pre_get_document_title', function ( $title ) {
	return ( ! mm_seo_plugin_active() && $title ) ? mm_fix_title( $title ) : $title;
}, 99 );
add_filter( 'document_title_parts', function ( $parts ) {
	if ( mm_seo_plugin_active() || ! is_singular() ) {
		return $parts;
	}
	$over = mm_title_overrides();
	$path = mm_current_path();
	if ( isset( $over[ $path ] ) ) {
		return array( 'title' => $over[ $path ] );
	}
	return $parts;
}, 99 );

/* ---------- 4. Lead tracking (same handle as the site's existing script, so it never loads twice) ---------- */

/** Page context the tracking script sends with every event: page_type, town, service. */
function mm_page_context() {
	$ctx  = array( 'page_type' => '', 'town' => '', 'service' => '' );
	$path = trim( mm_current_path(), '/' );
	$seg  = '' === $path ? array() : explode( '/', $path );
	$svc  = array(
		'hardscaping' => 'Hardscaping', 'landscape-design' => 'Landscape Design', 'paver-patios-walkways' => 'Paver Patios & Walkways',
		'pool-decks' => 'Pool Decks', 'retaining-walls' => 'Retaining Walls',
	);
	$town = function ( $slug ) {
		return ucwords( str_replace( '-', ' ', preg_replace( '#-nj$#', '', $slug ) ) );
	};
	if ( is_front_page() ) {
		$ctx['page_type'] = 'home';
	} elseif ( 'faq' === $path ) {
		$ctx['page_type'] = 'faq';
	} elseif ( isset( $seg[0], $seg[1] ) && 'service-areas' === $seg[0] ) {
		$ctx['town'] = $town( $seg[1] );
		if ( isset( $seg[2] ) ) {
			$ctx['page_type'] = 'town-service';
			$ctx['service']   = isset( $svc[ $seg[2] ] ) ? $svc[ $seg[2] ] : ucwords( str_replace( '-', ' ', $seg[2] ) );
		} else {
			$ctx['page_type'] = 'town';
		}
	} elseif ( isset( $seg[0] ) && 'guides' === $seg[0] ) {
		$ctx['page_type'] = 'guide';
	} elseif ( isset( mm_business()['services'][ $path ] ) ) {
		$ctx['page_type'] = 'service';
		$ctx['service']   = ucwords( mm_business()['services'][ $path ] );
	} elseif ( is_singular( 'post' ) ) {
		$ctx['page_type'] = 'post';
	} else {
		$ctx['page_type'] = 'page';
	}
	return apply_filters( 'mm_page_context', $ctx );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( wp_script_is( 'mm-tracking', 'enqueued' ) ) {
		return;
	}
	wp_enqueue_script( 'mm-tracking', plugins_url( 'assets/tracking.js', MM_CORE_FILE ), array(), MM_CORE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( false === strpos( (string) wp_scripts()->get_data( 'mm-tracking', 'before' ), 'mmPage' ) ) {
		wp_add_inline_script( 'mm-tracking', 'window.mmPage=' . wp_json_encode( mm_page_context() ) . ';', 'before' );
	}
} );
