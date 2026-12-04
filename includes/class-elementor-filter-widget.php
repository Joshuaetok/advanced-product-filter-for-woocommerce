<?php
/*
--------------------------------------------------
Developed by: Joshua Etok
Contact: etokjoshua@gmail.com
For professional web development services and collaborations.
--------------------------------------------------
*/
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

/**
 * Native Elementor Widget for APFW Advanced Filter
 *
 * Allows visual placement, post-type selection, target-container configuration,
 * and styling directly within the Elementor Canvas.
 */
class APFW_Elementor_Filter_Widget extends Widget_Base {

    public function get_name() {
        return 'apfw_advanced_filter';
    }

    public function get_title() {
        return esc_html__( 'APFW Advanced Filter', 'advanced-product-filter-for-woocommerce' );
    }

    public function get_icon() {
        return 'eicon-filter';
    }

    public function get_categories() {
        return [ 'general', 'woocommerce-elements' ];
    }

    public function get_keywords() {
        return [ 'filter', 'ajax', 'woocommerce', 'product', 'cpt', 'loop', 'posts', 'search' ];
    }

    public function get_script_depends() {
        return [ 'apfw-script' ];
    }

    public function get_style_depends() {
        return [ 'apfw-style' ];
    }

    protected function register_controls() {
        // TAB 1: CONTENT
        $this->start_controls_section(
            'section_general',
            [
                'label' => esc_html__( 'Filter Settings', 'advanced-product-filter-for-woocommerce' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        // Dynamic Post Types discovery
        $post_type_options = [];
        $public_post_types = get_post_types( [ 'public' => true ], 'objects' );
        foreach ( $public_post_types as $pt ) {
            if ( 'attachment' === $pt->name ) {
                continue;
            }
            $post_type_options[ $pt->name ] = $pt->labels->singular_name ? $pt->labels->singular_name : $pt->name;
        }

        $default_pt = isset( $post_type_options['product'] ) ? 'product' : 'post';

        $this->add_control(
            'post_type',
            [
                'label'       => esc_html__( 'Post Type to Filter', 'advanced-product-filter-for-woocommerce' ),
                'type'        => Controls_Manager::SELECT,
                'default'     => $default_pt,
                'options'     => $post_type_options,
                'description' => esc_html__( 'Choose WooCommerce Products or any Custom Post Type (Portfolio, Properties, Blog, etc.).', 'advanced-product-filter-for-woocommerce' ),
            ]
        );

        $this->add_control(
            'target_provider',
            [
                'label'       => esc_html__( 'Target Grid to Filter', 'advanced-product-filter-for-woocommerce' ),
                'type'        => Controls_Manager::SELECT,
                'default'     => 'auto',
                'options'     => [
                    'auto'                 => esc_html__( '⚡ Auto-Detect (Loop Grid, Posts, or Products)', 'advanced-product-filter-for-woocommerce' ),
                    'elementor_loop_grid'  => esc_html__( '📦 Elementor Pro Loop Grid', 'advanced-product-filter-for-woocommerce' ),
                    'elementor_posts'      => esc_html__( '📰 Elementor Posts Grid', 'advanced-product-filter-for-woocommerce' ),
                    'woocommerce_products' => esc_html__( '🛒 WooCommerce Products Grid', 'advanced-product-filter-for-woocommerce' ),
                    'custom'               => esc_html__( '⚙️ Custom CSS Selector (Advanced)', 'advanced-product-filter-for-woocommerce' ),
                ],
                'description' => esc_html__( 'No classes or query IDs needed! With Auto-Detect, APFW links with the grid on the page automatically.', 'advanced-product-filter-for-woocommerce' ),
            ]
        );

        $this->add_control(
            'custom_container',
            [
                'label'       => esc_html__( 'Custom CSS Selector', 'advanced-product-filter-for-woocommerce' ),
                'type'        => Controls_Manager::TEXT,
                'default'     => '',
                'placeholder' => '.my-custom-grid',
                'condition'   => [
                    'target_provider' => 'custom',
                ],
            ]
        );

        $this->add_control(
            'title_text',
            [
                'label'   => esc_html__( 'Filter Title', 'advanced-product-filter-for-woocommerce' ),
                'type'    => Controls_Manager::TEXT,
                'default' => esc_html__( 'Filter Catalog', 'advanced-product-filter-for-woocommerce' ),
            ]
        );

        $this->end_controls_section();

        // Components Section
        $this->start_controls_section(
            'section_components',
            [
                'label' => esc_html__( 'Filter Controls & Modules', 'advanced-product-filter-for-woocommerce' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_search',
            [
                'label'        => esc_html__( 'Instant Keyword Search', 'advanced-product-filter-for-woocommerce' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => esc_html__( 'Show', 'advanced-product-filter-for-woocommerce' ),
                'label_off'    => esc_html__( 'Hide', 'advanced-product-filter-for-woocommerce' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_categories',
            [
                'label'        => esc_html__( 'Category / Primary Taxonomy', 'advanced-product-filter-for-woocommerce' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => esc_html__( 'Show', 'advanced-product-filter-for-woocommerce' ),
                'label_off'    => esc_html__( 'Hide', 'advanced-product-filter-for-woocommerce' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_price',
            [
                'label'        => esc_html__( 'Price / Numeric Range Slider', 'advanced-product-filter-for-woocommerce' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => esc_html__( 'Show', 'advanced-product-filter-for-woocommerce' ),
                'label_off'    => esc_html__( 'Hide', 'advanced-product-filter-for-woocommerce' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_attributes',
            [
                'label'        => esc_html__( 'Attributes / Custom Taxonomies', 'advanced-product-filter-for-woocommerce' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => esc_html__( 'Show', 'advanced-product-filter-for-woocommerce' ),
                'label_off'    => esc_html__( 'Hide', 'advanced-product-filter-for-woocommerce' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_rating',
            [
                'label'        => esc_html__( 'Rating Filter', 'advanced-product-filter-for-woocommerce' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => esc_html__( 'Show', 'advanced-product-filter-for-woocommerce' ),
                'label_off'    => esc_html__( 'Hide', 'advanced-product-filter-for-woocommerce' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_availability',
            [
                'label'        => esc_html__( 'Stock & Sale Status Toggles', 'advanced-product-filter-for-woocommerce' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => esc_html__( 'Show', 'advanced-product-filter-for-woocommerce' ),
                'label_off'    => esc_html__( 'Hide', 'advanced-product-filter-for-woocommerce' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_active_chips',
            [
                'label'        => esc_html__( 'Active Filter Chips', 'advanced-product-filter-for-woocommerce' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => esc_html__( 'Show', 'advanced-product-filter-for-woocommerce' ),
                'label_off'    => esc_html__( 'Hide', 'advanced-product-filter-for-woocommerce' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'enable_mobile_drawer',
            [
                'label'        => esc_html__( 'Mobile Bottom Sheet Drawer', 'advanced-product-filter-for-woocommerce' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => esc_html__( 'Enable', 'advanced-product-filter-for-woocommerce' ),
                'label_off'    => esc_html__( 'Disable', 'advanced-product-filter-for-woocommerce' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->end_controls_section();

        // TAB 2: STYLE
        $this->start_controls_section(
            'section_style_general',
            [
                'label' => esc_html__( 'Appearance & Colors', 'advanced-product-filter-for-woocommerce' ),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'accent_color',
            [
                'label'     => esc_html__( 'Accent / Brand Color', 'advanced-product-filter-for-woocommerce' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#2563eb',
                'selectors' => [
                    '{{WRAPPER}} .apfw-wrapper' => '--apfw-primary: {{VALUE}}; --apfw-primary-hover: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'bg_color',
            [
                'label'     => esc_html__( 'Background Color', 'advanced-product-filter-for-woocommerce' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .apfw-wrapper' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'filter_border',
                'selector' => '{{WRAPPER}} .apfw-wrapper',
            ]
        );

        $this->add_control(
            'border_radius',
            [
                'label'      => esc_html__( 'Border Radius', 'advanced-product-filter-for-woocommerce' ),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%', 'em', 'rem' ],
                'selectors'  => [
                    '{{WRAPPER}} .apfw-wrapper' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'filter_padding',
            [
                'label'      => esc_html__( 'Padding', 'advanced-product-filter-for-woocommerce' ),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%', 'em', 'rem' ],
                'selectors'  => [
                    '{{WRAPPER}} .apfw-wrapper' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'filter_shadow',
                'selector' => '{{WRAPPER}} .apfw-wrapper',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $fields = [];
        if ( 'yes' === ( $settings['show_search'] ?? 'yes' ) ) {
            $fields[] = 'search';
        }
        if ( 'yes' === ( $settings['show_categories'] ?? 'yes' ) ) {
            $fields[] = 'categories';
        }
        if ( 'yes' === ( $settings['show_price'] ?? 'yes' ) ) {
            $fields[] = 'price';
        }
        if ( 'yes' === ( $settings['show_attributes'] ?? 'yes' ) ) {
            $fields[] = 'attributes';
        }
        if ( 'yes' === ( $settings['show_rating'] ?? 'yes' ) ) {
            $fields[] = 'rating';
        }
        if ( 'yes' === ( $settings['show_availability'] ?? 'yes' ) ) {
            $fields[] = 'stock';
            $fields[] = 'sale';
        }

        $instance_id = wp_unique_id( 'apfw_el_' );

        $target_provider = ! empty( $settings['target_provider'] ) ? $settings['target_provider'] : 'auto';
        $target_container = ( 'custom' === $target_provider && ! empty( $settings['custom_container'] ) )
            ? sanitize_text_field( $settings['custom_container'] )
            : '';

        $render_args = [
            'show_title'           => ! empty( $settings['title_text'] ) ? 'yes' : 'no',
            'title_text'           => $settings['title_text'] ?? 'Filter',
            'post_type'            => ! empty( $settings['post_type'] ) ? $settings['post_type'] : 'product',
            'target_container'     => $target_container,
            'target_provider'      => $target_provider,
            'fields_to_show'       => $fields,
            'cat_display_style'    => 'buttons',
            'show_active_chips'    => $settings['show_active_chips'] ?? 'yes',
            'enable_mobile_drawer' => $settings['enable_mobile_drawer'] ?? 'yes',
            'instance_id'          => $instance_id,
        ];

        // Pass settings to window.apfw_instances
        $ajax_url = admin_url( 'admin-ajax.php' );
        $nonce    = wp_create_nonce( 'adv_filter_nonce' );

        $js_settings = [
            'container'       => $target_container,
            'target_provider' => $target_provider,
            'ajax_url'        => $ajax_url,
            'nonce'           => $nonce,
            'post_type'       => $render_args['post_type'],
        ];

        echo '<script>
            window.apfw_instances = window.apfw_instances || {};
            window.apfw_instances[' . wp_json_encode( $instance_id ) . '] = ' . wp_json_encode( $js_settings ) . ';
        </script>';

        echo '<div class="apfw-elementor-filter-container">';
        APFW_Filter_Render::render_form( $render_args );
        echo '</div>';
    }
}
