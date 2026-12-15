<?php
define( 'ABSPATH', __DIR__ . '/' );
function wp_unslash( $value ) { return $value; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function absint( $value ) { return abs( (int) $value ); }
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
require_once dirname( __DIR__, 2 ) . '/includes/class-mero-tc-pricing-engine.php';

function assert_same( $expected, $actual, $message ) {
    if ( $expected !== $actual ) {
        fwrite( STDERR, "FAIL: {$message}\nExpected: " . var_export( $expected, true ) . "\nActual: " . var_export( $actual, true ) . "\n" );
        exit( 1 );
    }
    echo "PASS: {$message}\n";
}

$custom = Mero_TC_Pricing_Engine::sanitize( array(
    'move_types' => array(
        array( 'key' => 'local_move', 'label' => 'Local move', 'enabled' => 1, 'order' => 5, 'multiplier' => 2, 'fixed_fee' => 10 ),
        array( 'key' => 'disabled_type', 'label' => 'Disabled type', 'enabled' => 0, 'order' => 9, 'multiplier' => 1, 'fixed_fee' => 0 ),
    ),
    'space_sizes' => array(
        array( 'key' => '500', 'label' => 'Small home', 'enabled' => 1, 'order' => 5, 'recommended_movers' => 3, 'fixed_fee' => 20 ),
    ),
    'long_distance' => array( 'threshold_km' => 100, 'rate_per_km' => 2.4 ),
    'early_booking' => array( 'enabled' => 0, 'minimum_weeks' => 3, 'type' => 'percent', 'value' => 5 ),
    'tax_enabled' => 0,
) );
assert_same( 'Local move', $custom['move_types']['local_move']['label'], 'custom move type label is sanitized and retained' );
assert_same( false, $custom['move_types']['disabled_type']['enabled'], 'disabled move types remain stored' );
assert_same( 3, $custom['space_sizes']['500']['recommended_movers'], 'custom space size mover count is retained' );
assert_same( array( 'local_move' ), array_keys( Mero_TC_Pricing_Engine::ordered_options( $custom['move_types'] ) ), 'only enabled move types are offered on the form' );

$quote = Mero_TC_Pricing_Engine::calculate(
    array( 'base_fee' => 100, 'rate_per_km' => 0, 'stair_fee' => 0, 'mover_fee' => 0, 'tax_percent' => 0, 'addons' => '', 'pricing_rules' => $custom ),
    array( 'move_type' => 'local_move', 'space_size' => '500', 'distance' => 0, 'stairs_from' => 0, 'stairs_to' => 0, 'movers' => 1 )
);
assert_same( 250.0, $quote['total_raw'], 'custom move multiplier, fixed fee and space-size fee affect server quote' );

$all_disabled = Mero_TC_Pricing_Engine::sanitize( array(
    'move_types' => array( array( 'key' => 'only_type', 'label' => 'Only type', 'enabled' => 0, 'multiplier' => 1, 'fixed_fee' => 0 ) ),
    'space_sizes' => array( array( 'key' => '450', 'label' => 'Only size', 'enabled' => 0, 'recommended_movers' => 2, 'fixed_fee' => 0 ) ),
) );
assert_same( true, $all_disabled['move_types']['only_type']['enabled'], 'at least one move type remains enabled' );
assert_same( true, $all_disabled['space_sizes']['450']['enabled'], 'at least one space size remains enabled' );

$legacy = Mero_TC_Pricing_Engine::sanitize( '{"move_types":{"commercial":{"multiplier":1.5,"fixed_fee":7}}}' );
assert_same( true, isset( $legacy['move_types']['residential'] ), 'legacy partial JSON keeps built-in fallback move types' );
assert_same( 1.5, $legacy['move_types']['commercial']['multiplier'], 'legacy JSON pricing values remain compatible' );

$new_schema = Mero_TC_Pricing_Engine::sanitize( wp_json_encode( $custom ) );
assert_same( false, isset( $new_schema['move_types']['residential'] ), 'removed built-in options stay removed after JSON storage' );
assert_same( true, isset( $new_schema['move_types']['local_move'] ), 'custom options survive JSON storage and reload' );

$normalized_size = Mero_TC_Pricing_Engine::sanitize( array(
    'space_sizes' => array( array( 'key' => '00500', 'label' => 'Normalized size', 'enabled' => 1, 'recommended_movers' => 2, 'fixed_fee' => 0 ) ),
) );
assert_same( true, isset( $normalized_size['space_sizes']['500'] ), 'numeric space-size keys are normalized before matching form submissions' );
assert_same( false, isset( $normalized_size['space_sizes']['100001'] ), 'space-size keys above the supported maximum are rejected' );

echo "All configurable pricing option tests passed.\n";
