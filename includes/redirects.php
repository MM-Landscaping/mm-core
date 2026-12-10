<?php
/**
 * Permanent (301) redirects for retired or misspelled addresses, so old links and bookmarks
 * land on a live page and crawlers stop finding 404s, 302s and redirect chains.
 * Add a line to mmx_redirect_map() and release a new version to ship a redirect.
 *
 * @package mm-seo-fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Old path => new path. Paths start and end with a slash. Every target must be the final live
 * address (never another redirect), so there are no chains.
 *
 * @return array
 */
function mmx_redirect_map() {
	$map = array(
		// '/old-page/' => '/new-page/',
	);
	return apply_filters( 'mmx_redirect_map', $map );
}

add_action( 'template_redirect', function () {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = '/' . trim( strtolower( $path ), '/' ) . '/';
	$map  = array_change_key_case( mmx_redirect_map(), CASE_LOWER );
	if ( isset( $map[ $path ] ) && $map[ $path ] !== $path ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
}, 0 );
