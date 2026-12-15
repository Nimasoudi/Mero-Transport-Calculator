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

$wp_core_dir = getenv( 'WP_CORE_DIR' );
if ( ! $wp_core_dir ) {
    $wp_core_dir = dirname( $_tests_dir ) . '/wordpress';
}

tests_add_filter( 'muplugins_loaded', static function () use ( $wp_core_dir ) {
    $elementor_file = rtrim( $wp_core_dir, '/' ) . '/wp-content/plugins/elementor/elementor.php';
    if ( ! file_exists( $elementor_file ) ) {
        fwrite( STDERR, 'Elementor test dependency not found at ' . $elementor_file . PHP_EOL );
        exit( 1 );
    }

    // Load the official Elementor plugin before the calculator registers its widget hooks.
    require_once $elementor_file;
    require_once dirname( __DIR__ ) . '/mero-transport-cost-calculator.php';
} );

require $_tests_dir . '/includes/bootstrap.php';
