<?php
/**
 * Integration tests for the Google Routes API adapter.
 *
 * External Google requests are intercepted with WordPress' HTTP API filter;
 * no live Google credentials or network access are required.
 */
class Mero_TC_Google_Maps_Integration_Test extends WP_UnitTestCase {

    private $http_filter;
    private $http_calls = array();
    private $origin = 'Hamburg, Germany';
    private $destination = 'Berlin, Germany';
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
                'google_maps_enabled' => 1,
                'google_routes_server_key' => 'server-test-key-not-for-browser',
            ),
            $overrides
        );
    }

    private function mock_http_response( $response ) {
        $this->http_filter = function ( $preempt, $args, $url ) use ( $response ) {
            $this->http_calls[] = array(
                'url' => $url,
                'args' => $args,
            );
            return $response;
        };
        add_filter( 'pre_http_request', $this->http_filter, 10, 3 );
    }

    private function google_response( $code, $body ) {
        return array(
            'headers' => array(),
            'body' => wp_json_encode( $body ),
            'response' => array(
                'code' => $code,
                'message' => 200 === $code ? 'OK' : 'Google API error',
            ),
            'cookies' => array(),
            'filename' => null,
        );
    }

    private function clear_route_transients() {
        delete_transient( 'mero_tc_route_' . md5( strtolower( $this->origin . '|' . $this->destination ) ) );
        delete_transient( 'mero_tc_route_' . md5( strtolower( 'Hamburg|Berlin' ) ) );
    }

    public function test_empty_addresses_are_rejected_without_calling_google() {
        $route = Mero_TC_Maps::get_route( '', $this->destination, $this->settings() );

        $this->assertWPError( $route );
        $this->assertSame( 'mero_tc_route_addresses_required', $route->get_error_code() );
        $this->assertCount( 0, $this->http_calls );
    }

    public function test_route_service_requires_enabled_maps_and_server_key() {
        $disabled = Mero_TC_Maps::get_route( $this->origin, $this->destination, $this->settings( array( 'google_maps_enabled' => 0 ) ) );
        $missing_key = Mero_TC_Maps::get_route( $this->origin, $this->destination, $this->settings( array( 'google_routes_server_key' => '' ) ) );

        $this->assertWPError( $disabled );
        $this->assertSame( 'mero_tc_routes_not_configured', $disabled->get_error_code() );
        $this->assertWPError( $missing_key );
        $this->assertSame( 'mero_tc_routes_not_configured', $missing_key->get_error_code() );
        $this->assertCount( 0, $this->http_calls );
    }

    public function test_successful_google_response_is_normalized_and_cached() {
        $this->mock_http_response( $this->google_response( 200, array(
            'routes' => array(
                array(
                    'distanceMeters' => 12345,
                    'duration' => '1800s',
                    'polyline' => array( 'encodedPolyline' => 'encoded-test-polyline' ),
                ),
            ),
        ) ) );

        $route = Mero_TC_Maps::get_route( $this->origin, $this->destination, $this->settings() );

        $this->assertIsArray( $route );
        $this->assertSame( 12.3, $route['distance_km'] );
        $this->assertSame( 1800, $route['duration_seconds'] );
        $this->assertNotEmpty( $route['duration_text'] );
        $this->assertSame( 'encoded-test-polyline', $route['encoded_polyline'] );
        $this->assertCount( 1, $this->http_calls );

        $call = $this->http_calls[0];
        $this->assertSame( 'https://routes.googleapis.com/directions/v2:computeRoutes', $call['url'] );
        $this->assertSame( 'POST', $call['args']['method'] ?? 'POST' );
        $this->assertSame( 'server-test-key-not-for-browser', $call['args']['headers']['X-Goog-Api-Key'] );
        $this->assertSame( 'routes.distanceMeters,routes.duration,routes.polyline.encodedPolyline', $call['args']['headers']['X-Goog-FieldMask'] );

        $request_body = json_decode( $call['args']['body'], true );
        $this->assertSame( $this->origin, $request_body['origin']['address'] );
        $this->assertSame( $this->destination, $request_body['destination']['address'] );
        $this->assertSame( 'DRIVE', $request_body['travelMode'] );
        $this->assertSame( 'METRIC', $request_body['units'] );
        $this->assertFalse( $request_body['computeAlternativeRoutes'] );

        $cached = Mero_TC_Maps::get_route( $this->origin, $this->destination, $this->settings() );
        $this->assertSame( $route, $cached );
        $this->assertCount( 1, $this->http_calls, 'A repeated address pair should use the transient cache.' );
    }

    public function test_remote_transport_failure_returns_a_wordpress_error() {
        $this->mock_http_response( new WP_Error( 'http_request_failed', 'Connection refused' ) );

        $route = Mero_TC_Maps::get_route( $this->origin, $this->destination, $this->settings() );

        $this->assertWPError( $route );
        $this->assertSame( 'mero_tc_routes_request_failed', $route->get_error_code() );
        $this->assertCount( 1, $this->http_calls );
    }

    public function test_google_error_and_empty_route_payload_are_rejected() {
        $this->mock_http_response( $this->google_response( 403, array( 'error' => array( 'message' => 'API key rejected' ) ) ) );
        $api_error = Mero_TC_Maps::get_route( $this->origin, $this->destination, $this->settings() );

        $this->assertWPError( $api_error );
        $this->assertSame( 'mero_tc_routes_no_result', $api_error->get_error_code() );

        remove_filter( 'pre_http_request', $this->http_filter, 10 );
        $this->http_filter = null;
        $this->clear_route_transients();
        $this->http_calls = array();

        $this->mock_http_response( $this->google_response( 200, array( 'routes' => array() ) ) );
        $empty_route = Mero_TC_Maps::get_route( $this->origin, $this->destination, $this->settings() );

        $this->assertWPError( $empty_route );
        $this->assertSame( 'mero_tc_routes_no_result', $empty_route->get_error_code() );
    }

    public function test_rate_limit_blocks_requests_before_external_http_call() {
        $_SERVER['REMOTE_ADDR'] = '192.0.2.77';
        $rate_key = 'mero_tc_route_rate_' . md5( '192.0.2.77' );
        set_transient( $rate_key, 30, HOUR_IN_SECONDS );
        $this->mock_http_response( $this->google_response( 200, array() ) );

        $route = Mero_TC_Maps::get_route( $this->origin, $this->destination, $this->settings() );

        $this->assertWPError( $route );
        $this->assertSame( 'mero_tc_route_rate_limited', $route->get_error_code() );
        $this->assertCount( 0, $this->http_calls );
        delete_transient( $rate_key );
    }

    public function test_address_input_is_sanitized_before_google_request() {
        $this->mock_http_response( $this->google_response( 200, array(
            'routes' => array(
                array(
                    'distanceMeters' => 1000,
                    'duration' => '60s',
                ),
            ),
        ) ) );

        $route = Mero_TC_Maps::get_route( '<b>Hamburg</b>', '<i>Berlin</i>', $this->settings() );

        $this->assertIsArray( $route );
        $request_body = json_decode( $this->http_calls[0]['args']['body'], true );
        $this->assertSame( 'Hamburg', $request_body['origin']['address'] );
        $this->assertSame( 'Berlin', $request_body['destination']['address'] );
    }

    public function test_frontend_localization_exposes_browser_key_but_never_server_key() {
        $settings = array_merge(
            Mero_TC_Core::defaults(),
            array(
                'google_maps_enabled' => 1,
                'google_maps_browser_key' => 'browser-restricted-test-key',
                'google_routes_server_key' => 'server-secret-test-key',
            )
        );
        update_option( Mero_TC_Core::OPTION, $settings );

        Mero_TC_Core::instance()->register_assets();
        $localized = wp_scripts()->get_data( 'mero-tc-front', 'data' );

        $this->assertIsString( $localized );
        $this->assertStringContainsString( 'browser-restricted-test-key', $localized );
        $this->assertStringNotContainsString( 'server-secret-test-key', $localized );
    }

    public function test_shortcode_renders_map_mode_only_when_both_keys_are_configured() {
        $settings = array_merge(
            Mero_TC_Core::defaults(),
            array(
                'google_maps_enabled' => 1,
                'google_maps_browser_key' => 'browser-restricted-test-key',
                'google_routes_server_key' => 'server-secret-test-key',
            )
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
