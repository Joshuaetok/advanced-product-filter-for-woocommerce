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

class APFW_Admin_Settings extends WC_Settings_Page {

    public function __construct() {
        $this->id    = 'advanced_filter';
        $this->label = esc_html__( 'Advanced Filter', 'advanced-product-filter-for-woocommerce' );
        parent::__construct();
    }

    /**
     * Get settings array.
     *
     * @param string $current_section Current section name.
     * @return array
     */
    public function get_settings( $current_section = '' ) {
        $settings = array(
            array(
                'title' => esc_html__( 'Automated Storefront Integration', 'advanced-product-filter-for-woocommerce' ),
                'desc'  => esc_html__( 'The filter works automatically out of the box on your standard WooCommerce Shop and Category pages, and automatically discovers your store categories, price bounds, and product attributes. You can also place [apfw_filters] on any custom page.', 'advanced-product-filter-for-woocommerce' ),
                'id'    => 'apfw_automation_section_title',
                'type'  => 'title',
            ),
            array(
                'title'   => esc_html__( 'Auto-Inject on Shop & Category Pages', 'advanced-product-filter-for-woocommerce' ),
                'desc'    => esc_html__( 'Automatically display the product filter bar above the standard WooCommerce product loop (no shortcode needed).', 'advanced-product-filter-for-woocommerce' ),
                'id'      => 'apfw_auto_inject_shop',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => esc_html__( 'Auto-Detect Product Attributes', 'advanced-product-filter-for-woocommerce' ),
                'desc'    => esc_html__( 'Automatically discover and render all populated WooCommerce product attributes (Size, Color, Brand, Material, etc.).', 'advanced-product-filter-for-woocommerce' ),
                'id'      => 'apfw_auto_detect_attributes',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => esc_html__( 'Active Filter Chips', 'advanced-product-filter-for-woocommerce' ),
                'desc'    => esc_html__( 'Display removable filter tags/chips showing currently applied filters with one-click removal.', 'advanced-product-filter-for-woocommerce' ),
                'id'      => 'apfw_show_active_chips',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => esc_html__( 'Mobile Filter Drawer', 'advanced-product-filter-for-woocommerce' ),
                'desc'    => esc_html__( 'Automatically collapse the filter form into a responsive toggle drawer on mobile screens.', 'advanced-product-filter-for-woocommerce' ),
                'id'      => 'apfw_enable_mobile_drawer',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'apfw_automation_section_title',
            ),

            array(
                'title' => esc_html__( 'Filter Bar Appearance', 'advanced-product-filter-for-woocommerce' ),
                'desc'  => esc_html__( 'Customize the global appearance of the filter container below.', 'advanced-product-filter-for-woocommerce' ),
                'id'    => 'apfw_shortcode_appearance_title',
                'type'  => 'title',
            ),
            array(
                'title'   => esc_html__( 'Background Color', 'advanced-product-filter-for-woocommerce' ),
                'id'      => 'apfw_shortcode_bg_color',
                'type'    => 'color',
                'default' => APFW_Main::get_setting( 'apfw_shortcode_bg_color', 'apf_shortcode_bg_color', '#ffffff' ),
            ),
            array(
                'title'   => esc_html__( 'Border Style', 'advanced-product-filter-for-woocommerce' ),
                'id'      => 'apfw_shortcode_border_style',
                'type'    => 'select',
                'options' => array(
                    'none'   => esc_html__( 'None', 'advanced-product-filter-for-woocommerce' ),
                    'solid'  => esc_html__( 'Solid', 'advanced-product-filter-for-woocommerce' ),
                    'dashed' => esc_html__( 'Dashed', 'advanced-product-filter-for-woocommerce' ),
                    'dotted' => esc_html__( 'Dotted', 'advanced-product-filter-for-woocommerce' ),
                    'double' => esc_html__( 'Double', 'advanced-product-filter-for-woocommerce' ),
                    'groove' => esc_html__( 'Groove', 'advanced-product-filter-for-woocommerce' ),
                    'ridge'  => esc_html__( 'Ridge', 'advanced-product-filter-for-woocommerce' ),
                    'inset'  => esc_html__( 'Inset', 'advanced-product-filter-for-woocommerce' ),
                    'outset' => esc_html__( 'Outset', 'advanced-product-filter-for-woocommerce' ),
                ),
                'default' => APFW_Main::get_setting( 'apfw_shortcode_border_style', 'apf_shortcode_border_style', 'solid' ),
            ),
            array(
                'title'    => esc_html__( 'Border Width', 'advanced-product-filter-for-woocommerce' ),
                'id'       => 'apfw_shortcode_border_width',
                'type'     => 'text',
                'default'  => APFW_Main::get_setting( 'apfw_shortcode_border_width', 'apf_shortcode_border_width', '1px' ),
                'desc'     => esc_html__( 'Enter width (e.g., 1px or 2px).', 'advanced-product-filter-for-woocommerce' ),
                'desc_tip' => true,
            ),
            array(
                'title'   => esc_html__( 'Border Color', 'advanced-product-filter-for-woocommerce' ),
                'id'      => 'apfw_shortcode_border_color',
                'type'    => 'color',
                'default' => APFW_Main::get_setting( 'apfw_shortcode_border_color', 'apf_shortcode_border_color', '#e2e8f0' ),
            ),
            array(
                'title'    => esc_html__( 'Border Radius', 'advanced-product-filter-for-woocommerce' ),
                'id'       => 'apfw_shortcode_border_radius',
                'type'     => 'text',
                'default'  => APFW_Main::get_setting( 'apfw_shortcode_border_radius', 'apf_shortcode_border_radius', '12px' ),
                'desc'     => esc_html__( 'Enter radius (e.g., 12px or 8px).', 'advanced-product-filter-for-woocommerce' ),
                'desc_tip' => true,
            ),
            array(
                'title'    => esc_html__( 'Padding', 'advanced-product-filter-for-woocommerce' ),
                'id'       => 'apfw_shortcode_padding',
                'type'     => 'text',
                'default'  => APFW_Main::get_setting( 'apfw_shortcode_padding', 'apf_shortcode_padding', '24px' ),
                'desc'     => esc_html__( 'Enter padding like "24px" or "20px 24px".', 'advanced-product-filter-for-woocommerce' ),
                'desc_tip' => true,
            ),
            array(
                'title'    => esc_html__( 'Margin', 'advanced-product-filter-for-woocommerce' ),
                'id'       => 'apfw_shortcode_margin',
                'type'     => 'text',
                'default'  => APFW_Main::get_setting( 'apfw_shortcode_margin', 'apf_shortcode_margin', '0 0 24px 0' ),
                'desc'     => esc_html__( 'Enter margin like "0 0 24px 0" for top right bottom left.', 'advanced-product-filter-for-woocommerce' ),
                'desc_tip' => true,
            ),
            array(
                'title'    => esc_html__( 'Box Shadow', 'advanced-product-filter-for-woocommerce' ),
                'id'       => 'apfw_shortcode_box_shadow',
                'type'     => 'text',
                'default'  => APFW_Main::get_setting( 'apfw_shortcode_box_shadow', 'apf_shortcode_box_shadow', 'none' ),
                'desc'     => esc_html__( 'Enter box-shadow (e.g., 0 4px 6px rgba(0,0,0,0.05)).', 'advanced-product-filter-for-woocommerce' ),
                'desc_tip' => true,
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'apfw_shortcode_appearance_title',
            ),

            array(
                'title' => esc_html__( 'Documentation & Support', 'advanced-product-filter-for-woocommerce' ),
                'desc'  => '<a href="https://joshuaetok.github.io/advance-filter/" target="_blank" rel="noopener noreferrer" class="button button-primary" style="text-decoration: none;">' . esc_html__( 'View Plugin Documentation', 'advanced-product-filter-for-woocommerce' ) . '</a>',
                'id'    => 'apfw_docs_link',
                'type'  => 'title',
            ),
        );

        return apply_filters( 'apfw_admin_settings', $settings );
    }
}
