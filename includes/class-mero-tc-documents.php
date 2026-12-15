<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Email notifications and on-demand PDF documents for saved estimate requests.
 * Dompdf is an explicit Composer dependency; no remote assets or PHP execution
 * are enabled while rendering customer-controlled content.
 */
final class Mero_TC_Documents {
    public static function register_hooks() {
        add_action( 'admin_post_mero_tc_download_document', array( __CLASS__, 'download' ) );
    }

    public static function defaults() {
        return array(
            'admin_email' => get_option( 'admin_email' ),
            'email_customer_enabled' => 1,
            'email_admin_enabled' => 1,
            'company_name' => get_bloginfo( 'name' ),
            'company_address' => '',
            'company_email' => get_option( 'admin_email' ),
            'company_phone' => '',
            'company_website' => home_url( '/' ),
            'company_logo_id' => 0,
            'proforma_prefix' => 'PRO',
            'proforma_validity_days' => 14,
        );
    }

    public static function is_pdf_available() {
        return class_exists( '\\Dompdf\\Dompdf' ) && class_exists( '\\Dompdf\\Options' );
    }

    private static function request( $request_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . Mero_TC_Requests::table_name() . ' WHERE id = %d',
            absint( $request_id )
        ) );
    }

    private static function settings( $profile_id ) {
        $core = Mero_TC_Core::instance();
        $pricing = $core->settings( $profile_id );
        return is_array( $pricing ) ? $pricing : Mero_TC_Core::defaults();
    }

    private static function company_settings() {
        return wp_parse_args( get_option( Mero_TC_Core::OPTION, array() ), self::defaults() );
    }

    private static function money( $amount, $quote ) {
        $formatted = number_format_i18n( (float) $amount, 2 );
        $symbol = isset( $quote['currency_symbol'] ) ? $quote['currency_symbol'] : '';
        return isset( $quote['currency_position'] ) && 'left' === $quote['currency_position']
            ? $symbol . $formatted
            : $formatted . ' ' . $symbol;
    }

    private static function logo_data_uri( $attachment_id ) {
        $path = $attachment_id ? get_attached_file( absint( $attachment_id ) ) : '';
        if ( ! $path || ! is_readable( $path ) ) { return ''; }
        $mime = function_exists( 'mime_content_type' ) ? mime_content_type( $path ) : '';
        if ( ! in_array( $mime, array( 'image/png', 'image/jpeg', 'image/gif' ), true ) ) { return ''; }
        $contents = file_get_contents( $path );
        return false === $contents ? '' : 'data:' . $mime . ';base64,' . base64_encode( $contents );
    }

    private static function document_html( $row, $kind ) {
        $request = json_decode( $row->request_data, true );
        $quote = json_decode( $row->quote_data, true );
        if ( ! is_array( $request ) || ! is_array( $quote ) ) { return new WP_Error( 'mero_tc_document_data', __( 'The saved request data is incomplete.', 'mero-transport-calculator' ) ); }

        $language = isset( $request['language'] ) ? Mero_TC_Locale::resolve( $request['language'] ) : Mero_TC_Locale::resolve();
        $language_state = Mero_TC_Locale::switch_language( $language );
        $company = self::company_settings();
        $profile = self::settings( $row->profile_id );
        $is_proforma = 'proforma' === $kind;
        if ( $is_proforma && empty( $request['proforma_requested'] ) ) {
            return new WP_Error( 'mero_tc_proforma_not_requested', __( 'A pro forma document was not requested by the customer.', 'mero-transport-calculator' ) );
        }
        $prefix = sanitize_text_field( $company['proforma_prefix'] );
        $proforma_number = $prefix . '-' . $row->request_number;
        $valid_days = min( 365, max( 1, absint( $company['proforma_validity_days'] ) ) );
        $valid_until = wp_date( get_option( 'date_format' ), strtotime( $row->created_at . ' +' . $valid_days . ' days' ) );
        $title = $is_proforma ? __( 'Pro forma estimate', 'mero-transport-calculator' ) : __( 'Transport estimate', 'mero-transport-calculator' );
        $logo = self::logo_data_uri( $company['company_logo_id'] );
        $company_name = esc_html( Mero_TC_Locale::translate_custom( $company['company_name'], $language, 'Company name' ) );
        $customer_name = esc_html( $row->customer_first_name . ' ' . $row->customer_last_name );
        $lines = array(
            __( 'Base fee', 'mero-transport-calculator' ) => $quote['base'] ?? 0,
            __( 'Distance and services', 'mero-transport-calculator' ) => $quote['extra'] ?? 0,
            __( 'Service adjustment', 'mero-transport-calculator' ) => $quote['adjustment'] ?? 0,
            __( 'Discount', 'mero-transport-calculator' ) => -1 * (float) ( $quote['discount'] ?? 0 ),
            __( 'Subtotal', 'mero-transport-calculator' ) => $quote['subtotal'] ?? 0,
            sprintf( __( 'Tax (%s%%)', 'mero-transport-calculator' ), number_format_i18n( (float) ( $quote['tax_percent'] ?? 0 ), 2 ) ) => $quote['tax'] ?? 0,
        );
        $rows = '';
        foreach ( $lines as $label => $amount ) {
            $rows .= '<tr><td>' . esc_html( $label ) . '</td><td>' . esc_html( self::money( $amount, $quote ) ) . '</td></tr>';
        }
        $move_type_source = ! empty( $request['move_type_label'] ) ? sanitize_text_field( $request['move_type_label'] ) : ( isset( $request['move_type'] ) ? ucwords( str_replace( '_', ' ', sanitize_text_field( $request['move_type'] ) ) ) : '' );
        $move_type = Mero_TC_Locale::translate_custom( $move_type_source, $language, 'Move type option' );
        $space_size_source = ! empty( $request['space_size_label'] ) ? sanitize_text_field( $request['space_size_label'] ) : '';
        $space_size = Mero_TC_Locale::translate_custom( $space_size_source, $language, 'Space size option' );
        $addons_html = '';
        if ( ! empty( $request['addons_detail'] ) && is_array( $request['addons_detail'] ) ) {
            $addons_html .= '<h3>' . esc_html__( 'Selected services', 'mero-transport-calculator' ) . '</h3><ul>';
            foreach ( $request['addons_detail'] as $addon ) {
                if ( ! is_array( $addon ) ) { continue; }
                $addon_label = Mero_TC_Locale::translate_custom( $addon['label'] ?? '', $language, 'Add-on service' );
                $addons_html .= '<li>' . esc_html( $addon_label ) . ' — ' . esc_html( self::money( $addon['price'] ?? 0, $quote ) ) . '</li>';
            }
            $addons_html .= '</ul>';
        }
        $logo_html = $logo ? '<img class="logo" src="' . esc_attr( $logo ) . '" alt="">' : '';
        $company_address = Mero_TC_Locale::translate_custom( $company['company_address'], $language, 'Company address' );
        $company_details = array_filter( array( $company_address, $company['company_email'], $company['company_phone'], $company['company_website'] ) );
        $company_html = '';
        foreach ( $company_details as $detail ) { $company_html .= '<div>' . esc_html( $detail ) . '</div>'; }
        $proforma_notice = $is_proforma
            ? '<p class="notice">' . esc_html__( 'This is a non-tax pro forma estimate only. It is not a tax invoice, does not create a tax liability and is subject to final confirmation.', 'mero-transport-calculator' ) . '</p><p><strong>' . esc_html__( 'Pro forma number:', 'mero-transport-calculator' ) . '</strong> ' . esc_html( $proforma_number ) . ' &nbsp; <strong>' . esc_html__( 'Valid until:', 'mero-transport-calculator' ) . '</strong> ' . esc_html( $valid_until ) . '</p>'
            : '<p class="notice">' . esc_html__( 'This is a non-binding estimate, not a final offer. Final pricing is subject to review and confirmation.', 'mero-transport-calculator' ) . '</p>';

        $document_html = '<!doctype html><html><head><meta charset="UTF-8"><style>
            @page{margin:28px}body{font-family:"DejaVu Sans",sans-serif;color:#20242a;font-size:10px;line-height:1.55}
            .top{border-bottom:2px solid #e11d48;padding-bottom:14px;margin-bottom:18px}.logo{max-width:130px;max-height:55px;display:block;margin-bottom:8px}
            h1{font-size:21px;margin:0 0 5px}.muted{color:#69717d}.grid{width:100%;margin:16px 0}.grid td{width:50%;vertical-align:top;padding:8px;background:#f7f8fa}
            table.items{width:100%;border-collapse:collapse;margin-top:18px}table.items th,table.items td{padding:9px;border-bottom:1px solid #e5e7eb;text-align:left}
            table.items th{background:#f1f3f5}.total{font-size:16px;font-weight:bold;text-align:right;padding:14px 0;border-top:2px solid #20242a}
            .notice{background:#fff7ed;border-left:3px solid #f59e0b;padding:10px;margin-top:18px}.foot{margin-top:30px;color:#69717d;font-size:9px}
        </style></head><body>
        <div class="top">' . $logo_html . '<h1>' . esc_html( $title ) . '</h1><strong>' . $company_name . '</strong><div class="muted">' . $company_html . '</div></div>
        <table class="grid"><tr><td><strong>' . esc_html__( 'Prepared for', 'mero-transport-calculator' ) . '</strong><br>' . $customer_name . '<br>' . esc_html( $row->customer_email ) . '<br>' . esc_html( $row->customer_phone ) . '</td>
        <td><strong>' . esc_html__( 'Request reference', 'mero-transport-calculator' ) . '</strong><br>' . esc_html( $row->request_number ) . '<br><strong>' . esc_html__( 'Move date', 'mero-transport-calculator' ) . '</strong><br>' . esc_html( $row->move_date ) . '<br><strong>' . esc_html__( 'Move type', 'mero-transport-calculator' ) . '</strong><br>' . esc_html( $move_type ) . ( '' !== $space_size ? '<br><strong>' . esc_html__( 'Space size', 'mero-transport-calculator' ) . '</strong><br>' . esc_html( $space_size ) : '' ) . '</td></tr></table>
        <table class="items"><thead><tr><th>' . esc_html__( 'Description', 'mero-transport-calculator' ) . '</th><th>' . esc_html__( 'Amount', 'mero-transport-calculator' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>
        <div class="total">' . esc_html__( 'Estimated total', 'mero-transport-calculator' ) . ': ' . esc_html( self::money( $quote['total'] ?? 0, $quote ) ) . '</div>
        <p><strong>' . esc_html__( 'Moving from:', 'mero-transport-calculator' ) . '</strong> ' . esc_html( $request['from_address'] ?? '—' ) . '<br><strong>' . esc_html__( 'Moving to:', 'mero-transport-calculator' ) . '</strong> ' . esc_html( $request['to_address'] ?? '—' ) . '<br><strong>' . esc_html__( 'Distance:', 'mero-transport-calculator' ) . '</strong> ' . esc_html( (string) ( $request['distance_km'] ?? 0 ) ) . ' km<br><strong>' . esc_html__( 'Movers:', 'mero-transport-calculator' ) . '</strong> ' . esc_html( (string) ( $request['movers'] ?? 0 ) ) . '</p>
        ' . $addons_html . $proforma_notice . '<div class="foot">' . esc_html__( 'Generated by Mero Transport Calculator.', 'mero-transport-calculator' ) . '</div></body></html>';
        Mero_TC_Locale::restore_language( $language_state );
        return $document_html;
    }

    public static function render_pdf( $request_id, $kind = 'estimate' ) {
        if ( ! self::is_pdf_available() ) {
            return new WP_Error( 'mero_tc_pdf_dependency_missing', __( 'PDF generation is unavailable. Install the plugin Composer dependencies first.', 'mero-transport-calculator' ) );
        }
        $row = self::request( $request_id );
        if ( ! $row ) { return new WP_Error( 'mero_tc_request_missing', __( 'The requested estimate could not be found.', 'mero-transport-calculator' ) ); }
        $html = self::document_html( $row, $kind );
        if ( is_wp_error( $html ) ) { return $html; }
        $options = new \Dompdf\Options();
        $options->set( 'isRemoteEnabled', false );
        $options->set( 'isPhpEnabled', false );
        $options->set( 'defaultFont', 'DejaVu Sans' );
        $options->set( 'tempDir', get_temp_dir() );
        $options->set( 'fontCache', get_temp_dir() );
        $options->set( 'chroot', MERO_TC_PATH );
        $pdf = new \Dompdf\Dompdf( $options );
        $pdf->loadHtml( $html, 'UTF-8' );
        $pdf->setPaper( 'A4', 'portrait' );
        $pdf->render();
        return $pdf->output();
    }

    private static function temp_pdf( $request_id, $kind ) {
        $binary = self::render_pdf( $request_id, $kind );
        if ( is_wp_error( $binary ) ) { return $binary; }
        $base = wp_tempnam( 'mero-tc-' . absint( $request_id ) );
        if ( ! $base ) { return new WP_Error( 'mero_tc_temp_file', __( 'Could not create a temporary PDF file.', 'mero-transport-calculator' ) ); }
        $path = $base . '.pdf';
        if ( false === file_put_contents( $path, $binary ) ) {
            @unlink( $base );
            return new WP_Error( 'mero_tc_temp_file', __( 'Could not write the PDF document.', 'mero-transport-calculator' ) );
        }
        @unlink( $base );
        return $path;
    }

    public static function send_notifications( $request_id ) {
        $row = self::request( $request_id );
        if ( ! $row ) { return; }
        $settings = self::company_settings();
        $request = json_decode( $row->request_data, true );
        $quote = json_decode( $row->quote_data, true );
        if ( ! is_array( $request ) || ! is_array( $quote ) ) { return; }
        if ( empty( $settings['email_customer_enabled'] ) && empty( $settings['email_admin_enabled'] ) ) { return; }
        $language = isset( $request['language'] ) ? Mero_TC_Locale::resolve( $request['language'] ) : Mero_TC_Locale::resolve();
        $language_state = Mero_TC_Locale::switch_language( $language );
        $attachments = array();
        $estimate_file = self::temp_pdf( $request_id, 'estimate' );
        if ( ! is_wp_error( $estimate_file ) ) { $attachments[] = $estimate_file; }
        $proforma_file = null;
        if ( ! empty( $request['proforma_requested'] ) ) {
            $proforma_file = self::temp_pdf( $request_id, 'proforma' );
            if ( ! is_wp_error( $proforma_file ) ) { $attachments[] = $proforma_file; }
        }

        $subject = sprintf( __( 'Your transport estimate %s', 'mero-transport-calculator' ), $row->request_number );
        $breakdown = array(
            __( 'Base fee', 'mero-transport-calculator' ) => $quote['base'] ?? 0,
            __( 'Distance and services', 'mero-transport-calculator' ) => $quote['extra'] ?? 0,
            __( 'Service adjustment', 'mero-transport-calculator' ) => $quote['adjustment'] ?? 0,
            __( 'Discount', 'mero-transport-calculator' ) => -1 * (float) ( $quote['discount'] ?? 0 ),
            __( 'Subtotal', 'mero-transport-calculator' ) => $quote['subtotal'] ?? 0,
            __( 'Tax', 'mero-transport-calculator' ) => $quote['tax'] ?? 0,
        );
        $breakdown_html = '<table style="border-collapse:collapse;width:100%">';
        foreach ( $breakdown as $label => $amount ) {
            $breakdown_html .= '<tr><td style="padding:6px;border-bottom:1px solid #ddd">' . esc_html( $label ) . '</td><td style="padding:6px;border-bottom:1px solid #ddd;text-align:right">' . esc_html( self::money( $amount, $quote ) ) . '</td></tr>';
        }
        $breakdown_html .= '<tr><th style="padding:8px;text-align:left">' . esc_html__( 'Estimated total', 'mero-transport-calculator' ) . '</th><th style="padding:8px;text-align:right">' . esc_html( self::money( $quote['total'] ?? 0, $quote ) ) . '</th></tr></table>';
        $move_type_source = ! empty( $request['move_type_label'] ) ? sanitize_text_field( $request['move_type_label'] ) : ucwords( str_replace( '_', ' ', sanitize_text_field( $request['move_type'] ?? '' ) ) );
        $move_type = Mero_TC_Locale::translate_custom( $move_type_source, $language, 'Move type option' );
        $space_size_source = isset( $request['space_size_label'] ) ? sanitize_text_field( $request['space_size_label'] ) : '';
        $space_size = Mero_TC_Locale::translate_custom( $space_size_source, $language, 'Space size option' );
        $request_html = '<h3>' . esc_html__( 'Move details', 'mero-transport-calculator' ) . '</h3><p>'
            . esc_html__( 'Move type:', 'mero-transport-calculator' ) . ' ' . esc_html( $move_type ) . '<br>'
            . ( '' !== $space_size ? esc_html__( 'Space size:', 'mero-transport-calculator' ) . ' ' . esc_html( $space_size ) . '<br>' : '' )
            . esc_html__( 'Move date:', 'mero-transport-calculator' ) . ' ' . esc_html( $row->move_date ) . '<br>'
            . esc_html__( 'Distance:', 'mero-transport-calculator' ) . ' ' . esc_html( (string) ( $request['distance_km'] ?? 0 ) ) . ' km<br>'
            . esc_html__( 'Moving from:', 'mero-transport-calculator' ) . ' ' . esc_html( $request['from_address'] ?? '' ) . '<br>'
            . esc_html__( 'Moving to:', 'mero-transport-calculator' ) . ' ' . esc_html( $request['to_address'] ?? '' ) . '<br>'
            . esc_html__( 'Phone:', 'mero-transport-calculator' ) . ' ' . esc_html( $row->customer_phone ) . '</p>';
        if ( ! empty( $request['addons_detail'] ) && is_array( $request['addons_detail'] ) ) {
            $request_html .= '<p><strong>' . esc_html__( 'Selected services', 'mero-transport-calculator' ) . '</strong><br>';
            foreach ( $request['addons_detail'] as $addon ) {
                if ( ! is_array( $addon ) ) { continue; }
                $addon_label = Mero_TC_Locale::translate_custom( $addon['label'] ?? '', $language, 'Add-on service' );
                $request_html .= esc_html( $addon_label ) . ' — ' . esc_html( self::money( $addon['price'] ?? 0, $quote ) ) . '<br>';
            }
            $request_html .= '</p>';
        }
        if ( ! empty( $request['message'] ) ) {
            $request_html .= '<p><strong>' . esc_html__( 'Customer message:', 'mero-transport-calculator' ) . '</strong><br>' . nl2br( esc_html( $request['message'] ) ) . '</p>';
        }
        $company = self::company_settings();
        $company_name = Mero_TC_Locale::translate_custom( $company['company_name'], $language, 'Company name' );
        $company_address = Mero_TC_Locale::translate_custom( $company['company_address'], $language, 'Company address' );
        $company_footer = array_filter( array( $company_name, $company_address, $company['company_email'], $company['company_phone'], $company['company_website'] ) );
        $html = '<p>' . sprintf( esc_html__( 'Hello %s,', 'mero-transport-calculator' ), esc_html( $row->customer_first_name ) ) . '</p>'
            . '<p>' . esc_html__( 'We have received your transport estimate request. This is a non-binding estimate, subject to review and confirmation.', 'mero-transport-calculator' ) . '</p>'
            . '<p>' . esc_html__( 'Request reference:', 'mero-transport-calculator' ) . ' <strong>' . esc_html( $row->request_number ) . '</strong></p>'
            . $request_html . '<h3>' . esc_html__( 'Estimate breakdown', 'mero-transport-calculator' ) . '</h3>' . $breakdown_html
            . '<p>' . esc_html__( 'We will contact you to review the details.', 'mero-transport-calculator' ) . '</p>'
            . '<p>' . implode( '<br>', array_map( 'esc_html', $company_footer ) ) . '</p>';
        $reply_to = sanitize_email( $company['company_email'] );
        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        if ( is_email( $reply_to ) ) {
            $headers[] = 'Reply-To: ' . sanitize_text_field( $company_name ) . ' <' . $reply_to . '>';
        }

        if ( ! empty( $settings['email_customer_enabled'] ) && is_email( $row->customer_email ) ) {
            wp_mail( $row->customer_email, $subject, $html, $headers, $attachments );
        }
        if ( ! empty( $settings['email_admin_enabled'] ) ) {
            $recipient = sanitize_email( $settings['admin_email'] );
            if ( is_email( $recipient ) ) {
                $admin_html = '<p>' . esc_html__( 'A new transport estimate request has been submitted.', 'mero-transport-calculator' ) . '</p>'
                    . '<p><strong>' . esc_html( $row->request_number ) . '</strong> — '
                    . esc_html( $row->customer_first_name . ' ' . $row->customer_last_name ) . ' · '
                    . esc_html( $row->customer_email ) . '</p>'
                    . $request_html . '<h3>' . esc_html__( 'Estimate breakdown', 'mero-transport-calculator' ) . '</h3>' . $breakdown_html
                    . '<p><a href="' . esc_url( admin_url( 'admin.php?page=mero-transport-requests' ) ) . '">' . esc_html__( 'Open customer requests', 'mero-transport-calculator' ) . '</a></p>';
                wp_mail( $recipient, sprintf( __( 'New estimate request %s', 'mero-transport-calculator' ), $row->request_number ), $admin_html, $headers, $attachments );
            }
        }
        foreach ( $attachments as $file ) { if ( is_string( $file ) && file_exists( $file ) ) { @unlink( $file ); } }
        Mero_TC_Locale::restore_language( $language_state );
    }

    public static function download() {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to download this document.', 'mero-transport-calculator' ), 403 ); }
        $request_id = isset( $_GET['request_id'] ) ? absint( $_GET['request_id'] ) : 0;
        $kind = isset( $_GET['kind'] ) && 'proforma' === sanitize_key( wp_unslash( $_GET['kind'] ) ) ? 'proforma' : 'estimate';
        check_admin_referer( 'mero_tc_download_' . $request_id . '_' . $kind );
        $row = self::request( $request_id );
        if ( ! $row ) { wp_die( esc_html__( 'The requested estimate could not be found.', 'mero-transport-calculator' ), 404 ); }
        $binary = self::render_pdf( $request_id, $kind );
        if ( is_wp_error( $binary ) ) { wp_die( esc_html( $binary->get_error_message() ), 500 ); }
        $suffix = 'proforma' === $kind ? 'proforma' : 'estimate';
        nocache_headers();
        header( 'Content-Type: application/pdf' );
        header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $row->request_number . '-' . $suffix . '.pdf' ) . '"' );
        header( 'Content-Length: ' . strlen( $binary ) );
        echo $binary; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }
}
