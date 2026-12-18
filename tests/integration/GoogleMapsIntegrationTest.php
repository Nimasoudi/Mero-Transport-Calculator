<?php
/**
 * Integration tests for Leaflet map selection and the HeiGIT routing adapter.
 *
 * External requests are intercepted with WordPress' HTTP API filter.
 */
class Mero_TC_Google_Maps_Integration_Test extends WP_UnitTestCase {

    private $http_filter;
    private $http_calls = array();
    private $origin = array( 53.5511, 9.9937 );
    private $destination = array( 52.5200, 13.4050 );
    private $original_remote_addr;
    private $original_settings;

    public function set_up() {
        parent::set_up();
        $this->clear_route_transients();
        $this->http_calls = array();
        $this->http_filter = null;
        $this->original_remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : null;
        $this->original_settings = get_option( Mero_TC_Core::OPTION, false );
    }

    public function tear_down() {
        if ( $this->http_filter ) {
            remove_filter( 'pre_http_request', $this->http_filter, 10 );
        }
        $this->clear_route_transients();
        delete_transient( 'mero_tc_route_rate_' . md5( '192.0.2.77' ) );
        if ( false === $this->original_settings ) {
            delete_option( Mero_TC_Core::OPTION );
        } else {
            update_option( Mero_TC_Core::OPTION, $this->original_settings );
        }
        if ( null === $this->original_remote_addr ) {
            unset( $_SERVER['REMOTE_ADDR'] );
        } else {
            $_SERVER['REMOTE_ADDR'] = $this->original_remote_addr;
        }
        parent::tear_down();
    }

    private function settings( $overrides = array() ) {
        return array_merge(
            array(
                'leaflet_maps_enabled' => 1,
                'heigit_api_key' => 'server-test-key-not-for-browser',
                'routing_enabled_services' => array( 'osrm' => 0, 'heigit' => 1, 'graphhopper' => 0, 'valhalla' => 0 ),
                'routing_priority' => 'heigit,osrm,graphhopper,valhalla',
                'routing_default' => 'heigit',
            ),
            $overrides
        );
    }

    private function route_coordinates() {
        return array(
            array( $this->origin[1], $this->origin[0] ),
            array( $this->destination[1], $this->destination[0] ),
        );
    }

    private function clear_route_transients() {
        delete_transient( 'mero_tc_heigit_route_' . md5( wp_json_encode( $this->route_coordinates() ) ) );
        delete_transient( 'mero_tc_multi_route_' . md5( wp_json_encode( array( $this->route_coordinates(), array( 'heigit', 'osrm', 'graphhopper', 'valhalla' ), array( 'osrm' => 0, 'heigit' => 1, 'graphhopper' => 0, 'valhalla' => 0 ), '', '', '', '', 'server-test-key-not-for-browser', '' ) ) ) );
    }

    private function mock_http_response( $response ) {
        $this->http_filter = function ( $preempt, $args, $url ) use ( $response ) {
            $this->http_calls[] = array( 'url' => $url, 'args' => $args );
            return $response;
        };
        add_filter( 'pre_http_request', $this->http_filter, 10, 3 );
    }

    private function heigit_response( $code, $body ) {
        return array(
            'headers' => array(),
            'body' => wp_json_encode( $body ),
            'response' => array( 'code' => $code, 'message' => 200 === $code ? 'OK' : 'Routing API error' ),
            'cookies' => array(),
            'filename' => null,
        );
    }

    private function success_payload() {
        return array(
            'features' => array(
                array(
                    'properties' => array( 'summary' => array( 'distance' => 12345, 'duration' => 1800 ) ),
                    'geometry' => array( 'coordinates' => array( array( 9.9937, 53.5511 ), array( 11.0, 53.8 ), array( 13.405, 52.52 ) ) ),
                ),
            ),
        );
    }

    public function test_invalid_coordinates_are_rejected_without_external_request() {
        $route = Mero_TC_Maps::get_route( '', '9.99', '52.52', '13.40', $this->settings() );

        $this->assertWPError( $route );
        $this->assertSame( 'mero_tc_route_points_required', $route->get_error_code() );
        $this->assertCount( 0, $this->http_calls );
    }

