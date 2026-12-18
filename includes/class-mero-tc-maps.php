<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Multi-provider server-side road routing adapter.
 * Provider credentials are never sent to the browser.
 */
final class Mero_TC_Maps {
    private static function provider_order( $settings ) {
        $allowed = array( 'osrm', 'heigit', 'graphhopper', 'valhalla' );
        $raw = isset( $settings['routing_priority'] ) ? explode( ',', (string) $settings['routing_priority'] ) : $allowed;
        $order = array();
        foreach ( $raw as $provider ) {
            $provider = sanitize_key( trim( $provider ) );
            if ( in_array( $provider, $allowed, true ) && ! in_array( $provider, $order, true ) ) { $order[] = $provider; }
        }
        foreach ( $allowed as $provider ) { if ( ! in_array( $provider, $order, true ) ) { $order[] = $provider; } }
        $preferred = isset( $settings['routing_default'] ) ? sanitize_key( $settings['routing_default'] ) : 'osrm';
        if ( in_array( $preferred, $order, true ) ) { $order = array_values( array_unique( array_merge( array( $preferred ), $order ) ) ); }
        return $order;
    }

    private static function enabled( $provider, $settings ) {
        $enabled = isset( $settings['routing_enabled_services'] ) && is_array( $settings['routing_enabled_services'] ) ? $settings['routing_enabled_services'] : array( 'osrm' => 1, 'heigit' => 1 );
        return ! empty( $enabled[ $provider ] );
    }

    public static function get_route( $origin_lat, $origin_lng, $destination_lat, $destination_lng, $settings ) {
        $origin_lat = self::coordinate( $origin_lat, -90, 90 );
        $origin_lng = self::coordinate( $origin_lng, -180, 180 );
        $destination_lat = self::coordinate( $destination_lat, -90, 90 );
        $destination_lng = self::coordinate( $destination_lng, -180, 180 );
        if ( false === $origin_lat || false === $origin_lng || false === $destination_lat || false === $destination_lng ) {
            return new WP_Error( 'mero_tc_route_points_required', __( 'Select both pickup and destination points on the map, or enter distance manually.', 'mero-transport-calculator' ) );
        }
        if ( empty( $settings['leaflet_maps_enabled'] ) ) {
            return new WP_Error( 'mero_tc_routes_not_configured', __( 'Map selection is disabled. Please enter distance manually or contact the site administrator.', 'mero-transport-calculator' ) );
        }

        $coordinates = array( array( $origin_lng, $origin_lat ), array( $destination_lng, $destination_lat ) );
        $cache_key = 'mero_tc_multi_route_' . md5( wp_json_encode( array(
            $coordinates, self::provider_order( $settings ), $settings['routing_enabled_services'] ?? array(),
            $settings['osrm_endpoint'] ?? '', $settings['heigit_endpoint'] ?? '', $settings['graphhopper_endpoint'] ?? '', $settings['valhalla_endpoint'] ?? '',
            $settings['heigit_api_key'] ?? '', $settings['graphhopper_api_key'] ?? '',
        ) ) );
        $cached = get_transient( $cache_key );
        if ( is_array( $cached ) ) { return $cached; }

        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $rate_key = 'mero_tc_route_rate_' . md5( $ip );
        $requests = (int) get_transient( $rate_key );
        if ( $requests >= 30 ) {
            return new WP_Error( 'mero_tc_route_rate_limited', __( 'Too many route requests. Please wait a while or use manual distance.', 'mero-transport-calculator' ) );
        }
        set_transient( $rate_key, $requests + 1, HOUR_IN_SECONDS );

        $attempted = array();
        foreach ( self::provider_order( $settings ) as $provider ) {
            if ( ! self::enabled( $provider, $settings ) ) { continue; }
            if ( ( 'heigit' === $provider && empty( $settings['heigit_api_key'] ) ) || ( 'graphhopper' === $provider && empty( $settings['graphhopper_api_key'] ) ) ) { continue; }
            $attempted[] = $provider;
            $route = self::request_provider( $provider, $origin_lat, $origin_lng, $destination_lat, $destination_lng, $settings );
            if ( is_array( $route ) ) {
                $route['provider'] = $provider;
                $route['provider_label'] = self::provider_label( $provider );
                set_transient( $cache_key, $route, 10 * MINUTE_IN_SECONDS );
                return $route;
            }
        }
        $message = empty( $attempted )
            ? __( 'No routing service is enabled and configured. Please use manual distance.', 'mero-transport-calculator' )
            : __( 'All configured routing services are currently unavailable. Please try again or enter distance manually.', 'mero-transport-calculator' );
        return new WP_Error( 'mero_tc_routes_unavailable', $message );
    }

