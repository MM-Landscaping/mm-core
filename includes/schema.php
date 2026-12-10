<?php
/**
 * Schema (JSON-LD).
 * - With Yoast: fills in Yoast's Organization node (local business type, phone, address, areas, licence)
 *   instead of printing a second one, so there is one business entity on every page.
 * - Adds Service on service pages, FAQPage on pages with questions, ItemList on blog and category lists.
 * - Without Yoast: prints the business, WebSite and BreadcrumbList nodes itself.
 *
 * @package mm-seo-fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Business properties shared by both paths. */
function mmx_business_properties() {
	$b       = mmx_business();
	$address = array_filter( array(
		'@type'           => 'PostalAddress',
		'streetAddress'   => $b['street'],
		'addressLocality' => $b['locality'],
		'addressRegion'   => $b['region'],
		'postalCode'      => $b['postal'],
		'addressCountry'  => $b['country'],
	) );
	$props = array(
		'name'       => $b['name'],
		'legalName'  => $b['legal_name'],
		'url'        => home_url( '/' ),
		'telephone'  => $b['phone_e164'],
		'founder'    => array( '@type' => 'Person', 'name' => $b['owner'] ),
		'contactPoint' => array(
			array( '@type' => 'ContactPoint', 'telephone' => $b['phone_e164'], 'contactType' => 'sales', 'areaServed' => 'US-NJ' ),
			array( '@type' => 'ContactPoint', 'telephone' => $b['office_e164'], 'contactType' => 'customer service', 'areaServed' => 'US-NJ' ),
		),
		'address'    => $address,
		'areaServed' => mmx_areas_served(),
		'priceRange' => '$$',
		'makesOffer' => array_values( array_map( function ( $name ) {
			return array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => $name ) );
		}, $b['services'] ) ),
	);
	if ( $b['email'] ) {
		$props['email'] = $b['email'];
	}
	if ( $b['hic'] ) {
		$props['hasCredential'] = array(
			'@type'              => 'EducationalOccupationalCredential',
			'credentialCategory' => 'license',
			'name'               => 'New Jersey Home Improvement Contractor #' . $b['hic'],
		);
	}
	if ( ! empty( $b['hours']['days'] ) ) {
		$props['openingHoursSpecification'] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => $b['hours']['days'],
			'opens'     => $b['hours']['opens'],
			'closes'    => $b['hours']['closes'],
		);
	}
	if ( $b['same_as'] ) {
		$props['sameAs'] = array_values( $b['same_as'] );
	}
	$logo = mmx_logo_url();
	if ( $logo ) {
		$props['image'] = $logo;
	}
	return $props;
}

/** @id of the business node: Yoast's Organization id when Yoast is active. */
function mmx_business_id() {
	return defined( 'WPSEO_VERSION' ) ? home_url( '/' ) . '#organization' : home_url( '/' ) . '#business';
}

/* Yoast: complete its Organization node. */
add_filter( 'wpseo_schema_organization', function ( $data ) {
	$data         = array_merge( (array) $data, mmx_business_properties() );
	$data['@type'] = array( 'Organization', 'HomeAndConstructionBusiness' );
	return $data;
}, 20 );

/*
 * Yoast leaves its Organization node out until a company name AND logo are set in its settings.
 * When that happens, add the business node ourselves under the same @id, so the page still carries
 * the business facts and nothing that points at #organization dangles.
 */
add_filter( 'wpseo_schema_graph', function ( $graph ) {
	if ( ! is_array( $graph ) ) {
		return $graph;
	}
	$id = home_url( '/' ) . '#organization';
	foreach ( $graph as $node ) {
		if ( is_array( $node ) && isset( $node['@id'] ) && $node['@id'] === $id ) {
			return $graph;
		}
	}
	$graph[] = array_merge(
		array(
			'@type' => array( 'Organization', 'HomeAndConstructionBusiness' ),
			'@id'   => $id,
		),
		mmx_business_properties()
	);
	return $graph;
}, 20 );

/**
 * Question and answer pairs from <details><summary> markup in the content (Details blocks or plain HTML).
 *
 * @return array List of [question, answer].
 */
