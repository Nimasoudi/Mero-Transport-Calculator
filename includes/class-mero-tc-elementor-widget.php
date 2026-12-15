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
        $this->add_control( 'language', array(
            'label' => esc_html__( 'Calculator language', 'mero-transport-calculator' ),
            'type' => \\Elementor\\Controls_Manager::SELECT,
            'options' => array(
                'auto' => esc_html__( 'Follow page / global setting', 'mero-transport-calculator' ),
                'en' => esc_html__( 'English', 'mero-transport-calculator' ),
                'de' => esc_html__( 'German', 'mero-transport-calculator' ),
                'fa' => esc_html__( 'Persian', 'mero-transport-calculator' ),
            ),
            'default' => 'auto',
            'description' => esc_html__( 'Choose a language for this calculator only, or follow the page and global language setting.', 'mero-transport-calculator' ),
        ) );
        $this->add_control( 'profile_id', array(
            'label' => esc_html__( 'Pricing profile', 'mero-transport-calculator' ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => Mero_TC_Core::instance()->profile_options(),
            'default' => 'default',
            'description' => esc_html__( 'Choose which saved pricing profile this calculator instance uses.', 'mero-transport-calculator' ),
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
        $profile_id = isset( $settings['profile_id'] ) ? sanitize_key( $settings['profile_id'] ) : 'default';
        $language = isset( $settings['language'] ) ? sanitize_key( $settings['language'] ) : 'auto';
        echo do_shortcode( '[mero_transport_calculator heading="' . esc_attr( $settings['intro_title'] ) . '" profile_id="' . esc_attr( $profile_id ) . '" language="' . esc_attr( $language ) . '"]' );
    }
}
