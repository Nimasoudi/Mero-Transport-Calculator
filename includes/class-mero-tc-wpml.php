<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Optional WPML String Translation bridge.
 *
 * The calculator remains fully functional without WPML. Static interface text
 * continues to use the normal WordPress text domain; configurable labels and
 * Elementor headings are registered and translated when WPML is available.
 */
final class Mero_TC_WPML {
    const DOMAIN = 'Mero Transport Calculator';

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_configured_strings' ), 30 );
    }

    public static function translate( $name, $value ) {
        $name  = sanitize_key( $name );
        $value = (string) $value;

        if ( '' === $name || '' === $value ) {
            return $value;
        }

        self::register( $name, $value );

        if ( has_filter( 'wpml_translate_single_string' ) ) {
            $translated = apply_filters( 'wpml_translate_single_string', $value, self::DOMAIN, $name );
            return is_string( $translated ) && '' !== $translated ? $translated : $value;
        }

        return $value;
    }

    public static function register_configured_strings() {
        $settings = wp_parse_args(
            get_option( Mero_TC_Core::OPTION, array() ),
            Mero_TC_Core::defaults()
        );

        self::register_rows( $settings['move_types'], 1, 'move_type_' );
        self::register_rows( $settings['space_sizes'], 1, 'space_size_' );
        self::register_rows( $settings['addons'], 1, 'addon_' );
    }

    private static function register_rows( $raw, $label_column, $prefix ) {
        foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
            $parts = array_map( 'trim', explode( '|', $line ) );
            if ( isset( $parts[$label_column], $parts[0] ) && '' !== $parts[0] && '' !== $parts[$label_column] ) {
                self::register( $prefix . sanitize_key( $parts[0] ), sanitize_text_field( $parts[$label_column] ) );
            }
        }
    }

    private static function register( $name, $value ) {
        if ( has_action( 'wpml_register_single_string' ) ) {
            do_action( 'wpml_register_single_string', self::DOMAIN, sanitize_key( $name ), (string) $value );
        }
    }
}