    public static function test_services( $settings ) {
        $origin = array( 52.5200, 13.4050 );
        $destination = array( 52.5170, 13.3889 );
        $results = array();
        foreach ( self::provider_order( $settings ) as $provider ) {
            if ( ! self::enabled( $provider, $settings ) ) {
                $results[ $provider ] = array( 'status' => 'disabled', 'message' => __( 'Disabled', 'mero-transport-calculator' ) );
                continue;
            }
            if ( ( 'heigit' === $provider && empty( $settings['heigit_api_key'] ) ) || ( 'graphhopper' === $provider && empty( $settings['graphhopper_api_key'] ) ) ) {
                $results[ $provider ] = array( 'status' => 'not_configured', 'message' => __( 'API key missing', 'mero-transport-calculator' ) );
                continue;
            }
            $route = self::request_provider( $provider, $origin[0], $origin[1], $destination[0], $destination[1], $settings );
            $results[ $provider ] = is_array( $route )
                ? array( 'status' => 'ok', 'message' => sprintf( __( 'Connected · %s km', 'mero-transport-calculator' ), $route['distance_km'] ) )
                : array( 'status' => 'error', 'message' => __( 'Connection or route test failed', 'mero-transport-calculator' ) );
        }
        return $results;
    }

    private static function provider_label( $provider ) {
        $labels = array( 'osrm' => 'OSRM', 'heigit' => 'HeiGIT / openrouteservice', 'graphhopper' => 'GraphHopper', 'valhalla' => 'Valhalla' );
        return isset( $labels[ $provider ] ) ? $labels[ $provider ] : $provider;
    }

    private static function endpoint( $settings, $key, $default ) {
        $value = isset( $settings[ $key ] ) ? trim( (string) $settings[ $key ] ) : '';
        return '' !== $value ? untrailingslashit( esc_url_raw( $value ) ) : $default;
    }