function mmx_collect_faqs( $content ) {
	$faqs = array();
	if ( ! preg_match_all( '#<details[^>]*>\s*<summary[^>]*>(.*?)</summary>(.*?)</details>#si', $content, $matches, PREG_SET_ORDER ) ) {
		return $faqs;
	}
	foreach ( $matches as $m ) {
		$q = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $m[1] ) ) );
		$a = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $m[2] ) ) );
		if ( $q && $a ) {
			$faqs[] = array( html_entity_decode( $q, ENT_QUOTES, 'UTF-8' ), html_entity_decode( $a, ENT_QUOTES, 'UTF-8' ) );
		}
	}
	return $faqs;
}

/** Breadcrumb trail for the current page: Home, ancestors, the page. */
function mmx_breadcrumb_trail() {
	$trail = array( array( 'Home', home_url( '/' ) ) );
	if ( is_singular() && ! is_front_page() ) {
		$post = get_queried_object();
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
			$trail[] = array( get_the_title( $ancestor ), get_permalink( $ancestor ) );
		}
		$trail[] = array( get_the_title( $post ), get_permalink( $post ) );
	}
	return $trail;
}

/** Nodes this plugin adds to the page. */
function mmx_schema_graph() {
	$b      = mmx_business();
	$biz_id = mmx_business_id();
	$home   = home_url( '/' );
	$graph  = array();

	if ( ! mmx_seo_plugin_active() ) {
		$graph[] = array_merge( array( '@type' => 'HomeAndConstructionBusiness', '@id' => $biz_id ), mmx_business_properties() );
		if ( is_front_page() ) {
			$graph[] = array( '@type' => 'WebSite', '@id' => $home . '#website', 'url' => $home, 'name' => $b['name'], 'publisher' => array( '@id' => $biz_id ), 'inLanguage' => 'en-US' );
		}
		if ( is_singular() && ! is_front_page() ) {
			$items = array();
			foreach ( mmx_breadcrumb_trail() as $i => $crumb ) {
				$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb[0], 'item' => $crumb[1] );
			}
			$graph[] = array( '@type' => 'BreadcrumbList', '@id' => get_permalink() . '#breadcrumb', 'itemListElement' => $items );
		}
	}

	if ( is_singular() ) {
		$post = get_queried_object();
		$path = trim( (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH ), '/' );

		if ( isset( $b['services'][ $path ] ) ) {
			$graph[] = array(
				'@type'       => 'Service',
				'@id'         => get_permalink( $post ) . '#service',
				'name'        => $b['services'][ $path ],
				'serviceType' => $b['services'][ $path ],
				'description' => mmx_page_description( $post ),
				'provider'    => array( '@id' => $biz_id ),
				'areaServed'  => mmx_areas_served(),
				'url'         => get_permalink( $post ),
			);
		}

		// Skip pages that already use Yoast's FAQ block, which prints its own FAQPage.
		if ( false === strpos( $post->post_content, 'wp:yoast/faq-block' ) ) {
			$faqs = mmx_collect_faqs( $post->post_content );
			if ( $faqs && ( 'faq' === $post->post_name || count( $faqs ) >= 2 ) ) {
				$graph[] = array(
					'@type'      => 'FAQPage',
					'@id'        => get_permalink( $post ) . '#faq',
					'url'        => get_permalink( $post ),
					'mainEntity' => array_map( function ( $faq ) {
						return array( '@type' => 'Question', 'name' => $faq[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $faq[1] ) );
					}, $faqs ),
				);
			}
		}
	}

	if ( is_home() || is_category() || is_tag() ) {
		global $wp_query;
		$items = array();
		foreach ( (array) $wp_query->posts as $i => $p ) {
			$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $p ), 'name' => get_the_title( $p ) );
		}
		if ( $items ) {
			$graph[] = array( '@type' => 'ItemList', '@id' => get_pagenum_link( max( 1, get_query_var( 'paged' ) ) ) . '#itemlist', 'itemListElement' => $items );
		}
	}

	return apply_filters( 'mmx_schema_graph', $graph );
}

add_action( 'wp_head', function () {
	$graph = mmx_schema_graph();
	if ( ! $graph ) {
		return;
	}
	echo '<script type="application/ld+json" class="mm-core-schema">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 30 );
