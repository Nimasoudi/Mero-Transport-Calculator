<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Server-side pricing rules for Mero Transport Calculator.
 * Option keys and prices are always resolved from saved server-side settings.
 */
final class Mero_TC_Pricing_Engine {
    public static function defaults() {
        return array(
            'move_types' => array(
                'residential' => array( 'label' => 'Residential', 'enabled' => true, 'order' => 10, 'multiplier' => 1, 'fixed_fee' => 0 ),
                'commercial' => array( 'label' => 'Commercial', 'enabled' => true, 'order' => 20, 'multiplier' => 1.15, 'fixed_fee' => 0 ),
                'long_distance' => array( 'label' => 'Long distance', 'enabled' => true, 'order' => 30, 'multiplier' => 1, 'fixed_fee' => 0 ),
                'packing_only' => array( 'label' => 'Packing only', 'enabled' => true, 'order' => 40, 'multiplier' => 0.65, 'fixed_fee' => 0 ),
                'storage' => array( 'label' => 'Storage', 'enabled' => true, 'order' => 50, 'multiplier' => 1, 'fixed_fee' => 0 ),
                'specialty' => array( 'label' => 'Specialty', 'enabled' => true, 'order' => 60, 'multiplier' => 1.2, 'fixed_fee' => 0 ),
            ),
            'space_sizes' => array(
                '350' => array( 'label' => 'Studio', 'enabled' => true, 'order' => 10, 'recommended_movers' => 2, 'fixed_fee' => 0 ),
                '600' => array( 'label' => '1 Bedroom', 'enabled' => true, 'order' => 20, 'recommended_movers' => 2, 'fixed_fee' => 0 ),
                '900' => array( 'label' => '2 Bedroom', 'enabled' => true, 'order' => 30, 'recommended_movers' => 3, 'fixed_fee' => 0 ),
                '1400' => array( 'label' => '3 Bedroom', 'enabled' => true, 'order' => 40, 'recommended_movers' => 3, 'fixed_fee' => 0 ),
                '2000' => array( 'label' => '4+ Bedroom / Office', 'enabled' => true, 'order' => 50, 'recommended_movers' => 4, 'fixed_fee' => 0 ),
            ),
            'long_distance' => array( 'threshold_km' => 100, 'rate_per_km' => 2.4 ),
            'early_booking' => array( 'enabled' => false, 'minimum_weeks' => 3, 'type' => 'percent', 'value' => 5 ),
            'tax_enabled' => true,
        );
    }

