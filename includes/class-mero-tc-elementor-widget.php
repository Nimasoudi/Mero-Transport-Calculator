<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Mero_TC_Elementor_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'mero_transport_calculator'; }
    public function get_title() { return esc_html__( 'Mero Transport Calculator', 'mero-transport-calculator' ); }
    public function get_icon() { return 'eicon-calculator'; }
    public function get_categories() { return array( 'mero-calculators' ); }
    public function get_keywords() { return array( 'transport', 'moving', 'quote', 'calculator', 'mero' ); }

    protected function register_controls() {
        $admin_language = Mero_TC_Locale::resolve();
        $this->start_controls_section( 'content_section', array( 'label' => esc_html__( 'Calculator content', 'mero-transport-calculator' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
        $this->add_control( 'intro_title', array( 'label' => esc_html__( 'Heading', 'mero-transport-calculator' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Calculate your transport cost', 'label_block' => true ) );
        foreach ( array(
            'show_intro' => array( 'Show introduction and heading', 'yes' ),
            'show_summary' => array( 'Show live estimate summary', 'yes' ),
            'show_message' => array( 'Show optional message field', 'yes' ),
            'show_proforma' => array( 'Show optional pro forma request', 'yes' ),
        ) as $control_id => $config ) {
            $this->add_control( $control_id, array(
                'label' => esc_html__( $config[0], 'mero-transport-calculator' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => esc_html__( 'Show', 'mero-transport-calculator' ),
                'label_off' => esc_html__( 'Hide', 'mero-transport-calculator' ),
                'return_value' => 'yes',
                'default' => $config[1],
                'description' => 'show_summary' === $control_id ? esc_html__( 'The calculator continues to calculate and submit requests when the visual summary is hidden.', 'mero-transport-calculator' ) : ( 'show_proforma' === $control_id ? esc_html__( 'This only controls the optional checkbox; it does not generate a document automatically.', 'mero-transport-calculator' ) : '' ),
            ) );
        }
        $this->add_control( 'language', array(
            'label' => Mero_TC_Locale::translate( 'Calculator language', $admin_language ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => array(
                'auto' => Mero_TC_Locale::translate( 'Follow page / global setting', $admin_language ),
                'en' => Mero_TC_Locale::translate( 'English', $admin_language ),
                'de' => Mero_TC_Locale::translate( 'German', $admin_language ),
                'fa' => Mero_TC_Locale::translate( 'Persian', $admin_language ),
            ),
            'default' => 'auto',
            'description' => Mero_TC_Locale::translate( 'Choose a language for this calculator only, or follow the page and global language setting.', $admin_language ),
        ) );
        $this->add_control( 'profile_id', array(
            'label' => esc_html__( 'Pricing profile', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => Mero_TC_Core::instance()->profile_options(),
            'default' => 'default',
            'description' => esc_html__( 'Choose which saved pricing profile this calculator instance uses.', 'mero-transport-calculator' ),
        ) );
        $this->end_controls_section();

        $this->start_controls_section( 'layout_section', array( 'label' => esc_html__( 'Layout and spacing', 'mero-transport-calculator' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
        $this->add_responsive_control( 'layout_gap', array(
            'label' => esc_html__( 'Form and summary gap', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => array( 'px', 'rem' ),
            'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ), 'rem' => array( 'min' => 0, 'max' => 5 ) ),
            'selectors' => array( '{{WRAPPER}} .mero-tc__layout' => 'gap: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'panel_padding', array(
            'label' => esc_html__( 'Panel padding', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => array( 'px', 'rem', '%' ),
            'selectors' => array( '{{WRAPPER}} .mero-tc__form, {{WRAPPER}} .mero-tc__summary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'form_padding', array(
            'label' => esc_html__( 'Form panel padding', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => array( 'px', 'rem', '%' ),
            'selectors' => array( '{{WRAPPER}} .mero-tc__form' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'summary_padding', array(
            'label' => esc_html__( 'Estimate panel padding', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => array( 'px', 'rem', '%' ),
            'selectors' => array( '{{WRAPPER}} .mero-tc__summary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'field_spacing', array(
            'label' => esc_html__( 'Spacing between fields', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => array( 'px', 'rem' ),
            'range' => array( 'px' => array( 'min' => 0, 'max' => 48 ), 'rem' => array( 'min' => 0, 'max' => 3 ) ),
            'selectors' => array( '{{WRAPPER}} .mero-tc__form > label' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'field_column_gap', array(
            'label' => esc_html__( 'Two-column field gap', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => array( 'px', 'rem' ),
            'range' => array( 'px' => array( 'min' => 0, 'max' => 48 ), 'rem' => array( 'min' => 0, 'max' => 3 ) ),
            'selectors' => array( '{{WRAPPER}} .mero-tc__two' => 'column-gap: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->end_controls_section();

        $this->start_controls_section( 'typography_section', array( 'label' => esc_html__( 'Typography', 'mero-transport-calculator' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
        $typography_controls = array(
            'heading_typography' => '{{WRAPPER}} .mero-tc__intro h2',
            'intro_text_typography' => '{{WRAPPER}} .mero-tc__intro p',
            'eyebrow_typography' => '{{WRAPPER}} .mero-tc__intro .mero-tc__eyebrow',
            'field_label_typography' => '{{WRAPPER}} .mero-tc__form label, {{WRAPPER}} .mero-tc__form legend',
            'input_typography' => '{{WRAPPER}} .mero-tc__form input:not([type=checkbox]):not([type=range]), {{WRAPPER}} .mero-tc__form select, {{WRAPPER}} .mero-tc__form textarea',
            'choice_card_typography' => '{{WRAPPER}} .mero-tc__choice-card',
            'addon_typography' => '{{WRAPPER}} .mero-tc__form .mero-tc__addon',
            'button_typography' => '{{WRAPPER}} .mero-tc__submit, {{WRAPPER}} .mero-tc__route-button',
            'summary_total_typography' => '{{WRAPPER}} .mero-tc__summary > strong',
            'summary_line_typography' => '{{WRAPPER}} .mero-tc__line',
        );
        foreach ( $typography_controls as $control_id => $selector ) {
            $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => $control_id, 'selector' => $selector ) );
        }
        $this->end_controls_section();

        $this->start_controls_section( 'colors_section', array( 'label' => esc_html__( 'Colors', 'mero-transport-calculator' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
        $colors = array(
            'accent_color' => array( 'Accent color', '{{WRAPPER}} .mero-tc', '--mero-tc-accent: {{VALUE}};' ),
            'text_color' => array( 'Main text color', '{{WRAPPER}} .mero-tc', '--mero-tc-text: {{VALUE}};' ),
            'muted_color' => array( 'Secondary text color', '{{WRAPPER}} .mero-tc', '--mero-tc-muted: {{VALUE}};' ),
            'form_background' => array( 'Form background', '{{WRAPPER}} .mero-tc__form', 'background-color: {{VALUE}};' ),
            'summary_background' => array( 'Summary background', '{{WRAPPER}} .mero-tc__summary', 'background-color: {{VALUE}};' ),
            'field_background' => array( 'Input background', '{{WRAPPER}} .mero-tc__form input:not([type=checkbox]):not([type=range]), {{WRAPPER}} .mero-tc__form select, {{WRAPPER}} .mero-tc__form textarea', 'background-color: {{VALUE}};' ),
            'field_text_color' => array( 'Input text color', '{{WRAPPER}} .mero-tc__form input:not([type=checkbox]):not([type=range]), {{WRAPPER}} .mero-tc__form select, {{WRAPPER}} .mero-tc__form textarea', 'color: {{VALUE}};' ),
            'button_background' => array( 'Button background', '{{WRAPPER}} .mero-tc__submit, {{WRAPPER}} .mero-tc__route-button', 'background-color: {{VALUE}};' ),
            'button_text_color' => array( 'Button text color', '{{WRAPPER}} .mero-tc__submit, {{WRAPPER}} .mero-tc__route-button', 'color: {{VALUE}};' ),
        );
        foreach ( $colors as $control_id => $config ) {
            $this->add_control( $control_id, array(
                'label' => esc_html__( $config[0], 'mero-transport-calculator' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( $config[1] => $config[2] ),
            ) );
        }
        $this->end_controls_section();

        $this->start_controls_section( 'borders_section', array( 'label' => esc_html__( 'Borders and corners', 'mero-transport-calculator' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
        $this->add_group_control( \Elementor\Group_Control_Border::get_type(), array( 'name' => 'panel_border', 'selector' => '{{WRAPPER}} .mero-tc__form, {{WRAPPER}} .mero-tc__summary' ) );
        $this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), array( 'name' => 'panel_shadow', 'selector' => '{{WRAPPER}} .mero-tc__form, {{WRAPPER}} .mero-tc__summary' ) );
        $this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), array( 'name' => 'choice_card_shadow', 'selector' => '{{WRAPPER}} .mero-tc__choice-card' ) );
        foreach ( array(
            'panel_radius' => array( 'Panel corner radius', '{{WRAPPER}} .mero-tc__form, {{WRAPPER}} .mero-tc__summary', 48 ),
            'field_radius' => array( 'Input corner radius', '{{WRAPPER}} .mero-tc__form input:not([type=checkbox]):not([type=range]), {{WRAPPER}} .mero-tc__form select, {{WRAPPER}} .mero-tc__form textarea', 32 ),
            'button_radius' => array( 'Button corner radius', '{{WRAPPER}} .mero-tc__submit, {{WRAPPER}} .mero-tc__route-button', 32 ),
        ) as $control_id => $config ) {
            $this->add_responsive_control( $control_id, array(
                'label' => esc_html__( $config[0], 'mero-transport-calculator' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => array( 'px', 'rem' ),
                'range' => array( 'px' => array( 'min' => 0, 'max' => $config[2] ), 'rem' => array( 'min' => 0, 'max' => 3 ) ),
                'selectors' => array( $config[1] => 'border-radius: {{SIZE}}{{UNIT}};' ),
            ) );
        }
        $this->end_controls_section();

        $this->start_controls_section( 'states_section', array( 'label' => esc_html__( 'Interactive states', 'mero-transport-calculator' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
        foreach ( array(
            'button_hover_background' => array( 'Button hover background', '{{WRAPPER}} .mero-tc__submit:hover, {{WRAPPER}} .mero-tc__route-button:hover', 'background-color: {{VALUE}};' ),
            'button_hover_text' => array( 'Button hover text', '{{WRAPPER}} .mero-tc__submit:hover, {{WRAPPER}} .mero-tc__route-button:hover', 'color: {{VALUE}};' ),
            'field_focus_border' => array( 'Input focus border', '{{WRAPPER}} .mero-tc__form input:focus-visible, {{WRAPPER}} .mero-tc__form select:focus-visible, {{WRAPPER}} .mero-tc__form textarea:focus-visible', 'border-color: {{VALUE}};' ),
        ) as $control_id => $config ) {
            $this->add_control( $control_id, array(
                'label' => esc_html__( $config[0], 'mero-transport-calculator' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( $config[1] => $config[2] ),
            ) );
        }
        $this->end_controls_section();

        $this->start_controls_section( 'choice_cards_section', array( 'label' => esc_html__( 'Choice cards and add-ons', 'mero-transport-calculator' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
        $choice_colors = array(
            'choice_card_background' => array( 'Choice card background', '{{WRAPPER}} .mero-tc__choice-card', 'background-color: {{VALUE}};' ),
            'choice_card_text_color' => array( 'Choice card text', '{{WRAPPER}} .mero-tc__choice-card', 'color: {{VALUE}};' ),
            'choice_card_border_color' => array( 'Choice card border', '{{WRAPPER}} .mero-tc__choice-card', 'border-color: {{VALUE}};' ),
            'choice_card_selected_background' => array( 'Selected choice background', '{{WRAPPER}} .mero-tc__choice-card[aria-checked=true]', 'background-color: {{VALUE}};' ),
            'choice_card_selected_text' => array( 'Selected choice text', '{{WRAPPER}} .mero-tc__choice-card[aria-checked=true]', 'color: {{VALUE}};' ),
            'choice_card_selected_border' => array( 'Selected choice border', '{{WRAPPER}} .mero-tc__choice-card[aria-checked=true]', 'border-color: {{VALUE}};' ),
            'addon_background' => array( 'Add-on card background', '{{WRAPPER}} .mero-tc__form .mero-tc__addon', 'background-color: {{VALUE}};' ),
            'addon_selected_background' => array( 'Selected add-on background', '{{WRAPPER}} .mero-tc__form .mero-tc__addon:has(input:checked)', 'background-color: {{VALUE}};' ),
            'addon_border_color' => array( 'Add-on card border', '{{WRAPPER}} .mero-tc__form .mero-tc__addon', 'border-color: {{VALUE}};' ),
        );
        foreach ( $choice_colors as $control_id => $config ) {
            $this->add_control( $control_id, array(
                'label' => esc_html__( $config[0], 'mero-transport-calculator' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( $config[1] => $config[2] ),
            ) );
        }
        foreach ( array(
            'choice_card_radius' => array( 'Choice card corner radius', '{{WRAPPER}} .mero-tc__choice-card', 28 ),
            'addon_card_radius' => array( 'Add-on card corner radius', '{{WRAPPER}} .mero-tc__form .mero-tc__addon', 28 ),
        ) as $control_id => $config ) {
            $this->add_responsive_control( $control_id, array(
                'label' => esc_html__( $config[0], 'mero-transport-calculator' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => array( 'px', 'rem' ),
                'range' => array( 'px' => array( 'min' => 0, 'max' => $config[2] ), 'rem' => array( 'min' => 0, 'max' => 2 ) ),
                'selectors' => array( $config[1] => 'border-radius: {{SIZE}}{{UNIT}};' ),
            ) );
        }
        $this->add_responsive_control( 'choice_card_gap', array(
            'label' => esc_html__( 'Choice card spacing', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => array( 'px', 'rem' ),
            'range' => array( 'px' => array( 'min' => 0, 'max' => 32 ), 'rem' => array( 'min' => 0, 'max' => 2 ) ),
            'selectors' => array( '{{WRAPPER}} .mero-tc__choice-grid' => 'gap: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->end_controls_section();

        $this->start_controls_section( 'canvas_section', array( 'label' => esc_html__( 'Canvas and section styling', 'mero-transport-calculator' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
        $canvas_colors = array(
            'canvas_background' => array( 'Calculator canvas background', '{{WRAPPER}} .mero-tc', 'background-color: {{VALUE}};' ),
            'heading_color' => array( 'Heading color', '{{WRAPPER}} .mero-tc__intro h2', 'color: {{VALUE}};' ),
            'intro_text_color' => array( 'Introduction text color', '{{WRAPPER}} .mero-tc__intro p', 'color: {{VALUE}};' ),
            'eyebrow_background' => array( 'LIVE badge background', '{{WRAPPER}} .mero-tc__intro .mero-tc__eyebrow', 'background-color: {{VALUE}};' ),
            'eyebrow_text_color' => array( 'LIVE badge text', '{{WRAPPER}} .mero-tc__intro .mero-tc__eyebrow', 'color: {{VALUE}};' ),
            'summary_label_color' => array( 'Estimate panel label color', '{{WRAPPER}} .mero-tc__summary > span', 'color: {{VALUE}};' ),
            'summary_line_color' => array( 'Estimate breakdown text', '{{WRAPPER}} .mero-tc__summary .mero-tc__line', 'color: {{VALUE}};' ),
            'field_border_color' => array( 'Input border color', '{{WRAPPER}} .mero-tc__form input:not([type=checkbox]):not([type=range]), {{WRAPPER}} .mero-tc__form select, {{WRAPPER}} .mero-tc__form textarea', 'border-color: {{VALUE}};' ),
        );
        foreach ( $canvas_colors as $control_id => $config ) {
            $this->add_control( $control_id, array(
                'label' => esc_html__( $config[0], 'mero-transport-calculator' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( $config[1] => $config[2] ),
            ) );
        }
        foreach ( array(
            'canvas_radius' => array( 'Calculator canvas corner radius', '{{WRAPPER}} .mero-tc', 48 ),
            'summary_radius' => array( 'Estimate panel corner radius', '{{WRAPPER}} .mero-tc__summary', 40 ),
        ) as $control_id => $config ) {
            $this->add_responsive_control( $control_id, array(
                'label' => esc_html__( $config[0], 'mero-transport-calculator' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => array( 'px', 'rem' ),
                'range' => array( 'px' => array( 'min' => 0, 'max' => $config[2] ), 'rem' => array( 'min' => 0, 'max' => 3 ) ),
                'selectors' => array( $config[1] => 'border-radius: {{SIZE}}{{UNIT}};' ),
            ) );
        }
        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $profile_id = isset( $settings['profile_id'] ) ? sanitize_key( $settings['profile_id'] ) : 'default';
        $language = isset( $settings['language'] ) ? sanitize_key( $settings['language'] ) : 'auto';
        $heading = isset( $settings['intro_title'] ) ? $settings['intro_title'] : 'Calculate your transport cost';
        $attributes = array(
            'heading' => $heading,
            'profile_id' => $profile_id,
            'language' => $language,
            'show_intro' => isset( $settings['show_intro'] ) && 'yes' === $settings['show_intro'] ? '1' : '0',
            'show_summary' => isset( $settings['show_summary'] ) && 'yes' === $settings['show_summary'] ? '1' : '0',
            'show_message' => isset( $settings['show_message'] ) && 'yes' === $settings['show_message'] ? '1' : '0',
            'show_proforma' => isset( $settings['show_proforma'] ) && 'yes' === $settings['show_proforma'] ? '1' : '0',
        );
        $shortcode = '[mero_transport_calculator';
        foreach ( $attributes as $key => $value ) {
            $shortcode .= ' ' . $key . '="' . esc_attr( $value ) . '"';
        }
        $shortcode .= ']';
        echo do_shortcode( $shortcode );
    }
}
