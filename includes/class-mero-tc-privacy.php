<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Privacy tools for customer estimate requests.
 *
 * The retention scheduler is opt-in (zero days disables automatic cleanup).
 * WordPress personal-data export/erasure callbacks operate by customer email.
 */
final class Mero_TC_Privacy {
    const CRON_HOOK = 'mero_tc_daily_request_retention';

    public static function register_hooks() {
        add_action( 'init', array( __CLASS__, 'schedule_cleanup' ) );
        add_action( self::CRON_HOOK, array( __CLASS__, 'cleanup_expired_requests' ) );
        add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
        add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
    }

    public static function schedule_cleanup() {
        if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
        }
    }

    public static function register_exporter( $exporters ) {
        $exporters['mero-transport-calculator'] = array(
            'exporter_friendly_name' => __( 'Mero Transport Calculator customer requests', 'mero-transport-calculator' ),
            'callback' => array( __CLASS__, 'export_personal_data' ),
        );
        return $exporters;
    }

    public static function register_eraser( $erasers ) {
        $erasers['mero-transport-calculator'] = array(
            'eraser_friendly_name' => __( 'Mero Transport Calculator customer requests', 'mero-transport-calculator' ),
            'callback' => array( __CLASS__, 'erase_personal_data' ),
        );
        return $erasers;
    }

    public static function export_personal_data( $email, $page = 1 ) {
        global $wpdb;
        $email = sanitize_email( $email );
        $page = max( 1, absint( $page ) );
        $limit = 50;
        $offset = ( $page - 1 ) * $limit;
        $table = Mero_TC_Requests::table_name();
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE customer_email = %s ORDER BY id ASC LIMIT %d OFFSET %d",
            $email,
            $limit,
            $offset
        ) );
        $data = array();
        foreach ( $rows as $row ) {
            $details = json_decode( $row->request_data, true );
            $quote = json_decode( $row->quote_data, true );
            $data[] = array(
                'group_id' => 'mero-transport-calculator-requests',
                'group_label' => __( 'Transport estimate requests', 'mero-transport-calculator' ),
                'item_id' => 'request-' . absint( $row->id ),
                'data' => array(
                    array( 'name' => __( 'Request number', 'mero-transport-calculator' ), 'value' => $row->request_number ),
                    array( 'name' => __( 'First name', 'mero-transport-calculator' ), 'value' => $row->customer_first_name ),
                    array( 'name' => __( 'Last name', 'mero-transport-calculator' ), 'value' => $row->customer_last_name ),
                    array( 'name' => __( 'Email', 'mero-transport-calculator' ), 'value' => $row->customer_email ),
                    array( 'name' => __( 'Phone', 'mero-transport-calculator' ), 'value' => $row->customer_phone ),
                    array( 'name' => __( 'Move date', 'mero-transport-calculator' ), 'value' => $row->move_date ),
                    array( 'name' => __( 'Request details', 'mero-transport-calculator' ), 'value' => wp_json_encode( is_array( $details ) ? $details : array() ) ),
                    array( 'name' => __( 'Estimate details', 'mero-transport-calculator' ), 'value' => wp_json_encode( is_array( $quote ) ? $quote : array() ) ),
                    array( 'name' => __( 'Consent timestamp', 'mero-transport-calculator' ), 'value' => $row->consent_at ),
                    array( 'name' => __( 'Privacy notice version', 'mero-transport-calculator' ), 'value' => isset( $row->consent_version ) ? $row->consent_version : '1.0' ),
                    array( 'name' => __( 'Request created', 'mero-transport-calculator' ), 'value' => $row->created_at ),
                ),
            );
        }
        $total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE customer_email = %s", $email ) );
        $done = $offset + count( $rows ) >= $total;
        return array( 'data' => $data, 'done' => $done );
    }

    public static function erase_personal_data( $email ) {
        global $wpdb;
        $email = sanitize_email( $email );
        $table = Mero_TC_Requests::table_name();
        $count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE customer_email = %s", $email ) );
        $deleted = $wpdb->delete( $table, array( 'customer_email' => $email ), array( '%s' ) );
        if ( false === $deleted ) {
            return array( 'items_removed' => false, 'items_retained' => false, 'messages' => array( __( 'The request records could not be erased. Please retry or remove them manually.', 'mero-transport-calculator' ) ), 'done' => false );
        }
        return array(
            'items_removed' => $count > 0,
            'items_retained' => false,
            'messages' => array(),
            'done' => true,
        );
    }

    public static function cleanup_expired_requests() {
        global $wpdb;
        $settings = wp_parse_args( get_option( Mero_TC_Core::OPTION, array() ), Mero_TC_Core::defaults() );
        $days = isset( $settings['data_retention_days'] ) ? absint( $settings['data_retention_days'] ) : 0;
        if ( 0 === $days ) { return 0; }
        $cutoff_object = new DateTime( 'now', wp_timezone() );
        $cutoff_object->modify( '-' . $days . ' days' );
        $cutoff = $cutoff_object->format( 'Y-m-d H:i:s' );
        $table = Mero_TC_Requests::table_name();
        if ( isset( $settings['data_retention_action'] ) && 'anonymize' === $settings['data_retention_action'] ) {
            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, request_data FROM {$table} WHERE created_at < %s AND customer_email NOT LIKE 'anonymized-%%@example.invalid'", $cutoff ) );
            $count = 0;
            foreach ( $rows as $row ) {
                $details = json_decode( $row->request_data, true );
                if ( ! is_array( $details ) ) { $details = array(); }
                foreach ( array( 'from_address', 'to_address', 'message' ) as $key ) {
                    if ( isset( $details[ $key ] ) ) { $details[ $key ] = ''; }
                }
                $updated = $wpdb->update(
                    $table,
                    array(
                        'customer_first_name' => __( 'Anonymized', 'mero-transport-calculator' ),
                        'customer_last_name' => '',
                        'customer_email' => 'anonymized-' . absint( $row->id ) . '@example.invalid',
                        'customer_phone' => '',
                        'move_date' => '1970-01-01',
                        'request_data' => wp_json_encode( $details ),
                        'updated_at' => current_time( 'mysql' ),
                    ),
                    array( 'id' => absint( $row->id ) ),
                    array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
                    array( '%d' )
                );
                if ( false !== $updated ) { $count++; }
            }
            return $count;
        }
        $deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );
        return false === $deleted ? 0 : (int) $deleted;
    }
}
