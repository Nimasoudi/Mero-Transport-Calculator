<?php
/**
 * Bootstrap the official WordPress test suite and load the plugin as an MU plugin.
 */
$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $_tests_dir ) {
    $_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
    fwrite( STDERR, "WordPress test library not found at {$_tests_dir}. Set WP_TESTS_DIR and install the WordPress test suite.\n" );
    exit( 1 );
}

$polyfills_path = getenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' );
if ( $polyfills_path ) {
    if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
        define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $polyfills_path );
    }
}

require_once $_tests_dir . '/includes/functions.php';

tests_add_filter( 'muplugins_loaded', static function () {
    require_once dirname( __DIR__ ) . '/mero-transport-cost-calculator.php';
} );

require $_tests_dir . '/includes/bootstrap.php';
