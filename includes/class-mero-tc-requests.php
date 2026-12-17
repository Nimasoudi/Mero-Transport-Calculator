<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Stores customer estimate requests in a plugin-owned WordPress database table.
 * This intentionally does not register a CPT, avoiding ownership conflicts
 * with JetEngine or other content-model plugins.
 */
final class Mero_TC_Requests {
    const DB_VERSION = '2';

    public static function table_name() {
        global $wpdb;
        return $wpdb->prefix . 'mero_tc_requests';
    }

    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            request_number varchar(64) NOT NULL DEFAULT '',
            profile_id varchar(64) NOT NULL DEFAULT 'default',
            customer_first_name varchar(100) NOT NULL,
            customer_last_name varchar(100) NOT NULL,
            customer_email varchar(190) NOT NULL,
            customer_phone varchar(60) NOT NULL,
            move_date date NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'new',
            request_data longtext NOT NULL,
            quote_data longtext NOT NULL,
            consent_at datetime NOT NULL,
            consent_version varchar(32) NOT NULL DEFAULT '1.0',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY request_number (request_number),
            KEY status_created (status, created_at),
            KEY customer_email (customer_email)
        ) {$charset_collate};";
        dbDelta( $sql );
        update_option( 'mero_tc_requests_db_version', self::DB_VERSION, false );
    }

    public static function maybe_upgrade() {
        if ( self::DB_VERSION !== get_option( 'mero_tc_requests_db_version' ) ) {
            self::install();
        }
    }

    public static function create( $customer, $request_data, $quote_data, $profile_id, $consent_version = '1.0' ) {
        global $wpdb;
        $now = current_time( 'mysql' );
        $inserted = $wpdb->insert(
            self::table_name(),
            array(
                'request_number' => 'PENDING-' . wp_generate_uuid4(),
                'profile_id' => sanitize_key( $profile_id ),
                'customer_first_name' => $customer['first_name'],
                'customer_last_name' => $customer['last_name'],
                'customer_email' => $customer['email'],
                'customer_phone' => $customer['phone'],
                'move_date' => $customer['move_date'],
                'status' => 'new',
                'request_data' => wp_json_encode( $request_data ),
                'quote_data' => wp_json_encode( $quote_data ),
                'consent_at' => $now,
                'consent_version' => sanitize_text_field( $consent_version ),
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
        if ( false === $inserted ) {
            return new WP_Error( 'mero_tc_request_insert_failed', __( 'The request could not be saved. Please try again.', 'mero-transport-calculator' ) );
        }
        $id = (int) $wpdb->insert_id;
        $number = 'MTC-' . gmdate( 'Ymd' ) . '-' . str_pad( (string) $id, 6, '0', STR_PAD_LEFT );
        $number_updated = $wpdb->update(
            self::table_name(),
            array( 'request_number' => $number ),
            array( 'id' => $id ),
            array( '%s' ),
            array( '%d' )
        );
        if ( false === $number_updated ) {
            $wpdb->delete( self::table_name(), array( 'id' => $id ), array( '%d' ) );
            return new WP_Error( 'mero_tc_request_number_failed', __( 'The request number could not be generated. Please try again.', 'mero-transport-calculator' ) );
        }
        return array( 'id' => $id, 'request_number' => $number );
    }

    public function register_hooks() {
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
        add_action( 'admin_post_mero_tc_update_request_status', array( $this, 'update_status' ) );
        add_action( 'admin_post_mero_tc_delete_request', array( $this, 'delete_request' ) );
    }

    public function admin_menu() {
        add_submenu_page(
            'mero-transport-calculator',
            __( 'Customer requests', 'mero-transport-calculator' ),
            __( 'Customer requests', 'mero-transport-calculator' ),
            'manage_options',
            'mero-transport-requests',
            array( $this, 'render_admin_page' )
        );
    }

    public function update_status() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage requests.', 'mero-transport-calculator' ) );
        }
        $id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
        check_admin_referer( 'mero_tc_update_request_' . $id );
        $status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'new';
        $allowed = array( 'new', 'contacted', 'accepted', 'rejected', 'completed' );
        if ( ! in_array( $status, $allowed, true ) ) { $status = 'new'; }
        global $wpdb;
        $wpdb->update(
            self::table_name(),
            array( 'status' => $status, 'updated_at' => current_time( 'mysql' ) ),
            array( 'id' => $id ),
            array( '%s', '%s' ),
            array( '%d' )
        );
        wp_safe_redirect( add_query_arg( array( 'page' => 'mero-transport-requests', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public function delete_request() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage requests.', 'mero-transport-calculator' ) );
        }
        $id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
        check_admin_referer( 'mero_tc_delete_request_' . $id );
        global $wpdb;
        $wpdb->delete( self::table_name(), array( 'id' => $id ), array( '%d' ) );
        wp_safe_redirect( add_query_arg( array( 'page' => 'mero-transport-requests', 'deleted' => '1' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        global $wpdb;
        $table = self::table_name();
        $status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
        $search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $allowed = array( 'new', 'contacted', 'accepted', 'rejected', 'completed' );
        $where_parts = array();
        $query_values = array();
        if ( in_array( $status_filter, $allowed, true ) ) {
            $where_parts[] = 'status = %s';
            $query_values[] = $status_filter;
        }
        if ( '' !== $search ) {
            $like = '%' . $wpdb->esc_like( $search ) . '%';
            $where_parts[] = '(request_number LIKE %s OR customer_first_name LIKE %s OR customer_last_name LIKE %s OR customer_email LIKE %s OR customer_phone LIKE %s)';
            array_push( $query_values, $like, $like, $like, $like, $like );
        }
        $where = ! empty( $where_parts ) ? 'WHERE ' . implode( ' AND ', $where_parts ) : '';
        $sql = "SELECT * FROM {$table} {$where} ORDER BY id DESC LIMIT 100";
        $rows = ! empty( $query_values ) ? $wpdb->get_results( $wpdb->prepare( $sql, $query_values ) ) : $wpdb->get_results( $sql );
        $counts = array(
            'total' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ),
            'new' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", 'new' ) ),
            'accepted' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", 'accepted' ) ),
            'completed' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", 'completed' ) ),
        );
        $admin_language = Mero_TC_Locale::resolve();
        $labels = array(
            'new' => __( 'New', 'mero-transport-calculator' ),
            'contacted' => __( 'Contacted', 'mero-transport-calculator' ),
            'accepted' => __( 'Accepted', 'mero-transport-calculator' ),
            'rejected' => __( 'Rejected', 'mero-transport-calculator' ),
            'completed' => __( 'Completed', 'mero-transport-calculator' ),
        );
        ?>
        <div class="wrap mero-tc-admin mero-tc-requests">
            <header class="mero-tc-admin__hero">
                <div class="mero-tc-admin__hero-copy">
                    <span class="mero-tc-admin__eyebrow"><?php esc_html_e( 'CUSTOMER WORKFLOW', 'mero-transport-calculator' ); ?></span>
                    <h1><?php esc_html_e( 'Customer requests', 'mero-transport-calculator' ); ?></h1>
                    <p><?php esc_html_e( 'Review incoming estimates, follow up with customers and track each request.', 'mero-transport-calculator' ); ?></p>
                </div>
            </header>
            <?php if ( isset( $_GET['updated'] ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Request status updated.', 'mero-transport-calculator' ); ?></p></div><?php endif; ?>
            <?php if ( isset( $_GET['deleted'] ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Request permanently deleted.', 'mero-transport-calculator' ); ?></p></div><?php endif; ?>
            <div class="mero-tc-request-stats" aria-label="<?php esc_attr_e( 'Request overview', 'mero-transport-calculator' ); ?>">
                <div class="mero-tc-request-stat"><span><?php esc_html_e( 'All requests', 'mero-transport-calculator' ); ?></span><strong><?php echo esc_html( number_format_i18n( $counts['total'] ) ); ?></strong></div>
                <div class="mero-tc-request-stat mero-tc-request-stat--new"><span><?php esc_html_e( 'New', 'mero-transport-calculator' ); ?></span><strong><?php echo esc_html( number_format_i18n( $counts['new'] ) ); ?></strong></div>
                <div class="mero-tc-request-stat mero-tc-request-stat--accepted"><span><?php esc_html_e( 'Accepted', 'mero-transport-calculator' ); ?></span><strong><?php echo esc_html( number_format_i18n( $counts['accepted'] ) ); ?></strong></div>
                <div class="mero-tc-request-stat mero-tc-request-stat--completed"><span><?php esc_html_e( 'Completed', 'mero-transport-calculator' ); ?></span><strong><?php echo esc_html( number_format_i18n( $counts['completed'] ) ); ?></strong></div>
            </div>
            <form method="get" class="mero-tc-request-filters">
                <input type="hidden" name="page" value="mero-transport-requests">
                <label class="screen-reader-text" for="mero-tc-request-search"><?php esc_html_e( 'Search customer requests', 'mero-transport-calculator' ); ?></label>
                <input id="mero-tc-request-search" type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by request number, customer, email or phone', 'mero-transport-calculator' ); ?>">
                <select name="status" aria-label="<?php esc_attr_e( 'Filter by status', 'mero-transport-calculator' ); ?>"><option value=""><?php esc_html_e( 'All statuses', 'mero-transport-calculator' ); ?></option>
                    <?php foreach ( $labels as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status_filter, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
                </select>
                <?php submit_button( __( 'Apply filters', 'mero-transport-calculator' ), 'primary', '', false ); ?>
                <?php if ( '' !== $search || '' !== $status_filter ) : ?><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mero-transport-requests' ) ); ?>"><?php esc_html_e( 'Clear', 'mero-transport-calculator' ); ?></a><?php endif; ?>
            </form>
            <div class="mero-tc-requests-table-wrap">
            <table class="widefat striped mero-tc-requests-table">
                <thead><tr><th><?php esc_html_e( 'Request number', 'mero-transport-calculator' ); ?></th><th><?php esc_html_e( 'Customer', 'mero-transport-calculator' ); ?></th><th><?php esc_html_e( 'Contact', 'mero-transport-calculator' ); ?></th><th><?php esc_html_e( 'Move date', 'mero-transport-calculator' ); ?></th><th><?php esc_html_e( 'Estimate', 'mero-transport-calculator' ); ?></th><th><?php esc_html_e( 'Created', 'mero-transport-calculator' ); ?></th><th><?php esc_html_e( 'Status', 'mero-transport-calculator' ); ?></th><th><?php esc_html_e( 'Update', 'mero-transport-calculator' ); ?></th></tr></thead>
                <tbody>
                <?php if ( empty( $rows ) ) : ?><tr><td colspan="8"><?php esc_html_e( 'No requests found.', 'mero-transport-calculator' ); ?></td></tr><?php else : foreach ( $rows as $row ) : $quote = json_decode( $row->quote_data, true ); ?>
                    <tr>
                        <td><strong><?php echo esc_html( $row->request_number ); ?></strong><br><small><?php echo esc_html( $row->profile_id ); ?></small>
                            <?php $details = json_decode( $row->request_data, true ); ?>
                            <?php if ( Mero_TC_Documents::is_pdf_available() ) : ?>
                                <br><a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'mero_tc_download_document', 'request_id' => $row->id, 'kind' => 'estimate' ), admin_url( 'admin-post.php' ) ), 'mero_tc_download_' . $row->id . '_estimate' ) ); ?>"><?php esc_html_e( 'Download estimate PDF', 'mero-transport-calculator' ); ?></a>
                                <?php if ( is_array( $details ) && ! empty( $details['proforma_requested'] ) ) : ?><br><a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'mero_tc_download_document', 'request_id' => $row->id, 'kind' => 'proforma' ), admin_url( 'admin-post.php' ) ), 'mero_tc_download_' . $row->id . '_proforma' ) ); ?>"><?php esc_html_e( 'Download pro forma PDF', 'mero-transport-calculator' ); ?></a><?php endif; ?>
                            <?php endif; ?>
                            <?php if ( is_array( $details ) ) : ?><details><summary><?php esc_html_e( 'Move details', 'mero-transport-calculator' ); ?></summary>
                                <?php $move_type_source = ! empty( $details['move_type_label'] ) ? $details['move_type_label'] : strtoupper( str_replace( '_', ' ', $details['move_type'] ?? '' ) ); $move_type_label = Mero_TC_Locale::translate_custom( $move_type_source, $admin_language, 'Move type option' ); $space_size_source = ! empty( $details['space_size_label'] ) ? $details['space_size_label'] : (string) ( $details['space_size'] ?? '' ); $space_size_label = Mero_TC_Locale::translate_custom( $space_size_source, $admin_language, 'Space size option' ); ?>
                                <p><?php echo esc_html( $move_type_label ); ?><?php if ( '' !== $space_size_label ) : ?> · <?php echo esc_html( $space_size_label ); ?><?php endif; ?> · <?php echo esc_html( (string) ( $details['distance_km'] ?? 0 ) ); ?> km · <?php echo esc_html( (string) ( $details['movers'] ?? 0 ) ); ?> <?php esc_html_e( 'movers', 'mero-transport-calculator' ); ?></p>
                                <p><strong><?php esc_html_e( 'From:', 'mero-transport-calculator' ); ?></strong> <?php echo esc_html( $details['from_address'] ?? '' ); ?><br><strong><?php esc_html_e( 'To:', 'mero-transport-calculator' ); ?></strong> <?php echo esc_html( $details['to_address'] ?? '' ); ?></p>
                                <?php if ( ! empty( $details['message'] ) ) : ?><p><?php echo esc_html( $details['message'] ); ?></p><?php endif; ?>
                            </details><?php endif; ?>
                        </td>
                        <td><?php echo esc_html( $row->customer_first_name . ' ' . $row->customer_last_name ); ?></td>
                        <td><a href="mailto:<?php echo esc_attr( $row->customer_email ); ?>"><?php echo esc_html( $row->customer_email ); ?></a><br><?php echo esc_html( $row->customer_phone ); ?></td>
                        <td><?php echo esc_html( $row->move_date ); ?></td>
                        <td><?php echo isset( $quote['total_display'] ) ? esc_html( $quote['total_display'] ) : '—'; ?></td>
                        <td><?php echo esc_html( $row->created_at ); ?></td>
                        <td><span class="mero-tc-request-status mero-tc-request-status--<?php echo esc_attr( sanitize_html_class( $row->status ) ); ?>"><?php echo esc_html( isset( $labels[ $row->status ] ) ? $labels[ $row->status ] : $row->status ); ?></span></td>
                        <td><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                            <input type="hidden" name="action" value="mero_tc_update_request_status"><input type="hidden" name="request_id" value="<?php echo esc_attr( $row->id ); ?>">
                            <?php wp_nonce_field( 'mero_tc_update_request_' . $row->id ); ?>
                            <select name="status"><?php foreach ( $labels as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $row->status, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select>
                            <?php submit_button( __( 'Save', 'mero-transport-calculator' ), 'small', '', false ); ?>
                        </form>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm('<?php echo esc_js( __( 'Permanently delete this customer request?', 'mero-transport-calculator' ) ); ?>');">
                            <input type="hidden" name="action" value="mero_tc_delete_request"><input type="hidden" name="request_id" value="<?php echo esc_attr( $row->id ); ?>">
                            <?php wp_nonce_field( 'mero_tc_delete_request_' . $row->id ); ?>
                            <button type="submit" class="button-link-delete"><?php esc_html_e( 'Delete permanently', 'mero-transport-calculator' ); ?></button>
                        </form></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php
    }
}
