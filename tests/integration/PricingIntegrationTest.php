<?php
/**
 * Integration coverage for server-side quote calculation and pricing profiles.
 */
class Mero_TC_Pricing_Integration_Test extends WP_Ajax_UnitTestCase {

    private $original_settings;
    private $original_post;

    public function set_up() {
        parent::set_up();
        $this->original_settings = get_option( Mero_TC_Core::OPTION, false );
        $this->original_post = $_POST;
    }

    public function tear_down() {
        if ( false === $this->original_settings ) {
            delete_option( Mero_TC_Core::OPTION );
        } else {
            update_option( Mero_TC_Core::OPTION, $this->original_settings );
        }
        $_POST = $this->original_post;
        parent::tear_down();
    }

    private function save_settings( $overrides = array() ) {
        update_option( Mero_TC_Core::OPTION, array_merge( Mero_TC_Core::defaults(), $overrides ) );
    }

    private function quote_payload( $profile_id = 'default', $overrides = array() ) {
        return array_merge(
            array(
                'nonce' => wp_create_nonce( 'mero_tc_quote' ),
                'language' => 'en',
                'profile_id' => $profile_id,
                'profile_token' => hash_hmac( 'sha256', (string) $profile_id, wp_salt( 'auth' ) ),
                'move_type' => 'residential',
                'space_size' => '350',
                'distance' => '0',
                'stairs_from' => '0',
                'stairs_to' => '0',
                'movers' => '1',
            ),
            $overrides
        );
    }

    private function request_quote( $payload ) {
        $_POST = $payload;
        try {
            $this->_handleAjax( 'mero_tc_quote' );
        } catch ( WPAjaxDieContinueException $exception ) {
            // Expected: wp_send_json_* terminates the AJAX request through wp_die.
        } catch ( WPAjaxDieStopException $exception ) {
            // Error responses may use the stop variant when an HTTP error status is set.
        }
        return json_decode( $this->_last_response, true );
    }

    public function test_quote_endpoint_calculates_base_distance_stairs_movers_addons_and_tax_from_saved_settings() {
        $this->save_settings( array(
            'base_fee' => 100,
            'rate_per_km' => 2,
            'stair_fee' => 10,
            'mover_fee' => 20,
            'tax_percent' => 10,
            'addons' => "packing|Packing service|50",
        ) );

        $response = $this->request_quote( $this->quote_payload( 'default', array(
            'distance' => '10',
            'stairs_from' => '1',
            'stairs_to' => '2',
            'movers' => '2',
            'addons' => array( 'packing', 'not-configured' ),
            // Client-supplied price fields must never override administrator settings.
            'base_fee' => '0',
            'rate_per_km' => '0',
            'tax_percent' => '0',
        ) ) );

        $this->assertIsArray( $response );
        $this->assertTrue( $response['success'] );
        $this->assertArrayHasKey( 'base', $response['data'] );
        $this->assertArrayHasKey( 'extra', $response['data'] );
        $this->assertArrayHasKey( 'adjustment', $response['data'] );
        $this->assertArrayHasKey( 'discount', $response['data'] );
        $this->assertArrayHasKey( 'subtotal', $response['data'] );
        $this->assertArrayHasKey( 'tax', $response['data'] );
        $this->assertEquals( 264.0, $response['data']['total_raw'] );
        $this->assertFalse( $response['data']['is_long_distance'] );
    }

    public function test_long_distance_rate_is_applied_only_above_the_configured_threshold() {
        $rules = Mero_TC_Pricing_Engine::defaults();
        $rules['long_distance'] = array( 'threshold_km' => 100, 'rate_per_km' => 3 );

        $settings = array(
            'base_fee' => 100,
            'rate_per_km' => 2,
            'stair_fee' => 0,
            'mover_fee' => 0,
            'tax_percent' => 0,
            'pricing_rules' => $rules,
        );

        $at_threshold = Mero_TC_Pricing_Engine::calculate( $settings, array(
            'move_type' => 'residential',
            'space_size' => '350',
            'distance' => 100,
            'movers' => 1,
        ) );
        $above_threshold = Mero_TC_Pricing_Engine::calculate( $settings, array(
            'move_type' => 'residential',
            'space_size' => '350',
            'distance' => 101,
            'movers' => 1,
        ) );

        $this->assertFalse( $at_threshold['is_long_distance'] );
        $this->assertEquals( 2.0, $at_threshold['distance_rate'] );
        $this->assertEquals( 300.0, $at_threshold['total_raw'] );
        $this->assertTrue( $above_threshold['is_long_distance'] );
        $this->assertEquals( 3.0, $above_threshold['distance_rate'] );
        $this->assertEquals( 403.0, $above_threshold['total_raw'] );
    }

