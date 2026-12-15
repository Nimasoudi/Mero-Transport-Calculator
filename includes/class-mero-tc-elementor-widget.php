<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Mero_TC_Elementor_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'mero_transport_calculator'; }
    public function get_title() { return esc_html__( 'Mero Transport Calculator', 'mero-transport-calculator' ); }
    public function get_icon() { return 'eicon-calculator'; }
    public function get_categories() { return array( 'mero-calculators' ); }
    public function get_keywords() { return array( 'transport', 'moving', 'quote', 'calculator', 'mero' ); }

    protected function register_controls() {
        $this->start_controls_section( 'content_section', array(
            'label' => esc_html__( 'Calculator', 'mero-transport-calculator' ),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ) );
        $this->add_control( 'intro_title', array(
            'label' => esc_html__( 'Heading', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => esc_html__( 'Calculate your transport cost', 'mero-transport-calculator' ),
        ) );
        $this->end_controls_section();

        $this->start_controls_section( 'style_section', array(
            'label' => esc_html__( 'Container', 'mero-transport-calculator' ),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ) );
        $this->add_control( 'accent_color', array(
            'label' => esc_html__( 'Accent color', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => array( '{{WRAPPER}} .mero-tc' => '--mero-tc-accent: {{VALUE}};' ),
        ) );
        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        echo do_shortcode( '[mero_transport_calculator heading="' . esc_attr( $settings['intro_title'] ) . '" instance_id="' . esc_attr( $this->get_id() ) . '"]' );
    }
}
