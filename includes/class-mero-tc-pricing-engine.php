<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Server-side pricing rules for Mero Transport Calculator.
 *
 * Rules are stored per pricing profile as validated JSON. The browser never
 * supplies prices or multipliers; only selection keys and numeric quantities.
 */
final class Mero_TC_Pricing_Engine {
    public static function defaults() {
        return array(
            'move_types' => array(
                'residential' => array( 'multiplier' => 1, 'fixed_fee' => 0 ),
                'commercial' => array( 'multiplier' => 1.15, 'fixed_fee' => 0 ),
                'long_distance' => array( 'multiplier' => 1, 'fixed_fee' => 0 ),
                'packing_only' => array( 'multiplier' => 0.65, 'fixed_fee' => 0 ),
                'storage' => array( 'multiplier' => 1, 'fixed_fee' => 0 ),
                'specialty' => array( 'multiplier' => 1.2, 'fixed_fee' => 0 ),
            ),
            'space_sizes' => array(
                '350' => array( 'recommended_movers' => 2, 'fixed_fee' => 0 ),
                '600' => array( 'recommended_movers' => 2, 'fixed_fee' => 0 ),
                '900' => array( 'recommended_movers' => 3, 'fixed_fee' => 0 ),
                '1400' => array( 'recommended_movers' => 3, 'fixed_fee' => 0 ),
                '2000' => array( 'recommended_movers' => 4, 'fixed_fee' => 0 ),
            ),
            'long_distance' => array( 'threshold_km' => 100, 'rate_per_km' => 2.4 ),
            'early_booking' => array( 'enabled' => false, 'minimum_weeks' => 3, 'type' => 'percent', 'value' => 5 ),
            'tax_enabled' => true,
        );
    }

    public static function sanitize( $raw ) {
        $defaults = self::defaults();
        if ( is_string( $raw ) ) {
            $decoded = json_decode( wp_unslash( $raw ), true );
        } else {
            $decoded = $raw;
        }
        if ( ! is_array( $decoded ) ) { return $defaults; }

        $out = $defaults;
        if ( isset( $decoded['move_types'] ) && is_array( $decoded['move_types'] ) ) {
            foreach ( $defaults['move_types'] as $key => $fallback ) {
                if ( ! isset( $decoded['move_types'][ $key ] ) || ! is_array( $decoded['move_types'][ $key ] ) ) { continue; }
                $rule = $decoded['move_types'][ $key ];
                $out['move_types'][ $key ] = array(
                    'multiplier' => isset( $rule['multiplier'] ) ? min( 10, max( 0, (float) $rule['multiplier'] ) ) : $fallback['multiplier'],
                    'fixed_fee' => isset( $rule['fixed_fee'] ) ? max( 0, (float) $rule['fixed_fee'] ) : 0,
                );
            }
        }
        if ( isset( $decoded['space_sizes'] ) && is_array( $decoded['space_sizes'] ) ) {
            foreach ( $defaults['space_sizes'] as $key => $fallback ) {
                if ( ! isset( $decoded['space_sizes'][ $key ] ) || ! is_array( $decoded['space_sizes'][ $key ] ) ) { continue; }
                $rule = $decoded['space_sizes'][ $key ];
                $out['space_sizes'][ $key ] = array(
                    'recommended_movers' => isset( $rule['recommended_movers'] ) ? min( 20, max( 1, absint( $rule['recommended_movers'] ) ) ) : $fallback['recommended_movers'],
                    'fixed_fee' => isset( $rule['fixed_fee'] ) ? max( 0, (float) $rule['fixed_fee'] ) : 0,
                );
            }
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
        return $out;
    }

    public static function calculate( $settings, $input ) {
        $rules = self::sanitize( isset( $settings['pricing_rules'] ) ? $settings['pricing_rules'] : null );
        $move_type = isset( $input['move_type'] ) ? sanitize_key( $input['move_type'] ) : 'residential';
        $space_size = isset( $input['space_size'] ) ? (string) absint( $input['space_size'] ) : '350';
        if ( ! isset( $rules['move_types'][ $move_type ] ) ) { $move_type = 'residential'; }
        if ( ! isset( $rules['space_sizes'][ $space_size ] ) ) { $space_size = '350'; }

        $distance = isset( $input['distance'] ) ? min( 5000, max( 0, (float) $input['distance'] ) ) : 0;
        $stairs = ( isset( $input['stairs_from'] ) ? min( 100, max( 0, absint( $input['stairs_from'] ) ) ) : 0 )
            + ( isset( $input['stairs_to'] ) ? min( 100, max( 0, absint( $input['stairs_to'] ) ) ) : 0 );
        $movers = isset( $input['movers'] ) ? min( 20, max( 1, absint( $input['movers'] ) ) ) : 2;
        $base = (float) $settings['base_fee'] + (float) $rules['space_sizes'][ $space_size ]['fixed_fee'];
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

        $move_rule = $rules['move_types'][ $move_type ];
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
