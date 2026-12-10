<?php
/**
 * Fixes for the Ahrefs site audit (Dec 2026): links that point at redirects or a 404, pages that must be
 * indexable (or must not), sitemap entries that redirect or are noindex, titles over 60 characters,
 * and the lead-tracking script.
 *
 * Every list is filterable and lives at the top of its function, so a change is a one-line edit.
 *
 * @package mm-seo-fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Current request path, lower case, with leading and trailing slash. */
function mmx_current_path() {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return '/';
	}
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return '/' . trim( strtolower( $path ), '/' ) . '/';
}

/* ---------- 1. Internal links go straight to the final page ---------- */

/** Old address => final address. Links to the old one are rewritten in the page, and the old one redirects. */
function mmx_link_rewrites() {
	return apply_filters( 'mmx_link_rewrites', array(
		'/request-a-quote/'                                 => '/free-estimate/',
		'/contact-us/'                                      => '/free-estimate/',
		'/guides/belgard-vs-techo-bloc-vs-unilock/'         => '/guides/belgard-vs-techo-bloc-vs-cambridge/', // Was a 404; the guide lives at the cambridge address.
	) );
}

/** Question and answer pairs found in finished page HTML: <details>/<summary>, or <h3>questions?</h3> on the FAQ page. */
function mmx_faqs_from_html( $html, $is_faq_page = false ) {
	$main = $html;
	if ( preg_match( '#<main\b.*?</main>#is', $html, $m ) ) {
		$main = $m[0];
	}
	$faqs = function_exists( 'mmx_collect_faqs' ) ? mmx_collect_faqs( $main ) : array();
	if ( ! $faqs && $is_faq_page && preg_match_all( '#<h3\b[^>]*>(.*?)</h3>(.*?)(?=<h[1-6]\b|</section>|</main>)#is', $main, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $m ) {
			$q = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $m[1] ) ) );
			$a = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $m[2] ) ) );
			if ( '?' === substr( $q, -1 ) && strlen( $a ) > 10 ) {
				$faqs[] = array( html_entity_decode( $q, ENT_QUOTES, 'UTF-8' ), html_entity_decode( $a, ENT_QUOTES, 'UTF-8' ) );
			}
		}
	}
	return $faqs;
}

/** Alt text from an upload's file name, or the page heading when the name is a camera code (IMG_2024..., DSC...). */
function mmx_alt_from_src( $src, $fallback ) {
	$name = preg_replace( '#\.[a-z0-9]+$#i', '', wp_basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) );
	$name = preg_replace( '#-(scaled|\d+x\d+|e\d{10,})$#i', '', $name );
	$name = trim( preg_replace( '#[-_\s.]+#', ' ', $name ) );
	if ( '' === $name || preg_match( '#^(img|dsc|pxl|mvimg|screenshot|image|photo|whatsapp)\b#i', $name ) || preg_match( '#\d{5,}#', $name ) || preg_match( '#^[0-9a-f ]{20,}$#i', $name ) ) {
		return $fallback;
	}
	return ucfirst( $name );
}

/** Give uploaded photos with no alt text a description. Existing alt text is never changed. */
function mmx_fill_alt( $html ) {
	$fallback = '';
	if ( preg_match( '#<h1\b[^>]*>(.*?)</h1>#is', $html, $h ) ) {
		$fallback = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $h[1] ) ) );
	}
	$fallback = ( $fallback ? $fallback : get_bloginfo( 'name' ) ) . ' project photo';
	return preg_replace_callback( '#<img\b[^>]*>#i', function ( $m ) use ( $fallback ) {
		$tag = $m[0];
		if ( false === strpos( $tag, '/wp-content/uploads/' ) || preg_match( '#\b(aria-hidden=["\']true|role=["\']presentation)#i', $tag ) ) {
			return $tag;
		}
		if ( preg_match( '#\balt=(["\'])(.*?)\1#is', $tag, $a ) && '' !== trim( $a[2] ) ) {
			return $tag;
		}
		if ( ! preg_match( '#\bsrc=["\']([^"\']+)#i', $tag, $src ) ) {
			return $tag;
		}
		$alt = esc_attr( mmx_alt_from_src( $src[1], $fallback ) );
		if ( preg_match( '#\balt=(["\']).*?\1#is', $tag ) ) {
			return preg_replace( '#\balt=(["\']).*?\1#is', 'alt="' . $alt . '"', $tag, 1 );
		}
		return preg_replace( '#<img\b#i', '<img alt="' . $alt . '"', $tag, 1 );
	}, $html );
}

/**
 * The theme prints its own JSON-LD with a second Organization (#org), a second business node (#business)
 * and its own WebPage. With Yoast active those repeat the completed Organization and Yoast's WebPage, so
 * they are dropped and references point at Yoast's ids. Everything else in the theme's block stays.
 */
