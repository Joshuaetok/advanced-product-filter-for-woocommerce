<?php
/*
--------------------------------------------------
Developed by: Joshua Etok
Contact: etokjoshua@gmail.com
For professional web development services and collaborations.
--------------------------------------------------
*/
/**
 * Plugin Name: APFW – Advanced Product Filter for WooCommerce
 * Plugin URI: https://joshuaetok.github.io/advance-filter/
 * Description: Dynamic AJAX product filter integrating with WooCommerce and Elementor.
 * Version: 1.1.1
 * Author: WPmeta Wizard
 * Author URI: https://etokjoshua.github.io/portfolio/
 * Requires at least: 6.0
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 11.1
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: advanced-product-filter-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Declare High-Performance Order Storage (HPOS) compatibility for WooCommerce.
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

define( 'APFW_VERSION', '1.1.1' );
define( 'APFW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'APFW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'APFW_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

class APFW_Main {

    public function __construct() {
        add_action( 'plugins_loaded', [ $this, 'init' ] );

        // Register Shortcodes (guarded inside callback if WooCommerce is inactive)
        add_shortcode( 'advanced_product_filter', [ $this, 'render_shortcode' ] );
        add_shortcode( 'apfw_filters', [ $this, 'render_shortcode' ] );
        add_shortcode( 'apf_filters', [ $this, 'render_shortcode' ] ); // Legacy alias

        if ( is_admin() ) {
            add_filter( 'plugin_action_links_' . APFW_PLUGIN_BASENAME, [ $this, 'add_action_links' ] );
        }
    }

    public function init() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        require_once APFW_PLUGIN_DIR . 'includes/class-filter-render.php';
        require_once APFW_PLUGIN_DIR . 'includes/class-filter-ajax.php';

        new APFW_Filter_Ajax();

        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
        add_action( 'elementor/widgets/register', [ $this, 'register_elementor_widget' ] );
        add_filter( 'woocommerce_get_settings_pages', [ $this, 'register_admin_settings' ] );

        // Invalidate filter & price bounds caches when products or terms change
        add_action( 'save_post_product', [ __CLASS__, 'invalidate_cache' ] );
        add_action( 'woocommerce_update_product', [ __CLASS__, 'invalidate_cache' ] );
        add_action( 'deleted_post', [ __CLASS__, 'invalidate_cache' ] );
        add_action( 'created_product_cat', [ __CLASS__, 'invalidate_cache' ] );
        add_action( 'edited_product_cat', [ __CLASS__, 'invalidate_cache' ] );
        add_action( 'delete_product_cat', [ __CLASS__, 'invalidate_cache' ] );
    }

    /**
     * Bump cache version and clear price bounds transient when catalog changes.
     */
    public static function invalidate_cache() {
        delete_transient( 'apfw_price_bounds' );
        update_option( 'apfw_cache_version', (string) time(), false );
    }

    /**
     * Retrieve an option with fallback to the legacy `apf_` prefix.
     *
     * @param string $new_key    Option name using `apfw_` prefix.
     * @param string $legacy_key Legacy option name using `apf_` prefix.
     * @param mixed  $default    Default fallback value.
     * @return mixed
     */
    public static function get_setting( $new_key, $legacy_key = '', $default = '' ) {
        $val = get_option( $new_key, null );
        if ( null !== $val && false !== $val ) {
            return $val;
        }
        if ( ! empty( $legacy_key ) ) {
            $legacy_val = get_option( $legacy_key, null );
            if ( null !== $legacy_val && false !== $legacy_val ) {
                return $legacy_val;
            }
        }
        return $default;
    }

    /**
     * Safely sanitize a CSS property value without corrupting valid CSS characters.
     *
     * @param string $value Raw CSS value.
     * @return string
     */
    public static function sanitize_css_value( $value ) {
        $value = wp_strip_all_tags( (string) $value );
        // Strip characters that can break out of a CSS declaration block or inject HTML/expressions
        $value = preg_replace( '/[;{}<>\\\\]/', '', $value );
        $value = preg_replace( '/(expression|javascript|vbscript|url\s*\()/i', '', $value );
        return trim( $value );
    }

    public function add_action_links( $links ) {
        $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=advanced_filter' ) ) . '">' . esc_html__( 'Settings', 'advanced-product-filter-for-woocommerce' ) . '</a>';
        $docs_link     = '<a href="https://joshuaetok.github.io/advance-filter/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Docs', 'advanced-product-filter-for-woocommerce' ) . '</a>';

        $custom_links = [
            'settings' => $settings_link,
            'docs'     => $docs_link,
        ];

        return array_merge( $custom_links, $links );
    }

    public function register_admin_settings( $settings ) {
        require_once APFW_PLUGIN_DIR . 'includes/class-admin-settings.php';
        $settings[] = new APFW_Admin_Settings();
        return $settings;
    }

    public function register_elementor_widget( $widgets_manager ) {
        require_once APFW_PLUGIN_DIR . 'includes/class-elementor-widget.php';
        $widgets_manager->register( new \APFW_Elementor_Widget() );
    }

    public function render_shortcode( $atts ) {
        if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'APFW_Filter_Render' ) ) {
            return '';
        }

        wp_enqueue_style( 'apfw-style' );
        wp_enqueue_script( 'apfw-script' );

        $defaults = APFW_Filter_Render::get_default_settings();
        $atts     = is_array( $atts ) ? $atts : [];

        if ( isset( $atts['container'] ) && empty( $atts['target_container'] ) ) {
            $atts['target_container'] = sanitize_text_field( $atts['container'] );
        }
        if ( isset( $atts['template_id'] ) && empty( $atts['loop_template_id'] ) ) {
            $atts['loop_template_id'] = absint( $atts['template_id'] );
        }
        if ( isset( $atts['query_id'] ) && empty( $atts['loop_query_id'] ) ) {
            $atts['loop_query_id'] = sanitize_key( $atts['query_id'] );
        }
        if ( ! empty( $atts['loop_template_id'] ) || ! empty( $atts['loop_query_id'] ) ) {
            if ( empty( $atts['filter_mode'] ) ) {
                $atts['filter_mode'] = 'elementor';
            }
        }

        $settings = shortcode_atts( $defaults, $atts, 'advanced_product_filter' );

        if ( is_string( $settings['fields_to_show'] ) ) {
            $settings['fields_to_show'] = array_filter( array_map( 'trim', explode( ',', $settings['fields_to_show'] ) ) );
        }

        $instance_id             = wp_unique_id( 'apfw_' );
        $settings['instance_id'] = $instance_id;

        // Hook Elementor Loop Grid query if configured via shortcode
        if ( 'elementor' === $settings['filter_mode'] && ! empty( $settings['loop_query_id'] ) && class_exists( 'APFW_Filter_Ajax' ) ) {
            APFW_Filter_Ajax::register_elementor_query_hook( $settings['loop_query_id'] );
        }

        ob_start();

        $ajax_url = admin_url( 'admin-ajax.php' );
        $nonce    = wp_create_nonce( 'adv_filter_nonce' );

        $js_settings_array = [
            'container' => $settings['target_container'],
            'ajax_url'  => $ajax_url,
            'nonce'     => $nonce,
        ];

        echo '<script>
            window.apfw_instances = window.apfw_instances || {};
            window.apfw_instances[' . wp_json_encode( $instance_id ) . '] = ' . wp_json_encode( $js_settings_array ) . ';
        </script>';

        $bg_color      = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_bg_color', 'apf_shortcode_bg_color', '#ffffff' ) );
        $border_style  = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_border_style', 'apf_shortcode_border_style', 'none' ) );
        $border_width  = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_border_width', 'apf_shortcode_border_width', '1px' ) );
        $border_color  = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_border_color', 'apf_shortcode_border_color', '#e2e8f0' ) );
        $border_radius = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_border_radius', 'apf_shortcode_border_radius', '12px' ) );
        $padding       = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_padding', 'apf_shortcode_padding', '24px' ) );
        $margin        = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_margin', 'apf_shortcode_margin', '0 0 24px 0' ) );
        $box_shadow    = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_box_shadow', 'apf_shortcode_box_shadow', 'none' ) );

        $css_rules = [];
        if ( '' !== $bg_color ) {
            $css_rules[] = "background-color: {$bg_color}";
        }
        if ( '' !== $border_style && 'none' !== $border_style ) {
            $css_rules[] = "border: {$border_style} {$border_width} {$border_color}";
        }
        if ( '' !== $border_radius ) {
            $css_rules[] = "border-radius: {$border_radius}";
        }
        if ( '' !== $padding ) {
            $css_rules[] = "padding: {$padding}";
        }
        if ( '' !== $margin ) {
            $css_rules[] = "margin: {$margin}";
        }
        if ( '' !== $box_shadow && 'none' !== $box_shadow ) {
            $css_rules[] = "box-shadow: {$box_shadow}";
        }

        $unique_class = 'apf-filter-wrapper-' . sanitize_html_class( $instance_id );

        if ( ! empty( $css_rules ) ) {
            $css_string = implode( '; ', $css_rules ) . ';';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized via APFW_Main::sanitize_css_value
            echo '<style>.' . esc_attr( $unique_class ) . ' .apfw-wrapper { ' . $css_string . ' }</style>';
        }

        echo '<div class="apf-filter-wrapper ' . esc_attr( $unique_class ) . '">';
        APFW_Filter_Render::render_form( $settings );
        echo '</div>';

        return ob_get_clean();
    }

    public function enqueue_scripts() {
        wp_register_style( 'apfw-style', APFW_PLUGIN_URL . 'assets/css/filter.css', [], APFW_VERSION );
        wp_register_script( 'apfw-script', APFW_PLUGIN_URL . 'assets/js/filter.js', [ 'jquery' ], APFW_VERSION, true );

        $localized_data = [
            'ajax_url'        => admin_url( 'admin-ajax.php' ),
            'nonce'           => wp_create_nonce( 'adv_filter_nonce' ),
            'rest_url'        => esc_url_raw( rest_url() ),
            'currency_symbol' => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '$',
            'i18n'            => [
                'clear_all'    => esc_html__( 'Clear all', 'advanced-product-filter-for-woocommerce' ),
                'category'     => esc_html__( 'Category', 'advanced-product-filter-for-woocommerce' ),
                'price'        => esc_html__( 'Price', 'advanced-product-filter-for-woocommerce' ),
                'size'         => esc_html__( 'Size', 'advanced-product-filter-for-woocommerce' ),
                'color'        => esc_html__( 'Color', 'advanced-product-filter-for-woocommerce' ),
                'rating'       => esc_html__( 'Rating', 'advanced-product-filter-for-woocommerce' ),
                'in_stock'     => esc_html__( 'In Stock', 'advanced-product-filter-for-woocommerce' ),
                'error_msg'    => esc_html__( 'Filter failed. Please try again.', 'advanced-product-filter-for-woocommerce' ),
                'show_filters' => esc_html__( 'Filters', 'advanced-product-filter-for-woocommerce' ),
                'hide_filters' => esc_html__( 'Hide Filters', 'advanced-product-filter-for-woocommerce' ),
            ],
        ];

        wp_localize_script( 'apfw-script', 'apfw_filter_ajax', $localized_data );
        wp_localize_script( 'apfw-script', 'adv_filter_ajax', $localized_data ); // Backwards-compatible object name

        // Enqueue automatically on WooCommerce catalog/archive pages or when a post contains the shortcode
        $should_enqueue = ( function_exists( 'is_woocommerce' ) && is_woocommerce() );
        if ( ! $should_enqueue && is_singular() ) {
            global $post;
            if ( $post && (
                has_shortcode( $post->post_content, 'advanced_product_filter' ) ||
                has_shortcode( $post->post_content, 'apfw_filters' ) ||
                has_shortcode( $post->post_content, 'apf_filters' )
            ) ) {
                $should_enqueue = true;
            }
        }

        if ( apply_filters( 'apfw_enqueue_assets', $should_enqueue ) ) {
            wp_enqueue_style( 'apfw-style' );
            wp_enqueue_script( 'apfw-script' );
        }
    }
}
new APFW_Main();