    public static function sanitize( $raw ) {
        $defaults = self::defaults();
        $legacy_json = is_string( $raw );
        if ( $legacy_json ) {
            $decoded = json_decode( wp_unslash( $raw ), true );
        } else {
            $decoded = $raw;
        }
        if ( ! is_array( $decoded ) ) { return $defaults; }
        // New structured JSON includes labels/enabled/order; only older JSON needs default-key merging.
        if ( $legacy_json ) {
            foreach ( array( 'move_types', 'space_sizes' ) as $group ) {
                if ( empty( $decoded[ $group ] ) || ! is_array( $decoded[ $group ] ) ) { continue; }
                foreach ( $decoded[ $group ] as $option ) {
                    if ( is_array( $option ) && ( isset( $option['label'] ) || isset( $option['enabled'] ) || isset( $option['order'] ) ) ) {
                        $legacy_json = false;
                        break 2;
                    }
                }
            }
        }
        $out = $defaults;

        foreach ( array( 'move_types', 'space_sizes' ) as $group ) {
            if ( ! isset( $decoded[ $group ] ) || ! is_array( $decoded[ $group ] ) ) { continue; }
            $fallbacks = $defaults[ $group ];
            $items = $legacy_json ? $fallbacks : array();
            $seen = array();
            foreach ( $decoded[ $group ] as $raw_key => $raw_item ) {
                if ( ! is_array( $raw_item ) ) { continue; }
                $key = isset( $raw_item['key'] ) ? sanitize_key( $raw_item['key'] ) : sanitize_key( (string) $raw_key );
                if ( 'space_sizes' === $group ) {
                    if ( ! ctype_digit( $key ) || strlen( $key ) > 6 || (int) $key < 1 || (int) $key > 100000 ) { continue; }
                    $key = (string) absint( $key );
                }
                if ( '' === $key || isset( $seen[ $key ] ) ) { continue; }
                if ( count( $seen ) >= 50 ) { break; }
                $seen[ $key ] = true;
                $fallback = isset( $fallbacks[ $key ] ) ? $fallbacks[ $key ] : array();
                $label = isset( $raw_item['label'] ) ? sanitize_text_field( $raw_item['label'] ) : ( isset( $fallback['label'] ) ? $fallback['label'] : $key );
                if ( '' === $label ) { continue; }
                $item = array(
                    'label' => $label,
                    'enabled' => isset( $raw_item['enabled'] ) ? (bool) $raw_item['enabled'] : ( isset( $fallback['enabled'] ) ? (bool) $fallback['enabled'] : true ),
                    'order' => isset( $raw_item['order'] ) ? min( 9999, max( 0, absint( $raw_item['order'] ) ) ) : ( isset( $fallback['order'] ) ? $fallback['order'] : ( count( $items ) + 1 ) * 10 ),
                );
                if ( 'move_types' === $group ) {
                    $item['multiplier'] = isset( $raw_item['multiplier'] ) ? min( 10, max( 0, (float) $raw_item['multiplier'] ) ) : ( isset( $fallback['multiplier'] ) ? $fallback['multiplier'] : 1 );
                    $item['fixed_fee'] = isset( $raw_item['fixed_fee'] ) ? max( 0, (float) $raw_item['fixed_fee'] ) : 0;
                } else {
                    $item['recommended_movers'] = isset( $raw_item['recommended_movers'] ) ? min( 20, max( 1, absint( $raw_item['recommended_movers'] ) ) ) : ( isset( $fallback['recommended_movers'] ) ? $fallback['recommended_movers'] : 2 );
                    $item['fixed_fee'] = isset( $raw_item['fixed_fee'] ) ? max( 0, (float) $raw_item['fixed_fee'] ) : 0;
                }
                $items[ $key ] = $item;
            }
            // Merge legacy saved pricing rules with the new editor so existing sites retain all built-in choices.
            if ( empty( $items ) ) { $items = $fallbacks; }
            $out[ $group ] = $items;
        }

        if ( isset( $decoded['long_distance'] ) && is_array( $decoded['long_distance'] ) ) {
            $rule = $decoded['long_distance'];
            $out['long_distance'] = array(
                'threshold_km' => isset( $rule['threshold_km'] ) ? min( 5000, max( 0, (float) $rule['threshold_km'] ) ) : $defaults['long_distance']['threshold_km'],
                'rate_per_km' => isset( $rule['rate_per_km'] ) ? max( 0, (float) $rule['rate_per_km'] ) : $defaults['long_distance']['rate_per_km'],
            );
        }
        if ( isset( $decoded['early_booking'] ) && is_array( $decoded['early_booking'] ) ) {
            $rule = $decoded['early_booking'];
            $out['early_booking'] = array(
                'enabled' => ! empty( $rule['enabled'] ),
                'minimum_weeks' => isset( $rule['minimum_weeks'] ) ? min( 52, max( 1, absint( $rule['minimum_weeks'] ) ) ) : 3,
                'type' => isset( $rule['type'] ) && 'fixed' === $rule['type'] ? 'fixed' : 'percent',
                'value' => isset( $rule['value'] ) ? max( 0, (float) $rule['value'] ) : 5,
            );
        }
        $out['tax_enabled'] = isset( $decoded['tax_enabled'] ) ? (bool) $decoded['tax_enabled'] : true;
        foreach ( array( 'move_types', 'space_sizes' ) as $group ) {
            $has_enabled = false;
            foreach ( $out[ $group ] as $item ) { if ( ! empty( $item['enabled'] ) ) { $has_enabled = true; break; } }
            if ( ! $has_enabled ) {
                $first = array_key_first( $out[ $group ] );
                if ( null !== $first ) { $out[ $group ][ $first ]['enabled'] = true; }
            }
        }
        return $out;
    }

    public static function ordered_options( $items ) {
        uasort( $items, static function ( $a, $b ) {
            $order = (int) $a['order'] <=> (int) $b['order'];
            return 0 !== $order ? $order : strcasecmp( (string) $a['label'], (string) $b['label'] );
        } );
        return array_filter( $items, static function ( $item ) { return ! empty( $item['enabled'] ); } );
    }

