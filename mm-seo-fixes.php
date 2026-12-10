<?php
/**
 * Plugin Name: MM SEO Fixes
 * Description: SEO audit fixes for mmlandscapinghardscaping.com: link, indexing, sitemap, title, description, schema and alt-text fixes. Runs next to the MM Core plugin and never replaces it.
 * Version: 1.1.3
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: MM Landscaping & Hardscaping LLC
 * License: GPL-2.0-or-later
 * Text Domain: mm-seo-fixes
 *
 * @package mm-seo-fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MMX_DIR', __DIR__ );
define( 'MMX_FILE', __FILE__ );
define( 'MMX_VERSION', '1.1.3' );

require_once MMX_DIR . '/includes/business.php';
require_once MMX_DIR . '/includes/schema.php';
require_once MMX_DIR . '/includes/meta.php';
require_once MMX_DIR . '/includes/sitemaps.php';
require_once MMX_DIR . '/includes/redirects.php';
require_once MMX_DIR . '/includes/fixes.php';
require_once MMX_DIR . '/includes/llms.php';
require_once MMX_DIR . '/includes/updates.php';
