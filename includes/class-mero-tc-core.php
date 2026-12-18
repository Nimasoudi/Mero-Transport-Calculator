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
        add_action( 'update_option_' . self::OPTION, array( $this, 'register_wpml_strings' ), 10, 2 );
        add_action( 'added_option', array( $this, 'register_wpml_strings_on_add' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
        add_action( 'wp_ajax_mero_tc_quote', array( $this, 'ajax_quote' ) );
        add_action( 'wp_ajax_nopriv_mero_tc_quote', array( $this, 'ajax_quote' ) );
        add_action( 'wp_ajax_mero_tc_route', array( $this, 'ajax_route' ) );
        add_action( 'wp_ajax_nopriv_mero_tc_route', array( $this, 'ajax_route' ) );
        add_action( 'wp_ajax_mero_tc_test_routing', array( $this, 'ajax_test_routing' ) );
        add_action( 'wp_ajax_mero_tc_submit_request', array( $this, 'ajax_submit_request' ) );
        add_action( 'wp_ajax_nopriv_mero_tc_submit_request', array( $this, 'ajax_submit_request' ) );
        $requests = new Mero_TC_Requests();
        $requests->register_hooks();
        Mero_TC_Documents::register_hooks();
        add_shortcode( 'mero_transport_calculator', array( $this, 'shortcode' ) );
    }

    public static function defaults() {
        return array(
            'default_language' => 'auto',
            'persian_calendar' => 'jalali',
            'currency_symbol' => '€',
            'currency_position' => 'right',
            'base_fee' => 120,
            'rate_per_km' => 1.8,
            'stair_fee' => 12,
            'mover_fee' => 35,
            'tax_percent' => 0,
            'deposit_percent' => 15,
            'estimate_base_hours' => 1.5,
            'estimate_hours_per_600_sqft' => 1.25,
            'estimate_km_per_hour' => 80,
            'estimate_truck_small_max' => 600,
            'estimate_truck_medium_max' => 1200,
            'estimate_insurance_text' => '',
            'estimate_flat_rate_text' => '',
            'estimate_on_time_text' => '',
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
            'google_maps_browser_key' => '',
            'google_routes_server_key' => '',
            'google_maps_enabled' => 0,
            'leaflet_maps_enabled' => 0,
            'heigit_api_key' => '',
            'routing_enabled_services' => array( 'osrm' => 1, 'heigit' => 1, 'graphhopper' => 0, 'valhalla' => 0 ),
            'routing_default' => 'osrm',
            'routing_priority' => 'osrm,heigit,graphhopper,valhalla',
            'osrm_endpoint' => 'https://router.project-osrm.org/route/v1/driving',
            'heigit_endpoint' => 'https://api.heigit.org/openrouteservice/v2/directions/driving-car/geojson',
            'graphhopper_endpoint' => 'https://graphhopper.com/api/1/route',
            'valhalla_endpoint' => 'https://valhalla1.openstreetmap.de/route',
            'graphhopper_api_key' => '',
            'map_tile_url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            'data_retention_days' => 0,
            'data_retention_action' => 'delete',
            'privacy_policy_version' => '1.0',
            'pricing_rules' => wp_json_encode( Mero_TC_Pricing_Engine::defaults(), JSON_PRETTY_PRINT ),
            'addons' => implode( "\n", array( 'packing|' . 'Full packing' . '|80', 'unpacking|' . 'Unpacking' . '|45', 'storage|' . 'One month storage' . '|90', 'piano|' . 'Piano / specialty item' . '|120', 'disassembly|' . 'Furniture disassembly' . '|35' ) ),
        );
    }

    public function settings( $profile_id = 'default' ) {
        $global = wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
        if ( 'default' === $profile_id ) { return $global; }
        if ( empty( $global['profiles'] ) || ! is_array( $global['profiles'] ) ) { return null; }
        foreach ( $global['profiles'] as $profile ) {
            if ( isset( $profile['id'] ) && hash_equals( (string) $profile['id'], (string) $profile_id ) ) {
                return array_merge( $global, $profile['settings'] );
            }
        }
        return null;
    }

    private function profile_token( $profile_id ) {
        return hash_hmac( 'sha256', (string) $profile_id, wp_salt( 'auth' ) );
    }

    public function profile_options() {
        $options = array( 'default' => __( 'Default settings', 'mero-transport-calculator' ) );
        $settings = $this->settings();
        if ( ! empty( $settings['profiles'] ) && is_array( $settings['profiles'] ) ) {
            foreach ( $settings['profiles'] as $profile ) {
                if ( ! empty( $profile['id'] ) && ! empty( $profile['name'] ) ) {
                    $options[ $profile['id'] ] = Mero_TC_Locale::translate_custom( $profile['name'], Mero_TC_Locale::resolve(), 'Pricing profile name' );
                }
            }
        }
        return $options;
    }

    private function sanitize_profile_settings( $input ) {
        $defaults = self::defaults();
        $out = array();
        $out['currency_symbol'] = isset( $input['currency_symbol'] ) ? sanitize_text_field( $input['currency_symbol'] ) : $defaults['currency_symbol'];
        $out['currency_position'] = ( isset( $input['currency_position'] ) && 'left' === $input['currency_position'] ) ? 'left' : 'right';
        $out['deposit_percent'] = isset( $input['deposit_percent'] ) ? min( 100, max( 0, (float) $input['deposit_percent'] ) ) : $defaults['deposit_percent'];
        $out['estimate_insurance_text'] = isset( $input['estimate_insurance_text'] ) ? sanitize_text_field( $input['estimate_insurance_text'] ) : '';
        $out['estimate_flat_rate_text'] = isset( $input['estimate_flat_rate_text'] ) ? sanitize_text_field( $input['estimate_flat_rate_text'] ) : '';
        $out['estimate_on_time_text'] = isset( $input['estimate_on_time_text'] ) ? sanitize_text_field( $input['estimate_on_time_text'] ) : '';
        foreach ( array( 'estimate_base_hours', 'estimate_hours_per_600_sqft', 'estimate_km_per_hour', 'estimate_truck_small_max', 'estimate_truck_medium_max' ) as $key ) {
            $out[ $key ] = isset( $input[ $key ] ) ? max( 1, (float) $input[ $key ] ) : $defaults[ $key ];
        }
        foreach ( array( 'base_fee', 'rate_per_km', 'stair_fee', 'mover_fee', 'tax_percent' ) as $key ) {
            $out[ $key ] = isset( $input[ $key ] ) ? max( 0, (float) $input[ $key ] ) : $defaults[ $key ];
            if ( 'tax_percent' === $key ) { $out[ $key ] = min( 100, $out[ $key ] ); }
        }
        $rules = isset( $input['pricing_rules'] ) ? $input['pricing_rules'] : $defaults['pricing_rules'];
        $out['pricing_rules'] = wp_json_encode( Mero_TC_Pricing_Engine::sanitize( $rules ), JSON_PRETTY_PRINT );
        if ( isset( $input['addons_items_present'] ) ) {
            $addon_items = isset( $input['addons_items'] ) && is_array( $input['addons_items'] ) ? $input['addons_items'] : array();
            $addon_lines = array();
            foreach ( $addon_items as $addon ) {
                if ( ! is_array( $addon ) ) { continue; }
                $key = isset( $addon['key'] ) ? sanitize_key( $addon['key'] ) : '';
                $label = isset( $addon['label'] ) ? sanitize_text_field( $addon['label'] ) : '';
                $price = isset( $addon['price'] ) ? max( 0, (float) $addon['price'] ) : 0;
                $caption = isset( $addon['caption'] ) ? sanitize_text_field( $addon['caption'] ) : '';
                if ( '' !== $key && '' !== $label ) { $addon_lines[] = $key . '|' . $label . '|' . $price . '|' . $caption; }
            }
            $out['addons'] = implode( "\n", $addon_lines );
        } else {
            $out['addons'] = isset( $input['addons'] ) ? sanitize_textarea_field( $input['addons'] ) : $defaults['addons'];
        }
        return $out;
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

    public function admin_assets( $hook ) {
        $settings_hook = 'toplevel_page_mero-transport-calculator';
        $requests_hook = 'mero-transport-calculator_page_mero-transport-requests';
        if ( ! in_array( $hook, array( $settings_hook, $requests_hook ), true ) ) { return; }
        wp_enqueue_style( 'mero-tc-admin', MERO_TC_URL . 'assets/css/admin-profiles.css', array(), MERO_TC_VERSION );
        if ( $settings_hook === $hook ) {
            wp_enqueue_script( 'mero-tc-admin', MERO_TC_URL . 'assets/js/admin-profiles.js', array(), MERO_TC_VERSION, true );
        wp_localize_script( 'mero-tc-admin', 'MeroTCAdmin', array(
            'maxProfiles' => 30,
            'confirmRemove' => __( 'Remove this pricing profile?', 'mero-transport-calculator' ),
            'addonLabels' => array(
                'key' => __( 'Key', 'mero-transport-calculator' ),
                'label' => __( 'Label', 'mero-transport-calculator' ),
                'caption' => __( 'Caption / short description', 'mero-transport-calculator' ),
                'price' => __( 'Price', 'mero-transport-calculator' ),
                'remove' => __( 'Remove', 'mero-transport-calculator' ),
            ),
            'optionLabels' => array(
                'key' => __( 'Key', 'mero-transport-calculator' ),
                'keySize' => __( 'Size key (numeric)', 'mero-transport-calculator' ),
                'label' => __( 'Label', 'mero-transport-calculator' ),
                'multiplier' => __( 'Multiplier', 'mero-transport-calculator' ),
                'fixedFee' => __( 'Fixed fee', 'mero-transport-calculator' ),
                'movers' => __( 'Recommended movers', 'mero-transport-calculator' ),
                'order' => __( 'Order', 'mero-transport-calculator' ),
                'enabled' => __( 'Enabled', 'mero-transport-calculator' ),
                'remove' => __( 'Remove', 'mero-transport-calculator' ),
            ),
        ) );
        }
    }

    public function register_wpml_strings_on_add( $option, $value ) {
        if ( self::OPTION === $option ) { $this->register_wpml_strings( array(), $value ); }
    }

    public function register_wpml_strings( $old_value, $value ) {
        if ( ! is_array( $value ) ) { return; }
        $this->register_wpml_strings_for_settings( $value );
        if ( ! empty( $value['profiles'] ) && is_array( $value['profiles'] ) ) {
            foreach ( $value['profiles'] as $profile ) {
                if ( ! is_array( $profile ) ) { continue; }
                $profile_id = isset( $profile['id'] ) ? sanitize_key( $profile['id'] ) : 'profile';
                if ( ! empty( $profile['name'] ) ) { Mero_TC_Locale::register_custom_string( $profile['name'], 'Pricing profile name' ); }
                $profile_settings = isset( $profile['settings'] ) && is_array( $profile['settings'] ) ? $profile['settings'] : $profile;
                $this->register_wpml_strings_for_settings( $profile_settings );
            }
        }
    }

    private function register_wpml_strings_for_settings( $settings ) {
        foreach ( array( 'company_name' => 'Company name', 'company_address' => 'Company address' ) as $key => $label ) {
            if ( isset( $settings[ $key ] ) ) {
                Mero_TC_Locale::register_custom_string( $settings[ $key ], $label );
            }
        }
        if ( ! empty( $settings['addons'] ) ) {
            foreach ( preg_split( '/\r\n|\r|\n/', (string) $settings['addons'] ) as $line ) {
                $parts = array_map( 'trim', explode( '|', $line ) );
                if ( count( $parts ) >= 3 && '' !== $parts[0] ) {
                    Mero_TC_Locale::register_custom_string( $parts[1], 'Add-on service' );
                }
            }
        }
        $rules = Mero_TC_Pricing_Engine::sanitize( isset( $settings['pricing_rules'] ) ? $settings['pricing_rules'] : null );
        foreach ( array( 'move_types' => 'Move type option', 'space_sizes' => 'Space size option' ) as $group => $label ) {
            foreach ( $rules[ $group ] as $option ) {
                if ( ! empty( $option['label'] ) ) {
                    Mero_TC_Locale::register_custom_string( $option['label'], $label );
                }
            }
        }
    }

    public function sanitize_settings( $input ) {
        $defaults = self::defaults();
        $out = array();
        $out['default_language'] = isset( $input['default_language'] ) && in_array( $input['default_language'], array( 'auto', 'en', 'de', 'fa' ), true ) ? $input['default_language'] : 'auto';
        $out['persian_calendar'] = isset( $input['persian_calendar'] ) && 'gregorian' === $input['persian_calendar'] ? 'gregorian' : 'jalali';
        $out['currency_symbol'] = isset( $input['currency_symbol'] ) ? sanitize_text_field( $input['currency_symbol'] ) : $defaults['currency_symbol'];
        $out['currency_position'] = ( isset( $input['currency_position'] ) && 'left' === $input['currency_position'] ) ? 'left' : 'right';
        $out['deposit_percent'] = isset( $input['deposit_percent'] ) ? min( 100, max( 0, (float) $input['deposit_percent'] ) ) : $defaults['deposit_percent'];
        $out['estimate_insurance_text'] = isset( $input['estimate_insurance_text'] ) ? sanitize_text_field( $input['estimate_insurance_text'] ) : '';
        $out['estimate_flat_rate_text'] = isset( $input['estimate_flat_rate_text'] ) ? sanitize_text_field( $input['estimate_flat_rate_text'] ) : '';
        $out['estimate_on_time_text'] = isset( $input['estimate_on_time_text'] ) ? sanitize_text_field( $input['estimate_on_time_text'] ) : '';
        foreach ( array( 'estimate_base_hours', 'estimate_hours_per_600_sqft', 'estimate_km_per_hour', 'estimate_truck_small_max', 'estimate_truck_medium_max' ) as $key ) {
            $out[ $key ] = isset( $input[ $key ] ) ? max( 1, (float) $input[ $key ] ) : $defaults[ $key ];
        }
        foreach ( array( 'base_fee', 'rate_per_km', 'stair_fee', 'mover_fee', 'tax_percent' ) as $key ) {
            $out[ $key ] = isset( $input[ $key ] ) ? max( 0, (float) $input[ $key ] ) : $defaults[ $key ];
            if ( 'tax_percent' === $key ) { $out[ $key ] = min( 100, $out[ $key ] ); }
        }
        $out['addons'] = isset( $input['addons'] ) ? sanitize_textarea_field( $input['addons'] ) : $defaults['addons'];
        $document_defaults = Mero_TC_Documents::defaults();
        $out['admin_email'] = isset( $input['admin_email'] ) ? sanitize_email( $input['admin_email'] ) : $document_defaults['admin_email'];
        $out['email_customer_enabled'] = ! empty( $input['email_customer_enabled'] ) ? 1 : 0;
        $out['email_admin_enabled'] = ! empty( $input['email_admin_enabled'] ) ? 1 : 0;
        $out['company_name'] = isset( $input['company_name'] ) ? sanitize_text_field( $input['company_name'] ) : $document_defaults['company_name'];
        $out['company_address'] = isset( $input['company_address'] ) ? sanitize_textarea_field( $input['company_address'] ) : '';
        $out['company_email'] = isset( $input['company_email'] ) ? sanitize_email( $input['company_email'] ) : $document_defaults['company_email'];
        $out['company_phone'] = isset( $input['company_phone'] ) ? sanitize_text_field( $input['company_phone'] ) : '';
        $out['company_website'] = isset( $input['company_website'] ) ? esc_url_raw( $input['company_website'] ) : $document_defaults['company_website'];
        $out['company_logo_id'] = isset( $input['company_logo_id'] ) ? absint( $input['company_logo_id'] ) : 0;
        $out['proforma_prefix'] = isset( $input['proforma_prefix'] ) ? sanitize_text_field( $input['proforma_prefix'] ) : 'PRO';
        $out['proforma_validity_days'] = isset( $input['proforma_validity_days'] ) ? min( 365, max( 1, absint( $input['proforma_validity_days'] ) ) ) : 14;
        $out['google_maps_enabled'] = 0;
        $out['google_maps_browser_key'] = '';
        $out['google_routes_server_key'] = '';
        $out['leaflet_maps_enabled'] = ! empty( $input['leaflet_maps_enabled'] ) ? 1 : 0;
        $existing = get_option( self::OPTION, array() );
        $out['heigit_api_key'] = ! empty( $input['heigit_api_key'] ) ? sanitize_text_field( $input['heigit_api_key'] ) : ( isset( $existing['heigit_api_key'] ) ? $existing['heigit_api_key'] : '' );
        $out['graphhopper_api_key'] = ! empty( $input['graphhopper_api_key'] ) ? sanitize_text_field( $input['graphhopper_api_key'] ) : ( isset( $existing['graphhopper_api_key'] ) ? $existing['graphhopper_api_key'] : '' );
        $service_keys = array( 'osrm', 'heigit', 'graphhopper', 'valhalla' );
        $out['routing_enabled_services'] = array();
        foreach ( $service_keys as $service_key ) { $out['routing_enabled_services'][ $service_key ] = ! empty( $input['routing_enabled_services'][ $service_key ] ) ? 1 : 0; }
        $out['routing_enabled_services']['osrm'] = isset( $input['routing_enabled_services'] ) ? $out['routing_enabled_services']['osrm'] : 1;
        $out['routing_default'] = isset( $input['routing_default'] ) && in_array( $input['routing_default'], $service_keys, true ) ? $input['routing_default'] : 'osrm';
        $priority = isset( $input['routing_priority'] ) ? sanitize_text_field( $input['routing_priority'] ) : 'osrm,heigit,graphhopper,valhalla';
        $priority_parts = array_values( array_unique( array_intersect( array_map( 'trim', explode( ',', strtolower( $priority ) ) ), $service_keys ) ) );
        foreach ( $service_keys as $service_key ) { if ( ! in_array( $service_key, $priority_parts, true ) ) { $priority_parts[] = $service_key; } }
        $out['routing_priority'] = implode( ',', $priority_parts );
        foreach ( array( 'osrm_endpoint', 'heigit_endpoint', 'graphhopper_endpoint', 'valhalla_endpoint' ) as $endpoint_key ) {
            $candidate = isset( $input[ $endpoint_key ] ) ? esc_url_raw( trim( $input[ $endpoint_key ] ) ) : $defaults[ $endpoint_key ];
            $out[ $endpoint_key ] = ( 0 === strpos( $candidate, 'https://' ) ) ? untrailingslashit( $candidate ) : $defaults[ $endpoint_key ];
        }
        $tile_url = isset( $input['map_tile_url'] ) ? trim( (string) $input['map_tile_url'] ) : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        $tile_url = str_replace( array( '{z}', '{x}', '{y}' ), array( '__MERO_Z__', '__MERO_X__', '__MERO_Y__' ), $tile_url );
        $tile_url = esc_url_raw( $tile_url );
        $tile_url = str_replace( array( '__MERO_Z__', '__MERO_X__', '__MERO_Y__' ), array( '{z}', '{x}', '{y}' ), $tile_url );
        $out['map_tile_url'] = ( false !== strpos( $tile_url, '{z}' ) && false !== strpos( $tile_url, '{x}' ) && false !== strpos( $tile_url, '{y}' ) ) ? $tile_url : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        $allowed_retention = array( 0, 30, 90, 180, 365, 730 );
        $retention_days = isset( $input['data_retention_days'] ) ? absint( $input['data_retention_days'] ) : 0;
        $out['data_retention_days'] = in_array( $retention_days, $allowed_retention, true ) ? $retention_days : 0;
        $out['data_retention_action'] = isset( $input['data_retention_action'] ) && 'anonymize' === $input['data_retention_action'] ? 'anonymize' : 'delete';
        $out['privacy_policy_version'] = isset( $input['privacy_policy_version'] ) ? sanitize_text_field( $input['privacy_policy_version'] ) : '1.0';
        $out['privacy_policy_version'] = substr( $out['privacy_policy_version'], 0, 32 );
        $rules = isset( $input['pricing_rules'] ) ? $input['pricing_rules'] : $defaults['pricing_rules'];
        $out['pricing_rules'] = wp_json_encode( Mero_TC_Pricing_Engine::sanitize( $rules ), JSON_PRETTY_PRINT );
        $out['profiles'] = array();
        $profiles_input = isset( $input['profiles'] ) && is_array( $input['profiles'] ) ? $input['profiles'] : array();
        // Keep accepting legacy JSON payloads during migration.
        if ( empty( $profiles_input ) && isset( $input['profiles_json'] ) && is_string( $input['profiles_json'] ) ) {
            $legacy = json_decode( wp_unslash( $input['profiles_json'] ), true );
            if ( is_array( $legacy ) ) { $profiles_input = $legacy; }
        }
        $seen = array();
        foreach ( $profiles_input as $profile ) {
            if ( ! is_array( $profile ) ) { continue; }
            $id = isset( $profile['id'] ) ? sanitize_key( $profile['id'] ) : '';
            $name = isset( $profile['name'] ) ? sanitize_text_field( $profile['name'] ) : '';
            $profile_settings = isset( $profile['settings'] ) && is_array( $profile['settings'] ) ? $profile['settings'] : $profile;
            if ( '' === $id || 'default' === $id || '' === $name || isset( $seen[ $id ] ) ) { continue; }
            $seen[ $id ] = true;
            $out['profiles'][] = array( 'id' => $id, 'name' => $name, 'settings' => $this->sanitize_profile_settings( $profile_settings ) );
            if ( count( $out['profiles'] ) >= 30 ) { break; }
        }
        return $out;
    }

    public function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $s = $this->settings();
        $profiles = ! empty( $s['profiles'] ) && is_array( $s['profiles'] ) ? $s['profiles'] : array();
        ?>
        <div class="wrap mero-tc-admin">
            <header class="mero-tc-admin__hero">
                <div class="mero-tc-admin__hero-copy">
                    <span class="mero-tc-admin__eyebrow"><?php esc_html_e( 'TRANSPORT MANAGEMENT', 'mero-transport-calculator' ); ?></span>
                    <h1><?php esc_html_e( 'Mero Transport Calculator', 'mero-transport-calculator' ); ?></h1>
                    <p><?php esc_html_e( 'Manage pricing, customer experience and integrations from one place.', 'mero-transport-calculator' ); ?></p>
                </div>
                <span class="mero-tc-admin__version"><?php echo esc_html( 'v' . MERO_TC_VERSION ); ?></span>
            </header>
            <form method="post" action="options.php">
                <?php settings_fields( 'mero_tc_group' ); ?>
                <section class="mero-tc-admin__section">
                    <h2><?php esc_html_e( 'Default pricing', 'mero-transport-calculator' ); ?></h2>
                    <p class="description"><?php esc_html_e( 'Fallback rates for existing widgets and shortcodes without a selected profile.', 'mero-transport-calculator' ); ?></p>
                    <table class="form-table" role="presentation">
                        <tr><th><label for="mero-tc-language"><?php echo esc_html( Mero_TC_Locale::translate( 'Default calculator language', Mero_TC_Locale::resolve() ) ); ?></label></th><td><select id="mero-tc-language" name="<?php echo esc_attr( self::OPTION ); ?>[default_language]"><option value="auto" <?php selected( $s['default_language'], 'auto' ); ?>><?php echo esc_html( Mero_TC_Locale::translate( 'Automatically follow the current page language (WPML when available)', Mero_TC_Locale::resolve() ) ); ?></option><option value="en" <?php selected( $s['default_language'], 'en' ); ?>><?php echo esc_html( Mero_TC_Locale::translate( 'English', Mero_TC_Locale::resolve() ) ); ?></option><option value="de" <?php selected( $s['default_language'], 'de' ); ?>><?php echo esc_html( Mero_TC_Locale::translate( 'German', Mero_TC_Locale::resolve() ) ); ?></option><option value="fa" <?php selected( $s['default_language'], 'fa' ); ?>><?php echo esc_html( Mero_TC_Locale::translate( 'Persian', Mero_TC_Locale::resolve() ) ); ?></option></select><p class="description"><?php echo esc_html( Mero_TC_Locale::translate( 'Use the automatic option to follow WPML’s current page language. Without WPML, the WordPress site locale is used.', Mero_TC_Locale::resolve() ) ); ?></p></td></tr>
                        <tr><th><label for="mero-tc-persian-calendar"><?php echo esc_html( Mero_TC_Locale::translate( 'Persian calendar system', Mero_TC_Locale::resolve() ) ); ?></label></th><td><select id="mero-tc-persian-calendar" name="<?php echo esc_attr( self::OPTION ); ?>[persian_calendar]"><option value="jalali" <?php selected( $s['persian_calendar'], 'jalali' ); ?>><?php echo esc_html( Mero_TC_Locale::translate( 'Jalali (Solar Hijri)', Mero_TC_Locale::resolve() ) ); ?></option><option value="gregorian" <?php selected( $s['persian_calendar'], 'gregorian' ); ?>><?php echo esc_html( Mero_TC_Locale::translate( 'Gregorian', Mero_TC_Locale::resolve() ) ); ?></option></select><p class="description"><?php echo esc_html( Mero_TC_Locale::translate( 'This option affects the date picker only when the calculator language is Persian. Dates are stored on the server in Gregorian YYYY-MM-DD format.', Mero_TC_Locale::resolve() ) ); ?></p></td></tr>
                        <tr><th><label for="mero-tc-currency"><?php esc_html_e( 'Currency symbol', 'mero-transport-calculator' ); ?></label></th><td><input id="mero-tc-currency" name="<?php echo esc_attr( self::OPTION ); ?>[currency_symbol]" value="<?php echo esc_attr( $s['currency_symbol'] ); ?>" class="regular-text"></td></tr>
                        <tr><th><?php esc_html_e( 'Currency position', 'mero-transport-calculator' ); ?></th><td><select name="<?php echo esc_attr( self::OPTION ); ?>[currency_position]"><option value="right" <?php selected( $s['currency_position'], 'right' ); ?>><?php esc_html_e( 'After amount', 'mero-transport-calculator' ); ?></option><option value="left" <?php selected( $s['currency_position'], 'left' ); ?>><?php esc_html_e( 'Before amount', 'mero-transport-calculator' ); ?></option></select></td></tr>
                        <?php $labels = array( 'base_fee' => 'Base fee', 'rate_per_km' => 'Rate per km', 'stair_fee' => 'Fee per flight of stairs', 'mover_fee' => 'Fee per mover', 'tax_percent' => 'Tax (%)' ); foreach ( $labels as $key => $label ) : ?>
                        <tr><th><label for="mero-tc-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( Mero_TC_Locale::translate( $label, Mero_TC_Locale::resolve() ) ); ?></label></th><td><input type="number" min="0" step="0.01" id="mero-tc-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[$key] ); ?>"></td></tr>
                        <?php endforeach; ?>
                        <tr><th><label for="mero-tc-deposit-percent"><?php esc_html_e( 'Estimate deposit (%)', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="0" max="100" step="0.5" id="mero-tc-deposit-percent" name="<?php echo esc_attr( self::OPTION ); ?>[deposit_percent]" value="<?php echo esc_attr( $s['deposit_percent'] ); ?>"><p class="description"><?php esc_html_e( 'Calculated from the live total. Set to 0 to hide the deposit.', 'mero-transport-calculator' ); ?></p></td></tr>
                        <tr><th><label for="mero-tc-base-hours"><?php esc_html_e( 'Estimate base hours', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="1" step="0.5" id="mero-tc-base-hours" name="<?php echo esc_attr( self::OPTION ); ?>[estimate_base_hours]" value="<?php echo esc_attr( $s['estimate_base_hours'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-hours-volume"><?php esc_html_e( 'Additional hours per 600 cu ft', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="1" step="0.25" id="mero-tc-hours-volume" name="<?php echo esc_attr( self::OPTION ); ?>[estimate_hours_per_600_sqft]" value="<?php echo esc_attr( $s['estimate_hours_per_600_sqft'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-km-hour"><?php esc_html_e( 'Additional hours per distance (km)', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="1" step="1" id="mero-tc-km-hour" name="<?php echo esc_attr( self::OPTION ); ?>[estimate_km_per_hour]" value="<?php echo esc_attr( $s['estimate_km_per_hour'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-truck-small"><?php esc_html_e( 'Small truck maximum space size (cu ft)', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="1" step="50" id="mero-tc-truck-small" name="<?php echo esc_attr( self::OPTION ); ?>[estimate_truck_small_max]" value="<?php echo esc_attr( $s['estimate_truck_small_max'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-truck-medium"><?php esc_html_e( 'Medium truck maximum space size (cu ft)', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="1" step="50" id="mero-tc-truck-medium" name="<?php echo esc_attr( self::OPTION ); ?>[estimate_truck_medium_max]" value="<?php echo esc_attr( $s['estimate_truck_medium_max'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-insurance-text"><?php esc_html_e( 'Insurance statement', 'mero-transport-calculator' ); ?></label></th><td><input class="large-text" id="mero-tc-insurance-text" name="<?php echo esc_attr( self::OPTION ); ?>[estimate_insurance_text]" value="<?php echo esc_attr( $s['estimate_insurance_text'] ); ?>" placeholder="Full-replacement-value insurance included"></td></tr>
                        <tr><th><label for="mero-tc-flat-text"><?php esc_html_e( 'Flat-rate statement', 'mero-transport-calculator' ); ?></label></th><td><input class="large-text" id="mero-tc-flat-text" name="<?php echo esc_attr( self::OPTION ); ?>[estimate_flat_rate_text]" value="<?php echo esc_attr( $s['estimate_flat_rate_text'] ); ?>" placeholder="Flat-rate — this number won’t change on move day"></td></tr>
                        <tr><th><label for="mero-tc-ontime-text"><?php esc_html_e( 'On-time guarantee statement', 'mero-transport-calculator' ); ?></label></th><td><input class="large-text" id="mero-tc-ontime-text" name="<?php echo esc_attr( self::OPTION ); ?>[estimate_on_time_text]" value="<?php echo esc_attr( $s['estimate_on_time_text'] ); ?>" placeholder="On-time guarantee: first hour free if we’re over 30 min late"></td></tr>
                        <tr><td colspan="2"><?php $this->render_pricing_rules_editor( self::OPTION, $s ); ?></td></tr>
                        <tr><th><label for="mero-tc-addons"><?php esc_html_e( 'Default add-ons (one per line: key|label|price)', 'mero-transport-calculator' ); ?></label></th><td><textarea id="mero-tc-addons" rows="5" class="large-text code" name="<?php echo esc_attr( self::OPTION ); ?>[addons]"><?php echo esc_textarea( $s['addons'] ); ?></textarea><p class="description"><?php esc_html_e( 'With WPML String Translation active, add-on and pricing option labels are registered automatically when you save these settings.', 'mero-transport-calculator' ); ?></p></td></tr>
                    </table>
                </section>
                <section class="mero-tc-admin__section">
                    <div class="mero-tc-admin__section-head"><div><h2><?php esc_html_e( 'Pricing profiles', 'mero-transport-calculator' ); ?></h2><p class="description"><?php esc_html_e( 'Create up to 30 profiles. Assign each profile to an Elementor widget or shortcode.', 'mero-transport-calculator' ); ?></p></div><button type="button" class="button button-secondary" data-mero-add-profile><?php esc_html_e( 'Add profile', 'mero-transport-calculator' ); ?></button></div>
                    <div class="mero-tc-profiles" data-mero-profiles>
                        <?php foreach ( $profiles as $index => $profile ) : $ps = wp_parse_args( isset( $profile['settings'] ) ? $profile['settings'] : array(), self::defaults() ); $this->render_profile_card( $index, $profile, $ps ); endforeach; ?>
                    </div>
                    <p class="description"><?php esc_html_e( 'Profile IDs must be unique. Use lowercase letters, numbers, hyphens or underscores.', 'mero-transport-calculator' ); ?></p>
                </section>

                <section class="mero-tc-admin__section">
                    <h2><?php esc_html_e( 'OpenStreetMap and multi-provider routing', 'mero-transport-calculator' ); ?></h2>
                    <p class="description"><?php esc_html_e( 'Leaflet handles map selection. Routing is attempted in priority order and automatically falls back to the next enabled provider.', 'mero-transport-calculator' ); ?></p>
                    <table class="form-table" role="presentation">
                        <tr><th><?php esc_html_e( 'Enable map selection', 'mero-transport-calculator' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[leaflet_maps_enabled]" value="1" <?php checked( ! empty( $s['leaflet_maps_enabled'] ) ); ?>> <?php esc_html_e( 'Allow customers to select pickup and destination points on the map', 'mero-transport-calculator' ); ?></label></td></tr>
                        <tr><th><?php esc_html_e( 'Routing services', 'mero-transport-calculator' ); ?></th><td>
                            <input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[routing_enabled_services][present]" value="1">
                            <?php foreach ( array( 'osrm' => 'OSRM (no API key)', 'heigit' => 'HeiGIT / openrouteservice', 'graphhopper' => 'GraphHopper', 'valhalla' => 'Valhalla' ) as $service_key => $service_label ) : ?>
                                <label style="display:block;margin:0 0 8px"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[routing_enabled_services][<?php echo esc_attr( $service_key ); ?>]" value="1" <?php checked( ! empty( $s['routing_enabled_services'][ $service_key ] ) ); ?>> <?php echo esc_html( $service_label ); ?></label>
                            <?php endforeach; ?>
                            <p class="description"><?php esc_html_e( 'OSRM and Valhalla do not require a key. HeiGIT and GraphHopper require their own API keys. Public endpoints have usage limits and no guaranteed commercial SLA.', 'mero-transport-calculator' ); ?></p>
                        </td></tr>
                        <tr><th><label for="mero-tc-routing-default"><?php esc_html_e( 'Preferred service', 'mero-transport-calculator' ); ?></label></th><td><select id="mero-tc-routing-default" name="<?php echo esc_attr( self::OPTION ); ?>[routing_default]"><?php foreach ( array( 'osrm' => 'OSRM', 'heigit' => 'HeiGIT / openrouteservice', 'graphhopper' => 'GraphHopper', 'valhalla' => 'Valhalla' ) as $service_key => $service_label ) : ?><option value="<?php echo esc_attr( $service_key ); ?>" <?php selected( $s['routing_default'], $service_key ); ?>><?php echo esc_html( $service_label ); ?></option><?php endforeach; ?></select></td></tr>
                        <tr><th><label for="mero-tc-routing-priority"><?php esc_html_e( 'Fallback priority', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" id="mero-tc-routing-priority" name="<?php echo esc_attr( self::OPTION ); ?>[routing_priority]" value="<?php echo esc_attr( $s['routing_priority'] ); ?>"><p class="description"><?php esc_html_e( 'Comma-separated order: osrm,heigit,graphhopper,valhalla. The preferred service is always tried first.', 'mero-transport-calculator' ); ?></p></td></tr>
                        <tr><th><label for="mero-tc-heigit-key"><?php esc_html_e( 'HeiGIT API key', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" type="password" autocomplete="new-password" id="mero-tc-heigit-key" name="<?php echo esc_attr( self::OPTION ); ?>[heigit_api_key]" value="" placeholder="<?php esc_attr_e( 'Leave blank to keep the saved key', 'mero-transport-calculator' ); ?>"><p class="description"><?php esc_html_e( 'Stored on the server; never sent to visitors.', 'mero-transport-calculator' ); ?></p></td></tr>
                        <tr><th><label for="mero-tc-graphhopper-key"><?php esc_html_e( 'GraphHopper API key', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" type="password" autocomplete="new-password" id="mero-tc-graphhopper-key" name="<?php echo esc_attr( self::OPTION ); ?>[graphhopper_api_key]" value="" placeholder="<?php esc_attr_e( 'Leave blank to keep the saved key', 'mero-transport-calculator' ); ?>"></td></tr>
                        <?php foreach ( array( 'osrm' => 'OSRM endpoint', 'heigit' => 'HeiGIT endpoint', 'graphhopper' => 'GraphHopper endpoint', 'valhalla' => 'Valhalla endpoint' ) as $service_key => $service_label ) : $endpoint_key = $service_key . '_endpoint'; ?>
                            <tr><th><label for="mero-tc-<?php echo esc_attr( $service_key ); ?>-endpoint"><?php echo esc_html( $service_label ); ?></label></th><td><input class="large-text code" id="mero-tc-<?php echo esc_attr( $service_key ); ?>-endpoint" name="<?php echo esc_attr( self::OPTION ); ?>[<?php echo esc_attr( $endpoint_key ); ?>]" value="<?php echo esc_attr( $s[ $endpoint_key ] ); ?>"></td></tr>
                        <?php endforeach; ?>
                        <tr><th><label for="mero-tc-map-tile-url"><?php esc_html_e( 'Map tile URL template', 'mero-transport-calculator' ); ?></label></th><td><input class="large-text code" id="mero-tc-map-tile-url" name="<?php echo esc_attr( self::OPTION ); ?>[map_tile_url]" value="<?php echo esc_attr( $s['map_tile_url'] ); ?>"><p class="description"><?php esc_html_e( 'Must contain {z}, {x} and {y}. The community OSM tile server is best-effort, not a commercial tile-hosting service.', 'mero-transport-calculator' ); ?></p></td></tr>
                    </table>
                    <p><button type="button" class="button" data-mero-test-routing><?php esc_html_e( 'Test enabled routing services', 'mero-transport-calculator' ); ?></button></p>
                    <pre data-mero-routing-test-result style="white-space:pre-wrap;max-width:760px"></pre>
                    <script>
                    (function(){var button=document.querySelector('[data-mero-test-routing]');if(!button)return;button.addEventListener('click',function(){var output=document.querySelector('[data-mero-routing-test-result]');button.disabled=true;output.textContent='Testing routing services…';var body=new URLSearchParams({action:'mero_tc_test_routing',nonce:'<?php echo esc_js( wp_create_nonce( 'mero_tc_test_routing' ) ); ?>'});fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body.toString()}).then(function(r){return r.json();}).then(function(data){if(!data.success)throw new Error(data.data&&data.data.message?data.data.message:'Test failed');output.textContent=Object.keys(data.data.services).map(function(key){var item=data.data.services[key];return key.toUpperCase()+': '+item.status+' — '+item.message;}).join('\\n');}).catch(function(error){output.textContent=error.message;}).finally(function(){button.disabled=false;});});})();
                    </script>
                    <p class="description"><?php esc_html_e( 'Manual distance remains available if every enabled routing service is unavailable. Test routes use a sample journey in Berlin; provider limits and coverage vary.', 'mero-transport-calculator' ); ?></p>
                </section>
                <section class="mero-tc-admin__section">
                    <h2><?php esc_html_e( 'Privacy and data retention', 'mero-transport-calculator' ); ?></h2>
                    <p class="description"><?php esc_html_e( 'Configure how long customer estimate requests are retained. Automatic cleanup runs daily when enabled.', 'mero-transport-calculator' ); ?></p>
                    <table class="form-table" role="presentation">
                        <tr><th><label for="mero-tc-retention-days"><?php esc_html_e( 'Request data retention', 'mero-transport-calculator' ); ?></label></th><td><select id="mero-tc-retention-days" name="<?php echo esc_attr( self::OPTION ); ?>[data_retention_days]">
                            <option value="0" <?php selected( (int) $s['data_retention_days'], 0 ); ?>><?php esc_html_e( 'Keep until manually deleted (no automatic cleanup)', 'mero-transport-calculator' ); ?></option>
                            <?php foreach ( array( 30, 90, 180, 365, 730 ) as $days ) : ?><option value="<?php echo esc_attr( $days ); ?>" <?php selected( (int) $s['data_retention_days'], $days ); ?>><?php echo esc_html( sprintf( Mero_TC_Locale::translate( '%d days', Mero_TC_Locale::resolve() ), $days ) ); ?></option><?php endforeach; ?>
                        </select></td></tr>
                        <tr><th><?php esc_html_e( 'When retention expires', 'mero-transport-calculator' ); ?></th><td><select name="<?php echo esc_attr( self::OPTION ); ?>[data_retention_action]"><option value="delete" <?php selected( $s['data_retention_action'], 'delete' ); ?>><?php esc_html_e( 'Permanently delete requests', 'mero-transport-calculator' ); ?></option><option value="anonymize" <?php selected( $s['data_retention_action'], 'anonymize' ); ?>><?php esc_html_e( 'Anonymize customer details and keep non-identifying quote data', 'mero-transport-calculator' ); ?></option></select></td></tr>
                        <tr><th><label for="mero-tc-privacy-version"><?php esc_html_e( 'Privacy notice version', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" id="mero-tc-privacy-version" name="<?php echo esc_attr( self::OPTION ); ?>[privacy_policy_version]" value="<?php echo esc_attr( $s['privacy_policy_version'] ); ?>"><p class="description"><?php esc_html_e( 'Increase this value whenever you materially change the privacy notice. The version is recorded with each new consent.', 'mero-transport-calculator' ); ?></p></td></tr>
                    </table>
                    <p class="description"><?php esc_html_e( 'WordPress personal data export and erasure tools are supported for customer email addresses. Individual requests can also be deleted from the request inbox.', 'mero-transport-calculator' ); ?></p>
                    <?php if ( function_exists( 'get_privacy_policy_url' ) && get_privacy_policy_url() ) : ?><p><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View the current WordPress privacy policy', 'mero-transport-calculator' ); ?></a></p><?php else : ?><p class="description"><?php esc_html_e( 'Set a Privacy Policy page under WordPress Settings → Privacy so the calculator can link to it.', 'mero-transport-calculator' ); ?></p><?php endif; ?>
                </section>
                <section class="mero-tc-admin__section">
                    <h2><?php esc_html_e( 'Email and PDF documents', 'mero-transport-calculator' ); ?></h2>
                    <?php if ( ! Mero_TC_Documents::is_pdf_available() ) : ?><div class="notice notice-warning inline"><p><?php esc_html_e( 'PDF support is not loaded. Install the Composer dependencies (composer install --no-dev) to enable PDF attachments and downloads.', 'mero-transport-calculator' ); ?></p></div><?php endif; ?>
                    <table class="form-table" role="presentation">
                        <tr><th><label for="mero-tc-admin-email"><?php esc_html_e( 'Admin notification recipient', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" type="email" id="mero-tc-admin-email" name="<?php echo esc_attr( self::OPTION ); ?>[admin_email]" value="<?php echo esc_attr( $s['admin_email'] ); ?>"><p class="description"><?php esc_html_e( 'Defaults to the WordPress administration email address.', 'mero-transport-calculator' ); ?></p></td></tr>
                        <tr><th><?php esc_html_e( 'Email notifications', 'mero-transport-calculator' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[email_customer_enabled]" value="1" <?php checked( ! empty( $s['email_customer_enabled'] ) ); ?>> <?php esc_html_e( 'Send confirmation to customer', 'mero-transport-calculator' ); ?></label><br><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[email_admin_enabled]" value="1" <?php checked( ! empty( $s['email_admin_enabled'] ) ); ?>> <?php esc_html_e( 'Notify administrator', 'mero-transport-calculator' ); ?></label></td></tr>
                        <tr><th><label for="mero-tc-company-name"><?php esc_html_e( 'Company name', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" id="mero-tc-company-name" name="<?php echo esc_attr( self::OPTION ); ?>[company_name]" value="<?php echo esc_attr( $s['company_name'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-company-address"><?php esc_html_e( 'Company address', 'mero-transport-calculator' ); ?></label></th><td><textarea class="large-text" rows="2" id="mero-tc-company-address" name="<?php echo esc_attr( self::OPTION ); ?>[company_address]"><?php echo esc_textarea( $s['company_address'] ); ?></textarea></td></tr>
                        <tr><th><label for="mero-tc-company-email"><?php esc_html_e( 'Company email', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" type="email" id="mero-tc-company-email" name="<?php echo esc_attr( self::OPTION ); ?>[company_email]" value="<?php echo esc_attr( $s['company_email'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-company-phone"><?php esc_html_e( 'Company phone', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" id="mero-tc-company-phone" name="<?php echo esc_attr( self::OPTION ); ?>[company_phone]" value="<?php echo esc_attr( $s['company_phone'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-company-website"><?php esc_html_e( 'Company website', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" type="url" id="mero-tc-company-website" name="<?php echo esc_attr( self::OPTION ); ?>[company_website]" value="<?php echo esc_attr( $s['company_website'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-company-logo"><?php esc_html_e( 'Company logo attachment ID', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="0" id="mero-tc-company-logo" name="<?php echo esc_attr( self::OPTION ); ?>[company_logo_id]" value="<?php echo esc_attr( $s['company_logo_id'] ); ?>"><p class="description"><?php esc_html_e( 'Enter the Media Library attachment ID. PNG, JPG and GIF are supported.', 'mero-transport-calculator' ); ?></p></td></tr>
                        <tr><th><label for="mero-tc-proforma-prefix"><?php esc_html_e( 'Pro forma number prefix', 'mero-transport-calculator' ); ?></label></th><td><input class="regular-text" id="mero-tc-proforma-prefix" name="<?php echo esc_attr( self::OPTION ); ?>[proforma_prefix]" value="<?php echo esc_attr( $s['proforma_prefix'] ); ?>"></td></tr>
                        <tr><th><label for="mero-tc-proforma-validity"><?php esc_html_e( 'Pro forma validity (days)', 'mero-transport-calculator' ); ?></label></th><td><input type="number" min="1" max="365" id="mero-tc-proforma-validity" name="<?php echo esc_attr( self::OPTION ); ?>[proforma_validity_days]" value="<?php echo esc_attr( $s['proforma_validity_days'] ); ?>"></td></tr>
                    </table>
                    <p class="description"><?php esc_html_e( 'Pro forma PDFs are generated and sent only when the customer explicitly selects the request option. They are non-tax documents, not official tax invoices.', 'mero-transport-calculator' ); ?></p>
                    <p class="description"><?php esc_html_e( 'Company name and address are also registered with WPML String Translation when settings are saved. Translate them under the Mero Transport Calculator text domain.', 'mero-transport-calculator' ); ?></p>
                </section>
                <?php submit_button(); ?>
            </form>
            <script type="text/html" id="tmpl-mero-tc-profile"><?php $this->render_profile_card( '__INDEX__', array( 'id' => '', 'name' => '' ), self::defaults(), true ); ?></script>
        </div>
        <?php
    }

    private function render_pricing_rules_editor( $base, $settings ) {
        $rules = Mero_TC_Pricing_Engine::sanitize( isset( $settings['pricing_rules'] ) ? $settings['pricing_rules'] : null );
        $move_types = $rules['move_types'];
        $space_sizes = $rules['space_sizes'];
        $sort_options = static function ( $a, $b ) { return (int) $a['order'] <=> (int) $b['order']; };
        uasort( $move_types, $sort_options );
        uasort( $space_sizes, $sort_options );
        ?>
        <div class="mero-tc-option-editor" data-mero-option-editor>
            <section class="mero-tc-option-group">
                <div class="mero-tc-option-group__head"><h3><?php esc_html_e( 'Move types', 'mero-transport-calculator' ); ?></h3><button type="button" class="button button-small" data-mero-add-option="move_types"><?php esc_html_e( 'Add move type', 'mero-transport-calculator' ); ?></button></div>
                <div class="mero-tc-option-list" data-mero-option-list="move_types" data-name="<?php echo esc_attr( $base . '[pricing_rules][move_types]' ); ?>">
                    <?php foreach ( $move_types as $key => $item ) : ?>
                    <div class="mero-tc-option-row" data-mero-option>
                        <label><?php esc_html_e( 'Key', 'mero-transport-calculator' ); ?><input required pattern="[a-zA-Z0-9_-]+" name="<?php echo esc_attr( $base . '[pricing_rules][move_types][' . $key . '][key]' ); ?>" value="<?php echo esc_attr( $key ); ?>"></label>
                        <label><?php esc_html_e( 'Label', 'mero-transport-calculator' ); ?><input required name="<?php echo esc_attr( $base . '[pricing_rules][move_types][' . $key . '][label]' ); ?>" value="<?php echo esc_attr( $item['label'] ); ?>"></label>
                        <label><?php esc_html_e( 'Multiplier', 'mero-transport-calculator' ); ?><input required type="number" min="0" max="10" step="0.01" name="<?php echo esc_attr( $base . '[pricing_rules][move_types][' . $key . '][multiplier]' ); ?>" value="<?php echo esc_attr( $item['multiplier'] ); ?>"></label>
                        <label><?php esc_html_e( 'Fixed fee', 'mero-transport-calculator' ); ?><input required type="number" min="0" step="0.01" name="<?php echo esc_attr( $base . '[pricing_rules][move_types][' . $key . '][fixed_fee]' ); ?>" value="<?php echo esc_attr( $item['fixed_fee'] ); ?>"></label>
                        <label><?php esc_html_e( 'Order', 'mero-transport-calculator' ); ?><input type="number" min="0" max="9999" name="<?php echo esc_attr( $base . '[pricing_rules][move_types][' . $key . '][order]' ); ?>" value="<?php echo esc_attr( $item['order'] ); ?>"></label>
                        <label class="mero-tc-option-row__enabled"><input type="hidden" name="<?php echo esc_attr( $base . '[pricing_rules][move_types][' . $key . '][enabled]' ); ?>" value="0"><input type="checkbox" name="<?php echo esc_attr( $base . '[pricing_rules][move_types][' . $key . '][enabled]' ); ?>" value="1" <?php checked( ! empty( $item['enabled'] ) ); ?>> <?php esc_html_e( 'Enabled', 'mero-transport-calculator' ); ?></label>
                        <button type="button" class="button-link-delete" data-mero-remove-option><?php esc_html_e( 'Remove', 'mero-transport-calculator' ); ?></button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="mero-tc-option-group">
                <div class="mero-tc-option-group__head"><h3><?php esc_html_e( 'Space sizes', 'mero-transport-calculator' ); ?></h3><button type="button" class="button button-small" data-mero-add-option="space_sizes"><?php esc_html_e( 'Add space size', 'mero-transport-calculator' ); ?></button></div>
                <div class="mero-tc-option-list" data-mero-option-list="space_sizes" data-name="<?php echo esc_attr( $base . '[pricing_rules][space_sizes]' ); ?>">
                    <?php foreach ( $space_sizes as $key => $item ) : ?>
                    <div class="mero-tc-option-row" data-mero-option>
                        <label><?php esc_html_e( 'Size key (numeric)', 'mero-transport-calculator' ); ?><input required type="number" min="1" max="100000" step="1" name="<?php echo esc_attr( $base . '[pricing_rules][space_sizes][' . $key . '][key]' ); ?>" value="<?php echo esc_attr( $key ); ?>"></label>
                        <label><?php esc_html_e( 'Label', 'mero-transport-calculator' ); ?><input required name="<?php echo esc_attr( $base . '[pricing_rules][space_sizes][' . $key . '][label]' ); ?>" value="<?php echo esc_attr( $item['label'] ); ?>"></label>
                        <label><?php esc_html_e( 'Fixed fee', 'mero-transport-calculator' ); ?><input required type="number" min="0" step="0.01" name="<?php echo esc_attr( $base . '[pricing_rules][space_sizes][' . $key . '][fixed_fee]' ); ?>" value="<?php echo esc_attr( $item['fixed_fee'] ); ?>"></label>
                        <label><?php esc_html_e( 'Recommended movers', 'mero-transport-calculator' ); ?><input required type="number" min="1" max="20" step="1" name="<?php echo esc_attr( $base . '[pricing_rules][space_sizes][' . $key . '][recommended_movers]' ); ?>" value="<?php echo esc_attr( $item['recommended_movers'] ); ?>"></label>
                        <label><?php esc_html_e( 'Order', 'mero-transport-calculator' ); ?><input type="number" min="0" max="9999" name="<?php echo esc_attr( $base . '[pricing_rules][space_sizes][' . $key . '][order]' ); ?>" value="<?php echo esc_attr( $item['order'] ); ?>"></label>
                        <label class="mero-tc-option-row__enabled"><input type="hidden" name="<?php echo esc_attr( $base . '[pricing_rules][space_sizes][' . $key . '][enabled]' ); ?>" value="0"><input type="checkbox" name="<?php echo esc_attr( $base . '[pricing_rules][space_sizes][' . $key . '][enabled]' ); ?>" value="1" <?php checked( ! empty( $item['enabled'] ) ); ?>> <?php esc_html_e( 'Enabled', 'mero-transport-calculator' ); ?></label>
                        <button type="button" class="button-link-delete" data-mero-remove-option><?php esc_html_e( 'Remove', 'mero-transport-calculator' ); ?></button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="mero-tc-option-group mero-tc-option-group--advanced">
                <h3><?php esc_html_e( 'Other pricing rules', 'mero-transport-calculator' ); ?></h3>
                <div class="mero-tc-option-row mero-tc-option-row--advanced">
                    <label><?php esc_html_e( 'Long-distance threshold (km)', 'mero-transport-calculator' ); ?><input type="number" min="0" max="5000" step="0.1" name="<?php echo esc_attr( $base . '[pricing_rules][long_distance][threshold_km]' ); ?>" value="<?php echo esc_attr( $rules['long_distance']['threshold_km'] ); ?>"></label>
                    <label><?php esc_html_e( 'Long-distance rate per km', 'mero-transport-calculator' ); ?><input type="number" min="0" step="0.01" name="<?php echo esc_attr( $base . '[pricing_rules][long_distance][rate_per_km]' ); ?>" value="<?php echo esc_attr( $rules['long_distance']['rate_per_km'] ); ?>"></label>
                    <label class="mero-tc-option-row__enabled"><input type="hidden" name="<?php echo esc_attr( $base . '[pricing_rules][early_booking][enabled]' ); ?>" value="0"><input type="checkbox" name="<?php echo esc_attr( $base . '[pricing_rules][early_booking][enabled]' ); ?>" value="1" <?php checked( ! empty( $rules['early_booking']['enabled'] ) ); ?>> <?php esc_html_e( 'Enable early-booking discount', 'mero-transport-calculator' ); ?></label>
                    <label><?php esc_html_e( 'Minimum weeks in advance', 'mero-transport-calculator' ); ?><input type="number" min="1" max="52" step="1" name="<?php echo esc_attr( $base . '[pricing_rules][early_booking][minimum_weeks]' ); ?>" value="<?php echo esc_attr( $rules['early_booking']['minimum_weeks'] ); ?>"></label>
                    <label><?php esc_html_e( 'Discount type', 'mero-transport-calculator' ); ?><select name="<?php echo esc_attr( $base . '[pricing_rules][early_booking][type]' ); ?>"><option value="percent" <?php selected( $rules['early_booking']['type'], 'percent' ); ?>><?php esc_html_e( 'Percentage', 'mero-transport-calculator' ); ?></option><option value="fixed" <?php selected( $rules['early_booking']['type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed amount', 'mero-transport-calculator' ); ?></option></select></label>
                    <label><?php esc_html_e( 'Discount value', 'mero-transport-calculator' ); ?><input type="number" min="0" step="0.01" name="<?php echo esc_attr( $base . '[pricing_rules][early_booking][value]' ); ?>" value="<?php echo esc_attr( $rules['early_booking']['value'] ); ?>"></label>
                    <label class="mero-tc-option-row__enabled"><input type="hidden" name="<?php echo esc_attr( $base . '[pricing_rules][tax_enabled]' ); ?>" value="0"><input type="checkbox" name="<?php echo esc_attr( $base . '[pricing_rules][tax_enabled]' ); ?>" value="1" <?php checked( ! empty( $rules['tax_enabled'] ) ); ?>> <?php esc_html_e( 'Apply tax', 'mero-transport-calculator' ); ?></label>
                </div>
            </section>
        </div>
        <?php
    }

    private function render_profile_card( $index, $profile, $settings, $template = false ) {
        $base = self::OPTION . '[profiles][' . $index . ']';
        $id = $template ? '' : ( isset( $profile['id'] ) ? $profile['id'] : '' );
        $name = $template ? '' : ( isset( $profile['name'] ) ? $profile['name'] : '' );
        ?>
        <article class="mero-tc-profile" data-mero-profile>
            <header class="mero-tc-profile__head"><strong><?php esc_html_e( 'Pricing profile', 'mero-transport-calculator' ); ?></strong><button type="button" class="button-link-delete" data-mero-remove-profile><?php esc_html_e( 'Remove', 'mero-transport-calculator' ); ?></button></header>
            <div class="mero-tc-profile__identity">
                <label><?php esc_html_e( 'Profile name', 'mero-transport-calculator' ); ?><input required type="text" name="<?php echo esc_attr( $base ); ?>[name]" value="<?php echo esc_attr( $name ); ?>" placeholder="Hamburg Standard"></label>
                <label><?php esc_html_e( 'Profile ID', 'mero-transport-calculator' ); ?><input required pattern="[a-z0-9_-]+" type="text" name="<?php echo esc_attr( $base ); ?>[id]" value="<?php echo esc_attr( $id ); ?>" placeholder="hamburg-standard"><small><?php esc_html_e( 'Unique identifier used by Elementor and shortcode.', 'mero-transport-calculator' ); ?></small></label>
            </div>
            <div class="mero-tc-profile__grid">
                <label><?php esc_html_e( 'Currency symbol', 'mero-transport-calculator' ); ?><input required type="text" name="<?php echo esc_attr( $base ); ?>[settings][currency_symbol]" value="<?php echo esc_attr( $settings['currency_symbol'] ); ?>"></label>
                <label><?php esc_html_e( 'Currency position', 'mero-transport-calculator' ); ?><select name="<?php echo esc_attr( $base ); ?>[settings][currency_position]"><option value="right" <?php selected( $settings['currency_position'], 'right' ); ?>><?php esc_html_e( 'After amount', 'mero-transport-calculator' ); ?></option><option value="left" <?php selected( $settings['currency_position'], 'left' ); ?>><?php esc_html_e( 'Before amount', 'mero-transport-calculator' ); ?></option></select></label>
                <?php $fields = array( 'base_fee' => 'Base fee', 'rate_per_km' => 'Rate per km', 'stair_fee' => 'Fee per flight of stairs', 'mover_fee' => 'Fee per mover', 'tax_percent' => 'Tax (%)' ); foreach ( $fields as $key => $label ) : ?>
                <label><?php echo esc_html( Mero_TC_Locale::translate( $label, Mero_TC_Locale::resolve() ) ); ?><input required type="number" min="0" step="0.01" name="<?php echo esc_attr( $base ); ?>[settings][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[$key] ); ?>"></label>
                <?php endforeach; ?>
                <label><?php esc_html_e( 'Deposit (%)', 'mero-transport-calculator' ); ?><input type="number" min="0" max="100" step="0.5" name="<?php echo esc_attr( $base ); ?>[settings][deposit_percent]" value="<?php echo esc_attr( $settings['deposit_percent'] ); ?>"></label>
                <label><?php esc_html_e( 'Estimate base hours', 'mero-transport-calculator' ); ?><input type="number" min="1" step="0.5" name="<?php echo esc_attr( $base ); ?>[settings][estimate_base_hours]" value="<?php echo esc_attr( $settings['estimate_base_hours'] ); ?>"></label>
                <label><?php esc_html_e( 'Hours per 600 cu ft', 'mero-transport-calculator' ); ?><input type="number" min="1" step="0.25" name="<?php echo esc_attr( $base ); ?>[settings][estimate_hours_per_600_sqft]" value="<?php echo esc_attr( $settings['estimate_hours_per_600_sqft'] ); ?>"></label>
                <label><?php esc_html_e( 'Km per additional hour', 'mero-transport-calculator' ); ?><input type="number" min="1" step="1" name="<?php echo esc_attr( $base ); ?>[settings][estimate_km_per_hour]" value="<?php echo esc_attr( $settings['estimate_km_per_hour'] ); ?>"></label>
                <label><?php esc_html_e( 'Small truck max cu ft', 'mero-transport-calculator' ); ?><input type="number" min="1" step="50" name="<?php echo esc_attr( $base ); ?>[settings][estimate_truck_small_max]" value="<?php echo esc_attr( $settings['estimate_truck_small_max'] ); ?>"></label>
                <label><?php esc_html_e( 'Medium truck max cu ft', 'mero-transport-calculator' ); ?><input type="number" min="1" step="50" name="<?php echo esc_attr( $base ); ?>[settings][estimate_truck_medium_max]" value="<?php echo esc_attr( $settings['estimate_truck_medium_max'] ); ?>"></label>
                <label><?php esc_html_e( 'Insurance statement', 'mero-transport-calculator' ); ?><input type="text" name="<?php echo esc_attr( $base ); ?>[settings][estimate_insurance_text]" value="<?php echo esc_attr( $settings['estimate_insurance_text'] ); ?>"></label>
                <label><?php esc_html_e( 'Flat-rate statement', 'mero-transport-calculator' ); ?><input type="text" name="<?php echo esc_attr( $base ); ?>[settings][estimate_flat_rate_text]" value="<?php echo esc_attr( $settings['estimate_flat_rate_text'] ); ?>"></label>
                <label><?php esc_html_e( 'On-time guarantee', 'mero-transport-calculator' ); ?><input type="text" name="<?php echo esc_attr( $base ); ?>[settings][estimate_on_time_text]" value="<?php echo esc_attr( $settings['estimate_on_time_text'] ); ?>"></label>
            </div>
            <div class="mero-tc-profile__rules"><?php $this->render_pricing_rules_editor( $base . '[settings]', $settings ); ?><p class="description"><?php esc_html_e( 'These options and pricing rules apply only to this profile.', 'mero-transport-calculator' ); ?></p></div>
            <div class="mero-tc-profile__addons">
                <div class="mero-tc-profile__addons-head"><strong><?php esc_html_e( 'Add-on services', 'mero-transport-calculator' ); ?></strong><button type="button" class="button button-small" data-mero-add-addon><?php esc_html_e( 'Add service', 'mero-transport-calculator' ); ?></button></div>
                <input type="hidden" name="<?php echo esc_attr( $base . '[settings][addons_items_present]' ); ?>" value="1">
                <div class="mero-tc-addon-list" data-mero-addon-list data-name="<?php echo esc_attr( $base . '[settings][addons_items]' ); ?>">
                    <?php foreach ( $this->get_addons( $settings ) as $addon_index => $addon ) : ?>
                    <div class="mero-tc-addon-row" data-mero-addon>
                        <label><?php esc_html_e( 'Key', 'mero-transport-calculator' ); ?><input required type="text" pattern="[a-zA-Z0-9_-]+" name="<?php echo esc_attr( $base . '[settings][addons_items][' . $addon_index . '][key]' ); ?>" value="<?php echo esc_attr( $addon['key'] ); ?>"></label>
                        <label><?php esc_html_e( 'Label', 'mero-transport-calculator' ); ?><input required type="text" name="<?php echo esc_attr( $base . '[settings][addons_items][' . $addon_index . '][label]' ); ?>" value="<?php echo esc_attr( $addon['label'] ); ?>"></label>
                        <label><?php esc_html_e( 'Caption / short description', 'mero-transport-calculator' ); ?><input type="text" maxlength="180" name="<?php echo esc_attr( $base . '[settings][addons_items][' . $addon_index . '][caption]' ); ?>" value="<?php echo esc_attr( $addon['caption'] ); ?>"></label>
                        <label><?php esc_html_e( 'Price', 'mero-transport-calculator' ); ?><input required type="number" min="0" step="0.01" name="<?php echo esc_attr( $base . '[settings][addons_items][' . $addon_index . '][price]' ); ?>" value="<?php echo esc_attr( $addon['price'] ); ?>"></label>
                        <button type="button" class="button-link-delete" data-mero-remove-addon><?php esc_html_e( 'Remove', 'mero-transport-calculator' ); ?></button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>
        <?php
    }

    public function register_assets() {
        wp_register_style( 'mero-tc-leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4' );
        wp_register_style( 'mero-tc-front', MERO_TC_URL . 'assets/css/calculator.css', array( 'mero-tc-leaflet' ), MERO_TC_VERSION );
        wp_register_script( 'mero-tc-leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true );
        wp_register_script( 'mero-tc-front', MERO_TC_URL . 'assets/js/calculator.js', array( 'mero-tc-leaflet' ), MERO_TC_VERSION, true );
        wp_register_script( 'mero-tc-jalali-date', MERO_TC_URL . 'assets/js/jalali-date.js', array(), MERO_TC_VERSION, true );
        wp_localize_script( 'mero-tc-front', 'MeroTC', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'mero_tc_quote' ),
            'maps' => array( 'enabled' => ! empty( $this->settings()['leaflet_maps_enabled'] ), 'tileUrl' => $this->settings()['map_tile_url'] ),
            'currency' => $this->settings()['currency_symbol'],
            'position' => $this->settings()['currency_position'],
            'strings' => Mero_TC_Locale::js_strings( Mero_TC_Locale::resolve() ),
            'languages' => array(
                'en' => Mero_TC_Locale::js_strings( 'en' ),
                'de' => Mero_TC_Locale::js_strings( 'de' ),
                'fa' => Mero_TC_Locale::js_strings( 'fa' ),
            ),
        ) );
    }

    public function shortcode( $atts = array() ) {
        $atts = shortcode_atts( array( 'heading' => 'Calculate your transport cost', 'profile_id' => 'default', 'language' => 'auto', 'show_intro' => '1', 'show_summary' => '1', 'show_message' => '1', 'show_proforma' => '1' ), $atts, 'mero_transport_calculator' );
        $language = Mero_TC_Locale::resolve( $atts['language'] );
        $direction = Mero_TC_Locale::direction( $language );
        $html_locale = Mero_TC_Locale::html_locale( $language );
        $profile_id = sanitize_key( $atts['profile_id'] );
        $s = $this->settings( $profile_id );
        if ( null === $s ) { return '<p class="mero-tc__error">' . Mero_TC_Locale::translate( 'The selected calculator profile is unavailable.', $language ) . '</p>'; }
        wp_enqueue_style( 'mero-tc-front' );
        wp_enqueue_script( 'mero-tc-front' );
        wp_enqueue_script( 'mero-tc-jalali-date' );
        $addons = $this->get_addons( $s );
        $pricing_rules = Mero_TC_Pricing_Engine::sanitize( $s['pricing_rules'] );
        $move_options = Mero_TC_Pricing_Engine::ordered_options( $pricing_rules['move_types'] );
        $size_options = Mero_TC_Pricing_Engine::ordered_options( $pricing_rules['space_sizes'] );
        $maps_enabled = ! empty( $this->settings()['leaflet_maps_enabled'] );
        ob_start(); ?>
        <?php $root_classes = array( 'mero-tc' ); if ( '1' !== (string) $atts['show_summary'] ) { $root_classes[] = 'mero-tc--no-summary'; } ?>
        <div class="<?php echo esc_attr( implode( ' ', $root_classes ) ); ?>" dir="<?php echo esc_attr( $direction ); ?>" lang="<?php echo esc_attr( $html_locale ); ?>" data-language="<?php echo esc_attr( $language ); ?>">
            <?php if ( '1' === (string) $atts['show_intro'] ) : ?><div class="mero-tc__intro"><span class="mero-tc__eyebrow"><?php echo esc_html( Mero_TC_Locale::translate( 'LIVE ESTIMATE', $language ) ); ?></span><h2><?php echo esc_html( 'Calculate your transport cost' === $atts['heading'] ? Mero_TC_Locale::translate( $atts['heading'], $language ) : $atts['heading'] ); ?></h2><p><?php echo esc_html( Mero_TC_Locale::translate( 'Adjust your move details to see an indicative estimate.', $language ) ); ?></p></div><?php endif; ?>
            <div class="mero-tc__layout">
                <form class="mero-tc__form"><input type="hidden" name="language" value="<?php echo esc_attr( $language ); ?>"><input type="hidden" name="profile_id" value="<?php echo esc_attr( $profile_id ); ?>"><input type="hidden" name="profile_token" value="<?php echo esc_attr( $this->profile_token( $profile_id ) ); ?>"><input type="hidden" name="from_lat" value=""><input type="hidden" name="from_lng" value=""><input type="hidden" name="to_lat" value=""><input type="hidden" name="to_lng" value="">
                    <label><?php echo esc_html( Mero_TC_Locale::translate( 'Move type', $language ) ); ?><select name="move_type"><?php foreach ( $move_options as $move_key => $move_option ) : ?><option value="<?php echo esc_attr( $move_key ); ?>"><?php echo esc_html( Mero_TC_Locale::translate_custom( $move_option['label'], $language, 'Move type option' ) ); ?></option><?php endforeach; ?></select></label>
                    <label><?php echo esc_html( Mero_TC_Locale::translate( 'Home / space size', $language ) ); ?><select name="space_size"><?php foreach ( $size_options as $size_key => $size_option ) : ?><option value="<?php echo esc_attr( $size_key ); ?>" data-recommended-movers="<?php echo esc_attr( $size_option['recommended_movers'] ); ?>"><?php echo esc_html( Mero_TC_Locale::translate_custom( $size_option['label'], $language, 'Space size option' ) ); ?></option><?php endforeach; ?></select></label>
                    <fieldset class="mero-tc__distance-mode"><legend><?php echo esc_html( Mero_TC_Locale::translate( 'Distance input', $language ) ); ?></legend><label class="mero-tc__mode-option"><input type="radio" name="distance_mode" value="map" <?php checked( $maps_enabled ); ?>> <?php echo esc_html( Mero_TC_Locale::translate( 'Choose route on map', $language ) ); ?></label><label class="mero-tc__mode-option"><input type="radio" name="distance_mode" value="manual" <?php checked( ! $maps_enabled ); ?>> <?php echo esc_html( Mero_TC_Locale::translate( 'Enter distance manually', $language ) ); ?></label></fieldset>
                    <div class="mero-tc__map-panel" data-mero-map-panel <?php echo $maps_enabled ? "" : "hidden"; ?>><div class="mero-tc__map" data-mero-map role="region" aria-label="<?php echo esc_attr( Mero_TC_Locale::translate( 'Select moving route on the map', $language ) ); ?>"></div><button type="button" class="mero-tc__route-button" data-mero-route><?php echo esc_html( Mero_TC_Locale::translate( 'Calculate road distance', $language ) ); ?></button><p class="mero-tc__map-help" data-mero-map-status aria-live="polite"><?php echo esc_html( Mero_TC_Locale::translate( 'Enter both addresses, select suggestions, then calculate the route.', $language ) ); ?></p></div>
                    <label class="mero-tc__manual-distance" data-mero-manual-distance <?php echo $maps_enabled ? "hidden" : ""; ?>><?php echo esc_html( Mero_TC_Locale::translate( 'Distance (km)', $language ) ); ?><input type="number" name="distance" min="0" max="5000" value="25" step="1"></label>
                    <div class="mero-tc__range" data-mero-manual-range <?php echo $maps_enabled ? "hidden" : ""; ?>><input type="range" min="1" max="500" value="25" aria-label="<?php echo esc_attr( Mero_TC_Locale::translate( 'Distance in kilometres', $language ) ); ?>" data-distance-range></div>
                    <div class="mero-tc__two"><label><?php echo esc_html( Mero_TC_Locale::translate( 'Flights at pickup', $language ) ); ?><input type="number" name="stairs_from" min="0" max="100" value="0"></label><label><?php echo esc_html( Mero_TC_Locale::translate( 'Flights at drop-off', $language ) ); ?><input type="number" name="stairs_to" min="0" max="100" value="0"></label></div>
                    <div class="mero-tc__two"><label><?php echo esc_html( Mero_TC_Locale::translate( 'Moving from', $language ) ); ?><input type="text" name="from_address" maxlength="180"></label><label><?php echo esc_html( Mero_TC_Locale::translate( 'Moving to', $language ) ); ?><input type="text" name="to_address" maxlength="180"></label></div>
                    <fieldset class="mero-tc__addons-grid"><legend><?php echo esc_html( Mero_TC_Locale::translate( 'Additional services', $language ) ); ?></legend><?php foreach ( $addons as $addon ) : ?><label class="mero-tc__addon"><input type="checkbox" name="addons[]" value="<?php echo esc_attr( $addon['key'] ); ?>"><span class="mero-tc__addon-copy"><strong><?php echo esc_html( Mero_TC_Locale::translate_custom( $addon['label'], $language, 'Add-on service' ) ); ?></strong><?php if ( '' !== $addon['caption'] ) : ?><small class="mero-tc__addon-caption"><?php echo esc_html( Mero_TC_Locale::translate_custom( $addon['caption'], $language, 'Add-on description' ) ); ?></small><?php endif; ?></span><small class="mero-tc__addon-price"><?php echo esc_html( $this->money( $addon['price'], $s ) ); ?></small></label><?php endforeach; ?></fieldset>
                    <div class="mero-tc__two"><?php $date_placeholder = 'fa' === $language ? ( 'gregorian' === $this->settings()['persian_calendar'] ? '۲۰۲۶/۱۲/۲۴' : '۱۴۰۵/۰۹/۲۴' ) : ( 'de' === $language ? 'TT.MM.JJJJ' : 'MM/DD/YYYY' ); ?><label><?php echo esc_html( Mero_TC_Locale::translate( 'Preferred move date', $language ) ); ?><div class="mero-tc__date-picker" data-mero-date-picker data-language="<?php echo esc_attr( $language ); ?>" data-calendar-system="<?php echo esc_attr( 'fa' === $language ? $this->settings()['persian_calendar'] : 'jalali' ); ?>" data-minimum-date="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" data-prev-label="<?php echo esc_attr( Mero_TC_Locale::translate( 'Previous month', $language ) ); ?>" data-next-label="<?php echo esc_attr( Mero_TC_Locale::translate( 'Next month', $language ) ); ?>" data-invalid-message="<?php echo esc_attr( Mero_TC_Locale::translate( 'Please select a valid move date that is not in the past.', $language ) ); ?>"><input type="hidden" name="move_date" data-mero-date-value><input type="text" required inputmode="numeric" autocomplete="off" placeholder="<?php echo esc_attr( $date_placeholder ); ?>" aria-haspopup="dialog" aria-expanded="false" data-mero-date-input><button type="button" class="mero-tc__calendar-toggle" data-mero-calendar-toggle aria-label="<?php echo esc_attr( Mero_TC_Locale::translate( 'Open calendar', $language ) ); ?>" aria-expanded="false">▦</button><div class="mero-tc__calendar" data-mero-calendar role="dialog" aria-label="<?php echo esc_attr( Mero_TC_Locale::translate( 'Choose move date', $language ) ); ?>" hidden></div></div></label><label><?php echo esc_html( Mero_TC_Locale::translate( 'Number of movers', $language ) ); ?><input type="number" name="movers" min="1" max="20" value="2"></label></div>
                    <?php if ( '1' === (string) $atts['show_message'] ) : ?><label><?php echo esc_html( Mero_TC_Locale::translate( 'Anything else we should know? (max. 500 characters)', $language ) ); ?><textarea name="message" maxlength="500" rows="3"></textarea></label><?php endif; ?>
                    <fieldset class="mero-tc__customer"><legend><?php echo esc_html( Mero_TC_Locale::translate( 'Your contact details', $language ) ); ?></legend>
                        <div class="mero-tc__two"><label><?php echo esc_html( Mero_TC_Locale::translate( 'First name', $language ) ); ?><input required type="text" name="first_name" maxlength="100" autocomplete="given-name"></label><label><?php echo esc_html( Mero_TC_Locale::translate( 'Last name', $language ) ); ?><input required type="text" name="last_name" maxlength="100" autocomplete="family-name"></label></div>
                        <div class="mero-tc__two"><label><?php echo esc_html( Mero_TC_Locale::translate( 'Email address', $language ) ); ?><input required type="email" name="customer_email" maxlength="190" autocomplete="email"></label><label><?php echo esc_html( Mero_TC_Locale::translate( 'Phone number', $language ) ); ?><input required type="tel" name="customer_phone" maxlength="60" autocomplete="tel"></label></div>
                    </fieldset>
                    <label class="mero-tc__consent"><input required type="checkbox" name="consent" value="1"><span><?php echo esc_html( Mero_TC_Locale::translate( 'I agree that my details may be used to process and respond to this estimate request. This is not marketing consent.', $language ) ); ?> <?php if ( function_exists( 'get_privacy_policy_url' ) && get_privacy_policy_url() ) : ?><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( Mero_TC_Locale::translate( 'Read our privacy policy', $language ) ); ?></a><?php endif; ?></span></label>
                    <?php if ( ! empty( $s['leaflet_maps_enabled'] ) ) : ?><p class="mero-tc__privacy-note"><?php echo esc_html( Mero_TC_Locale::translate( 'Selected coordinates are sent to OpenStreetMap Nominatim for reverse address lookup and to the configured routing provider to calculate the driving route.', $language ) ); ?></p><?php endif; ?>
                    <?php if ( '1' === (string) $atts['show_proforma'] ) : ?><label class="mero-tc__consent"><input type="checkbox" name="proforma_requested" value="1"><span><?php echo esc_html( Mero_TC_Locale::translate( 'I would also like to receive a non-tax pro forma estimate.', $language ) ); ?></span></label><?php endif; ?>
                    <button class="mero-tc__submit mero-tc__request" type="button" data-mero-request><?php echo esc_html( Mero_TC_Locale::translate( 'Send estimate request', $language ) ); ?></button>
                    <p class="mero-tc__disclaimer"><?php echo esc_html( Mero_TC_Locale::translate( 'This is a non-binding estimate and not a final offer.', $language ) ); ?></p>
                </form>
                <?php if ( '1' === (string) $atts['show_summary'] ) : ?><div class="mero-tc__estimate-column">
                <aside class="mero-tc__summary" aria-label="<?php echo esc_attr( Mero_TC_Locale::translate( 'Your live estimate', $language ) ); ?>">
                    <header class="mero-tc__estimate-head"><span class="mero-tc__estimate-kicker"><?php echo esc_html( Mero_TC_Locale::translate( 'YOUR LIVE ESTIMATE', $language ) ); ?></span><span class="mero-tc__live-status"><span class="mero-tc__live-dot" aria-hidden="true"></span><span>LIVE</span></span></header>
                    <strong class="mero-tc__estimate-total" data-mero-total><?php echo esc_html( $this->money( 0, $s ) ); ?></strong>
                    <p class="mero-tc__estimate-subtitle"><?php echo esc_html( Mero_TC_Locale::translate( 'Live estimate · Includes selected services and applicable fees', $language ) ); ?></p>
                    <div class="mero-tc__estimate-stats">
                        <div><b data-mero-movers>2</b><span><?php echo esc_html( Mero_TC_Locale::translate( 'MOVERS', $language ) ); ?></span></div>
                        <div><b data-mero-duration>—</b><span><?php echo esc_html( Mero_TC_Locale::translate( 'EST. TIME', $language ) ); ?></span></div>
                        <div><b data-mero-truck>—</b><span><?php echo esc_html( Mero_TC_Locale::translate( 'TRUCK', $language ) ); ?></span></div>
                    </div>
                    <section class="mero-tc__estimate-breakdown"><h3><?php echo esc_html( Mero_TC_Locale::translate( 'COST BREAKDOWN', $language ) ); ?></h3><div data-mero-breakdown-items><div class="mero-tc__estimate-item"><span><b><?php echo esc_html( Mero_TC_Locale::translate( 'Moving service', $language ) ); ?></b><small><?php echo esc_html( Mero_TC_Locale::translate( 'Base moving service', $language ) ); ?></small></span><strong data-mero-base>—</strong></div><div class="mero-tc__estimate-item"><span><b><?php echo esc_html( Mero_TC_Locale::translate( 'Additional services', $language ) ); ?></b><small><?php echo esc_html( Mero_TC_Locale::translate( 'Selected services and distance', $language ) ); ?></small></span><strong data-mero-extra>—</strong></div></div>
                        <div class="mero-tc__estimate-totals"><div><span><?php echo esc_html( Mero_TC_Locale::translate( 'Subtotal', $language ) ); ?></span><b data-mero-subtotal>—</b></div><div><span><?php echo esc_html( Mero_TC_Locale::translate( 'Tax', $language ) ); ?> <small data-mero-tax-rate></small></span><b data-mero-tax>—</b></div><div class="mero-tc__estimate-grand"><span><?php echo esc_html( Mero_TC_Locale::translate( 'Total', $language ) ); ?></span><b data-mero-total-line>—</b></div></div>
                    </section>
                    <section class="mero-tc__estimate-deposit" data-mero-deposit-section><div><span class="mero-tc__deposit-icon" aria-hidden="true">▣</span><b><?php echo esc_html( Mero_TC_Locale::translate( 'Deposit to lock date', $language ) ); ?></b><strong data-mero-deposit>—</strong></div><p><?php echo esc_html( Mero_TC_Locale::translate( 'Deposit calculated from the current estimate total.', $language ) ); ?></p></section>
                    <div class="mero-tc__estimate-legacy" hidden><div class="mero-tc__line"><span><?php echo esc_html( Mero_TC_Locale::translate( 'Service adjustment', $language ) ); ?></span><b data-mero-adjustment>—</b></div><div class="mero-tc__line"><span><?php echo esc_html( Mero_TC_Locale::translate( 'Discount', $language ) ); ?></span><b data-mero-discount>—</b></div></div>
                    <p data-mero-status aria-live="polite"></p>
                </aside>
                <div class="mero-tc__estimate-promises" data-mero-promises>
                    <?php foreach ( array( 'estimate_insurance_text' => 'shield-check', 'estimate_flat_rate_text' => 'tag', 'estimate_on_time_text' => 'clock' ) as $claim_key => $claim_icon ) : if ( ! empty( $s[ $claim_key ] ) ) : ?><div class="mero-tc__estimate-promise"><span aria-hidden="true"><?php echo 'shield-check' === $claim_icon ? '♧' : ( 'tag' === $claim_icon ? '◇' : '◷' ); ?></span><?php echo esc_html( $s[ $claim_key ] ); ?></div><?php endif; endforeach; ?>
                </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php return ob_get_clean();
    }

    private function get_addons( $settings ) {
        $items = array();
        foreach ( preg_split( '/\r\n|\r|\n/', $settings['addons'] ) as $line ) {
            $parts = array_map( 'trim', explode( '|', $line ) );
            if ( count( $parts ) >= 3 && '' !== $parts[0] ) {
                $items[] = array( 'key' => sanitize_key( $parts[0] ), 'label' => sanitize_text_field( $parts[1] ), 'price' => max( 0, (float) $parts[2] ), 'caption' => isset( $parts[3] ) ? sanitize_text_field( $parts[3] ) : '' );
            }
        }
        return $items;
    }

    private function money( $amount, $settings ) {
        $formatted = number_format_i18n( (float) $amount, 2 );
        return 'left' === $settings['currency_position'] ? $settings['currency_symbol'] . $formatted : $formatted . ' ' . $settings['currency_symbol'];
    }

    private function limit_text( $value, $length ) {
        $value = (string) $value;
        $length = absint( $length );
        if ( function_exists( 'mb_substr' ) ) {
            return mb_substr( $value, 0, $length, 'UTF-8' );
        }
        return preg_replace( '/^(.{0,' . $length . '}).*$/us', '$1', $value );
    }

    public function ajax_submit_request() {
        check_ajax_referer( 'mero_tc_quote', 'nonce' );
        $language = isset( $_POST['language'] ) ? Mero_TC_Locale::resolve( sanitize_key( wp_unslash( $_POST['language'] ) ) ) : Mero_TC_Locale::resolve();
        $profile_id = isset( $_POST['profile_id'] ) ? sanitize_key( wp_unslash( $_POST['profile_id'] ) ) : 'default';
        $profile_token = isset( $_POST['profile_token'] ) ? sanitize_text_field( wp_unslash( $_POST['profile_token'] ) ) : '';
        if ( '' === $profile_token || ! hash_equals( $this->profile_token( $profile_id ), $profile_token ) ) {
            wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Invalid calculator profile token.', $language ) ), 403 );
        }
        $settings = $this->settings( $profile_id );
        if ( null === $settings ) { wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Invalid calculator profile.', $language ) ), 400 ); }

        $first_name = isset( $_POST['first_name'] ) ? $this->limit_text( sanitize_text_field( wp_unslash( $_POST['first_name'] ) ), 100 ) : '';
        $last_name = isset( $_POST['last_name'] ) ? $this->limit_text( sanitize_text_field( wp_unslash( $_POST['last_name'] ) ), 100 ) : '';
        $email = isset( $_POST['customer_email'] ) ? $this->limit_text( sanitize_email( wp_unslash( $_POST['customer_email'] ) ), 190 ) : '';
        $phone = isset( $_POST['customer_phone'] ) ? $this->limit_text( sanitize_text_field( wp_unslash( $_POST['customer_phone'] ) ), 60 ) : '';
        $move_date = isset( $_POST['move_date'] ) ? $this->limit_text( sanitize_text_field( wp_unslash( $_POST['move_date'] ) ), 10 ) : '';
        if ( '' === $first_name || '' === $last_name || ! is_email( $email ) || '' === $phone || empty( $_POST['consent'] ) ) {
            wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Please complete your name, valid email, phone number and processing consent.', $language ) ), 400 );
        }
        if ( ! preg_match( '/^[0-9+().\-\s]{6,60}$/', $phone ) ) {
            wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Please enter a valid phone number.', $language ) ), 400 );
        }
        $date_object = DateTime::createFromFormat( '!Y-m-d', $move_date, wp_timezone() );
        $date_errors = DateTime::getLastErrors();
        $valid_date = $date_object && ( false === $date_errors || ( 0 === $date_errors['warning_count'] && 0 === $date_errors['error_count'] ) ) && $date_object->format( 'Y-m-d' ) === $move_date;
        if ( ! $valid_date || $move_date < wp_date( 'Y-m-d' ) ) {
            wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Please select a valid move date that is not in the past.', $language ) ), 400 );
        }

        $input = wp_unslash( $_POST );
        if ( isset( $input['distance_mode'] ) && 'map' === $input['distance_mode'] ) {
            $route = Mero_TC_Maps::get_route( $input['from_lat'] ?? '', $input['from_lng'] ?? '', $input['to_lat'] ?? '', $input['to_lng'] ?? '', $this->settings() );
            if ( is_wp_error( $route ) ) { wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Unable to calculate route. Please check both addresses and try again.', $language ) ), 422 ); }
            $input['distance'] = $route['distance_km'];
        }
        $calculation = Mero_TC_Pricing_Engine::calculate( $settings, $input );
        $saved_rules = Mero_TC_Pricing_Engine::sanitize( $settings['pricing_rules'] );
        $active_move_types = Mero_TC_Pricing_Engine::ordered_options( $saved_rules['move_types'] );
        $active_space_sizes = Mero_TC_Pricing_Engine::ordered_options( $saved_rules['space_sizes'] );
        $selected_move_type = isset( $input['move_type'] ) ? sanitize_key( $input['move_type'] ) : '';
        $selected_space_size = isset( $input['space_size'] ) ? (string) absint( $input['space_size'] ) : '';
        if ( ! isset( $active_move_types[ $selected_move_type ] ) ) { $selected_move_type = (string) array_key_first( $active_move_types ); }
        if ( ! isset( $active_space_sizes[ $selected_space_size ] ) ) { $selected_space_size = (string) array_key_first( $active_space_sizes ); }
        $customer = array(
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'phone' => $phone,
            'move_date' => $move_date,
        );
        $allowed_addons = wp_list_pluck( $this->get_addons( $settings ), 'key' );
        $selected_addons = isset( $input['addons'] ) && is_array( $input['addons'] ) ? array_map( 'sanitize_key', $input['addons'] ) : array();
        $selected_addons = array_values( array_intersect( $selected_addons, $allowed_addons ) );
        $request_data = array(
            'language' => $language,
            'move_type' => $selected_move_type,
            'move_type_label' => $active_move_types[ $selected_move_type ]['label'],
            'space_size' => absint( $selected_space_size ),
            'space_size_label' => $active_space_sizes[ $selected_space_size ]['label'],
            'distance_km' => isset( $input['distance'] ) ? min( 5000, max( 0, (float) $input['distance'] ) ) : 0,
            'stairs_from' => isset( $input['stairs_from'] ) ? min( 100, absint( $input['stairs_from'] ) ) : 0,
            'stairs_to' => isset( $input['stairs_to'] ) ? min( 100, absint( $input['stairs_to'] ) ) : 0,
            'movers' => isset( $input['movers'] ) ? min( 20, max( 1, absint( $input['movers'] ) ) ) : 2,
            'from_address' => isset( $input['from_address'] ) ? $this->limit_text( sanitize_text_field( $input['from_address'] ), 180 ) : '',
            'to_address' => isset( $input['to_address'] ) ? $this->limit_text( sanitize_text_field( $input['to_address'] ), 180 ) : '',
            'addons' => $selected_addons,
            'addons_detail' => array_values( array_map( static function ( $addon ) { return array( 'key' => $addon['key'], 'label' => $addon['label'], 'price' => (float) $addon['price'] ); }, array_filter( $this->get_addons( $settings ), static function ( $addon ) use ( $selected_addons ) { return in_array( $addon['key'], $selected_addons, true ); } ) ) ),
            'message' => isset( $input['message'] ) ? $this->limit_text( sanitize_textarea_field( $input['message'] ), 500 ) : '',
        );
        $quote = array(
            'base' => $calculation['base_raw'],
            'extra' => $calculation['extra_raw'],
            'adjustment' => $calculation['adjustment_raw'],
            'discount' => $calculation['discount_raw'],
            'subtotal' => $calculation['subtotal_raw'],
            'tax' => $calculation['tax_raw'],
            'total' => $calculation['total_raw'],
            'total_display' => $this->money( $calculation['total_raw'], $settings ),
            'currency_symbol' => $settings['currency_symbol'],
            'currency_position' => $settings['currency_position'],
            'tax_percent' => $settings['tax_percent'],
            'is_long_distance' => $calculation['is_long_distance'],
        );
        $request_data['proforma_requested'] = ! empty( $input['proforma_requested'] ) ? 1 : 0;
        $saved = Mero_TC_Requests::create( $customer, $request_data, $quote, $profile_id, $settings['privacy_policy_version'] );
        if ( is_wp_error( $saved ) ) {
            wp_send_json_error( array( 'message' => $saved->get_error_message() ), 500 );
        }
        Mero_TC_Documents::send_notifications( $saved['id'] );
        wp_send_json_success( array(
            'request_number' => $saved['request_number'],
            'total' => $quote['total_display'],
            'message' => sprintf( Mero_TC_Locale::translate( 'Your request %s has been received. We will contact you soon.', $language ), $saved['request_number'] ),
        ) );
    }

    public function ajax_test_routing() {
        check_ajax_referer( 'mero_tc_test_routing', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => __( 'You are not allowed to test routing services.', 'mero-transport-calculator' ) ), 403 ); }
        wp_send_json_success( array( 'services' => Mero_TC_Maps::test_services( $this->settings() ) ) );
    }

    public function ajax_route() {
        check_ajax_referer( 'mero_tc_quote', 'nonce' );
        $language = isset( $_POST['language'] ) ? Mero_TC_Locale::resolve( sanitize_key( wp_unslash( $_POST['language'] ) ) ) : Mero_TC_Locale::resolve();
        $profile_id = isset( $_POST['profile_id'] ) ? sanitize_key( wp_unslash( $_POST['profile_id'] ) ) : 'default';
        $token = isset( $_POST['profile_token'] ) ? sanitize_text_field( wp_unslash( $_POST['profile_token'] ) ) : '';
        if ( '' === $token || ! hash_equals( $this->profile_token( $profile_id ), $token ) ) {
            wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Invalid calculator profile token.', $language ) ), 403 );
        }
        $route = Mero_TC_Maps::get_route(
            isset( $_POST['from_lat'] ) ? wp_unslash( $_POST['from_lat'] ) : '',
            isset( $_POST['from_lng'] ) ? wp_unslash( $_POST['from_lng'] ) : '',
            isset( $_POST['to_lat'] ) ? wp_unslash( $_POST['to_lat'] ) : '',
            isset( $_POST['to_lng'] ) ? wp_unslash( $_POST['to_lng'] ) : '',
            $this->settings()
        );
        if ( is_wp_error( $route ) ) { wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Unable to calculate route. Please check both addresses and try again.', $language ) ), 422 ); }
        wp_send_json_success( $route );
    }

    public function ajax_quote() {
        check_ajax_referer( 'mero_tc_quote', 'nonce' );
        $language = isset( $_POST['language'] ) ? Mero_TC_Locale::resolve( sanitize_key( wp_unslash( $_POST['language'] ) ) ) : Mero_TC_Locale::resolve();
        $profile_id = isset( $_POST['profile_id'] ) ? sanitize_key( wp_unslash( $_POST['profile_id'] ) ) : 'default';
        $profile_token = isset( $_POST['profile_token'] ) ? sanitize_text_field( wp_unslash( $_POST['profile_token'] ) ) : '';
        if ( '' === $profile_token || ! hash_equals( $this->profile_token( $profile_id ), $profile_token ) ) {
            wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Invalid calculator profile token.', $language ) ), 403 );
        }
        $s = $this->settings( $profile_id );
        if ( null === $s ) { wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Invalid calculator profile.', $language ) ), 400 ); }
        $input = wp_unslash( $_POST );
        if ( isset( $input['distance_mode'] ) && 'map' === $input['distance_mode'] ) {
            $route = Mero_TC_Maps::get_route( $input['from_lat'] ?? '', $input['from_lng'] ?? '', $input['to_lat'] ?? '', $input['to_lng'] ?? '', $this->settings() );
            if ( is_wp_error( $route ) ) { wp_send_json_error( array( 'message' => Mero_TC_Locale::translate( 'Unable to calculate route. Please check both addresses and try again.', $language ) ), 422 ); }
            $input['distance'] = $route['distance_km'];
        }
        $calculation = Mero_TC_Pricing_Engine::calculate( $s, $input );
        $rules = Mero_TC_Pricing_Engine::sanitize( $s['pricing_rules'] );
        $move_key = isset( $input['move_type'] ) ? sanitize_key( $input['move_type'] ) : '';
        $size_key = isset( $input['space_size'] ) ? (string) absint( $input['space_size'] ) : '';
        $move_types = Mero_TC_Pricing_Engine::ordered_options( $rules['move_types'] );
        $space_sizes = Mero_TC_Pricing_Engine::ordered_options( $rules['space_sizes'] );
        $move_label = isset( $move_types[ $move_key ]['label'] ) ? Mero_TC_Locale::translate_custom( $move_types[ $move_key ]['label'], $language, 'Move type option' ) : '';
        $size_label = isset( $space_sizes[ $size_key ]['label'] ) ? Mero_TC_Locale::translate_custom( $space_sizes[ $size_key ]['label'], $language, 'Space size option' ) : '';
        $movers = isset( $input['movers'] ) ? min( 20, max( 1, absint( $input['movers'] ) ) ) : 2;
        $volume = max( 1, absint( $size_key ) );
        $distance = isset( $input['distance'] ) ? max( 0, (float) $input['distance'] ) : 0;
        $base_hours = isset( $s['estimate_base_hours'] ) ? max( 1, (float) $s['estimate_base_hours'] ) : 1.5;
        $hours_per_volume = isset( $s['estimate_hours_per_600_sqft'] ) ? max( 1, (float) $s['estimate_hours_per_600_sqft'] ) : 1.25;
        $km_per_hour = isset( $s['estimate_km_per_hour'] ) ? max( 1, (float) $s['estimate_km_per_hour'] ) : 80;
        $hours = min( 24, max( 1, ceil( ( $base_hours + ( $volume / 600 ) * $hours_per_volume + ( $distance / $km_per_hour ) ) * 2 ) / 2 ) );
        $small_truck_max = isset( $s['estimate_truck_small_max'] ) ? max( 1, (float) $s['estimate_truck_small_max'] ) : 600;
        $medium_truck_max = isset( $s['estimate_truck_medium_max'] ) ? max( $small_truck_max, (float) $s['estimate_truck_medium_max'] ) : 1200;
        $truck = $volume <= $small_truck_max ? '16 ft' : ( $volume <= $medium_truck_max ? '20 ft' : '26 ft' );
        $deposit_percent = isset( $s['deposit_percent'] ) ? min( 100, max( 0, (float) $s['deposit_percent'] ) ) : 15;
        $selected_addons = isset( $input['addons'] ) && is_array( $input['addons'] ) ? array_map( 'sanitize_key', $input['addons'] ) : array();
        $addon_rows = array();
        $addon_total_raw = 0;
        foreach ( $this->get_addons( $s ) as $addon ) {
            if ( in_array( $addon['key'], $selected_addons, true ) ) {
                $addon_rows[] = array( 'label' => Mero_TC_Locale::translate_custom( $addon['label'], $language, 'Add-on service' ), 'caption' => Mero_TC_Locale::translate_custom( $addon['caption'], $language, 'Add-on description' ), 'price' => $this->money( $addon['price'], $s ) );
                $addon_total_raw += (float) $addon['price'];
            }
        }
        $tax_percent = ! empty( $rules['tax_enabled'] ) ? (float) $s['tax_percent'] : 0;
        wp_send_json_success( array(
            'base' => $this->money( $calculation['base_raw'], $s ),
            'extra' => $this->money( $calculation['extra_raw'], $s ),
            'extra_raw' => $calculation['extra_raw'],
            'non_addon_extra' => $this->money( max( 0, $calculation['extra_raw'] - $addon_total_raw ), $s ),
            'adjustment' => $this->money( $calculation['adjustment_raw'], $s ),
            'adjustment_raw' => $calculation['adjustment_raw'],
            'discount' => $this->money( $calculation['discount_raw'], $s ),
            'discount_raw' => $calculation['discount_raw'],
            'subtotal' => $this->money( $calculation['subtotal_raw'], $s ),
            'tax' => $this->money( $calculation['tax_raw'], $s ),
            'total' => $this->money( $calculation['total_raw'], $s ),
            'total_raw' => $calculation['total_raw'],
            'deposit' => $this->money( $calculation['total_raw'] * $deposit_percent / 100, $s ),
            'deposit_percent' => $deposit_percent,
            'movers' => $movers,
            'duration' => rtrim( rtrim( number_format( $hours, 1, '.', '' ), '0' ), '.' ) . 'h',
            'truck' => $truck,
            'move_label' => $move_label,
            'size_label' => $size_label,
            'distance' => $distance,
            'addons' => $addon_rows,
            'tax_percent' => $tax_percent,
            'is_long_distance' => $calculation['is_long_distance'],
        ) );
    }
}