    public static function calculate( $settings, $input ) {
        $rules = self::sanitize( isset( $settings['pricing_rules'] ) ? $settings['pricing_rules'] : null );
        $move_options = self::ordered_options( $rules['move_types'] );
        $size_options = self::ordered_options( $rules['space_sizes'] );
        $move_type = isset( $input['move_type'] ) ? sanitize_key( $input['move_type'] ) : '';
        $space_size = isset( $input['space_size'] ) ? (string) absint( $input['space_size'] ) : '';
        if ( ! isset( $move_options[ $move_type ] ) ) { $move_type = (string) array_key_first( $move_options ); }
        if ( ! isset( $size_options[ $space_size ] ) ) { $space_size = (string) array_key_first( $size_options ); }
        $distance = isset( $input['distance'] ) ? min( 5000, max( 0, (float) $input['distance'] ) ) : 0;
        $stairs = ( isset( $input['stairs_from'] ) ? min( 100, max( 0, absint( $input['stairs_from'] ) ) ) : 0 )
            + ( isset( $input['stairs_to'] ) ? min( 100, max( 0, absint( $input['stairs_to'] ) ) ) : 0 );
        $movers = isset( $input['movers'] ) ? min( 20, max( 1, absint( $input['movers'] ) ) ) : 2;
        $base = (float) $settings['base_fee'] + (float) $size_options[ $space_size ]['fixed_fee'];
        $distance_rate = $distance > (float) $rules['long_distance']['threshold_km']
            ? (float) $rules['long_distance']['rate_per_km']
            : (float) $settings['rate_per_km'];
        $extra = ( $distance * $distance_rate )
            + ( $stairs * (float) $settings['stair_fee'] )
            + ( $movers * (float) $settings['mover_fee'] );
        $selected = isset( $input['addons'] ) && is_array( $input['addons'] ) ? array_map( 'sanitize_key', $input['addons'] ) : array();
        foreach ( self::get_addons_placeholder( $settings ) as $addon ) {
            if ( in_array( $addon['key'], $selected, true ) ) { $extra += $addon['price']; }
        }
        $move_rule = $move_options[ $move_type ];
        $before_discount = ( ( $base + $extra ) * (float) $move_rule['multiplier'] ) + (float) $move_rule['fixed_fee'];
        $discount = 0;
        $date = isset( $input['move_date'] ) ? sanitize_text_field( $input['move_date'] ) : '';
        $date_object = DateTime::createFromFormat( '!Y-m-d', $date );
        $date_errors = DateTime::getLastErrors();
        $valid_date = $date_object && ( false === $date_errors || ( 0 === $date_errors['warning_count'] && 0 === $date_errors['error_count'] ) ) && $date_object->format( 'Y-m-d' ) === $date;
        $early = $rules['early_booking'];
        if ( $early['enabled'] && $valid_date ) {
            $today = new DateTime( 'today', wp_timezone() );
            $move_day = new DateTime( $date, wp_timezone() );
            $days = (int) $today->diff( $move_day )->format( '%r%a' );
            if ( $days >= ( 7 * (int) $early['minimum_weeks'] ) ) {
                $discount = 'fixed' === $early['type']
                    ? min( $before_discount, (float) $early['value'] )
                    : min( $before_discount, $before_discount * min( 100, (float) $early['value'] ) / 100 );
            }
        }
        $subtotal = max( 0, $before_discount - $discount );
        $tax = ! empty( $rules['tax_enabled'] ) ? $subtotal * ( (float) $settings['tax_percent'] / 100 ) : 0;
        return array(
            'base_raw' => round( $base, 2 ),
            'extra_raw' => round( $extra, 2 ),
            'adjustment_raw' => round( $before_discount - ( $base + $extra ), 2 ),
            'discount_raw' => round( $discount, 2 ),
            'subtotal_raw' => round( $subtotal, 2 ),
            'tax_raw' => round( $tax, 2 ),
            'total_raw' => round( $subtotal + $tax, 2 ),
            'distance_rate' => $distance_rate,
            'is_long_distance' => $distance > (float) $rules['long_distance']['threshold_km'],
        );
    }

    private static function get_addons_placeholder( $settings ) {
        $items = array();
        foreach ( preg_split( '/\r\n|\r|\n/', isset( $settings['addons'] ) ? $settings['addons'] : '' ) as $line ) {
            $parts = array_map( 'trim', explode( '|', $line ) );
            if ( count( $parts ) >= 3 && '' !== $parts[0] ) {
                $items[] = array( 'key' => sanitize_key( $parts[0] ), 'price' => max( 0, (float) $parts[2] ) );
            }
        }
        return $items;
    }
}
