<?php
/**
 * Date validation and customer submission integration tests.
 */
class Mero_TC_Date_Submission_Integration_Test extends WP_Ajax_UnitTestCase {

    private $table;

    public function set_up() {
        parent::set_up();
        Mero_TC_Requests::install();
        $this->table = Mero_TC_Requests::table_name();
        global $wpdb;
        $wpdb->query( 'DELETE FROM ' . $this->table );
    }

    public function tear_down() {
        global $wpdb;
        $wpdb->query( 'DELETE FROM ' . $this->table );
        unset( $_POST );
        parent::tear_down();
    }

    private function request_payload( $move_date ) {
        return array(
            'nonce' => wp_create_nonce( 'mero_tc_quote' ),
            'language' => 'de',
            'profile_id' => 'default',
            'profile_token' => hash_hmac( 'sha256', 'default', wp_salt( 'auth' ) ),
            'first_name' => 'Integration',
            'last_name' => 'Tester',
            'customer_email' => 'date-submission@example.test',
            'customer_phone' => '+49123456789',
            'move_date' => $move_date,
            'consent' => '1',
            'distance_mode' => 'manual',
            'distance' => '25',
            'movers' => '2',
            'move_type' => 'residential',
            'space_size' => '350',
        );
    }

    private function submit_ajax() {
        try {
            $this->_handleAjax( 'mero_tc_submit_request' );
        } catch ( WPAjaxDieContinueException $exception ) {
            // Expected: wp_send_json_* terminates the AJAX request through wp_die.
        } catch ( WPAjaxDieStopException $exception ) {
            // Error responses may use the stop variant when an HTTP error status is set.
        }
        return json_decode( $this->_last_response, true );
    }

    public function test_submit_endpoint_accepts_canonical_future_gregorian_iso_date() {
        global $wpdb;
        $future_date = wp_date( 'Y-m-d', time() + 3 * DAY_IN_SECONDS );
        $_POST = $this->request_payload( $future_date );

        $response = $this->submit_ajax();

        $this->assertIsArray( $response );
        $this->assertTrue( $response['success'] );
        $this->assertMatchesRegularExpression( '/^MTC-\d{8}-\d{6}$/', $response['data']['request_number'] );
        $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table . ' WHERE request_number = %s', $response['data']['request_number'] ) );
        $this->assertNotNull( $row );
        $this->assertSame( $future_date, $row->move_date );
        $request_data = json_decode( $row->request_data, true );
        $this->assertSame( 'de', $request_data['language'] );
    }

    public function test_submit_endpoint_rejects_non_iso_localized_date_without_saving() {
        global $wpdb;
        $_POST = $this->request_payload( '31.12.2027' );
        $_POST['language'] = 'en';

        $response = $this->submit_ajax();

        $this->assertIsArray( $response );
        $this->assertFalse( $response['success'] );
        $this->assertStringContainsString( 'valid move date', strtolower( $response['data']['message'] ) );
        $this->assertSame( 0, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table ) );
    }

    public function test_submit_endpoint_rejects_impossible_date_without_saving() {
        global $wpdb;
        $_POST = $this->request_payload( '2027-02-30' );
        $response = $this->submit_ajax();
        $this->assertIsArray( $response );
        $this->assertFalse( $response['success'] );
        $this->assertSame( 0, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table ) );
    }

    public function test_submit_endpoint_rejects_past_date_without_saving() {
        global $wpdb;
        $_POST = $this->request_payload( '2000-01-01' );
        $response = $this->submit_ajax();
        $this->assertIsArray( $response );
        $this->assertFalse( $response['success'] );
        $this->assertSame( 0, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table ) );
    }

    public function test_submit_endpoint_rejects_missing_processing_consent() {
        global $wpdb;
        $_POST = $this->request_payload( wp_date( 'Y-m-d', time() + 3 * DAY_IN_SECONDS ) );
        unset( $_POST['consent'] );

        $response = $this->submit_ajax();

        $this->assertIsArray( $response );
        $this->assertFalse( $response['success'] );
        $this->assertSame( 0, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table ) );
    }
}
