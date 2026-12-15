<?php
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['mero_wpml_enabled'] = true;
$GLOBALS['mero_wpml_actions'] = array();
$GLOBALS['mero_wpml_translations'] = array();
$GLOBALS['mero_locale_stack'] = array();
$GLOBALS['mero_test_locale'] = 'en_US';

function get_option( $key, $default = false ) { return 'mero_tc_settings' === $key ? array( 'default_language' => 'auto' ) : $default; }
function determine_locale() { return $GLOBALS['mero_test_locale']; }
function get_locale() { return $GLOBALS['mero_test_locale']; }
function has_filter( $hook ) {
    return ! empty( $GLOBALS['mero_wpml_enabled'] ) && in_array( $hook, array( 'wpml_translate_single_string', 'wpml_switch_language' ), true ) ? 1 : false;
}
function has_action( $hook ) { return has_filter( $hook ); }
function do_action( $hook, ...$args ) {
    $GLOBALS['mero_wpml_actions'][] = array( $hook, $args );
}
function apply_filters( $hook, $value, ...$args ) {
    if ( 'wpml_translate_single_string' === $hook ) {
        $key = $args[0] . '|' . $args[1];
        return isset( $GLOBALS['mero_wpml_translations'][ $key ] ) ? $GLOBALS['mero_wpml_translations'][ $key ] : $value;
    }
    if ( 'wpml_current_language' === $hook ) { return ! empty( $GLOBALS['mero_wpml_enabled'] ) ? 'en' : null; }
    return $value;
}
function switch_to_locale( $locale ) {
    $GLOBALS['mero_locale_stack'][] = $locale;
    return true;
}
function restore_previous_locale() {
    array_pop( $GLOBALS['mero_locale_stack'] );
    $GLOBALS['mero_locale_restored'] = true;
    return true;
}

require_once dirname( __DIR__, 2 ) . '/includes/class-mero-tc-locale.php';

function assert_same( $expected, $actual, $message ) {
    if ( $expected !== $actual ) {
        fwrite( STDERR, "FAIL: {$message}\nExpected: " . var_export( $expected, true ) . "\nActual: " . var_export( $actual, true ) . "\n" );
        exit( 1 );
    }
    echo "PASS: {$message}\n";
}

assert_same( true, Mero_TC_Locale::register_custom_string( 'Large home', 'Space size option' ), 'custom labels register when WPML String Translation is active' );
$registered = end( $GLOBALS['mero_wpml_actions'] );
assert_same( 'wpml_register_single_string', $registered[0], 'WPML registration action is used' );
assert_same( 'Mero Transport Calculator', $registered[1][0], 'strings use the plugin text context' );
assert_same( 'Space size option: Large home', $registered[1][1], 'string names remain stable for later translation lookup' );

$GLOBALS['mero_wpml_translations']['Mero Transport Calculator|Space size option: Large home'] = 'Große Wohnung';
assert_same( 'Große Wohnung', Mero_TC_Locale::translate_custom( 'Large home', 'de', 'Space size option' ), 'custom labels resolve the WPML translation for the requested language' );
assert_same( 'Large home', Mero_TC_Locale::translate_custom( 'Large home', 'en', 'Space size option' ), 'English keeps the source label' );
assert_same( '', Mero_TC_Locale::translate_custom( '', 'de' ), 'empty labels remain empty' );

$state = Mero_TC_Locale::switch_language( 'de' );
assert_same( 'de_DE', end( $GLOBALS['mero_locale_stack'] ), 'document locale switches to the requested language' );
Mero_TC_Locale::restore_language( $state );
assert_same( true, ! empty( $GLOBALS['mero_locale_restored'] ), 'document locale is restored after rendering' );

$GLOBALS['mero_wpml_enabled'] = false;
assert_same( false, Mero_TC_Locale::register_custom_string( 'No WPML', 'Custom calculator label' ), 'registration is skipped when WPML is unavailable' );
assert_same( 'No WPML', Mero_TC_Locale::translate_custom( 'No WPML', 'de' ), 'source labels remain usable without WPML' );

$GLOBALS['mero_test_locale'] = 'de_DE';
assert_same( 'Kundenanfragen', Mero_TC_Locale::filter_gettext( 'Customer requests', 'Customer requests', 'mero-transport-calculator' ), 'built-in German translations apply to plugin gettext strings without WPML' );
$GLOBALS['mero_test_locale'] = 'fa_IR';
assert_same( 'شماره پیگیری درخواست', Mero_TC_Locale::filter_gettext( 'Request reference', 'Request reference', 'mero-transport-calculator' ), 'built-in Persian translations apply to document strings without WPML' );
assert_same( 'Other domain', Mero_TC_Locale::filter_gettext( 'Translated elsewhere', 'Other domain', 'another-domain' ), 'the translation filter leaves other text domains unchanged' );

echo "All WPML string translation tests passed.\n";