    public function test_move_type_multiplier_fixed_fees_early_booking_discount_and_tax_are_combined() {
        $rules = Mero_TC_Pricing_Engine::defaults();
        $rules['move_types'] = array(
            'premium' => array(
                'label' => 'Premium move',
                'enabled' => true,
                'order' => 1,
                'multiplier' => 1.5,
                'fixed_fee' => 25,
            ),
        );
        $rules['space_sizes'] = array(
            '500' => array(
                'label' => 'Custom home',
                'enabled' => true,
                'order' => 1,
                'recommended_movers' => 2,
                'fixed_fee' => 30,
            ),
        );
        $rules['early_booking'] = array(
            'enabled' => true,
            'minimum_weeks' => 2,
            'type' => 'percent',
            'value' => 10,
        );
        $rules['tax_enabled'] = true;

        $future = wp_date( 'Y-m-d', time() + 21 * DAY_IN_SECONDS );
        $result = Mero_TC_Pricing_Engine::calculate(
            array(
                'base_fee' => 100,
                'rate_per_km' => 0,
                'stair_fee' => 0,
                'mover_fee' => 0,
                'tax_percent' => 10,
                'pricing_rules' => $rules,
            ),
            array(
                'move_type' => 'premium',
                'space_size' => '500',
                'distance' => 0,
                'movers' => 1,
                'move_date' => $future,
            )
        );

        $this->assertEquals( 130.0, $result['base_raw'] );
        $this->assertEquals( 90.0, $result['adjustment_raw'] );
        $this->assertEquals( 22.0, $result['discount_raw'] );
        $this->assertEquals( 198.0, $result['subtotal_raw'] );
        $this->assertEquals( 19.8, $result['tax_raw'] );
        $this->assertEquals( 217.8, $result['total_raw'] );
    }

    public function test_disabled_or_unknown_options_fall_back_to_first_enabled_saved_option() {
        $rules = Mero_TC_Pricing_Engine::defaults();
        $rules['move_types'] = array(
            'disabled' => array(
                'label' => 'Disabled',
                'enabled' => false,
                'order' => 1,
                'multiplier' => 9,
                'fixed_fee' => 900,
            ),
            'valid' => array(
                'label' => 'Valid',
                'enabled' => true,
                'order' => 2,
                'multiplier' => 1,
                'fixed_fee' => 15,
            ),
        );
        $rules['space_sizes'] = array(
            '400' => array(
                'label' => 'Valid size',
                'enabled' => true,
                'order' => 1,
                'recommended_movers' => 2,
                'fixed_fee' => 5,
            ),
        );

        $result = Mero_TC_Pricing_Engine::calculate(
            array(
                'base_fee' => 100,
                'rate_per_km' => 0,
                'stair_fee' => 0,
                'mover_fee' => 0,
                'tax_percent' => 0,
                'pricing_rules' => $rules,
            ),
            array(
                'move_type' => 'disabled',
                'space_size' => '999',
                'distance' => 0,
                'movers' => 1,
            )
        );

        $this->assertEquals( 120.0, $result['total_raw'] );
        $this->assertEquals( 15.0, $result['adjustment_raw'] );
        $this->assertEquals( 0.0, $result['extra_raw'] );
    }

    public function test_quote_endpoint_uses_the_selected_saved_pricing_profile() {
        $this->save_settings( array(
            'base_fee' => 100,
            'rate_per_km' => 1,
            'stair_fee' => 0,
            'mover_fee' => 0,
            'tax_percent' => 0,
            'profiles' => array(
                array(
                    'id' => 'business',
                    'name' => 'Business pricing',
                    'settings' => array(
                        'base_fee' => 300,
                        'rate_per_km' => 4,
                        'stair_fee' => 0,
                        'mover_fee' => 0,
                        'tax_percent' => 0,
                    ),
                ),
            ),
        ) );

        $response = $this->request_quote( $this->quote_payload( 'business', array(
            'distance' => '10',
        ) ) );

        $this->assertIsArray( $response );
        $this->assertTrue( $response['success'] );
        $this->assertArrayHasKey( 'base', $response['data'] );
        $this->assertArrayHasKey( 'extra', $response['data'] );
        $this->assertEquals( 340.0, $response['data']['total_raw'] );
    }

    public function test_quote_endpoint_rejects_invalid_profile_tokens() {
        $this->save_settings();

        $response = $this->request_quote( $this->quote_payload( 'default', array( 'profile_token' => 'invalid-token' ) ) );

        $this->assertIsArray( $response );
        $this->assertFalse( $response['success'] );
        $this->assertStringContainsString( 'token', strtolower( $response['data']['message'] ) );
    }

    public function test_quote_endpoint_rejects_unknown_pricing_profiles() {
        $this->save_settings();

        $response = $this->request_quote( $this->quote_payload( 'missing-profile' ) );

        $this->assertIsArray( $response );
        $this->assertFalse( $response['success'] );
        $this->assertStringContainsString( 'profile', strtolower( $response['data']['message'] ) );
    }
}
