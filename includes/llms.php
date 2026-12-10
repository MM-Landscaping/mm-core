<?php
/**
 * /llms.txt: a plain-text summary for AI assistants, built from the same facts as the schema.
 *
 * @package mm-seo-fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When MM Core serves /llms.txt, keep its text but correct the contact lines: the old phone number becomes
 * the current one, and the office and owner lines are added under it. Started as the plugin loads, so it is
 * in place before MM Core prints, whichever hook MM Core uses.
 */
function mmx_llms_fix_contacts( $text ) {
	$b = mmx_business();
	if ( ! is_string( $text ) || '' === $text || false !== strpos( $text, '<html' ) ) {
		return $text;
	}
	$text = preg_replace( '/(?<![\d+])\(?856\)?[\s.\-]*417[\s.\-]*5339/', $b['phone'], $text );
	$text = str_replace( 'Elimided', $b['owner'], $text );
	if ( false === strpos( $text, '- Office:' ) ) {
		$add  = "\n- Office: " . $b['office'] . ( false === strpos( $text, '- Owner:' ) ? "\n- Owner: " . $b['owner'] : '' );
		$text = preg_replace( '/^(- Phone:[^\n]*)/m', '$1' . str_replace( '$', '\$', $add ), $text, 1 );
	}
	return $text;
}

if ( 'llms.txt' === trim( (string) parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ), '/' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions
	ob_start( 'mmx_llms_fix_contacts' );
}

add_action( 'parse_request', function () {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( 'llms.txt' !== $path || mmx_old_core_active() ) {
		return;
	}
	$b     = mmx_business();
	$lines = array(
		'# ' . $b['name'],
		'',
		'> Landscaping and hardscaping company based in ' . $b['locality'] . ', ' . $b['region'] . '. Builds paver patios, retaining walls, driveways, pool decks and outdoor living spaces across ' . implode( ', ', $b['counties'] ) . ', New Jersey. Projects are designed in 3D before work starts.',
		'',
		'- Phone: ' . $b['phone'],
		'- Office: ' . $b['office'],
		'- Owner: ' . $b['owner'],
	);
	if ( $b['email'] ) {
		$lines[] = '- Email: ' . $b['email'];
	}
	if ( $b['hic'] ) {
		$lines[] = '- New Jersey Home Improvement Contractor #' . $b['hic'];
	}
	$lines[] = '- Towns served include: ' . implode( ', ', $b['towns'] );
	$lines[] = '';
	$lines[] = '## Services';
	foreach ( $b['services'] as $path_slug => $name ) {
		$page = get_page_by_path( $path_slug );
		if ( $page && 'publish' === $page->post_status ) {
			$lines[] = '- [' . $name . '](' . get_permalink( $page ) . '): ' . mmx_page_description( $page );
		}
	}
	$lines[] = '';
	$lines[] = '## More';
	$more    = array( 'service-areas' => 'Service areas', '3d-design-process' => '3D design and process', 'financing' => 'Financing', 'reviews' => 'Reviews', 'faq' => 'FAQ', 'free-estimate' => 'Request a free estimate' );
	foreach ( $more as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$lines[] = '- [' . $label . '](' . get_permalink( $page ) . ')';
		}
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo implode( "\n", $lines ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}, 0 );
