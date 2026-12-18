<?php
/**
 * Integration tests executed inside the official WordPress test suite.
 */
class Mero_TC_Plugin_WordPress_Integration_Test extends WP_UnitTestCase {

    public function set_up() {
        parent::set_up();
        Mero_TC_Requests::install();
        global $wpdb;
        $wpdb->query( 'DELETE FROM ' . Mero_TC_Requests::table_name() );
    }

    public function tear_down() {
        global $wpdb;
        $wpdb->query( 'DELETE FROM ' . Mero_TC_Requests::table_name() );
        parent::tear_down();
    }

    public function test_plugin_bootstraps_core_shortcodes_and_privacy_hooks() {
        $this->assertSame( '1.5.4', MERO_TC_VERSION );
        $this->assertTrue( shortcode_exists( 'mero_transport_calculator' ) );
        $this->assertNotFalse( has_action( 'wp_ajax_mero_tc_test_routing', array( Mero_TC_Core::instance(), 'ajax_test_routing' ) ) );
        $this->assertNotFalse( has_filter( 'wp_privacy_personal_data_exporters', array( 'Mero_TC_Privacy', 'register_exporter' ) ) );
        $this->assertNotFalse( has_filter( 'wp_privacy_personal_data_erasers', array( 'Mero_TC_Privacy', 'register_eraser' ) ) );
    }

    public function test_admin_settings_page_uses_the_new_managed_layout() {
        $admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
        wp_set_current_user( $admin_id );

        ob_start();
        Mero_TC_Core::instance()->settings_page();
        $html = ob_get_clean();

        $this->assertStringContainsString( 'mero-tc-admin__hero', $html );
        $this->assertStringContainsString( 'mero-tc-admin__section', $html );
        $this->assertStringContainsString( 'Pricing profiles', $html );
        $this->assertStringContainsString( 'mero-tc-persian-calendar', $html );
        $this->assertStringContainsString( 'mero-tc-persian-calendar', $html );
    }

    public function test_request_inbox_renders_search_metrics_and_status_badges() {
        $admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
        wp_set_current_user( $admin_id );
        $created = Mero_TC_Requests::create(
            array(
                'first_name' => 'Admin',
                'last_name' => 'Preview',
                'email' => 'admin-preview@example.test',
                'phone' => '+491234567',
                'move_date' => '2027-04-15',
            ),
            array( 'language' => 'en', 'distance_km' => 15 ),
            array( 'total_display' => '€ 250' ),
            'default',
            '1.4.0'
        );
        $this->assertIsArray( $created );

        ob_start();
        ( new Mero_TC_Requests() )->render_admin_page();
        $html = ob_get_clean();

        $this->assertStringContainsString( 'mero-tc-request-stats', $html );
        $this->assertStringContainsString( 'mero-tc-request-search', $html );
        $this->assertStringContainsString( 'mero-tc-request-status--new', $html );
        $this->assertStringContainsString( $created['request_number'], $html );
    }

    public function test_legacy_request_table_migration_adds_consent_version_without_losing_rows() {
        global $wpdb;
        $table = Mero_TC_Requests::table_name();

        $wpdb->query( "ALTER TABLE {$table} DROP COLUMN consent_version" );
        $wpdb->insert(
            $table,
            array(
                'request_number' => 'MTC-LEGACY-000001',
                'profile_id' => 'default',
                'customer_first_name' => 'Legacy',
                'customer_last_name' => 'Customer',
                'customer_email' => 'legacy@example.test',
                'customer_phone' => '+490000000',
                'move_date' => '2027-01-15',
                'status' => 'new',
                'request_data' => wp_json_encode( array( 'distance_km' => 12 ) ),
                'quote_data' => wp_json_encode( array( 'total' => 120 ) ),
                'consent_at' => current_time( 'mysql' ),
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' ),
            )
        );
        update_option( 'mero_tc_requests_db_version', '1' );

        Mero_TC_Requests::maybe_upgrade();

        $column = $wpdb->get_row( "SHOW COLUMNS FROM {$table} LIKE 'consent_version'" );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE customer_email = %s", 'legacy@example.test' ) );

        $this->assertNotNull( $column, 'The consent_version column should be added by dbDelta.' );
        $this->assertNotNull( $row, 'The pre-existing request must remain after migration.' );
        $this->assertSame( '1.0', $row->consent_version );
        $this->assertSame( '2', get_option( 'mero_tc_requests_db_version' ) );
    }

    public function test_new_request_persists_consent_version_and_request_number() {
        $customer = array(
            'first_name' => 'Integration',
            'last_name' => 'Tester',
            'email' => 'integration@example.test',
            'phone' => '+491234567',
            'move_date' => '2027-02-10',
        );
        $created = Mero_TC_Requests::create(
            $customer,
            array( 'from_address' => 'Origin', 'to_address' => 'Destination' ),
            array( 'total' => 250 ),
            'default',
            '2026-12'
        );

        $this->assertIsArray( $created );
        $this->assertMatchesRegularExpression( '/^MTC-\d{8}-\d{6}$/', $created['request_number'] );

        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . Mero_TC_Requests::table_name() . ' WHERE id = %d',
            $created['id']
        ) );

        $this->assertNotNull( $row );
        $this->assertSame( '2026-12', $row->consent_version );
        $this->assertSame( 'integration@example.test', $row->customer_email );
        $this->assertSame( '250', (string) json_decode( $row->quote_data, true )['total'] );
    }

    public function test_explicit_widget_language_and_rtl_direction_are_resolved() {
        $this->assertSame( 'fa', Mero_TC_Locale::resolve( 'fa' ) );
        $this->assertSame( 'rtl', Mero_TC_Locale::direction( 'fa' ) );
        $this->assertSame( 'de', Mero_TC_Locale::resolve( 'de' ) );
        $this->assertSame( 'ltr', Mero_TC_Locale::direction( 'de' ) );
    }

    public function test_retention_hook_is_registered_and_disabled_by_default() {
        $this->assertNotFalse( has_action( Mero_TC_Privacy::CRON_HOOK, array( 'Mero_TC_Privacy', 'cleanup_expired_requests' ) ) );

        $settings = Mero_TC_Core::defaults();
        $this->assertSame( 'jalali', $settings['persian_calendar'] );
        $this->assertSame( 0, (int) $settings['data_retention_days'] );
    }

    public function test_request_persists_canonical_gregorian_move_date() {
        $customer = array(
            'first_name' => 'Date',
            'last_name' => 'Integration',
            'email' => 'date-integration@example.test',
            'phone' => '+491234567',
            'move_date' => '2027-03-20',
        );
        $created = Mero_TC_Requests::create(
            $customer,
            array( 'language' => 'fa', 'move_date_source' => 'localized-date-picker' ),
            array( 'total' => 180 ),
            'default',
            '1.1.0'
        );

        $this->assertIsArray( $created );
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare(
            'SELECT move_date, request_data FROM ' . Mero_TC_Requests::table_name() . ' WHERE id = %d',
            $created['id']
        ) );

        $this->assertNotNull( $row );
        $this->assertSame( '2027-03-20', $row->move_date );
    }
}
