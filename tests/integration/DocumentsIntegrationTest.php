<?php
/**
 * WordPress integration coverage for saved requests, PDF documents and mail.
 */
class Mero_TC_Documents_Integration_Test extends WP_UnitTestCase {

    private $request_id;

    public function set_up() {
        parent::set_up();
        Mero_TC_Requests::install();
        global $wpdb;
        $wpdb->query( 'DELETE FROM ' . Mero_TC_Requests::table_name() );
        update_option( Mero_TC_Core::OPTION, array_merge( Mero_TC_Core::defaults(), array(
            'admin_email' => 'admin@example.test',
            'email_customer_enabled' => 1,
            'email_admin_enabled' => 1,
            'company_name' => 'Mero Transport',
            'company_email' => 'office@example.test',
            'company_address' => 'Berlin',
            'company_phone' => '+493000000',
            'company_website' => 'https://example.test',
            'proforma_prefix' => 'PRO',
            'proforma_validity_days' => 14,
        ) ) );
        $this->request_id = $this->create_request();
    }

    public function tear_down() {
        global $wpdb;
        $wpdb->query( 'DELETE FROM ' . Mero_TC_Requests::table_name() );
        delete_option( Mero_TC_Core::OPTION );
        parent::tear_down();
    }

    private function create_request( $overrides = array() ) {
        $customer = array(
            'first_name' => 'Integration',
            'last_name' => 'Customer',
            'email' => 'customer@example.test',
            'phone' => '+4930123456',
            'move_date' => '2027-03-20',
        );
        $request = array_merge( array(
            'language' => 'en',
            'move_type' => 'apartment',
            'move_type_label' => 'Apartment move',
            'space_size' => 2,
            'space_size_label' => '2 rooms',
            'distance_km' => 25,
            'movers' => 2,
            'from_address' => 'Origin Street 1, Berlin',
            'to_address' => 'Destination Street 2, Berlin',
            'addons_detail' => array(
                array( 'key' => 'packing', 'label' => 'Packing', 'price' => 80 ),
            ),
            'proforma_requested' => 0,
        ), isset( $overrides['request'] ) ? $overrides['request'] : array() );
        $quote = array(
            'base' => 120,
            'extra' => 125,
            'adjustment' => 0,
            'discount' => 0,
            'subtotal' => 245,
            'tax' => 0,
            'total' => 245,
            'total_display' => '245.00 €',
            'currency_symbol' => '€',
            'currency_position' => 'right',
            'tax_percent' => 0,
        );
        $saved = Mero_TC_Requests::create(
            $customer,
            $request,
            $quote,
            'default',
            '1.1.0'
        );
        $this->assertIsArray( $saved );
        return (int) $saved['id'];
    }

    public function test_saved_request_can_render_a_valid_estimate_pdf() {
        $this->assertTrue( Mero_TC_Documents::is_pdf_available(), 'Dompdf must be installed by Composer in the integration job.' );

        $pdf = Mero_TC_Documents::render_pdf( $this->request_id, 'estimate' );

        $this->assertIsString( $pdf );
        $this->assertStringStartsWith( '%PDF-', $pdf );
        $this->assertGreaterThan( 500, strlen( $pdf ) );
    }

    public function test_proforma_pdf_requires_explicit_customer_request() {
        $error = Mero_TC_Documents::render_pdf( $this->request_id, 'proforma' );

        $this->assertWPError( $error );
        $this->assertSame( 'mero_tc_proforma_not_requested', $error->get_error_code() );
    }

    public function test_requested_proforma_pdf_contains_valid_pdf_output() {
        $id = $this->create_request( array(
            'request' => array( 'proforma_requested' => 1 ),
        ) );

        $pdf = Mero_TC_Documents::render_pdf( $id, 'proforma' );

        $this->assertIsString( $pdf );
        $this->assertStringStartsWith( '%PDF-', $pdf );
        $this->assertGreaterThan( 500, strlen( $pdf ) );
    }

    public function test_missing_or_corrupt_saved_request_data_returns_wp_error() {
        $missing = Mero_TC_Documents::render_pdf( 999999, 'estimate' );
        $this->assertWPError( $missing );
        $this->assertSame( 'mero_tc_request_missing', $missing->get_error_code() );

        global $wpdb;
        $wpdb->update(
            Mero_TC_Requests::table_name(),
            array( 'request_data' => 'not-json' ),
            array( 'id' => $this->request_id ),
            array( '%s' ),
            array( '%d' )
        );
        $corrupt = Mero_TC_Documents::render_pdf( $this->request_id, 'estimate' );
        $this->assertWPError( $corrupt );
        $this->assertSame( 'mero_tc_document_data', $corrupt->get_error_code() );
    }

    public function test_notifications_send_customer_and_admin_emails_with_pdf_attachments_and_cleanup() {
        $id = $this->create_request( array(
            'request' => array( 'proforma_requested' => 1 ),
        ) );
        $captured = array();
        $interceptor = static function ( $preempt, $atts ) use ( &$captured ) {
            $attachments = isset( $atts['attachments'] ) ? (array) $atts['attachments'] : array();
            $attachment_state = array();
            foreach ( $attachments as $path ) {
                $bytes = is_string( $path ) && file_exists( $path ) ? file_get_contents( $path ) : '';
                $attachment_state[] = array(
                    'path' => $path,
                    'exists_during_send' => is_string( $path ) && file_exists( $path ),
                    'is_pdf' => is_string( $bytes ) && 0 === strpos( $bytes, '%PDF-' ),
                );
            }
            $captured[] = array(
                'to' => $atts['to'],
                'subject' => $atts['subject'],
                'attachments' => $attachment_state,
            );
            return true;
        };
        add_filter( 'pre_wp_mail', $interceptor, 10, 2 );

        try {
            Mero_TC_Documents::send_notifications( $id );
        } finally {
            remove_filter( 'pre_wp_mail', $interceptor, 10 );
        }

        $this->assertCount( 2, $captured, 'One customer email and one administrator email should be queued.' );
        $recipients = array_map( static function ( $mail ) { return (array) $mail['to']; }, $captured );
        $this->assertContains( array( 'customer@example.test' ), $recipients );
        $this->assertContains( array( 'admin@example.test' ), $recipients );

        foreach ( $captured as $mail ) {
            $this->assertCount( 2, $mail['attachments'], 'Estimate and requested pro forma PDFs should be attached.' );
            foreach ( $mail['attachments'] as $attachment ) {
                $this->assertTrue( $attachment['exists_during_send'] );
                $this->assertTrue( $attachment['is_pdf'] );
                $this->assertFileDoesNotExist( $attachment['path'], 'Temporary PDF attachments must be removed after sending.' );
            }
        }
    }

    public function test_disabled_notifications_do_not_attempt_to_send_mail_or_generate_attachments() {
        update_option( Mero_TC_Core::OPTION, array_merge(
            get_option( Mero_TC_Core::OPTION ),
            array( 'email_customer_enabled' => 0, 'email_admin_enabled' => 0 )
        ) );
        $calls = 0;
        $interceptor = static function ( $preempt, $atts ) use ( &$calls ) {
            $calls++;
            return true;
        };
        add_filter( 'pre_wp_mail', $interceptor, 10, 2 );

        try {
            Mero_TC_Documents::send_notifications( $this->request_id );
        } finally {
            remove_filter( 'pre_wp_mail', $interceptor, 10 );
        }

        $this->assertSame( 0, $calls );
    }
}