function mmx_dedupe_theme_schema( $html ) {
	if ( ! defined( 'WPSEO_VERSION' ) || false === strpos( $html, 'yoast-schema-graph' ) ) {
		return $html;
	}
	$home = home_url( '/' );
	return preg_replace_callback(
		'#<script\b(?![^>]*(?:yoast-schema-graph|mm-core))[^>]*application/ld\+json[^>]*>(.*?)</script>#is',
		function ( $m ) use ( $home ) {
			$data = json_decode( $m[1], true );
			if ( ! is_array( $data ) || empty( $data['@graph'] ) ) {
				return $m[0];
			}
			$drop  = array( $home . '#org', $home . '#business' );
			$graph = array();
			foreach ( $data['@graph'] as $node ) {
				$id   = isset( $node['@id'] ) ? $node['@id'] : '';
				$type = isset( $node['@type'] ) ? (array) $node['@type'] : array();
				if ( in_array( $id, $drop, true ) || ( in_array( 'WebPage', $type, true ) && '#webpage' === substr( $id, -8 ) ) ) {
					continue;
				}
				$graph[] = $node;
			}
			if ( count( $graph ) === count( $data['@graph'] ) ) {
				return $m[0];
			}
			if ( ! $graph ) {
				return '';
			}
			$data['@graph'] = $graph;
			$json = wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			$json = str_replace( array( $home . '#org"', $home . '#business"' ), $home . '#organization"', $json );
			return '<script type="application/ld+json">' . $json . '</script>';
		},
		$html
	);
}

/** Final HTML pass: links skip redirects, and a FAQPage is added when the page has questions but no FAQ schema. */
function mmx_filter_html( $html ) {
	if ( false === stripos( $html, '<html' ) ) {
		return $html;
	}
	$map  = mmx_link_rewrites();
	$host = preg_quote( wp_parse_url( home_url(), PHP_URL_HOST ), '#' );
	$html = preg_replace_callback(
		'#(\shref=)(["\'])(?:https?:)?(?://(?:www\.)?' . $host . ')?(/[^"\'\#?]*)([^"\']*)\2#i',
		function ( $m ) use ( $map ) {
			$path = strtolower( $m[3] );
			return isset( $map[ $path ] ) ? $m[1] . $m[2] . home_url( $map[ $path ] ) . $m[4] . $m[2] : $m[0];
		},
		$html
	);
	$html = mmx_fill_alt( $html );
	$html = mmx_dedupe_theme_schema( $html );
	if ( is_singular() && false === strpos( $html, '"FAQPage"' ) ) {
		$faqs = mmx_faqs_from_html( $html, 'faq' === get_queried_object()->post_name );
		if ( count( $faqs ) >= 2 ) {
			$schema = array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'@id'        => get_permalink() . '#faq',
				'url'        => get_permalink(),
				'mainEntity' => array_map( function ( $f ) {
					return array( '@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f[1] ) );
				}, $faqs ),
			);
			$tag  = '<script type="application/ld+json" class="mm-core-faq">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
			$html = preg_replace( '#</head>#i', str_replace( '$', '\\$', $tag ) . '</head>', $html, 1 );
		}
	}
	return $html;
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_robots() || is_trackback() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
		return;
	}
	ob_start( 'mmx_filter_html' );
}, 1 );

/* Old addresses still redirect, for bookmarks and other sites' links. */
add_filter( 'mmx_redirect_map', function ( $map ) {
	return array_merge( $map, mmx_link_rewrites(), array(
		'/seo-homepage/'                   => '/',
		'/seo-homepage/seasonal-services/' => '/',
		'/seo-homepage/services-areas/'    => '/service-areas/',
		'/seo-homepage/hardscaping-service/' => '/hardscaping/',
		'/seo-homepage/landscaping-service/' => '/landscape-design/',
		'/seo-homepage/outdoor-living/'    => '/outdoor-living/',
		'/seo-homepage/pool-decking/'      => '/pool-decks/',
		'/seo-homepage/decking/'           => '/custom-decks/',
		'/seo-homepage/seo-services/'      => '/services/',
	), mmx_junk_page_redirects() );
} );

/** Leftover template pages with no links to them. Shop pages only when no shop plugin is active. */
function mmx_junk_page_redirects() {
	$map = array( '/sample-page/' => '/', '/homepage/' => '/' );
	if ( ! class_exists( 'WooCommerce' ) ) {
		$map += array( '/shop/' => '/', '/cart/' => '/', '/checkout/' => '/', '/my-account/' => '/' );
	}
	return $map;
}

/* ---------- 2. Which pages Google may index ---------- */

/** Pages that must be indexable. Snow removal and Christmas lighting were set to noindex by mistake. */
function mmx_force_index_paths() {
	return apply_filters( 'mmx_force_index_paths', array(
		'/snow-removal/',
		'/christmas-lighting/',
		'/guides/belgard-vs-techo-bloc-vs-cambridge/',
	) );
}

/** Pages that must not be indexed: shop leftovers, sample content, duplicates of real pages, the thank-you page. */
function mmx_force_noindex_paths() {
	return apply_filters( 'mmx_force_noindex_paths', array(
		'/thank-you/', '/sample-page/', '/shop/', '/cart/', '/checkout/', '/my-account/',
		'/homepage/', '/services-copy/', '/inquiry/',
		'/south-jersey-hardscaping/', // Google Ads landing page: keep it for ads, keep it out of search so it does not compete with /hardscaping/.
	) );
}

