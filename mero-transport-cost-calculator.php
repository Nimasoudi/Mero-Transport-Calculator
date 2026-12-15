<?php
/**
 * Plugin Name: Mero Transport Cost Calculator
 * Plugin URI: https://github.com/Nimasoudi/Mero-Transport-Calculator
 * Description: A configurable, single-page transport estimate calculator with an Elementor widget.
 * Version: 1.0.2
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Nima Masoudi
 * Author URI: https://nimawebonline.ir/
 * Text Domain: mero-transport-calculator
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'MERO_TC_VERSION', '1.0.2' );
define( 'MERO_TC_FILE', __FILE__ );
define( 'MERO_TC_PATH', plugin_dir_path( __FILE__ ) );
define( 'MERO_TC_URL', plugin_dir_url( __FILE__ ) );

if ( file_exists( MERO_TC_PATH . 'vendor/autoload.php' ) ) {
    require_once MERO_TC_PATH . 'vendor/autoload.php';
}

require_once MERO_TC_PATH . 'includes/class-mero-tc-pricing-engine.php';
require_once MERO_TC_PATH . 'includes/class-mero-tc-requests.php';
require_once MERO_TC_PATH . 'includes/class-mero-tc-privacy.php';
require_once MERO_TC_PATH . 'includes/class-mero-tc-documents.php';
require_once MERO_TC_PATH . 'includes/class-mero-tc-maps.php';
require_once MERO_TC_PATH . 'includes/class-mero-tc-locale.php';
require_once MERO_TC_PATH . 'includes/class-mero-tc-core.php';

register_activation_hook( __FILE__, array( 'Mero_TC_Requests', 'install' ) );

add_action( 'plugins_loaded', static function () {
    load_plugin_textdomain( 'mero-transport-calculator', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    add_filter( 'gettext_mero-transport-calculator', array( 'Mero_TC_Locale', 'filter_gettext' ), 20, 3 );
    Mero_TC_Requests::maybe_upgrade();
    Mero_TC_Privacy::register_hooks();
    Mero_TC_Core::instance();
} );

/* Register the Elementor category only when Elementor is present. */
add_action( 'elementor/elements/categories_registered', static function ( $elements_manager ) {
    if ( method_exists( $elements_manager, 'add_category' ) ) {
        $elements_manager->add_category( 'mero-calculators', array(
            'title' => esc_html__( 'Mero', 'mero-transport-calculator' ),
            'icon'  => 'fa fa-plug',
        ) );
    }
} );

/* Load the widget class only after Elementor has registered its widget manager. */
add_action( 'elementor/widgets/register', static function ( $widgets_manager ) {
    if ( class_exists( '\\Elementor\\Widget_Base' ) ) {
        require_once MERO_TC_PATH . 'includes/class-mero-tc-elementor-widget.php';
        $widgets_manager->register( new Mero_TC_Elementor_Widget() );
    }
} );
