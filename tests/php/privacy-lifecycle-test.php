<?php
define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

$GLOBALS['mero_hooks'] = array();
$GLOBALS['mero_filters'] = array();
$GLOBALS['mero_settings'] = array( 'data_retention_days' => 0, 'data_retention_action' => 'delete' );

function add_action( $hook, $callback ) { $GLOBALS['mero_hooks'][ $hook ] = $callback; }
function add_filter( $hook, $callback ) { $GLOBALS['mero_filters'][ $hook ] = $callback; }
function wp_next_scheduled( $hook ) { return false; }
function wp_schedule_event( $timestamp, $recurrence, $hook ) { $GLOBALS['mero_scheduled'] = array( $timestamp, $recurrence, $hook ); }
function sanitize_email( $value ) { return filter_var( $value, FILTER_SANITIZE_EMAIL ); }
function absint( $value ) { return abs( (int) $value ); }
function __( $value, $domain = '' ) { return $value; }
function wp_parse_args( $args, $defaults = array() ) { return array_merge( $defaults, is_array( $args ) ? $args : array() ); }
function get_option( $key, $default = false ) { return 'mero_tc_settings' === $key ? $GLOBALS['mero_settings'] : $default; }
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function current_time( $type = 'mysql' ) { return '2026-12-15 12:00:00'; }
function wp_json_encode( $value ) { return json_encode( $value ); }

class Mero_TC_Core {
    const OPTION = 'mero_tc_settings';
    public static function defaults() { return array( 'data_retention_days' => 0, 'data_retention_action' => 'delete' ); }
}
class Mero_TC_Requests {
    public static function table_name() { return 'wp_mero_tc_requests'; }
}
class Mero_Privacy_Test_DB {
    public $rows = array();
    public $deleted = array();
    public $updated = array();
    public $query_result = 2;
    public function prepare( $query, ...$args ) { return array( $query, $args ); }
    public function get_results( $query ) { return $this->rows; }
    public function get_var( $query ) { return count( $this->rows ); }
    public function delete( $table, $where, $formats ) { $this->deleted[] = array( $table, $where, $formats ); return 1; }
    public function update( $table, $data, $where, $formats, $where_formats ) { $this->updated[] = array( $data, $where ); return 1; }
    public function query( $query ) { $this->last_query = $query; return $this->query_result; }
}
$GLOBALS['wpdb'] = new Mero_Privacy_Test_DB();

require_once dirname( __DIR__, 2 ) . '/includes/class-mero-tc-privacy.php';

function privacy_assert( $expected, $actual, $message ) {
    if ( $expected !== $actual ) {
        fwrite( STDERR, "FAIL: {$message}\nExpected: " . var_export( $expected, true ) . "\nActual: " . var_export( $actual, true ) . "\n" );
        exit( 1 );
    }
    echo "PASS: {$message}\n";
}

Mero_TC_Privacy::register_hooks();
Mero_TC_Privacy::schedule_cleanup();
privacy_assert( true, isset( $GLOBALS['mero_hooks']['mero_tc_daily_request_retention'] ), 'daily retention cleanup hook is registered' );
privacy_assert( true, isset( $GLOBALS['mero_filters']['wp_privacy_personal_data_exporters'] ), 'WordPress personal-data exporter is registered' );
privacy_assert( true, isset( $GLOBALS['mero_filters']['wp_privacy_personal_data_erasers'] ), 'WordPress personal-data eraser is registered' );
privacy_assert( 'daily', $GLOBALS['mero_scheduled'][1], 'retention cleanup is scheduled daily' );

$exporters = Mero_TC_Privacy::register_exporter( array() );
$erasers = Mero_TC_Privacy::register_eraser( array() );
privacy_assert( true, isset( $exporters['mero-transport-calculator']['callback'] ), 'exporter callback is exposed to WordPress privacy tools' );
privacy_assert( true, isset( $erasers['mero-transport-calculator']['callback'] ), 'eraser callback is exposed to WordPress privacy tools' );

$GLOBALS['wpdb']->rows = array(
    (object) array(
        'id' => 7,
        'request_number' => 'MTC-20261215-000007',
        'profile_id' => 'default',
        'customer_first_name' => 'Alex',
        'customer_last_name' => 'Example',
        'customer_email' => 'alex@example.com',
        'customer_phone' => '+491234567',
        'move_date' => '2026-12-20',
        'request_data' => wp_json_encode( array( 'from_address' => 'Hamburg', 'message' => 'Please call' ) ),
        'quote_data' => wp_json_encode( array( 'total' => 120 ) ),
        'consent_at' => '2026-12-15 10:00:00',
        'consent_version' => '2.1',
        'created_at' => '2026-12-15 10:00:00',
    ),
);
$export = Mero_TC_Privacy::export_personal_data( 'alex@example.com', 1 );
privacy_assert( 1, count( $export['data'] ), 'export includes matching customer requests' );
privacy_assert( true, $export['done'], 'export reports completion when all records fit on the page' );
privacy_assert( '2.1', $export['data'][0]['data'][9]['value'], 'export includes the recorded privacy notice version' );

$erase = Mero_TC_Privacy::erase_personal_data( 'alex@example.com' );
privacy_assert( true, $erase['items_removed'], 'eraser reports matching records removed' );
privacy_assert( true, $erase['done'], 'eraser reports completion after deletion' );
privacy_assert( 'alex@example.com', $GLOBALS['wpdb']->deleted[0][1]['customer_email'], 'eraser deletes by normalized customer email' );

privacy_assert( 0, Mero_TC_Privacy::cleanup_expired_requests(), 'zero retention days disables automatic cleanup' );
$GLOBALS['mero_settings'] = array( 'data_retention_days' => 30, 'data_retention_action' => 'anonymize' );
$GLOBALS['wpdb']->rows = array(
    (object) array( 'id' => 9, 'request_data' => wp_json_encode( array( 'from_address' => 'Private address', 'to_address' => 'Other address', 'message' => 'Private note', 'distance_km' => 12 ) ) ),
);
privacy_assert( 1, Mero_TC_Privacy::cleanup_expired_requests(), 'anonymization mode processes expired requests' );
$anonymized = $GLOBALS['wpdb']->updated[0][0];
privacy_assert( 'anonymized-9@example.invalid', $anonymized['customer_email'], 'anonymization replaces the customer email with a non-deliverable placeholder' );
$details = json_decode( $anonymized['request_data'], true );
privacy_assert( '', $details['from_address'], 'anonymization removes pickup address' );
privacy_assert( '', $details['to_address'], 'anonymization removes destination address' );
privacy_assert( '', $details['message'], 'anonymization removes free-text message' );

$GLOBALS['mero_settings'] = array( 'data_retention_days' => 30, 'data_retention_action' => 'delete' );
$GLOBALS['wpdb']->query_result = 3;
privacy_assert( 3, Mero_TC_Privacy::cleanup_expired_requests(), 'delete mode permanently removes expired request records' );

echo "All privacy lifecycle tests passed.\n";