add_filter( 'wp_robots', function ( $robots ) {
	$path = mmx_current_path();
	if ( is_category() || is_tag() ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
		$robots['follow']  = true;
	} elseif ( in_array( $path, mmx_force_index_paths(), true ) ) {
		unset( $robots['noindex'], $robots['nofollow'] );
		$robots['index']  = true;
		$robots['follow'] = true;
	} elseif ( in_array( $path, mmx_force_noindex_paths(), true ) ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}, 99 );

add_filter( 'wpseo_robots', function ( $robots ) {
	$path = mmx_current_path();
	if ( is_category() || is_tag() ) {
		return 'noindex, follow';
	}
	if ( in_array( $path, mmx_force_index_paths(), true ) ) {
		return 'index, follow';
	}
	if ( in_array( $path, mmx_force_noindex_paths(), true ) ) {
		return 'noindex, follow';
	}
	return $robots;
}, 99 );

/* Category and tag archives are thin lists of the same nine posts: keep them out of Google and the sitemap. */
add_filter( 'wpseo_sitemap_exclude_taxonomy', function ( $exclude, $taxonomy ) {
	return in_array( $taxonomy, array( 'category', 'post_tag' ), true ) ? true : $exclude;
}, 10, 2 );

/* Yoast sitemap: leave out redirecting, retired and noindex pages. */
add_filter( 'wpseo_sitemap_entry', function ( $url, $type = '', $object = null ) {
	if ( empty( $url['loc'] ) ) {
		return $url;
	}
	$path    = '/' . trim( strtolower( (string) wp_parse_url( $url['loc'], PHP_URL_PATH ) ), '/' ) . '/';
	$retired = array_keys( array_change_key_case( mmx_redirect_map(), CASE_LOWER ) );
	if ( in_array( $path, $retired, true ) || in_array( $path, mmx_force_noindex_paths(), true ) ) {
		return false;
	}
	return $url;
}, 10, 3 );

/* ---------- 3. Titles: 60 characters or fewer ---------- */

/** Full title for a page that needs a hand-written one. Key is the page path. */
function mmx_title_overrides() {
	$b = ' | MM Landscaping';
	return apply_filters( 'mmx_title_overrides', array(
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
function mmx_fix_title( $title ) {
	$over = mmx_title_overrides();
	$path = mmx_current_path();
	if ( isset( $over[ $path ] ) ) {
		return $over[ $path ];
	}
	if ( is_string( $title ) && mb_strlen( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) > 60 ) {
		$short = preg_replace( '#\s[-|\x{2013}\x{2014}]\sMM Landscaping( &(?:amp;)? Hardscaping)?( LLC)?$#u', ' | MM Landscaping', $title );
		return $short ? $short : $title;
	}
	return $title;
}
add_filter( 'wpseo_title', 'mmx_fix_title', 99 );
add_filter( 'pre_get_document_title', function ( $title ) {
	return ( ! mmx_seo_plugin_active() && $title ) ? mmx_fix_title( $title ) : $title;
}, 99 );
add_filter( 'document_title_parts', function ( $parts ) {
	if ( mmx_seo_plugin_active() || ! is_singular() ) {
		return $parts;
	}
	$over = mmx_title_overrides();
	$path = mmx_current_path();
	if ( isset( $over[ $path ] ) ) {
		return array( 'title' => $over[ $path ] );
	}
	return $parts;
}, 99 );

/* ---------- 4. Lead tracking (same handle as the site's existing script, so it never loads twice) ---------- */

/** Page context the tracking script sends with every event: page_type, town, service. */
function mmx_page_context() {
	$ctx  = array( 'page_type' => '', 'town' => '', 'service' => '' );
	$path = trim( mmx_current_path(), '/' );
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
	} elseif ( isset( mmx_business()['services'][ $path ] ) ) {
		$ctx['page_type'] = 'service';
		$ctx['service']   = ucwords( mmx_business()['services'][ $path ] );
	} elseif ( is_singular( 'post' ) ) {
		$ctx['page_type'] = 'post';
	} else {
		$ctx['page_type'] = 'page';
	}
	return apply_filters( 'mmx_page_context', $ctx );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( mmx_old_core_active() || wp_script_is( 'mm-tracking', 'enqueued' ) ) {
		return;
	}
	wp_enqueue_script( 'mm-tracking', plugins_url( 'assets/tracking.js', MMX_FILE ), array(), MMX_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( false === strpos( (string) wp_scripts()->get_data( 'mm-tracking', 'before' ), 'mmPage' ) ) {
		wp_add_inline_script( 'mm-tracking', 'window.mmPage=' . wp_json_encode( mmx_page_context() ) . ';', 'before' );
	}
} );

/* ---------- 5. Lighter uploads from now on (existing images need a one-time bulk optimize) ---------- */

add_filter( 'big_image_size_threshold', function () {
	return 1920;
} );
add_filter( 'wp_editor_set_quality', function () {
	return 80;
} );
