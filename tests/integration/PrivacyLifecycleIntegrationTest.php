<?php
/**
 * Privacy lifecycle integration tests against WordPress and the real request table.
 */
class Mero_TC_Privacy_Integration_Test extends WP_UnitTestCase {

    private $created_ids = array();

    public function set_up() {
        parent::set_up();
        Mero_TC_Requests::install();
        update_option( Mero_TC_Core::OPTION, Mero_TC_Core::defaults() );
        $this->created_ids = array();
    }

    public function tear_down() {
        global $wpdb;
        if ( ! empty( $this->created_ids ) ) {
            $ids = implode( ',', array_map( 'absint', $this->created_ids ) );
            $wpdb->query( "DELETE FROM " . Mero_TC_Requests::table_name() . " WHERE id IN ({$ids})" );
        }
        parent::tear_down();
    }

    private function create_request( $email, $created_at = null, $request_data = array() ) {
        global $wpdb;
        $customer = array(
            'first_name' => 'Privacy',
            'last_name' => 'Integration',
            'email' => $email,
            'phone' => '+49123456789',
            'move_date' => '2027-03-20',
        );
        $created = Mero_TC_Requests::create(
            $customer,
            array_merge(
                array(
                    'from_address' => 'Private pickup address',
                    'to_address' => 'Private destination address',
                    'message' => 'Please call before arrival',
                    'distance_km' => 42,
                ),
                $request_data
            ),
            array( 'subtotal' => 100, 'total' => 119 ),
            'default',
            'privacy-v2'
        );
        $this->assertIsArray( $created );
        $this->created_ids[] = (int) $created['id'];
        if ( $created_at ) {
            $wpdb->update(
                Mero_TC_Requests::table_name(),
                array( 'created_at' => $created_at ),
                array( 'id' => (int) $created['id'] ),
                array( '%s' ),
                array( '%d' )
            );
        }
        return (int) $created['id'];
    }

    private function timestamp_days_ago( $days ) {
        $date = new DateTime( 'now', wp_timezone() );
        $date->modify( '-' . absint( $days ) . ' days' );
        return $date->format( 'Y-m-d H:i:s' );
    }

    private function get_request( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . Mero_TC_Requests::table_name() . ' WHERE id = %d',
            $id
        ) );
    }

    public function test_wordpress_exporter_paginates_matching_requests_and_includes_consent_version() {
        $email = 'privacy-export@example.test';
        for ( $i = 0; $i < 51; $i++ ) {
            $this->create_request( $email );
        }
        $this->create_request( 'another-customer@example.test' );

        $first_page = Mero_TC_Privacy::export_personal_data( $email, 1 );
        $second_page = Mero_TC_Privacy::export_personal_data( $email, 2 );

        $this->assertCount( 50, $first_page['data'] );
        $this->assertFalse( $first_page['done'] );
        $this->assertCount( 1, $second_page['data'] );
        $this->assertTrue( $second_page['done'] );
        $this->assertSame( 'privacy-v2', $first_page['data'][0]['data'][9]['value'] );
        $this->assertSame( 'privacy-export@example.test', $first_page['data'][0]['data'][3]['value'] );
    }

    public function test_wordpress_eraser_deletes_only_records_matching_normalized_email() {
        $email = 'privacy-erase@example.test';
        $matching_id = $this->create_request( $email );
        $other_id = $this->create_request( 'keep-this@example.test' );

        $result = Mero_TC_Privacy::erase_personal_data( ' PRIVACY-ERASE@EXAMPLE.TEST ' );

        $this->assertTrue( $result['items_removed'] );
        $this->assertFalse( $result['items_retained'] );
        $this->assertTrue( $result['done'] );
        $this->assertNull( $this->get_request( $matching_id ) );
        $this->assertNotNull( $this->get_request( $other_id ) );
    }

    public function test_retention_is_disabled_by_default_and_does_not_remove_records() {
        $id = $this->create_request( 'retention-disabled@example.test', $this->timestamp_days_ago( 400 ) );
        update_option(
            Mero_TC_Core::OPTION,
            array_merge( Mero_TC_Core::defaults(), array( 'data_retention_days' => 0 ) )
        );

        $this->assertSame( 0, Mero_TC_Privacy::cleanup_expired_requests() );
        $this->assertNotNull( $this->get_request( $id ) );
    }

    public function test_expired_records_are_anonymized_and_non_personal_quote_data_is_preserved() {
        $id = $this->create_request( 'retention-anonymize@example.test', $this->timestamp_days_ago( 45 ) );
        update_option(
            Mero_TC_Core::OPTION,
            array_merge(
                Mero_TC_Core::defaults(),
                array( 'data_retention_days' => 30, 'data_retention_action' => 'anonymize' )
            )
        );

        $this->assertSame( 1, Mero_TC_Privacy::cleanup_expired_requests() );
        $row = $this->get_request( $id );
        $details = json_decode( $row->request_data, true );

        $this->assertSame( 'Anonymized', $row->customer_first_name );
        $this->assertSame( '', $row->customer_last_name );
        $this->assertSame( 'anonymized-' . $id . '@example.invalid', $row->customer_email );
        $this->assertSame( '', $row->customer_phone );
        $this->assertSame( '1970-01-01', $row->move_date );
        $this->assertSame( '', $details['from_address'] );
        $this->assertSame( '', $details['to_address'] );
        $this->assertSame( '', $details['message'] );
        $this->assertSame( 42, $details['distance_km'] );
        $this->assertSame( 119, (int) json_decode( $row->quote_data, true )['total'] );

        // A second daily run must not count or rewrite an already anonymized row.
        $this->assertSame( 0, Mero_TC_Privacy::cleanup_expired_requests() );
    }

    public function test_expired_records_are_deleted_without_touching_recent_requests() {
        $expired_id = $this->create_request( 'retention-delete-old@example.test', $this->timestamp_days_ago( 60 ) );
        $recent_id = $this->create_request( 'retention-delete-recent@example.test' );
        update_option(
            Mero_TC_Core::OPTION,
            array_merge(
                Mero_TC_Core::defaults(),
                array( 'data_retention_days' => 30, 'data_retention_action' => 'delete' )
            )
        );

        $this->assertSame( 1, Mero_TC_Privacy::cleanup_expired_requests() );
        $this->assertNull( $this->get_request( $expired_id ) );
        $this->assertNotNull( $this->get_request( $recent_id ) );
    }
}