    public function test_route_service_requires_enabled_map_and_server_key() {
        $disabled = Mero_TC_Maps::get_route( $this->origin[0], $this->origin[1], $this->destination[0], $this->destination[1], $this->settings( array( 'leaflet_maps_enabled' => 0 ) ) );
        $missing_key = Mero_TC_Maps::get_route( $this->origin[0], $this->origin[1], $this->destination[0], $this->destination[1], $this->settings( array( 'heigit_api_key' => '', 'routing_enabled_services' => array( 'osrm' => 0, 'heigit' => 1, 'graphhopper' => 0, 'valhalla' => 0 ) ) ) );

        $this->assertWPError( $disabled );
        $this->assertSame( 'mero_tc_routes_not_configured', $disabled->get_error_code() );
        $this->assertWPError( $missing_key );
        $this->assertSame( 'mero_tc_routes_not_configured', $missing_key->get_error_code() );
        $this->assertCount( 0, $this->http_calls );
    }

    public function test_osrm_failure_falls_back_to_heigit() {
        $this->http_filter = function ( $preempt, $args, $url ) {
            $this->http_calls[] = array( 'url' => $url, 'args' => $args );
            if ( false !== strpos( $url, 'router.project-osrm.org' ) ) {
                return array( 'headers' => array(), 'body' => '{}', 'response' => array( 'code' => 503, 'message' => 'Unavailable' ), 'cookies' => array(), 'filename' => null );
            }
            return $this->heigit_response( 200, $this->success_payload() );
        };
        add_filter( 'pre_http_request', $this->http_filter, 10, 3 );
        $settings = $this->settings( array(
            'routing_enabled_services' => array( 'osrm' => 1, 'heigit' => 1, 'graphhopper' => 0, 'valhalla' => 0 ),
            'routing_priority' => 'osrm,heigit,graphhopper,valhalla',
            'routing_default' => 'osrm',
        ) );
        $route = Mero_TC_Maps::get_route( $this->origin[0], $this->origin[1], $this->destination[0], $this->destination[1], $settings );
        $this->assertIsArray( $route );
        $this->assertSame( 'heigit', $route['provider'] );
        $this->assertCount( 2, $this->http_calls );
        $this->assertStringContainsString( 'router.project-osrm.org', $this->http_calls[0]['url'] );
        $this->assertStringContainsString( 'api.heigit.org', $this->http_calls[1]['url'] );
    }

    public function test_successful_heigit_response_is_normalized_and_cached() {
        $this->mock_http_response( $this->heigit_response( 200, $this->success_payload() ) );

        $route = Mero_TC_Maps::get_route( $this->origin[0], $this->origin[1], $this->destination[0], $this->destination[1], $this->settings() );

        $this->assertIsArray( $route );
        $this->assertSame( 12.3, $route['distance_km'] );
        $this->assertSame( 1800, $route['duration_seconds'] );
        $this->assertNotEmpty( $route['duration_text'] );
        $this->assertCount( 3, $route['geometry'] );
        $this->assertCount( 1, $this->http_calls );

        $call = $this->http_calls[0];
        $this->assertSame( 'https://api.heigit.org/openrouteservice/v2/directions/driving-car/geojson', $call['url'] );
        $this->assertSame( 'application/json', $call['args']['headers']['Content-Type'] );
        $this->assertSame( 'server-test-key-not-for-browser', $call['args']['headers']['Authorization'] );
        $request_body = json_decode( $call['args']['body'], true );
        $this->assertSame( $this->route_coordinates(), $request_body['coordinates'] );

        $cached = Mero_TC_Maps::get_route( $this->origin[0], $this->origin[1], $this->destination[0], $this->destination[1], $this->settings() );
        $this->assertSame( $route, $cached );
        $this->assertCount( 1, $this->http_calls, 'A repeated coordinate pair should use the transient cache.' );
    }

