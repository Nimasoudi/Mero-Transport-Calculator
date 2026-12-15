<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/** Secure server-side adapter for Google Routes API. */
final class Mero_TC_Maps {
    public static function get_route( $origin, $destination, $settings ) {
        $origin = sanitize_text_field( $origin );
        $destination = sanitize_text_field( $destination );
        if ( '' === $origin || '' === $destination ) {
            return new WP_Error( 'mero_tc_route_addresses_required', __( 'Please enter both pickup and destination addresses.', 'mero-transport-calculator' ) );
        }
        if ( empty( $settings['google_maps_enabled'] ) || empty( $settings['google_routes_server_key'] ) ) {
            return new WP_Error( 'mero_tc_routes_not_configured', __( 'Google route calculation is not configured. Please use manual distance or contact the site administrator.', 'mero-transport-calculator' ) );
        }
        $cache_key = 'mero_tc_route_' . md5( strtolower( $origin . '|' . $destination ) );
        $cached = get_transient( $cache_key );
        if ( is_array( $cached ) ) { return $cached; }
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $rate_key = 'mero_tc_route_rate_' . md5( $ip );
        $requests = (int) get_transient( $rate_key );
        if ( $requests >= 30 ) {
            return new WP_Error( 'mero_tc_route_rate_limited', __( 'Too many route requests. Please wait a while or use manual distance.', 'mero-transport-calculator' ) );
        }
        set_transient( $rate_key, $requests + 1, HOUR_IN_SECONDS );
        $response = wp_remote_post( 'https://routes.googleapis.com/directions/v2:computeRoutes', array(
            'timeout' => 15,
            'headers' => array(
                'Content-Type' => 'application/json',
                'X-Goog-Api-Key' => $settings['google_routes_server_key'],
                'X-Goog-FieldMask' => 'routes.distanceMeters,routes.duration,routes.polyline.encodedPolyline',
            ),
            'body' => wp_json_encode( array(
                'origin' => array( 'address' => $origin ),
                'destination' => array( 'address' => $destination ),
                'travelMode' => 'DRIVE',
                'routingPreference' => 'TRAFFIC_UNAWARE',
                'computeAlternativeRoutes' => false,
                'languageCode' => str_replace( '_', '-', determine_locale() ),
                'units' => 'METRIC',
            ) ),
        ) );
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'mero_tc_routes_request_failed', __( 'Google Maps could not be reached. Please try again or enter distance manually.', 'mero-transport-calculator' ) );
        }
        $status = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( 200 !== $status || empty( $data['routes'][0]['distanceMeters'] ) ) {
            return new WP_Error( 'mero_tc_routes_no_result', __( 'No driving route was found for these addresses. Check the addresses or enter distance manually.', 'mero-transport-calculator' ) );
        }
        $meters = absint( $data['routes'][0]['distanceMeters'] );
        $duration = isset( $data['routes'][0]['duration'] ) ? absint( rtrim( $data['routes'][0]['duration'], 's' ) ) : 0;
        $result = array(
            'distance_km' => round( $meters / 1000, 1 ),
            'duration_seconds' => $duration,
            'duration_text' => $duration ? human_time_diff( time(), time() + $duration ) : '',
            'encoded_polyline' => isset( $data['routes'][0]['polyline']['encodedPolyline'] ) ? sanitize_text_field( $data['routes'][0]['polyline']['encodedPolyline'] ) : '',
        );
        set_transient( $cache_key, $result, 10 * MINUTE_IN_SECONDS );
        return $result;
    }
}