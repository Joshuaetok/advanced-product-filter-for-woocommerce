<?php
/*
--------------------------------------------------
Developed by: Joshua Etok
Contact: etokjoshua@gmail.com
For professional web development services and collaborations.
--------------------------------------------------
*/
/**
 * Plugin Name: APFW – Advanced Product & CPT Filter for WooCommerce & Elementor
 * Plugin URI: https://joshuaetok.github.io/advance-filter/
 * Description: Fully automated, dynamic AJAX filter for WooCommerce, Elementor Loop Grids & Posts, and WordPress Custom Post Types.
 * Version: 1.4.0
 * Author: WPmeta Wizard
 * Author URI: https://etokjoshua.github.io/portfolio/
 * Requires at least: 6.0
 * Tested up to: 6.9
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 9.5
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

define( 'APFW_VERSION', '1.4.0' );
define( 'APFW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'APFW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'APFW_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

class APFW_Main {

    /**
     * Tracks whether the filter has already been rendered on the current request
     * to prevent duplicate auto-injection when a shortcode is also present.
     *
     * @var bool
     */
    protected $has_rendered = false;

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
        require_once APFW_PLUGIN_DIR . 'includes/class-filter-render.php';
        require_once APFW_PLUGIN_DIR . 'includes/class-filter-ajax.php';
        require_once APFW_PLUGIN_DIR . 'includes/class-query-builder.php';

        new APFW_Filter_Ajax();

        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );

        // Elementor Native Widget Registration
        add_action( 'elementor/widgets/register', [ $this, 'register_elementor_widgets' ] );
        add_action( 'elementor/widgets/widgets_registered', [ $this, 'register_elementor_widgets_legacy' ] );

        // Elementor Pro Query Hook for Loop Grid & Posts
        add_action( 'elementor/query/apfw_filter', [ $this, 'elementor_query_filter' ] );

        if ( class_exists( 'WooCommerce' ) ) {
            add_filter( 'woocommerce_get_settings_pages', [ $this, 'register_admin_settings' ] );

            // 100% Automatic Shop & Archive Loop Injection (No manual shortcode placement required)
            add_action( 'woocommerce_before_shop_loop', [ $this, 'auto_inject_filter_before_loop' ], 15 );
            add_action( 'woocommerce_no_products_found', [ $this, 'auto_inject_filter_no_products' ], 5 );

            // Automatically invalidate caches when products, sales, categories, or attributes change
            add_action( 'save_post_product', [ __CLASS__, 'invalidate_cache' ] );
            add_action( 'woocommerce_update_product', [ __CLASS__, 'invalidate_cache' ] );
            add_action( 'woocommerce_new_product', [ __CLASS__, 'invalidate_cache' ] );
            add_action( 'wc_after_products_starting_sales', [ __CLASS__, 'invalidate_cache' ] );
            add_action( 'wc_after_products_ending_sales', [ __CLASS__, 'invalidate_cache' ] );
            add_action( 'woocommerce_attribute_added', [ __CLASS__, 'invalidate_cache' ] );
            add_action( 'woocommerce_attribute_updated', [ __CLASS__, 'invalidate_cache' ] );
            add_action( 'woocommerce_attribute_deleted', [ __CLASS__, 'invalidate_cache' ] );
        }

        // Cache invalidation for general posts, CPTs, and taxonomies
        add_action( 'save_post', [ __CLASS__, 'invalidate_cache' ] );
        add_action( 'deleted_post', [ __CLASS__, 'invalidate_cache' ] );
        add_action( 'created_term', [ __CLASS__, 'invalidate_cache' ] );
        add_action( 'edited_term', [ __CLASS__, 'invalidate_cache' ] );
        add_action( 'delete_term', [ __CLASS__, 'invalidate_cache' ] );
    }

    /**
     * Register APFW Filter Widget in modern Elementor (v3.5+).
     *
     * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
     */
    public function register_elementor_widgets( $widgets_manager ) {
        require_once APFW_PLUGIN_DIR . 'includes/class-elementor-filter-widget.php';
        $widgets_manager->register( new \APFW_Elementor_Filter_Widget() );
    }

    /**
     * Register APFW Filter Widget in legacy Elementor (<v3.5).
     *
     * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
     */
    public function register_elementor_widgets_legacy( $widgets_manager ) {
        if ( ! did_action( 'elementor/widgets/register' ) ) {
            require_once APFW_PLUGIN_DIR . 'includes/class-elementor-filter-widget.php';
            $widgets_manager->register_widget_type( new \APFW_Elementor_Filter_Widget() );
        }
    }

    /**
     * Intercept Elementor Pro Query ID hook for Loop Grid and Posts widgets.
     *
     * @param \WP_Query $query Elementor query instance.
     */
    public function elementor_query_filter( $query ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $get_params = wp_unslash( $_GET );
        if ( APFW_Filter_Ajax::has_active_filters( $get_params ) ) {
            $post_type = ! empty( $get_params['post_type'] ) ? sanitize_key( $get_params['post_type'] ) : 'product';
            if ( 'product' === $post_type && class_exists( 'WooCommerce' ) ) {
                APFW_Filter_Ajax::apply_product_filters( $query, $get_params );
            } else {
                $args = APFW_Query_Builder::build_query_args( $get_params );
                if ( ! empty( $args['tax_query'] ) ) {
                    $query->set( 'tax_query', $args['tax_query'] );
                }
                if ( ! empty( $args['meta_query'] ) ) {
                    $query->set( 'meta_query', $args['meta_query'] );
                }
                if ( ! empty( $args['s'] ) ) {
                    $query->set( 's', $args['s'] );
                }
            }
        }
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

    /**
     * Check if the current page already contains a manual filter shortcode.
     *
     * @return bool
     */
    protected function page_has_manual_shortcode() {
        if ( is_singular() ) {
            global $post;
            if ( $post && (
                has_shortcode( $post->post_content, 'advanced_product_filter' ) ||
                has_shortcode( $post->post_content, 'apfw_filters' ) ||
                has_shortcode( $post->post_content, 'apf_filters' )
            ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Automatically render the filter above the standard WooCommerce shop/archive loop.
     */
    public function auto_inject_filter_before_loop() {
        if ( $this->has_rendered || $this->page_has_manual_shortcode() ) {
            return;
        }

        $auto_inject = self::get_setting( 'apfw_auto_inject_shop', '', 'yes' );
        if ( 'yes' !== $auto_inject ) {
            return;
        }

        if ( ! is_shop() && ! is_product_taxonomy() && ! is_post_type_archive( 'product' ) ) {
            return;
        }

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render_shortcode
        echo $this->render_shortcode( [] );
    }

    /**
     * Automatically render the filter and an empty `ul.products` container when an initial filtered
     * URL returns 0 products so the shopper can still adjust or reset filters via AJAX.
     */
    public function auto_inject_filter_no_products() {
        if ( $this->has_rendered || $this->page_has_manual_shortcode() ) {
            return;
        }

        $auto_inject = self::get_setting( 'apfw_auto_inject_shop', '', 'yes' );
        if ( 'yes' !== $auto_inject ) {
            return;
        }

        if ( ! is_shop() && ! is_product_taxonomy() && ! is_post_type_archive( 'product' ) ) {
            return;
        }

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render_shortcode
        echo $this->render_shortcode( [] );
        $columns = function_exists( 'wc_get_default_products_per_row' ) ? absint( wc_get_default_products_per_row() ) : 4;
        echo '<ul class="products columns-' . esc_attr( $columns ) . ' apfw-auto-loop"></ul>';
    }

    public function render_shortcode( $atts ) {
        if ( ! class_exists( 'APFW_Filter_Render' ) ) {
            require_once APFW_PLUGIN_DIR . 'includes/class-filter-render.php';
        }

        $this->has_rendered = true;

        wp_enqueue_style( 'apfw-style' );
        wp_enqueue_script( 'apfw-script' );

        $defaults = APFW_Filter_Render::get_default_settings();
        $atts     = is_array( $atts ) ? $atts : [];

        if ( isset( $atts['container'] ) && empty( $atts['target_container'] ) ) {
            $atts['target_container'] = sanitize_text_field( $atts['container'] );
        }

        $settings = shortcode_atts( $defaults, $atts, 'advanced_product_filter' );

        if ( is_string( $settings['fields_to_show'] ) ) {
            $settings['fields_to_show'] = array_filter( array_map( 'trim', explode( ',', $settings['fields_to_show'] ) ) );
        }

        $instance_id             = wp_unique_id( 'apfw_' );
        $settings['instance_id'] = $instance_id;

        ob_start();

        $ajax_url = admin_url( 'admin-ajax.php' );
        $nonce    = wp_create_nonce( 'adv_filter_nonce' );

        $js_settings_array = [
            'container'       => $settings['target_container'],
            'target_provider' => ! empty( $settings['target_provider'] ) ? $settings['target_provider'] : 'auto',
            'ajax_url'        => $ajax_url,
            'nonce'           => $nonce,
            'post_type'       => $settings['post_type'],
        ];

        echo '<script>
            window.apfw_instances = window.apfw_instances || {};
            window.apfw_instances[' . wp_json_encode( $instance_id ) . '] = ' . wp_json_encode( $js_settings_array ) . ';
        </script>';

        $bg_color      = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_bg_color', 'apf_shortcode_bg_color', '#ffffff' ) );
        $border_style  = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_border_style', 'apf_shortcode_border_style', 'solid' ) );
        $border_width  = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_border_width', 'apf_shortcode_border_width', '1px' ) );
        $border_color  = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_border_color', 'apf_shortcode_border_color', '#e2e8f0' ) );
        $border_radius = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_border_radius', 'apf_shortcode_border_radius', '14px' ) );
        $padding       = self::sanitize_css_value( self::get_setting( 'apfw_shortcode_padding', 'apf_shortcode_padding', '20px 24px' ) );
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

        $unique_class = 'apfw-instance-wrapper-' . sanitize_html_class( $instance_id );

        if ( ! empty( $css_rules ) ) {
            $css_string = implode( '; ', $css_rules ) . ';';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized via APFW_Main::sanitize_css_value
            echo '<style>.' . esc_attr( $unique_class ) . ' .apfw-wrapper { ' . $css_string . ' }</style>';
        }

        echo '<div class="apfw-outer-wrapper ' . esc_attr( $unique_class ) . '">';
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
            'currency_symbol' => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '$',
            'i18n'            => [
                'clear_all'    => esc_html__( 'Clear all', 'advanced-product-filter-for-woocommerce' ),
                'category'     => esc_html__( 'Category', 'advanced-product-filter-for-woocommerce' ),
                'price'        => esc_html__( 'Price', 'advanced-product-filter-for-woocommerce' ),
                'size'         => esc_html__( 'Size', 'advanced-product-filter-for-woocommerce' ),
                'color'        => esc_html__( 'Color', 'advanced-product-filter-for-woocommerce' ),
                'rating'       => esc_html__( 'Rating', 'advanced-product-filter-for-woocommerce' ),
                'in_stock'     => esc_html__( 'In Stock', 'advanced-product-filter-for-woocommerce' ),
                'on_sale'      => esc_html__( 'On Sale', 'advanced-product-filter-for-woocommerce' ),
                'search'       => esc_html__( 'Search', 'advanced-product-filter-for-woocommerce' ),
                'any_rating'   => esc_html__( 'Any rating', 'advanced-product-filter-for-woocommerce' ),
                'and_up'       => esc_html__( '& up', 'advanced-product-filter-for-woocommerce' ),
                'products'     => esc_html__( 'products', 'advanced-product-filter-for-woocommerce' ),
                'product'      => esc_html__( 'product', 'advanced-product-filter-for-woocommerce' ),
                'show_results' => esc_html__( 'Show Products', 'advanced-product-filter-for-woocommerce' ),
                'error_msg'    => esc_html__( 'Filter failed. Please try again.', 'advanced-product-filter-for-woocommerce' ),
                'show_filters' => esc_html__( 'Filters', 'advanced-product-filter-for-woocommerce' ),
                'hide_filters' => esc_html__( 'Hide', 'advanced-product-filter-for-woocommerce' ),
            ],
        ];

        wp_localize_script( 'apfw-script', 'apfw_filter_ajax', $localized_data );
        wp_localize_script( 'apfw-script', 'adv_filter_ajax', $localized_data );

        $is_elementor_editor = class_exists( '\Elementor\Plugin' ) && (
            ( isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) ||
            ( isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() )
        );

        $should_enqueue = ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
            || ( function_exists( 'is_shop' ) && is_shop() )
            || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() )
            || $is_elementor_editor
            || $this->page_has_manual_shortcode()
            || is_archive();

        if ( apply_filters( 'apfw_enqueue_assets', $should_enqueue ) ) {
            wp_enqueue_style( 'apfw-style' );
            wp_enqueue_script( 'apfw-script' );
        }
    }
}
new APFW_Main();
