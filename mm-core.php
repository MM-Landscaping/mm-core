<?php
/**
 * Plugin Name: MM Landscaping Core
 * Description: Business details, schema markup, meta and social tag fallbacks, sitemap and robots.txt fixes, redirects and /llms.txt for mmlandscapinghardscaping.com. Keeps working if the theme changes.
 * Version: 1.0.2
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: MM Landscaping & Hardscaping LLC
 * License: GPL-2.0-or-later
 * Text Domain: mm-core
 *
 * @package mm-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MM_CORE_DIR', __DIR__ );
define( 'MM_CORE_FILE', __FILE__ );
define( 'MM_CORE_VERSION', '1.0.2' );

require_once MM_CORE_DIR . '/includes/business.php';
require_once MM_CORE_DIR . '/includes/schema.php';
require_once MM_CORE_DIR . '/includes/meta.php';
require_once MM_CORE_DIR . '/includes/sitemaps.php';
require_once MM_CORE_DIR . '/includes/redirects.php';
require_once MM_CORE_DIR . '/includes/fixes.php';
require_once MM_CORE_DIR . '/includes/llms.php';
require_once MM_CORE_DIR . '/includes/updates.php';