    private static function request_provider( $provider, $origin_lat, $origin_lng, $destination_lat, $destination_lng, $settings ) {
        $coordinates = array( array( $origin_lng, $origin_lat ), array( $destination_lng, $destination_lat ) );
        $timeout = 7;
        $response = null;
        if ( 'osrm' === $provider ) {
            $endpoint = self::endpoint( $settings, 'osrm_endpoint', 'https://router.project-osrm.org/route/v1/driving' );
            $url = $endpoint . '/' . $origin_lng . ',' . $origin_lat . ';' . $destination_lng . ',' . $destination_lat . '?overview=full&geometries=geojson&steps=false';
            $response = wp_safe_remote_get( $url, array( 'timeout' => $timeout, 'redirection' => 2 ) );
        } elseif ( 'heigit' === $provider ) {
            $url = self::endpoint( $settings, 'heigit_endpoint', 'https://api.heigit.org/openrouteservice/v2/directions/driving-car/geojson' );
            $response = wp_safe_remote_post( $url, array(
                'timeout' => $timeout,
                'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => $settings['heigit_api_key'] ),
                'body' => wp_json_encode( array( 'coordinates' => $coordinates ) ),
            ) );
        } elseif ( 'graphhopper' === $provider ) {
            $url = self::endpoint( $settings, 'graphhopper_endpoint', 'https://graphhopper.com/api/1/route' );
            $query = array( 'vehicle' => 'car', 'points_encoded' => 'false', 'key' => $settings['graphhopper_api_key'] );
            $url .= '?point=' . rawurlencode( $origin_lat . ',' . $origin_lng ) . '&point=' . rawurlencode( $destination_lat . ',' . $destination_lng ) . '&' . http_build_query( $query );
            $response = wp_safe_remote_get( $url, array( 'timeout' => $timeout, 'redirection' => 2 ) );
        } elseif ( 'valhalla' === $provider ) {
            $url = self::endpoint( $settings, 'valhalla_endpoint', 'https://valhalla1.openstreetmap.de/route' );
            $response = wp_safe_remote_post( $url, array(
                'timeout' => $timeout,
                'headers' => array( 'Content-Type' => 'application/json' ),
                'body' => wp_json_encode( array(
                    'locations' => array( array( 'lat' => $origin_lat, 'lon' => $origin_lng ), array( 'lat' => $destination_lat, 'lon' => $destination_lng ) ),
                    'costing' => 'auto', 'format' => 'osrm', 'shape_format' => 'geojson',
                ) ),
            ) );
        }
        if ( ! is_array( $response ) || is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) { return false; }
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $data ) ) { return false; }
        return self::normalize_response( $provider, $data );
    }

    private static function normalize_response( $provider, $data ) {
        $distance = 0; $duration = 0; $geometry = array();
        if ( 'osrm' === $provider ) {
            $route = $data['routes'][0] ?? array();
            $distance = (float) ( $route['distance'] ?? 0 );
            $duration = (int) ( $route['duration'] ?? 0 );
            $geometry = $route['geometry']['coordinates'] ?? array();
        } elseif ( 'heigit' === $provider ) {
            $feature = $data['features'][0] ?? array();
            $summary = $feature['properties']['summary'] ?? array();
            $distance = (float) ( $summary['distance'] ?? 0 );
            $duration = (int) ( $summary['duration'] ?? 0 );
            $geometry = $feature['geometry']['coordinates'] ?? array();
        } elseif ( 'graphhopper' === $provider ) {
            $path = $data['paths'][0] ?? array();
            $distance = (float) ( $path['distance'] ?? 0 );
            $duration = (int) round( (float) ( $path['time'] ?? 0 ) / 1000 );
            $geometry = $path['points']['coordinates'] ?? array();
        } elseif ( 'valhalla' === $provider ) {
            $route = $data['routes'][0] ?? array();
            if ( ! empty( $route ) ) {
                $distance = (float) ( $route['distance'] ?? 0 );
                $duration = (int) ( $route['duration'] ?? 0 );
                $geometry = $route['geometry']['coordinates'] ?? array();
            } else {
                $summary = $data['trip']['summary'] ?? array();
                $distance = (float) ( $summary['length'] ?? 0 ) * 1000;
                $duration = (int) ( $summary['time'] ?? 0 );
                $shape = $data['trip']['legs'][0]['shape'] ?? array();
                if ( is_array( $shape ) && isset( $shape['coordinates'] ) ) { $geometry = $shape['coordinates']; }
                elseif ( is_string( $shape ) ) { $geometry = self::decode_polyline( $shape, 6 ); }
            }
        }
        if ( $distance <= 0 || ! is_array( $geometry ) || empty( $geometry ) ) { return false; }
        $clean = array();
        foreach ( array_slice( $geometry, 0, 3000 ) as $point ) {
            if ( is_array( $point ) && isset( $point[0], $point[1] ) && is_numeric( $point[0] ) && is_numeric( $point[1] ) ) {
                $clean[] = array( (float) $point[0], (float) $point[1] );
            }
        }
        if ( empty( $clean ) ) { return false; }
        return array( 'distance_km' => round( $distance / 1000, 1 ), 'duration_seconds' => $duration, 'duration_text' => $duration ? human_time_diff( time(), time() + $duration ) : '', 'geometry' => $clean );
    }

    private static function decode_polyline( $encoded, $precision = 6 ) {
        $index = 0; $lat = 0; $lng = 0; $coordinates = array(); $factor = pow( 10, $precision ); $length = strlen( $encoded );
        while ( $index < $length && count( $coordinates ) < 3000 ) {
            $values = array();
            for ( $axis = 0; $axis < 2; $axis++ ) {
                $result = 0; $shift = 0;
                do {
                    if ( $index >= $length ) { return $coordinates; }
                    $byte = ord( $encoded[ $index++ ] ) - 63;
                    $result |= ( $byte & 0x1f ) << $shift;
                    $shift += 5;
                } while ( $byte >= 0x20 && $shift < 35 );
                $values[ $axis ] = ( $result & 1 ) ? ~( $result >> 1 ) : ( $result >> 1 );
            }
            $lat += $values[0]; $lng += $values[1];
            $coordinates[] = array( $lng / $factor, $lat / $factor );
        }
        return $coordinates;
    }

    private static function coordinate( $value, $minimum, $maximum ) {
        if ( ! is_numeric( $value ) ) { return false; }
        $value = (float) $value;
        return ( $value < $minimum || $value > $maximum ) ? false : round( $value, 6 );
    }
}
