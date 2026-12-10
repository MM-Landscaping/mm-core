<?php
/**
 * One-click and automatic updates from GitHub. WordPress shows "Update now" on the Plugins screen
 * (and installs it on its own when auto-updates are enabled) whenever the Version line on the
 * main branch is higher than the installed one.
 *
 * @package mm-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MM_CORE_REPO' ) ) {
	define( 'MM_CORE_REPO', 'https://github.com/MM-Landscaping/mm-core/' );
}

require_once MM_CORE_DIR . '/lib/plugin-update-checker/plugin-update-checker.php';

use YahnisElsts\PluginUpdateChecker\v6\PucFactory;

add_action( 'plugins_loaded', function () {
	$checker = PucFactory::buildUpdateChecker( MM_CORE_REPO, MM_CORE_FILE, 'mm-core' );
	$checker->setBranch( 'main' );
}, 5 );
