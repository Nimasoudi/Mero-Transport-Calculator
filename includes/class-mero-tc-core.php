<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Mero_TC_Core {
    private static $instance = null;
    const OPTION = 'mero_tc_settings';

    public static function instance() {
        if ( null === self::$instance ) { self::$instance = new self(); }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
        add_action( 'wp_ajax_mero_tc_quote', array( $this, 'ajax_quote' ) );
        add_action( 'wp_ajax_nopriv_mero_tc_quote', array( $this, 'ajax_quote' ) );
        add_shortcode( 'mero_transport_calculator', array( $this, 'shortcode' ) );
    }

    public static function defaults() {
        return array(
            'currency_symbol' => '€',
            'currency_position' => 'right',
            'base_fee' => 120,
            'rate_per_km' => 1.8,
            'stair_fee' => 12,
            'mover_fee' => 35,
            'tax_percent' => 0,
            'move_types' => "residential|Residential|1\ncommercial|Commercial|1.2\nlong_distance|Long distance|1.15\npacking_only|Packing only|0.65\nstorage|Storage|0.8\nspecialty|Specialty|1.3",
            'space_sizes' => "studio|Studio (~350 cu ft)|350|2|0.85\n1_bedroom|1 Bedroom (~600 cu ft)|600|2|1\n2_bedroom|2 Bedroom (~900 cu ft)|900|3|1.15\n3_bedroom|3 Bedroom (~1400 cu ft)|1400|3|1.35\n4_plus|4+ Bedroom (~2000 cu ft)|2000|4|1.6\noffice|Office (~1800 cu ft)|1800|4|1.5",
            'early_discount_weeks' => 3,
            'early_discount_percent' => 0,
            'addons' => implode( "\n", array( 'packing|' . __( 'Full packing', 'mero-transport-calculator' ) . '|80', 'unpacking|' . __( 'Unpacking', 'mero-transport-calculator' ) . '|45', 'storage|' . __( 'One month storage', 'mero-transport-calculator' ) . '|90', 'piano|' . __( 'Piano / specialty item', 'mero-transport-calculator' ) . '|120', 'disassembly|' . __( 'Furniture disassembly', 'mero-transport-calculator' ) . '|35' ) ),
        );
    }

    public function settings() {
        return wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
    }

    public function admin_menu() {
        add_menu_page(
            __( 'Transport Calculator', 'mero-transport-calculator' ),
            __( 'Transport Calculator', 'mero-transport-calculator' ),
            'manage_options',
            'mero-transport-calculator',
            array( $this, 'settings_page' ),
            'dashicons-calculator',
            58
        );
    }

    public function register_settings() {
        register_setting( 'mero_tc_group', self::OPTION, array( $this, 'sanitize_settings' ) );
    }

    public function sanitize_settings( $input ) {
        $defaults = self::defaults();
        $out = array();
        $out['currency_symbol'] = isset( $input['currency_symbol'] ) ? sanitize_text_field( $input['currency_symbol'] ) : $defaults['currency_symbol'];
        $out['currency_position'] = ( isset( $input['currency_position'] ) && 'left' === $input['currency_position'] ) ? 'left' : 'right';
        foreach ( array( 'base_fee', 'rate_per_km', 'stair_fee', 'mover_fee', 'tax_percent' ) as $key ) {
            $out[$key] = isset( $input[$key] ) ? max( 0, (float) $input[$key] ) : $defaults[$key];
        }
        $out['move_types'] = isset( $input['move_types'] ) ? sanitize_textarea_field( $input['move_types'] ) : $defaults['move_types'];
        $out['space_sizes'] = isset( $input['space_sizes'] ) ? sanitize_textarea_field( $input['space_sizes'] ) : $defaults['space_sizes'];
        $out['early_discount_weeks'] = isset( $input['early_discount_weeks'] ) ? min( 52, max( 1, absint( $input['early_discount_weeks'] ) ) ) : $defaults['early_discount_weeks'];
        $out['early_discount_percent'] = isset( $input['early_discount_percent'] ) ? min( 100, max( 0, (float) $input['early_discount_percent'] ) ) : $defaults['early_discount_percent'];
        $out['addons'] = isset( $input['addons'] ) ? sanitize_textarea_field( $input['addons'] ) : $defaults['addons'];
        return $out;
    }

    public function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $s = $this->settings();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Mero Transport Calculator', 'mero-transport-calculator' ); ?></h1>
            <p><?php esc_html_e( 'Configure the default estimate rates. Each amount uses the selected calculator currency; no currency conversion is performed.', 'mero-transport-calculator' ); ?></p>
            <form method="post" action="options.php">
                <?php settings_fields( 'mero_tc_group' ); ?>
                <table class="form-table" role="presentation">
                    <tr><th><label for="mero-tc-currency"><?php esc_html_e( 'Currency symbol', 'mero-transport-calculator' ); ?></label></th><td><input id="mero-tc-currency" name="<?php echo esc_attr( self::OPTION ); ?>[currency_symbol]" value="<?php echo esc_attr( $s['currency_symbol'] ); ?>" class="regular-text"></td></tr>
                    <tr><th><?php esc_html_e( 'Currency position', 'mero-transport-calculator' ); ?></th><td><select name="<?php echo esc_attr( self::OPTION ); ?>[currency_position]"><option value="right" <?php selected( $s['currency_position'], 'right' ); ?>><?php esc_html_e( 'After amount', 'mero-transport-calculator' ); ?></option><option value="left" <?php selected( $s['currency_position'], 'left' ); ?>><?php esc_html_e( 'Before amount', 'mero-transport-calculator' ); ?></option></select></td></tr>
                    <?php
                    $labels = array( 'base_fee' => 'Base fee', 'rate_per_km' => 'Rate per km', 'stair_fee' => 'Fee per flight of stairs', 'mover_fee' => 'Fee per mover', 'tax_percent' => 'Tax (%)' );
                    foreach ( $labels as $key => $label ) : ?>
                    <tr><th><label for="mero-tc-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input type="number" min="0" step="0.01" id="mero-tc-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[$key] ); ?>"></td></tr>
                    <?php endforeach; ?>
                    <tr><th><label for="mero-tc-move-types"><?php esc_html_e( 'Move types (key|label|price multiplier)', 'mero-transport-calculator' ); ?></label></th><td><textarea id="mero-tc-move-types" rows="6" class="large-text code" name="<?php echo esc_attr( self::OPTION ); ?>[move_types]"><?php echo esc_textarea( $s['move_types'] ); ?></textarea></td></tr>
                    <tr><th><label for="mero-tc-space-sizes"><?php esc_html_e( 'Space sizes (key|label|volume cu ft|recommended movers|price multiplier)', 'mero-transport-calculator' ); ?></label></th><td><textarea id="mero-tc-space-sizes" rows="7" class="large-text code" name="<?php echo esc_attr( self::OPTION ); ?>[space_sizes]"><?php echo esc_textarea( $s['space_sizes'] ); ?></textarea></td></tr>
                    <tr><th><label for="mero-tc-discount-weeks"><?php esc_html_e( 'Early booking discount threshold (weeks)', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="1" max="52" id="mero-tc-discount-weeks" name="<?php echo esc_attr( self::OPTION ); ?>[early_discount_weeks]" value="<?php echo esc_attr( $s['early_discount_weeks'] ); ?>"></td></tr>
                    <tr><th><label for="mero-tc-discount-percent"><?php esc_html_e( 'Early booking discount (%)', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="0" max="100" step="0.01" id="mero-tc-discount-percent" name="<?php echo esc_attr( self::OPTION ); ?>[early_discount_percent]" value="<?php echo esc_attr( $s['early_discount_percent'] ); ?>"></td></tr>
                    <tr><th><label for="mero-tc-addons"><?php esc_html_e( 'Add-ons (one per line: key|label|price)', 'mero-transport-calculator' ); ?></label></th><td><textarea id="mero-tc-addons" rows="8" class="large-text code" name="<?php echo esc_attr( self::OPTION ); ?>[addons]"><?php echo esc_textarea( $s['addons'] ); ?></textarea><p class="description">packing|Full packing|80</p></td></tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function register_assets() {
        wp_register_style( 'mero-tc-front', MERO_TC_URL . 'assets/css/calculator.css', array(), MERO_TC_VERSION );
        wp_register_script( 'mero-tc-front', MERO_TC_URL . 'assets/js/calculator.js', array(), MERO_TC_VERSION, true );
        wp_localize_script( 'mero-tc-front', 'MeroTC', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'mero_tc_quote' ),
            'currency' => $this->settings()['currency_symbol'],
            'position' => $this->settings()['currency_position'],
            'strings' => array( 'calculating' => __( 'Calculating…', 'mero-transport-calculator' ), 'error' => __( 'Unable to calculate this estimate. Please try again.', 'mero-transport-calculator' ) ),
        ) );
    }

    public function shortcode( $atts = array() ) {
        $atts = shortcode_atts( array( 'heading' => __( 'Calculate your transport cost', 'mero-transport-calculator' ), 'instance_id' => '' ), $atts, 'mero_transport_calculator' );
        $heading_id = sanitize_key( $atts['instance_id'] );
        $heading = class_exists( 'Mero_TC_WPML' ) ? Mero_TC_WPML::translate( 'widget_heading_' . ( $heading_id ? $heading_id : 'shortcode' ), $atts['heading'] ) : $atts['heading'];
        wp_enqueue_style( 'mero-tc-front' );
        wp_enqueue_script( 'mero-tc-front' );
        $s = $this->settings();
        $addons = $this->get_addons( $s );
        ob_start(); ?>
        <div class="mero-tc" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
            <div class="mero-tc__intro"><span class="mero-tc__eyebrow"><?php esc_html_e( 'LIVE ESTIMATE', 'mero-transport-calculator' ); ?></span><h2><?php echo esc_html( $heading ); ?></h2><p><?php esc_html_e( 'Adjust your move details to see an indicative estimate.', 'mero-transport-calculator' ); ?></p></div>
            <div class="mero-tc__layout">
                <form class="mero-tc__form">
                    <label><?php esc_html_e( 'Move type', 'mero-transport-calculator' ); ?><select name="move_type"><?php foreach ( $this->get_rows( $s['move_types'], 3 ) as $type ) : ?><option value="<?php echo esc_attr( $type[0] ); ?>" data-multiplier="<?php echo esc_attr( $type[2] ); ?>"><?php echo esc_html( class_exists( 'Mero_TC_WPML' ) ? Mero_TC_WPML::translate( 'move_type_' . $type[0], $type[1] ) : $type[1] ); ?></option><?php endforeach; ?></select></label>
                    <label><?php esc_html_e( 'Home / space size', 'mero-transport-calculator' ); ?><select name="space_size"><?php foreach ( $this->get_rows( $s['space_sizes'], 5 ) as $size ) : ?><option value="<?php echo esc_attr( $size[0] ); ?>" data-volume="<?php echo esc_attr( $size[2] ); ?>" data-movers="<?php echo esc_attr( $size[3] ); ?>" data-multiplier="<?php echo esc_attr( $size[4] ); ?>"><?php echo esc_html( class_exists( 'Mero_TC_WPML' ) ? Mero_TC_WPML::translate( 'space_size_' . $size[0], $size[1] ) : $size[1] ); ?></option><?php endforeach; ?></select></label>
                    <label><?php esc_html_e( 'Distance (km)', 'mero-transport-calculator' ); ?><input type="number" name="distance" min="0" max="5000" value="25" step="1"></label>
                    <div class="mero-tc__range"><input type="range" min="1" max="500" value="25" aria-label="<?php esc_attr_e( 'Distance in kilometres', 'mero-transport-calculator' ); ?>" data-distance-range></div>
                    <div class="mero-tc__two"><label><?php esc_html_e( 'Flights at pickup', 'mero-transport-calculator' ); ?><input type="number" name="stairs_from" min="0" max="100" value="0"></label><label><?php esc_html_e( 'Flights at drop-off', 'mero-transport-calculator' ); ?><input type="number" name="stairs_to" min="0" max="100" value="0"></label></div>
                    <div class="mero-tc__two"><label><?php esc_html_e( 'Moving from', 'mero-transport-calculator' ); ?><input type="text" name="from_address" maxlength="180"></label><label><?php esc_html_e( 'Moving to', 'mero-transport-calculator' ); ?><input type="text" name="to_address" maxlength="180"></label></div>
                    <fieldset><legend><?php esc_html_e( 'Additional services', 'mero-transport-calculator' ); ?></legend><?php foreach ( $addons as $addon ) : ?><label class="mero-tc__addon"><input type="checkbox" name="addons[]" value="<?php echo esc_attr( $addon['key'] ); ?>"><span><?php echo esc_html( class_exists( 'Mero_TC_WPML' ) ? Mero_TC_WPML::translate( 'addon_' . $addon['key'], $addon['label'] ) : $addon['label'] ); ?></span><small><?php echo esc_html( $this->money( $addon['price'], $s ) ); ?></small></label><?php endforeach; ?></fieldset>
                    <div class="mero-tc__two"><label><?php esc_html_e( 'Preferred move date', 'mero-transport-calculator' ); ?><input type="date" name="move_date"></label><label><?php esc_html_e( 'Number of movers', 'mero-transport-calculator' ); ?><input type="number" name="movers" min="1" max="20" value="2" data-mero-movers></label></div>
                    <label><?php esc_html_e( 'Anything else we should know? (max. 500 characters)', 'mero-transport-calculator' ); ?><textarea name="message" maxlength="500" rows="3"></textarea></label>
                    <button class="mero-tc__submit" type="button" data-mero-submit><?php esc_html_e( 'Update estimate', 'mero-transport-calculator' ); ?></button>
                    <p class="mero-tc__disclaimer"><?php esc_html_e( 'This is a non-binding estimate and not a final offer.', 'mero-transport-calculator' ); ?></p>
                </form>
                <aside class="mero-tc__summary"><span><?php esc_html_e( 'YOUR LIVE ESTIMATE', 'mero-transport-calculator' ); ?></span><strong data-mero-total><?php echo esc_html( $this->money( 0, $s ) ); ?></strong><div class="mero-tc__line"><span><?php esc_html_e( 'Base fee', 'mero-transport-calculator' ); ?></span><b data-mero-base>—</b></div><div class="mero-tc__line"><span><?php esc_html_e( 'Distance & services', 'mero-transport-calculator' ); ?></span><b data-mero-extra>—</b></div><div class="mero-tc__line"><span><?php esc_html_e( 'Early booking discount', 'mero-transport-calculator' ); ?></span><b data-mero-discount>—</b></div><div class="mero-tc__line"><span><?php esc_html_e( 'Tax', 'mero-transport-calculator' ); ?></span><b data-mero-tax>—</b></div><div class="mero-tc__line mero-tc__grand"><span><?php esc_html_e( 'Estimated total', 'mero-transport-calculator' ); ?></span><b data-mero-total-line>—</b></div><p data-mero-status aria-live="polite"></p></aside>
            </div>
        </div>
        <?php return ob_get_clean();
    }

    private function get_rows( $raw, $columns ) {
        $rows = array();
        foreach ( preg_split( '/\\r\\n|\\r|\\n/', (string) $raw ) as $line ) {
            $parts = array_map( 'trim', explode( '|', $line ) );
            if ( count( $parts ) >= $columns && '' !== $parts[0] && '' !== $parts[1] ) {
                $parts[0] = sanitize_key( $parts[0] );
                $parts[1] = sanitize_text_field( $parts[1] );
                for ( $i = 2; $i < $columns; $i++ ) { $parts[$i] = max( 0, (float) $parts[$i] ); }
                $rows[] = $parts;
            }
        }
        return $rows;
    }

    private function get_addons( $settings ) {
        $items = array();
        foreach ( preg_split( '/\r\n|\r|\n/', $settings['addons'] ) as $line ) {
            $parts = array_map( 'trim', explode( '|', $line ) );
            if ( count( $parts ) >= 3 && '' !== $parts[0] ) {
                $items[] = array( 'key' => sanitize_key( $parts[0] ), 'label' => sanitize_text_field( $parts[1] ), 'price' => max( 0, (float) $parts[2] ) );
            }
        }
        return $items;
    }

    private function money( $amount, $settings ) {
        $formatted = number_format_i18n( (float) $amount, 2 );
        return 'left' === $settings['currency_position'] ? $settings['currency_symbol'] . $formatted : $formatted . ' ' . $settings['currency_symbol'];
    }

    public function ajax_quote() {
        check_ajax_referer( 'mero_tc_quote', 'nonce' );
        $s = $this->settings();
        $distance = isset( $_POST['distance'] ) ? min( 5000, max( 0, (float) wp_unslash( $_POST['distance'] ) ) ) : 0;
        $move_type = isset( $_POST['move_type'] ) ? sanitize_key( wp_unslash( $_POST['move_type'] ) ) : '';
        $space_size = isset( $_POST['space_size'] ) ? sanitize_key( wp_unslash( $_POST['space_size'] ) ) : '';
        $type_row = null;
        foreach ( $this->get_rows( $s['move_types'], 3 ) as $row ) { if ( $row[0] === $move_type ) { $type_row = $row; break; } }
        $size_row = null;
        foreach ( $this->get_rows( $s['space_sizes'], 5 ) as $row ) { if ( $row[0] === $space_size ) { $size_row = $row; break; } }
        if ( ! $type_row || ! $size_row ) { wp_send_json_error( array( 'message' => 'Invalid move configuration.' ), 400 ); }
        $stairs = ( isset( $_POST['stairs_from'] ) ? min( 100, max( 0, absint( $_POST['stairs_from'] ) ) ) : 0 ) + ( isset( $_POST['stairs_to'] ) ? min( 100, max( 0, absint( $_POST['stairs_to'] ) ) ) : 0 );
        $movers = isset( $_POST['movers'] ) ? min( 20, max( 1, absint( $_POST['movers'] ) ) ) : 2;
        $type_multiplier = (float) $type_row[2];
        $size_multiplier = (float) $size_row[4];
        $base = (float) $s['base_fee'] * $type_multiplier * $size_multiplier;
        $extra = ( $distance * (float) $s['rate_per_km'] * $type_multiplier ) + ( $stairs * (float) $s['stair_fee'] ) + ( $movers * (float) $s['mover_fee'] );
        $selected = isset( $_POST['addons'] ) && is_array( $_POST['addons'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['addons'] ) ) : array();
        foreach ( $this->get_addons( $s ) as $addon ) {
            if ( in_array( $addon['key'], $selected, true ) ) { $extra += $addon['price']; }
        }
        $subtotal = $base + $extra;
        $discount = 0;
        $move_date = isset( $_POST['move_date'] ) ? sanitize_text_field( wp_unslash( $_POST['move_date'] ) ) : '';
        if ( $move_date && preg_match( '/^\\d{4}-\\d{2}-\\d{2}$/', $move_date ) && (float) $s['early_discount_percent'] > 0 ) {
            $date = DateTimeImmutable::createFromFormat( '!Y-m-d', $move_date, wp_timezone() );
            $today = new DateTimeImmutable( 'today', wp_timezone() );
            $minimum_date = $today->modify( '+' . absint( $s['early_discount_weeks'] ) . ' weeks' );
            if ( $date && $date->format( 'Y-m-d' ) === $move_date && $date >= $minimum_date ) { $discount = $subtotal * ( (float) $s['early_discount_percent'] / 100 ); }
        }
        $taxable = max( 0, $subtotal - $discount );
        $tax = $taxable * ( (float) $s['tax_percent'] / 100 );
        $total = $taxable + $tax;
        wp_send_json_success( array(
            'base' => $this->money( $base, $s ),
            'extra' => $this->money( $extra, $s ),
            'tax' => $this->money( $tax, $s ),
            'discount' => $discount > 0 ? '-' . $this->money( $discount, $s ) : $this->money( 0, $s ),
            'total' => $this->money( $total, $s ),
            'total_raw' => round( $total, 2 ),
        ) );
    }
}
