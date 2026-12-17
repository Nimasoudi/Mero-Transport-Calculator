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

    public function test_new_admin_and_style_labels_are_translated_in_persian_and_german() {
        $sources = array(
            'TRANSPORT MANAGEMENT',
            'Manage pricing, customer experience and integrations from one place.',
            'CUSTOMER WORKFLOW',
            'Review incoming estimates, follow up with customers and track each request.',
            'Request overview',
            'All requests',
            'Search customer requests',
            'Search by request number, customer, email or phone',
            'Filter by status',
            'Apply filters',
            'Clear',
            'Request permanently deleted.',
            'Permanently delete this customer request?',
            'Form panel padding',
            'Estimate panel padding',
            'Calculator canvas background',
            'Heading color',
            'Introduction text color',
            'LIVE badge background',
            'LIVE badge text',
            'Estimate panel label color',
            'Estimate breakdown text',
            'Input border color',
            'Choice cards and add-ons',
            'Choice card background',
            'Choice card text',
            'Choice card border',
            'Selected choice background',
            'Selected choice text',
            'Selected choice border',
            'Add-on card background',
            'Selected add-on background',
            'Add-on card border',
            'Choice card corner radius',
            'Add-on card corner radius',
            'Choice card spacing',
            'Canvas and section styling',
            'Calculator canvas corner radius',
            'Estimate panel corner radius',
            'Panel shadow',
            'Choice card shadow',
        );

        $pot = file_get_contents( MERO_TC_PATH . 'languages/mero-transport-calculator.pot' );
        $this->assertNotFalse( $pot );

        foreach ( $sources as $source ) {
            $this->assertStringContainsString( 'msgid "' . $source . '"', $pot, 'Missing POT entry for: ' . $source );
            $persian = Mero_TC_Locale::translate( $source, 'fa' );
            $german  = Mero_TC_Locale::translate( $source, 'de' );
            $this->assertNotSame( $source, $persian, 'Missing Persian translation for: ' . $source );
            $this->assertNotSame( $source, $german, 'Missing German translation for: ' . $source );
            $this->assertNotSame( '', trim( $persian ) );
            $this->assertNotSame( '', trim( $german ) );
        }
    }

    public function test_elementor_style_selectors_are_scoped_to_the_widget_wrapper() {
        $widget = $this->widgets_manager->get_widget_types( 'mero_transport_calculator' );
        $stack = $widget->get_stack( false );
        $controls = array_merge(
            isset( $stack['controls'] ) ? $stack['controls'] : array(),
            isset( $stack['style_controls'] ) ? $stack['style_controls'] : array()
        );

        foreach ( $controls as $control_id => $control ) {
            if ( empty( $control['selectors'] ) || ! is_array( $control['selectors'] ) ) {
                continue;
            }
            foreach ( array_keys( $control['selectors'] ) as $selector ) {
                $this->assertStringContainsString( '{{WRAPPER}}', $selector, 'Unscoped selector in Elementor control: ' . $control_id );
            }
        }
    }

}
