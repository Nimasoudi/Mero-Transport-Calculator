<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Server-side adapter for the HeiGIT openrouteservice Directions API.
 * Coordinates are accepted from the browser; the API key remains server-side.
 */
final class Mero_TC_Maps {
    public static function get_route( $origin_lat, $origin_lng, $destination_lat, $destination_lng, $settings ) {
        $origin_lat = self::coordinate( $origin_lat, -90, 90 );
        $origin_lng = self::coordinate( $origin_lng, -180, 180 );
        $destination_lat = self::coordinate( $destination_lat, -90, 90 );
        $destination_lng = self::coordinate( $destination_lng, -180, 180 );

        if ( false === $origin_lat || false === $origin_lng || false === $destination_lat || false === $destination_lng ) {
            return new WP_Error( 'mero_tc_route_points_required', __( 'Select both pickup and destination points on the map, or enter distance manually.', 'mero-transport-calculator' ) );
        }
        if ( empty( $settings['leaflet_maps_enabled'] ) || empty( $settings['heigit_api_key'] ) ) {
            return new WP_Error( 'mero_tc_routes_not_configured', __( 'Map routing is not configured. Please use manual distance or contact the site administrator.', 'mero-transport-calculator' ) );
        }

        $coordinates = array( array( $origin_lng, $origin_lat ), array( $destination_lng, $destination_lat ) );
        $cache_key = 'mero_tc_heigit_route_' . md5( wp_json_encode( $coordinates ) );
        $cached = get_transient( $cache_key );
        if ( is_array( $cached ) ) { return $cached; }

        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $rate_key = 'mero_tc_route_rate_' . md5( $ip );
        $requests = (int) get_transient( $rate_key );
        if ( $requests >= 30 ) {
            return new WP_Error( 'mero_tc_route_rate_limited', __( 'Too many route requests. Please wait a while or use manual distance.', 'mero-transport-calculator' ) );
        }
        set_transient( $rate_key, $requests + 1, HOUR_IN_SECONDS );

        $response = wp_remote_post( 'https://api.heigit.org/openrouteservice/v2/directions/driving-car/geojson', array(
            'timeout' => 18,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => $settings['heigit_api_key'],
            ),
            'body' => wp_json_encode( array( 'coordinates' => $coordinates ) ),
        ) );

        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'mero_tc_routes_request_failed', __( 'The routing service could not be reached. Please try again or enter distance manually.', 'mero-transport-calculator' ) );
        }

        $status = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( 200 !== $status || empty( $data['features'][0]['properties']['summary']['distance'] ) || empty( $data['features'][0]['geometry']['coordinates'] ) ) {
            return new WP_Error( 'mero_tc_routes_no_result', __( 'No driving route was found for these points. Select points on connected roads or enter distance manually.', 'mero-transport-calculator' ) );
        }

        $summary = $data['features'][0]['properties']['summary'];
        $geometry = $data['features'][0]['geometry']['coordinates'];
        $distance_meters = (float) $summary['distance'];
        $duration = isset( $summary['duration'] ) ? (int) $summary['duration'] : 0;
        $geometry = array_slice( array_map( static function ( $point ) {
            return array( (float) $point[0], (float) $point[1] );
        }, $geometry ), 0, 3000 );

        $result = array(
            'distance_km' => round( $distance_meters / 1000, 1 ),
            'duration_seconds' => $duration,
            'duration_text' => $duration ? human_time_diff( time(), time() + $duration ) : '',
            'geometry' => $geometry,
        );
        set_transient( $cache_key, $result, 10 * MINUTE_IN_SECONDS );
        return $result;
    }

    private static function coordinate( $value, $minimum, $maximum ) {
        if ( ! is_numeric( $value ) ) { return false; }
        $value = (float) $value;
        return ( $value < $minimum || $value > $maximum ) ? false : round( $value, 6 );
    }
}
