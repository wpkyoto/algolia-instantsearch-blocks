<?php
/**
 * PHPUnit bootstrap: loads the plugin into a real WordPress.
 *
 * @package aib
 */

// The plugin reads build/*.asset.php on init and throws without them.
foreach ( array( 'index', 'front' ) as $_aib_entry ) {
	if ( ! file_exists( dirname( __DIR__ ) . "/build/{$_aib_entry}.asset.php" ) ) {
		echo 'Run `npm ci && npm run build` before the tests: build/' . $_aib_entry . '.asset.php is missing.' . PHP_EOL;
		exit( 1 );
	}
}

$_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $_tests_dir ) {
	$_tests_dir = '/tmp/wordpress-tests-lib';
}

require_once $_tests_dir . '/includes/functions.php';

function _manually_load_plugin() {
	require dirname( __DIR__ ) . '/algolia-instantsearch-blocks.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

require $_tests_dir . '/includes/bootstrap.php';
