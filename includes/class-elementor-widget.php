<?php
/*
--------------------------------------------------
Developed by: Joshua Etok
Contact: etokjoshua@gmail.com
For professional web development services and collaborations.
--------------------------------------------------
*/
if ( ! defined( 'ABSPATH' ) ) exit;

class APFW_Elementor_Widget extends \Elementor\Widget_Base {

    public function get_name() { return 'apfw_filter_widget'; }
    public function get_title() { return esc_html__( 'Advanced Product Filter', 'advanced-product-filter-for-woocommerce' ); }
    public function get_icon() { return 'eicon-filter'; }
    public function get_categories() { return [ 'woocommerce-elements', 'general' ]; }
    public function get_script_depends() { return [ 'apfw-script' ]; }
    public function get_style_depends() { return [ 'apfw-style' ]; }

    protected function register_controls() {
        $this->start_controls_section('content_section', [
            'label' => esc_html__( 'Filter Content', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('show_title', [
            'label' => esc_html__( 'Show Form Title', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
        ]);

        $this->add_control('title_text', [
            'label' => esc_html__( 'Form Title Text', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => esc_html__( 'Filter Products', 'advanced-product-filter-for-woocommerce' ),
            'condition' => ['show_title' => 'yes'],
        ]);

        $this->add_control('fields_to_show', [
            'label' => esc_html__( 'Filter Fields', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::SELECT2,
            'multiple' => true,
            'options' => [
                'categories' => 'Categories',
                'price'      => 'Price Range',
                'size'       => 'Size (Attribute)',
                'color'      => 'Color (Attribute)',
                'rating'     => 'Rating',
                'stock'      => 'In Stock',
            ],
            'default' => [ 'categories', 'price', 'size', 'color', 'rating', 'stock' ],
        ]);

        $this->add_control('cat_display_style', [
            'label' => esc_html__( 'Category Display Style', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [ 'dropdown' => 'Dropdown', 'buttons'  => 'Buttons' ],
            'default' => 'buttons',
            'condition' => [ 'fields_to_show' => 'categories' ],
        ]);

        $attributes = function_exists( 'wc_get_attribute_taxonomies' ) ? wc_get_attribute_taxonomies() : [];
        $attr_options = ['' => 'None'];
        if ( ! empty( $attributes ) ) {
            foreach ( $attributes as $attr ) {
                $attr_options['pa_' . $attr->attribute_name] = $attr->attribute_label;
            }
        }

        $this->add_control('size_attribute', [
            'label' => esc_html__( 'Select Size Attribute', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => $attr_options,
            'condition' => [ 'fields_to_show' => 'size' ],
        ]);

        $this->add_control('color_attribute', [
            'label' => esc_html__( 'Select Color Attribute', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => $attr_options,
            'condition' => [ 'fields_to_show' => 'color' ],
        ]);
        $this->end_controls_section();

        $this->start_controls_section('elementor_integration', [
            'label' => esc_html__( 'Settings & Integration', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('filter_mode', [
            'label' => esc_html__( 'Filter Target', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'standard'  => esc_html__( 'Auto-detect (Loop Grid / WooCommerce Loop)', 'advanced-product-filter-for-woocommerce' ),
                'elementor' => esc_html__( 'Elementor Loop Grid', 'advanced-product-filter-for-woocommerce' ),
            ],
            'default' => 'standard',
        ]);

        $this->add_control('target_container', [
            'label' => esc_html__( 'Target Container Selector (Optional)', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
            'description' => esc_html__( 'Leave empty to automatically sync with any Loop Grid or products container on the page.', 'advanced-product-filter-for-woocommerce' ),
        ]);

        $this->add_control('loop_template_id', [
            'label' => esc_html__( 'Loop Item Template ID (Optional)', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
            'description' => esc_html__( 'Leave empty to auto-detect template from your Elementor Loop Grid.', 'advanced-product-filter-for-woocommerce' ),
            'condition' => [ 'filter_mode' => 'elementor' ],
        ]);

        $this->add_control('loop_query_id', [
            'label' => esc_html__( 'Loop Grid Query ID (Optional)', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
            'description' => esc_html__( 'Leave empty to automatically sync via universal product query hooks.', 'advanced-product-filter-for-woocommerce' ),
            'condition' => [ 'filter_mode' => 'elementor' ],
        ]);

        $this->add_control('enable_cache_busting', [
            'label' => esc_html__( 'Force Real-Time Updates (Cache-Busting)', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
        ]);

        $this->add_control('show_active_chips', [
            'label' => esc_html__( 'Show Active Filter Chips', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => APFW_Main::get_setting( 'apfw_show_active_chips', '', 'yes' ),
        ]);

        $this->add_control('enable_mobile_drawer', [
            'label' => esc_html__( 'Collapsible Filter on Mobile', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => APFW_Main::get_setting( 'apfw_enable_mobile_drawer', '', 'yes' ),
        ]);
        
        $this->end_controls_section();

        // ================= STYLE TABS =================
        $this->start_controls_section('style_filter_container', [
            'label' => esc_html__( 'Filter Container', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('container_bg_color', [
            'label' => esc_html__( 'Background Color', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .apfw-wrapper' => 'background-color: {{VALUE}};', ],
        ]);

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [ 'name' => 'container_border', 'selector' => '{{WRAPPER}} .apfw-wrapper', ]
        );

        $this->add_responsive_control('container_border_radius', [
            'label' => esc_html__( 'Border Radius', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => [ 'px', '%', 'em' ],
            'selectors' => [ '{{WRAPPER}} .apfw-wrapper' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};', ],
        ]);

        $this->add_responsive_control('container_padding', [
            'label' => esc_html__( 'Padding', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => [ 'px', 'em', '%' ],
            'selectors' => [ '{{WRAPPER}} .apfw-wrapper' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};', ],
        ]);

        $this->add_responsive_control('container_margin', [
            'label' => esc_html__( 'Margin', 'advanced-product-filter-for-woocommerce' ),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => [ 'px', 'em', '%' ],
            'selectors' => [ '{{WRAPPER}} .apfw-wrapper' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};', ],
        ]);

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [ 'name' => 'container_box_shadow', 'selector' => '{{WRAPPER}} .apfw-wrapper', ]
        );

        $this->end_controls_section();

        $this->start_controls_section('style_titles', [
            'label' => esc_html__( 'Titles & Labels', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        $this->add_control('heading_form_title', ['label' => esc_html__('Form Title', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::HEADING]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'form_title_typography', 'selector' => '{{WRAPPER}} .apfw-title']);
        $this->add_control('form_title_color', ['label' => esc_html__('Title Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-title' => 'color: {{VALUE}};']]);
        $this->add_responsive_control('form_title_margin', ['label' => esc_html__('Margin', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'selectors' => ['{{WRAPPER}} .apfw-title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        
        $this->add_control('heading_group_labels', ['label' => esc_html__('Filter Group Labels', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before']);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'label_typography', 'selector' => '{{WRAPPER}} .apfw-group-label, {{WRAPPER}} .filter-group > label']);
        $this->add_control('label_color', ['label' => esc_html__('Label Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-group-label, {{WRAPPER}} .filter-group > label' => 'color: {{VALUE}};']]);
        $this->end_controls_section();

        $this->start_controls_section('style_cat_buttons', [
            'label' => esc_html__( 'Category Buttons', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            'condition' => [ 'cat_display_style' => 'buttons', 'fields_to_show' => 'categories' ],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'cat_btn_typography', 'selector' => '{{WRAPPER}} .apfw-cat-btn, {{WRAPPER}} .cat-btn']);
        $this->add_responsive_control('cat_btn_padding', ['label' => esc_html__('Padding', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn, {{WRAPPER}} .cat-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('cat_border_radius', ['label' => esc_html__('Border Radius', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::SLIDER, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn, {{WRAPPER}} .cat-btn' => 'border-radius: {{SIZE}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'cat_btn_border', 'selector' => '{{WRAPPER}} .apfw-cat-btn, {{WRAPPER}} .cat-btn']);

        $this->start_controls_tabs('cat_btn_style_tabs');
        $this->start_controls_tab('cat_btn_normal', ['label' => esc_html__('Normal', 'advanced-product-filter-for-woocommerce')]);
        $this->add_control('cat_btn_color', ['label' => esc_html__('Text Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn, {{WRAPPER}} .cat-btn' => 'color: {{VALUE}};']]);
        $this->add_control('cat_btn_bg', ['label' => esc_html__('Background Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn, {{WRAPPER}} .cat-btn' => 'background-color: {{VALUE}};']]);
        $this->end_controls_tab();

        $this->start_controls_tab('cat_btn_hover', ['label' => esc_html__('Hover', 'advanced-product-filter-for-woocommerce')]);
        $this->add_control('cat_btn_hover_color', ['label' => esc_html__('Text Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn:hover, {{WRAPPER}} .cat-btn:hover' => 'color: {{VALUE}};']]);
        $this->add_control('cat_btn_hover_bg', ['label' => esc_html__('Background Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn:hover, {{WRAPPER}} .cat-btn:hover' => 'background-color: {{VALUE}};']]);
        $this->add_control('cat_btn_hover_border_color', ['label' => esc_html__('Border Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn:hover, {{WRAPPER}} .cat-btn:hover' => 'border-color: {{VALUE}};']]);
        $this->end_controls_tab();

        $this->start_controls_tab('cat_btn_active', ['label' => esc_html__('Active', 'advanced-product-filter-for-woocommerce')]);
        $this->add_control('cat_btn_active_color', ['label' => esc_html__('Text Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn.active, {{WRAPPER}} .cat-btn.active' => 'color: {{VALUE}};']]);
        $this->add_control('cat_btn_active_bg', ['label' => esc_html__('Background Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn.active, {{WRAPPER}} .cat-btn.active' => 'background-color: {{VALUE}};']]);
        $this->add_control('cat_btn_active_border_color', ['label' => esc_html__('Border Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-cat-btn.active, {{WRAPPER}} .cat-btn.active' => 'border-color: {{VALUE}};']]);
        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->end_controls_section();

        $this->start_controls_section('style_cat_dropdown', [
            'label' => esc_html__( 'Dropdown Fields', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            'condition' => [ 'cat_display_style' => 'dropdown', 'fields_to_show' => 'categories' ],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'dropdown_typography', 'selector' => '{{WRAPPER}} .apfw-select']);
        $this->add_control('dropdown_color', ['label' => esc_html__('Text Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-select' => 'color: {{VALUE}};']]);
        $this->add_control('dropdown_bg', ['label' => esc_html__('Background Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-select' => 'background-color: {{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'dropdown_border', 'selector' => '{{WRAPPER}} .apfw-select']);
        $this->add_responsive_control('dropdown_radius', ['label' => esc_html__('Border Radius', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::SLIDER, 'selectors' => ['{{WRAPPER}} .apfw-select' => 'border-radius: {{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('dropdown_padding', ['label' => esc_html__('Padding', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'selectors' => ['{{WRAPPER}} .apfw-select' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->end_controls_section();

        $this->start_controls_section('style_price_range', [
            'label' => esc_html__( 'Price Range', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            'condition' => [ 'fields_to_show' => 'price' ],
        ]);
        $this->add_control('heading_price_inputs', ['label' => esc_html__('Input Fields', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::HEADING]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'price_input_typography', 'selector' => '{{WRAPPER}} .apfw-price-range input, {{WRAPPER}} .price-range input']);
        $this->add_control('price_input_color', ['label' => esc_html__('Text Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-price-range input, {{WRAPPER}} .price-range input' => 'color: {{VALUE}};']]);
        $this->add_control('price_input_bg', ['label' => esc_html__('Background Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-price-range input, {{WRAPPER}} .price-range input' => 'background-color: {{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'price_input_border', 'selector' => '{{WRAPPER}} .apfw-price-range input, {{WRAPPER}} .price-range input']);
        $this->add_responsive_control('price_input_radius', ['label' => esc_html__('Border Radius', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::SLIDER, 'selectors' => ['{{WRAPPER}} .apfw-price-range input, {{WRAPPER}} .price-range input' => 'border-radius: {{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('price_input_padding', ['label' => esc_html__('Padding', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'selectors' => ['{{WRAPPER}} .apfw-price-range input, {{WRAPPER}} .price-range input' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        
        $this->add_control('heading_price_slider', ['label' => esc_html__('Slider Track', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before']);
        $this->add_control('slider_track_color', ['label' => esc_html__('Track Fill Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-slider-fill' => 'background-color: {{VALUE}};', '{{WRAPPER}} .apfw-slider-thumb::-webkit-slider-thumb' => 'border-color: {{VALUE}};']]);
        $this->end_controls_section();

        $this->start_controls_section('style_checkboxes', [
            'label' => esc_html__( 'Checkboxes & Radios', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'checkbox_label_typography', 'selector' => '{{WRAPPER}} .apfw-checkbox-item, {{WRAPPER}} .apfw-radio-item, {{WRAPPER}} .checkbox-item, {{WRAPPER}} .radio-item']);
        $this->add_control('checkbox_label_color', ['label' => esc_html__('Label Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-checkbox-item, {{WRAPPER}} .apfw-radio-item, {{WRAPPER}} .checkbox-item, {{WRAPPER}} .radio-item' => 'color: {{VALUE}};']]);
        $this->add_control('checkbox_accent_color', ['label' => esc_html__('Accent Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} input[type="checkbox"], {{WRAPPER}} input[type="radio"]' => 'accent-color: {{VALUE}};']]);
        $this->add_responsive_control('checkbox_size', ['label' => esc_html__('Size', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::SLIDER, 'selectors' => ['{{WRAPPER}} input[type="checkbox"], {{WRAPPER}} input[type="radio"]' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};']]);
        $this->end_controls_section();

        $this->start_controls_section('style_rating', [
            'label' => esc_html__( 'Rating Stars', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            'condition' => [ 'fields_to_show' => 'rating' ],
        ]);
        $this->add_control('star_color', ['label' => esc_html__('Default Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-rating-stars label, {{WRAPPER}} .rating-stars label' => 'color: {{VALUE}};']]);
        $this->add_control('star_active_color', ['label' => esc_html__('Selected/Hover Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-rating-stars input:checked ~ label, {{WRAPPER}} .apfw-rating-stars label:hover, {{WRAPPER}} .apfw-rating-stars label:hover ~ label' => 'color: {{VALUE}};']]);
        $this->add_responsive_control('star_size', ['label' => esc_html__('Star Size', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::SLIDER, 'selectors' => ['{{WRAPPER}} .apfw-rating-stars label, {{WRAPPER}} .rating-stars label' => 'font-size: {{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('star_spacing', ['label' => esc_html__('Spacing', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::SLIDER, 'selectors' => ['{{WRAPPER}} .apfw-rating-stars, {{WRAPPER}} .rating-stars' => 'gap: {{SIZE}}{{UNIT}};']]);
        $this->end_controls_section();

        $this->start_controls_section('style_action_buttons', [
            'label' => esc_html__( 'Action Buttons', 'advanced-product-filter-for-woocommerce' ),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        $this->add_control('heading_apply_btn', ['label' => esc_html__('"Apply Filters" Button', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::HEADING]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'apply_btn_typography', 'selector' => '{{WRAPPER}} .apfw-btn-primary, {{WRAPPER}} .btn-primary']);
        $this->add_responsive_control('apply_btn_padding', ['label' => esc_html__('Padding', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'selectors' => ['{{WRAPPER}} .apfw-btn-primary, {{WRAPPER}} .btn-primary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('apply_btn_radius', ['label' => esc_html__('Border Radius', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::SLIDER, 'selectors' => ['{{WRAPPER}} .apfw-btn-primary, {{WRAPPER}} .btn-primary' => 'border-radius: {{SIZE}}{{UNIT}};']]);
        
        $this->start_controls_tabs('apply_btn_style_tabs');
        $this->start_controls_tab('apply_btn_normal', ['label' => esc_html__('Normal', 'advanced-product-filter-for-woocommerce')]);
        $this->add_control('apply_btn_color', ['label' => esc_html__('Text Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-btn-primary, {{WRAPPER}} .btn-primary' => 'color: {{VALUE}};']]);
        $this->add_control('apply_btn_bg', ['label' => esc_html__('Background Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-btn-primary, {{WRAPPER}} .btn-primary' => 'background-color: {{VALUE}};']]);
        $this->end_controls_tab();

        $this->start_controls_tab('apply_btn_hover', ['label' => esc_html__('Hover', 'advanced-product-filter-for-woocommerce')]);
        $this->add_control('apply_btn_hover_color', ['label' => esc_html__('Text Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-btn-primary:hover, {{WRAPPER}} .btn-primary:hover' => 'color: {{VALUE}};']]);
        $this->add_control('apply_btn_hover_bg', ['label' => esc_html__('Background Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-btn-primary:hover, {{WRAPPER}} .btn-primary:hover' => 'background-color: {{VALUE}};']]);
        $this->add_control('apply_btn_hover_border_color', ['label' => esc_html__('Border Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-btn-primary:hover, {{WRAPPER}} .btn-primary:hover' => 'border-color: {{VALUE}};']]);
        $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->add_control('heading_reset_btn', ['label' => esc_html__('"Reset" Button', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before']);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'reset_btn_typography', 'selector' => '{{WRAPPER}} .apfw-btn-link, {{WRAPPER}} .btn-link']);
        $this->add_control('reset_btn_color', ['label' => esc_html__('Text Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-btn-link, {{WRAPPER}} .btn-link' => 'color: {{VALUE}};']]);
        $this->add_control('reset_btn_hover_color', ['label' => esc_html__('Hover Color', 'advanced-product-filter-for-woocommerce'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .apfw-btn-link:hover, {{WRAPPER}} .btn-link:hover' => 'color: {{VALUE}};']]);
        
        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        
        if ( isset( $settings['filtering_method'] ) && 'reload' === $settings['filtering_method'] ) {
            $settings['filtering_method'] = 'ajax';
        }

        $settings['instance_id'] = 'apfw_el_' . $this->get_id();

        if ( 'elementor' === ( $settings['filter_mode'] ?? '' ) && ! empty( $settings['loop_query_id'] ) && class_exists( 'APFW_Filter_Ajax' ) ) {
            APFW_Filter_Ajax::register_elementor_query_hook( $settings['loop_query_id'] );
        }

        APFW_Filter_Render::render_form( $settings );
    }
}
