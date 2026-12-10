<?php
/**
 * One sitemap, indexable pages only, and a robots.txt that matches.
 * The audit found noindex pages (16) and redirecting URLs (11) in the sitemap, and robots.txt listing
 * both WordPress's wp-sitemap.xml and Yoast's sitemap_index.xml. With Yoast active, Yoast's sitemap
 * (which already leaves out noindex pages) becomes the only one.
 *
 * @package mm-seo-fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* WordPress core sitemap: off when Yoast provides one; otherwise no user sitemap. */
add_filter( 'wp_sitemaps_enabled', function ( $enabled ) {
	return defined( 'WPSEO_VERSION' ) ? false : $enabled;
}, 99 );

add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );

/* Old core sitemap addresses go to Yoast's index. */
add_action( 'init', function () {
	if ( ! defined( 'WPSEO_VERSION' ) || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( preg_match( '#^/wp-sitemap[a-z0-9_-]*\.xml$#i', $path ) ) {
		wp_redirect( home_url( '/sitemap_index.xml' ), 301 ); // phpcs:ignore WordPress.Security.SafeRedirect
		exit;
	}
}, 0 );

/* Yoast: no author sitemap (author archives redirect home below). */
add_filter( 'wpseo_sitemap_exclude_author', '__return_empty_array' );

/* Author archives redirect, so they never show up as thin pages or sitemap redirects. */
add_action( 'template_redirect', function () {
	if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

/* Media attachment pages are thin duplicates: send them to the file's parent page or the file. */
add_action( 'template_redirect', function () {
	if ( ! is_attachment() ) {
		return;
	}
	$post   = get_queried_object();
	$target = ( $post && $post->post_parent && 'publish' === get_post_status( $post->post_parent ) ) ? get_permalink( $post->post_parent ) : wp_get_attachment_url( $post->ID );
	if ( $target ) {
		wp_safe_redirect( $target, 301 );
		exit;
	}
}, 2 );

/*
 * robots.txt: only Yoast's sitemap, and explicit welcome for AI search and answer bots.
 * Note: if Cloudflare's "managed robots.txt" or AI crawler blocking is on, Cloudflare adds its own
 * Disallow lines in front of this file. That setting must be changed in Cloudflare.
 */
add_filter( 'robots_txt', function ( $output ) {
	if ( defined( 'WPSEO_VERSION' ) ) {
		$output = preg_replace( '#^Sitemap:\s*\S*/wp-sitemap\.xml\s*$#mi', '', $output );
	}
	$bots = apply_filters( 'mmx_ai_search_bots', array( 'OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'DuckAssistBot' ) );
	$out  = rtrim( preg_replace( "#\n{3,}#", "\n\n", $output ) ) . "\n\n# AI search and answer assistants may read the site.\n";
	foreach ( $bots as $bot ) {
		$out .= 'User-agent: ' . $bot . "\n";
	}
	return $out . "Allow: /\nDisallow: /wp-admin/\n";
}, 99 );
