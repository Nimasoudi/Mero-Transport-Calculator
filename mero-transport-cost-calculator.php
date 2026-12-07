<?php
/**
 * Plugin Name: Mero Transport Cost Calculator
 * Description: A configurable, single-page transport estimate calculator with an Elementor widget.
 * Version: 0.1.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Nima Masoudi
 * Author URI: https://nimawebonline.ir/
 * Text Domain: mero-transport-calculator
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'MERO_TC_VERSION', '0.1.0' );
define( 'MERO_TC_FILE', __FILE__ );
define( 'MERO_TC_PATH', plugin_dir_path( __FILE__ ) );
define( 'MERO_TC_URL', plugin_dir_url( __FILE__ ) );

require_once MERO_TC_PATH . 'includes/class-mero-tc-core.php';
require_once MERO_TC_PATH . 'includes/class-mero-tc-elementor-widget.php';

add_action( 'plugins_loaded', static function () {
    Mero_TC_Core::instance();
} );

add_action( 'elementor/widgets/register', static function ( $widgets_manager ) {
    if ( class_exists( '\\Elementor\\Widget_Base' ) ) {
        $widgets_manager->register( new Mero_TC_Elementor_Widget() );
    }
} );
