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
            'label' => Mero_TC_Locale::translate( 'Calculator language', $admin_language ),
            'type' => \\Elementor\\Controls_Manager::SELECT,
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
