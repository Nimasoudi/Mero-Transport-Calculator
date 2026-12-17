<?php
/**
 * Integration tests for the real Elementor plugin and Mero widget.
 */
class Mero_TC_Elementor_Integration_Test extends WP_UnitTestCase {

    private $widgets_manager;

    public function set_up() {
        parent::set_up();

        $this->assertTrue(
            class_exists( '\\Elementor\\Widget_Base' ),
            'The official Elementor plugin must be loaded for these integration tests.'
        );
        $this->assertTrue( class_exists( '\\Elementor\\Plugin' ) );

        $elementor = \Elementor\Plugin::instance();
        $this->assertNotNull( $elementor );
        $this->assertNotNull( $elementor->widgets_manager );

        $this->widgets_manager = $elementor->widgets_manager;

        // Ensure the registration hook has been dispatched in the test lifecycle.
        if ( ! $this->widgets_manager->get_widget_types( 'mero_transport_calculator' ) ) {
            do_action( 'elementor/widgets/register', $this->widgets_manager );
        }
    }

    public function test_elementor_registers_the_mero_calculator_widget() {
        $widget = $this->widgets_manager->get_widget_types( 'mero_transport_calculator' );

        $this->assertInstanceOf( 'Mero_TC_Elementor_Widget', $widget );
        $this->assertSame( 'mero_transport_calculator', $widget->get_name() );
        $this->assertSame( 'Mero Transport Calculator', $widget->get_title() );
        $this->assertContains( 'mero-calculators', $widget->get_categories() );
    }

    public function test_widget_exposes_content_language_profile_and_visibility_controls() {
        $widget = $this->widgets_manager->get_widget_types( 'mero_transport_calculator' );
        $controls = $widget->get_controls();

        foreach ( array(
            'intro_title',
            'show_intro',
            'show_summary',
            'show_message',
            'show_proforma',
            'language',
            'profile_id',
        ) as $control_id ) {
            $this->assertArrayHasKey( $control_id, $controls, 'Missing Elementor control: ' . $control_id );
        }

        $this->assertSame( \Elementor\Controls_Manager::SELECT, $controls['language']['type'] );
        $this->assertSame( \Elementor\Controls_Manager::SELECT, $controls['profile_id']['type'] );
        $this->assertSame( \Elementor\Controls_Manager::SWITCHER, $controls['show_summary']['type'] );
    }

    public function test_widget_registers_responsive_layout_and_style_controls() {
        $widget = $this->widgets_manager->get_widget_types( 'mero_transport_calculator' );
        // Elementor can store style controls in a separate optimized stack.
        $stack = $widget->get_stack( false );
        $controls = array_merge(
            isset( $stack['controls'] ) ? $stack['controls'] : array(),
            isset( $stack['style_controls'] ) ? $stack['style_controls'] : array()
        );

        foreach ( array(
            'layout_gap',
            'panel_padding',
            'form_padding',
            'summary_padding',
            'field_spacing',
            'field_column_gap',
            'heading_typography_typography',
            'intro_text_typography_typography',
            'eyebrow_typography_typography',
            'choice_card_typography_typography',
            'addon_typography_typography',
            'button_typography_typography',
            'field_label_typography_typography',
            'accent_color',
            'canvas_background',
            'eyebrow_background',
            'eyebrow_text_color',
            'choice_card_background',
            'choice_card_selected_background',
            'addon_background',
            'addon_selected_background',
            'form_background',
            'button_background',
            'panel_border_border',
            'panel_shadow_box_shadow',
            'choice_card_shadow_box_shadow',
            'choice_card_radius',
            'addon_card_radius',
            'choice_card_gap',
            'canvas_radius',
            'summary_radius',
            'panel_radius',
            'field_radius',
            'button_radius',
            'button_hover_background',
            'field_focus_border',
        ) as $control_id ) {
            $this->assertArrayHasKey( $control_id, $controls, 'Missing Elementor style control: ' . $control_id . '. Registered controls: ' . implode( ', ', array_keys( $controls ) ) );
        }

        foreach ( array( 'layout_gap', 'panel_padding', 'form_padding', 'summary_padding', 'field_spacing', 'field_column_gap', 'choice_card_radius', 'addon_card_radius', 'choice_card_gap', 'canvas_radius', 'summary_radius', 'panel_radius', 'field_radius', 'button_radius' ) as $control_id ) {
            $control = $controls[ $control_id ];
            $is_responsive = ! empty( $control['responsive'] ) || ! empty( $control['is_responsive'] );
            $this->assertTrue( $is_responsive, $control_id . ' should be registered as a responsive control.' );
        }
    }
}
