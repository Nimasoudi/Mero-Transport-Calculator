<?php
/**
 * WPML integration contract tests.
 *
 * WPML is proprietary and is not downloaded in CI. These tests provide its
 * documented hooks through WordPress' real hook system and verify that the
 * calculator integrates with them without requiring WPML to be installed.
 */
class Mero_TC_WPML_Integration_Test extends WP_UnitTestCase {
    private $registered_strings = array();
    private $active_language = 'de';

    public function set_up() {
        parent::set_up();
        remove_all_filters( 'wpml_current_language' );
        remove_all_filters( 'wpml_translate_single_string' );
        remove_all_actions( 'wpml_register_single_string' );
        remove_all_actions( 'wpml_switch_language' );
        update_option( 'mero_tc_settings', array( 'default_language' => 'auto' ) );
    }

    public function tear_down() {
        remove_all_filters( 'wpml_current_language' );
        remove_all_filters( 'wpml_translate_single_string' );
        remove_all_actions( 'wpml_register_single_string' );
        remove_all_actions( 'wpml_switch_language' );
        parent::tear_down();
    }

    public function test_auto_language_follows_wpml_current_page_language() {
        add_filter( 'wpml_current_language', function() {
            return 'de';
        } );

        $this->assertSame( 'de', Mero_TC_Locale::resolve( 'auto' ) );
        $this->assertSame( 'ltr', Mero_TC_Locale::direction( Mero_TC_Locale::resolve( 'auto' ) ) );
    }

    public function test_custom_labels_register_and_use_wpml_string_translation() {
        add_filter( 'wpml_translate_single_string', function( $value, $context, $name ) {
            $key = $context . '|' . $name;
            return isset( $this->registered_strings[ $key ] ) ? $this->registered_strings[ $key ] : $value;
        }, 10, 3 );

        add_action( 'wpml_register_single_string', function( $context, $name, $value ) {
            $this->registered_strings[ $context . '|' . $name ] = 'Große Wohnung';
        }, 10, 3 );

        $translated = Mero_TC_Locale::translate_custom( 'Large home', 'de', 'Space size option' );

        $this->assertSame( 'Große Wohnung', $translated );
        $this->assertSame(
            'Große Wohnung',
            $this->registered_strings['Mero Transport Calculator|Space size option: Large home']
        );
    }

    public function test_wpml_language_switch_is_restored_after_document_rendering() {
        add_filter( 'wpml_current_language', function() {
            return $this->active_language;
        } );
        add_action( 'wpml_switch_language', function( $language ) {
            $this->active_language = $language;
        } );

        $initial_language = Mero_TC_Locale::resolve( 'auto' );
        $state = Mero_TC_Locale::switch_language( 'fa' );

        $this->assertSame( 'fa', $this->active_language );
        // CI does not install the fa_IR system locale, so switch_to_locale()
        // may correctly return false. WPML language switching is still tested.

        Mero_TC_Locale::restore_language( $state );

        $this->assertSame( $initial_language, $this->active_language );
        $this->assertSame( 'en_US', get_locale() );
    }

    public function test_plugin_falls_back_cleanly_when_wpml_hooks_are_absent() {
        $this->assertSame( 'en', Mero_TC_Locale::resolve( 'auto' ) );
        $this->assertFalse( Mero_TC_Locale::register_custom_string( 'Custom label', 'Move type option' ) );
        $this->assertSame( 'Custom label', Mero_TC_Locale::translate_custom( 'Custom label', 'de', 'Move type option' ) );
        $this->assertSame( 'مسکونی', Mero_TC_Locale::translate_custom( 'Residential', 'fa', 'Move type option' ) );
    }
}