    public function test_remote_transport_failure_returns_a_wordpress_error() {
        $this->mock_http_response( new WP_Error( 'http_request_failed', 'Connection refused' ) );

        $route = Mero_TC_Maps::get_route( $this->origin[0], $this->origin[1], $this->destination[0], $this->destination[1], $this->settings() );

        $this->assertWPError( $route );
        $this->assertSame( 'mero_tc_routes_request_failed', $route->get_error_code() );
        $this->assertCount( 1, $this->http_calls );
    }

    public function test_heigit_error_and_empty_route_payload_are_rejected() {
        $this->mock_http_response( $this->heigit_response( 403, array( 'error' => array( 'message' => 'API key rejected' ) ) ) );
        $api_error = Mero_TC_Maps::get_route( $this->origin[0], $this->origin[1], $this->destination[0], $this->destination[1], $this->settings() );

        $this->assertWPError( $api_error );
        $this->assertSame( 'mero_tc_routes_no_result', $api_error->get_error_code() );

        remove_filter( 'pre_http_request', $this->http_filter, 10 );
        $this->http_filter = null;
        $this->clear_route_transients();
        $this->http_calls = array();

        $this->mock_http_response( $this->heigit_response( 200, array( 'features' => array() ) ) );
        $empty_route = Mero_TC_Maps::get_route( $this->origin[0], $this->origin[1], $this->destination[0], $this->destination[1], $this->settings() );

        $this->assertWPError( $empty_route );
        $this->assertSame( 'mero_tc_routes_no_result', $empty_route->get_error_code() );
    }

    public function test_rate_limit_blocks_requests_before_external_http_call() {
        $_SERVER['REMOTE_ADDR'] = '192.0.2.77';
        $rate_key = 'mero_tc_route_rate_' . md5( '192.0.2.77' );
        set_transient( $rate_key, 30, HOUR_IN_SECONDS );
        $this->mock_http_response( $this->heigit_response( 200, array() ) );

        $route = Mero_TC_Maps::get_route( $this->origin[0], $this->origin[1], $this->destination[0], $this->destination[1], $this->settings() );

        $this->assertWPError( $route );
        $this->assertSame( 'mero_tc_route_rate_limited', $route->get_error_code() );
        $this->assertCount( 0, $this->http_calls );
        delete_transient( $rate_key );
    }

    public function test_frontend_localization_never_exposes_server_routing_key() {
        $settings = array_merge(
            Mero_TC_Core::defaults(),
            array( 'leaflet_maps_enabled' => 1, 'heigit_api_key' => 'server-secret-test-key', 'routing_enabled_services' => array( 'osrm' => 0, 'heigit' => 1, 'graphhopper' => 0, 'valhalla' => 0 ) )
        );
        update_option( Mero_TC_Core::OPTION, $settings );

        Mero_TC_Core::instance()->register_assets();
        $localized = wp_scripts()->get_data( 'mero-tc-front', 'data' );

        $this->assertIsString( $localized );
        $this->assertStringContainsString( '"enabled":true', $localized );
        $this->assertStringContainsString( 'tile.openstreetmap.org', $localized );
        $this->assertStringNotContainsString( 'server-secret-test-key', $localized );
    }

    public function test_shortcode_renders_map_mode_when_leaflet_is_enabled_without_a_routing_key() {
        $settings = array_merge(
            Mero_TC_Core::defaults(),
            array( 'leaflet_maps_enabled' => 1, 'heigit_api_key' => '' )
        );
        update_option( Mero_TC_Core::OPTION, $settings );

        $html = do_shortcode( '[mero_transport_calculator]' );

        $this->assertStringContainsString( 'data-mero-map-panel', $html );
        $this->assertStringContainsString( 'data-mero-map ', $html );
        $this->assertMatchesRegularExpression( "/name=\"distance_mode\"\\s+value=\"map\"\\s+checked=(?:'checked'|\"checked\")/", $html );
        $this->assertMatchesRegularExpression( '/<label class="mero-tc__manual-distance"[^>]*\shidden(?:\s|>)/', $html );
        $this->assertStringContainsString( 'name="distance" min="0" max="5000" value="25" step="1"', $html );
        $this->assertStringNotContainsString( 'server-secret-test-key', $html );
    }
}
