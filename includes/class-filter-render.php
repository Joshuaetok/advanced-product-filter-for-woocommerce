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

class APFW_Filter_Render {

    public static function get_default_settings() {
        return [
            'show_title'             => 'yes',
            'title_text'             => 'Filter',
            'post_type'              => class_exists( 'WooCommerce' ) ? 'product' : 'post',
            'query_id'               => '',
            'target_container'       => '',
            'target_provider'        => 'auto',
            'fields_to_show'         => [ 'search', 'categories', 'price', 'attributes', 'size', 'color', 'rating', 'stock', 'sale' ],
            'cat_display_style'      => 'buttons',
            'size_attribute'         => '',
            'color_attribute'        => '',
            'auto_detect_attributes' => APFW_Main::get_setting( 'apfw_auto_detect_attributes', '', 'yes' ),
            'enable_cache_busting'   => 'no',
            'show_active_chips'      => APFW_Main::get_setting( 'apfw_show_active_chips', '', 'yes' ),
            'enable_mobile_drawer'   => APFW_Main::get_setting( 'apfw_enable_mobile_drawer', '', 'yes' ),
            'instance_id'            => '',
        ];
    }

    /**
     * Dynamically fetch min and max prices across the store or custom post type catalog.
     *
     * @param string $post_type Target post type.
     * @return array [ 'min' => float, 'max' => float, 'step' => float ]
     */
    public static function get_price_bounds( $post_type = 'product' ) {
        $transient_key = 'apfw_price_bounds_' . sanitize_key( $post_type );
        $cached        = get_transient( $transient_key );
        if ( false !== $cached && is_array( $cached ) && isset( $cached['min'], $cached['max'], $cached['step'] ) ) {
            return $cached;
        }

        global $wpdb;
        $min = null;
        $max = null;

        if ( 'product' === $post_type && ! empty( $wpdb->wc_product_meta_lookup ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $row = $wpdb->get_row( "SELECT MIN(min_price) as min_p, MAX(max_price) as max_p FROM {$wpdb->wc_product_meta_lookup} WHERE min_price >= 0 AND max_price > 0" );
            if ( $row && null !== $row->max_p ) {
                $min = (float) floor( (float) $row->min_p );
                $max = (float) ceil( (float) $row->max_p );
            }
        }

        // Fallback to postmeta _price or price
        if ( null === $max ) {
            $post_type_sql = esc_sql( $post_type );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $meta_row = $wpdb->get_row(
                "SELECT MIN(CAST(pm.meta_value AS DECIMAL(12,2))) as min_p, MAX(CAST(pm.meta_value AS DECIMAL(12,2))) as max_p
                 FROM {$wpdb->postmeta} pm
                 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                 WHERE pm.meta_key IN ('_price', 'price') AND pm.meta_value != '' AND p.post_type = '{$post_type_sql}' AND p.post_status = 'publish'"
            );
            if ( $meta_row && null !== $meta_row->max_p ) {
                $min = (float) floor( (float) $meta_row->min_p );
                $max = (float) ceil( (float) $meta_row->max_p );
            }
        }

        if ( null === $min ) {
            $min = 0.0;
        }
        if ( null === $max || $max <= $min ) {
            $max = $min + 100.0;
        }

        $spread = $max - $min;
        if ( $spread <= 25 ) {
            $step = 0.5;
        } elseif ( $spread <= 500 ) {
            $step = 1.0;
        } elseif ( $spread <= 5000 ) {
            $step = 10.0;
        } else {
            $step = 50.0;
        }

        $bounds = [
            'min'  => $min,
            'max'  => $max,
            'step' => $step,
        ];
        set_transient( 'apfw_price_bounds', $bounds, 12 * HOUR_IN_SECONDS );
        return $bounds;
    }

    /**
     * Automatically determine if an attribute taxonomy represents colors.
     *
     * @param string $taxonomy Attribute taxonomy name.
     * @param string $label    Attribute label.
     * @return bool
     */
    public static function is_color_attribute( $taxonomy, $label = '' ) {
        $haystack = strtolower( $taxonomy . ' ' . $label );
        return ( false !== strpos( $haystack, 'color' ) || false !== strpos( $haystack, 'colour' ) || false !== strpos( $haystack, 'shade' ) );
    }

    /**
     * Automatically determine if an attribute taxonomy should render as compact size/code tiles.
     *
     * @param string    $taxonomy Attribute taxonomy name.
     * @param string    $label    Attribute label.
     * @param WP_Term[] $terms    Populated terms.
     * @return bool
     */
    public static function is_tile_attribute( $taxonomy, $label = '', $terms = [] ) {
        $haystack = strtolower( $taxonomy . ' ' . $label );
        if ( false !== strpos( $haystack, 'size' ) || false !== strpos( $haystack, 'width' ) || false !== strpos( $haystack, 'length' ) ) {
            return true;
        }
        if ( ! empty( $terms ) ) {
            $total_len = 0;
            foreach ( $terms as $t ) {
                $total_len += mb_strlen( $t->name );
            }
            if ( ( $total_len / count( $terms ) ) <= 4.5 ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Automatically resolve a CSS background color/gradient for a color attribute term.
     * Checks common variation swatch plugin term meta first, then maps 60+ standard color names.
     *
     * @param WP_Term $term The color term object.
     * @return string Valid CSS color or gradient value.
     */
    public static function resolve_term_color_css( $term ) {
        $meta_keys = [ 'product_attribute_color', 'color', 'cfvsw_color', 'wvs_color', 'swatch_color', 'pa_color_swatch' ];
        foreach ( $meta_keys as $key ) {
            $meta_val = get_term_meta( $term->term_id, $key, true );
            if ( is_string( $meta_val ) && preg_match( '/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', trim( $meta_val ) ) ) {
                return trim( $meta_val );
            }
        }

        $color_map = [
            'black'      => '#111827',
            'charcoal'   => '#374151',
            'graphite'   => '#4b5563',
            'grey'       => '#9ca3af',
            'gray'       => '#9ca3af',
            'silver'     => '#d1d5db',
            'white'      => '#ffffff',
            'ivory'      => '#fffff0',
            'cream'      => '#fef3c7',
            'beige'      => '#e5d3b3',
            'SAND'       => '#dfd3c3',
            'tan'        => '#d2b48c',
            'khaki'      => '#c3b091',
            'taupe'      => '#8b8589',
            'brown'      => '#78350f',
            'chocolate'  => '#5c2c06',
            'camel'      => '#c19a6b',
            'coffee'     => '#6f4e37',
            'red'        => '#ef4444',
            'crimson'    => '#dc2626',
            'burgundy'   => '#800020',
            'maroon'     => '#7f1d1d',
            'wine'       => '#722f37',
            'coral'      => '#fb7185',
            'salmon'     => '#fa8072',
            'orange'     => '#f97316',
            'rust'       => '#b7410e',
            'peach'      => '#fdba74',
            'amber'      => '#f59e0b',
            'yellow'     => '#eab308',
            'mustard'    => '#ca8a04',
            'gold'       => '#d4af37',
            'lime'       => '#84cc16',
            'green'      => '#22c55e',
            'emerald'    => '#10b981',
            'forest'     => '#14532d',
            'olive'      => '#65a30d',
            'sage'       => '#9ca986',
            'mint'       => '#6ee7b7',
            'teal'       => '#0d9488',
            'turquoise'  => '#06b6d4',
            'cyan'       => '#06b6d4',
            'aqua'       => '#22d3ee',
            'sky'        => '#38bdf8',
            'navy'       => '#1e3a8a',
            'royal'      => '#1d4ed8',
            'denim'      => '#1560bd',
            'cobalt'     => '#0047ab',
            'indigo'     => '#4f46e5',
            'blue'       => '#2563eb',
            'purple'     => '#9333ea',
            'violet'     => '#7c3aed',
            'plum'       => '#701a75',
            'lavender'   => '#c084fc',
            'lilac'      => '#d8b4fe',
            'magenta'    => '#db2777',
            'fuchsia'    => '#d946ef',
            'pink'       => '#ec4899',
            'rose'       => '#f43f5e',
            'blush'      => '#f9a8d4',
            'nude'       => '#e3bc9a',
            'bronze'     => '#cd7f32',
            'copper'     => '#b87333',
        ];

        $slug_only = strtolower( trim( (string) $term->slug ) );
        if ( isset( $color_map[ $slug_only ] ) ) {
            return $color_map[ $slug_only ];
        }

        $slug_clean = strtolower( preg_replace( '/[^a-z]/i', '', $term->slug . $term->name ) );
        if ( false !== strpos( $slug_clean, 'multi' ) || false !== strpos( $slug_clean, 'rainbow' ) || false !== strpos( $slug_clean, 'pattern' ) ) {
            return 'conic-gradient(#ef4444, #f59e0b, #22c55e, #3b82f6, #a855f7, #ef4444)';
        }

        foreach ( $color_map as $name => $hex ) {
            if ( false !== strpos( $slug_clean, strtolower( $name ) ) ) {
                return $hex;
            }
        }

        return '#cbd5e1';
    }

    /**
     * Automatically discover all populated WooCommerce product attribute taxonomies.
     *
     * @return array
     */
    public static function get_populated_attributes() {
        if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
            return [];
        }

        $attribute_taxonomies = wc_get_attribute_taxonomies();
        if ( empty( $attribute_taxonomies ) ) {
            return [];
        }

        $discovered = [];
        foreach ( $attribute_taxonomies as $tax ) {
            $taxonomy = wc_attribute_taxonomy_name( $tax->attribute_name );
            if ( ! taxonomy_exists( $taxonomy ) ) {
                continue;
            }
            $terms = get_terms( [
                'taxonomy'   => $taxonomy,
                'hide_empty' => true,
            ] );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                $label = ! empty( $tax->attribute_label ) ? $tax->attribute_label : ucfirst( $tax->attribute_name );
                $type  = 'checkbox';
                if ( self::is_color_attribute( $taxonomy, $label ) ) {
                    $type = 'color';
                } elseif ( self::is_tile_attribute( $taxonomy, $label, $terms ) ) {
                    $type = 'tile';
                }

                $discovered[ $taxonomy ] = [
                    'taxonomy' => $taxonomy,
                    'name'     => $tax->attribute_name,
                    'label'    => $label,
                    'type'     => $type,
                    'terms'    => $terms,
                ];
            }
        }

        return $discovered;
    }

    /**
     * Automatically discover all populated taxonomies for any Custom Post Type.
     *
     * @param string $post_type   Custom post type slug.
     * @param string $primary_tax Primary taxonomy to exclude from attributes.
     * @return array
     */
    public static function get_populated_cpt_taxonomies( $post_type, $primary_tax = '' ) {
        $taxonomies = get_object_taxonomies( $post_type, 'objects' );
        if ( empty( $taxonomies ) ) {
            return [];
        }

        $discovered = [];
        foreach ( $taxonomies as $tax ) {
            if ( ! $tax->public || $tax->name === $primary_tax || 'post_format' === $tax->name ) {
                continue;
            }
            $terms = get_terms( [
                'taxonomy'   => $tax->name,
                'hide_empty' => true,
            ] );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                $type = 'checkbox';
                if ( self::is_color_attribute( $tax->name, $tax->label ) ) {
                    $type = 'color';
                } elseif ( self::is_tile_attribute( $tax->name, $tax->label, $terms ) ) {
                    $type = 'tile';
                }

                $discovered[ $tax->name ] = [
                    'taxonomy' => $tax->name,
                    'name'     => $tax->name,
                    'label'    => ! empty( $tax->label ) ? $tax->label : ucfirst( $tax->name ),
                    'type'     => $type,
                    'terms'    => $terms,
                ];
            }
        }

        return $discovered;
    }

    public static function render_form( $args ) {
        $defaults = self::get_default_settings();
        $settings = wp_parse_args( $args, $defaults );
        $fields   = (array) $settings['fields_to_show'];

        $post_type       = ! empty( $settings['post_type'] ) ? sanitize_key( $settings['post_type'] ) : ( class_exists( 'WooCommerce' ) ? 'product' : 'post' );
        $query_id        = ! empty( $settings['query_id'] ) ? sanitize_text_field( $settings['query_id'] ) : '';
        $target_provider = ! empty( $settings['target_provider'] ) ? sanitize_key( $settings['target_provider'] ) : 'auto';
        $target          = $settings['target_container'];
        $cache_bust      = $settings['enable_cache_busting'];
        $instance_id     = ! empty( $settings['instance_id'] ) ? $settings['instance_id'] : wp_unique_id( 'apfw_' );

        $bounds   = self::get_price_bounds( $post_type );
        $currency = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';

        // Resolve primary taxonomy for categories
        if ( 'product' === $post_type ) {
            $primary_tax = 'product_cat';
        } else {
            if ( ! class_exists( 'APFW_Query_Builder' ) ) {
                require_once APFW_PLUGIN_DIR . 'includes/class-query-builder.php';
            }
            $primary_tax = APFW_Query_Builder::get_primary_taxonomy( $post_type );
        }

        // Automatically detect current category if viewing an archive
        $current_archive_cat = '';
        if ( 'product' === $post_type && function_exists( 'is_product_category' ) && is_product_category() ) {
            $queried_object = get_queried_object();
            if ( $queried_object && isset( $queried_object->slug ) ) {
                $current_archive_cat = $queried_object->slug;
            }
        } elseif ( is_category() || is_tax() ) {
            $queried_object = get_queried_object();
            if ( $queried_object && isset( $queried_object->slug ) ) {
                $current_archive_cat = $queried_object->slug;
            }
        }

        // Pre-fill active values from URL parameters (SSR / direct link sharing)
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $url_cat       = isset( $_GET['apfw_category'] ) ? sanitize_text_field( wp_unslash( $_GET['apfw_category'] ) ) : $current_archive_cat;
        $url_min_price = ( isset( $_GET['apfw_min_price'] ) && '' !== $_GET['apfw_min_price'] ) ? (float) $_GET['apfw_min_price'] : '';
        $url_max_price = ( isset( $_GET['apfw_max_price'] ) && '' !== $_GET['apfw_max_price'] ) ? (float) $_GET['apfw_max_price'] : '';
        $url_sizes     = isset( $_GET['apfw_size'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_GET['apfw_size'] ) ) : [];
        $url_color     = isset( $_GET['apfw_color'] ) ? sanitize_text_field( wp_unslash( $_GET['apfw_color'] ) ) : '';
        $url_rating    = isset( $_GET['apfw_rating'] ) ? sanitize_text_field( wp_unslash( $_GET['apfw_rating'] ) ) : '';
        $url_in_stock  = ! empty( $_GET['apfw_in_stock'] );
        $url_on_sale   = ! empty( $_GET['apfw_on_sale'] );
        $url_search    = isset( $_GET['apfw_search'] ) ? sanitize_text_field( wp_unslash( $_GET['apfw_search'] ) ) : ( isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '' );
        $url_attrs     = isset( $_GET['apfw_attr'] ) && is_array( $_GET['apfw_attr'] ) ? wp_unslash( $_GET['apfw_attr'] ) : [];
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $slider_min = '' !== $url_min_price ? $url_min_price : $bounds['min'];
        $slider_max = '' !== $url_max_price ? $url_max_price : $bounds['max'];

        $show_chips  = 'yes' === $settings['show_active_chips'];
        $show_drawer = 'yes' === $settings['enable_mobile_drawer'];

        // Detect initial total products count from main query if available
        global $wp_query;
        $initial_count = ( isset( $wp_query->found_posts ) && $wp_query->found_posts >= 0 ) ? absint( $wp_query->found_posts ) : null;

        // Automatically detect if store has any products on sale
        $sale_product_ids = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : [];
        $has_sale_items   = ! empty( $sale_product_ids ) || $url_on_sale;

        echo '<div class="filter-form apfw-wrapper" 
                role="region" 
                aria-label="' . esc_attr__( 'Product Filters', 'advanced-product-filter-for-woocommerce' ) . '"
                data-instance="' . esc_attr( $instance_id ) . '"
                data-container="' . esc_attr( $target ) . '"
                data-provider="' . esc_attr( $target_provider ) . '"
                data-post-type="' . esc_attr( $post_type ) . '"
                data-query-id="' . esc_attr( $query_id ) . '"
                data-cache-busting="' . esc_attr( $cache_bust ) . '"
                data-price-min="' . esc_attr( $bounds['min'] ) . '"
                data-price-max="' . esc_attr( $bounds['max'] ) . '">';

        // Top Indeterminate Progress Bar (Visible during AJAX filtering)
        echo '<div class="apfw-progress-bar" aria-hidden="true"><div class="apfw-progress-bar-fill"></div></div>';

        // Mobile Drawer Backdrop Overlay
        if ( $show_drawer ) {
            echo '<div class="apfw-drawer-backdrop" aria-hidden="true"></div>';
        }

        // Top Mobile Action Bar (Mobile Filter Trigger + Inline Quick Search)
        if ( $show_drawer ) {
            echo '<div class="apfw-mobile-bar">';
            echo '<button type="button" class="apfw-mobile-toggle" aria-expanded="false" aria-controls="apfw-form-' . esc_attr( $instance_id ) . '">
                    <svg class="apfw-icon-filter" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg>
                    <span class="apfw-toggle-text">' . esc_html__( 'Filters', 'advanced-product-filter-for-woocommerce' ) . '</span>
                    <span class="apfw-badge apfw-active-count" style="display:none;">0</span>
                  </button>';
            echo '</div>';
        }

        // Smart Desktop & Toolbar Header
        echo '<div class="apfw-toolbar-header">';
        echo '<div class="apfw-toolbar-left">';
        if ( 'yes' === $settings['show_title'] ) {
            echo '<h2 class="apfw-title">' . esc_html( $settings['title_text'] ) . '</h2>';
        }
        if ( null !== $initial_count ) {
            /* translators: %d: number of products */
            $count_text = sprintf( _n( '%d product', '%d products', $initial_count, 'advanced-product-filter-for-woocommerce' ), $initial_count );
            echo '<span class="apfw-live-count-badge" data-count="' . esc_attr( $initial_count ) . '">' . esc_html( $count_text ) . '</span>';
        } else {
            echo '<span class="apfw-live-count-badge" style="display:none;"></span>';
        }
        echo '</div>'; // .apfw-toolbar-left

        echo '<div class="apfw-toolbar-right">';
        // Instant Keyword Search Input
        if ( in_array( 'search', $fields, true ) || in_array( 'categories', $fields, true ) ) {
            echo '<div class="apfw-search-box">
                    <svg class="apfw-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="search" name="apfw_search" form="apfw-main-form-' . esc_attr( $instance_id ) . '" value="' . esc_attr( $url_search ) . '" placeholder="' . esc_attr__( 'Search products...', 'advanced-product-filter-for-woocommerce' ) . '" class="apfw-search-input" aria-label="' . esc_attr__( 'Search products', 'advanced-product-filter-for-woocommerce' ) . '">
                  </div>';
        }

        echo '<button type="button" class="apfw-btn-link btn-link apfw-reset-filters apfw-header-reset" style="display:none;">
                <svg class="apfw-btn-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path></svg>
                <span>' . esc_html__( 'Reset', 'advanced-product-filter-for-woocommerce' ) . '</span>
              </button>';

        echo '<button type="button" class="apfw-collapse-toggle" aria-expanded="true" aria-controls="apfw-form-' . esc_attr( $instance_id ) . '" title="' . esc_attr__( 'Toggle filter panel', 'advanced-product-filter-for-woocommerce' ) . '">
                <span class="apfw-collapse-label">' . esc_html__( 'Hide', 'advanced-product-filter-for-woocommerce' ) . '</span>
                <svg class="apfw-chevron-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"></polyline></svg>
              </button>';
        echo '</div>'; // .apfw-toolbar-right
        echo '</div>'; // .apfw-toolbar-header

        // Active Filter Chips Container (Always visible even when filter panel is collapsed)
        if ( $show_chips ) {
            echo '<div class="apfw-active-chips" aria-label="' . esc_attr__( 'Active filters', 'advanced-product-filter-for-woocommerce' ) . '" style="display:none;"></div>';
        }

        // Main Filter Body / Mobile Slide-Over Sheet
        echo '<div class="apfw-body" id="apfw-form-' . esc_attr( $instance_id ) . '">';

        // Mobile Drawer Sticky Header
        echo '<div class="apfw-drawer-header">
                <div class="apfw-drawer-title-wrap">
                    <span class="apfw-drawer-title">' . esc_html( $settings['title_text'] ) . '</span>
                    <span class="apfw-badge apfw-active-count" style="display:none;">0</span>
                </div>
                <button type="button" class="apfw-mobile-close" aria-label="' . esc_attr__( 'Close filters', 'advanced-product-filter-for-woocommerce' ) . '">&times;</button>
              </div>';

        echo '<form class="apfw-form" id="apfw-main-form-' . esc_attr( $instance_id ) . '" method="GET" action="">';
        echo '<input type="hidden" name="post_type" value="' . esc_attr( $post_type ) . '">';
        echo '<input type="hidden" name="query_id" value="' . esc_attr( $query_id ) . '">';
        echo '<div class="apfw-filter-grid filter-grid">';

        // 1. Categories / Primary Taxonomy (Interactive Pills with Live Facet Counts)
        if ( in_array( 'categories', $fields, true ) && ! empty( $primary_tax ) && taxonomy_exists( $primary_tax ) ) {
            $categories = get_terms( [ 'taxonomy' => $primary_tax, 'hide_empty' => true ] );
            if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
                $primary_tax_obj = get_taxonomy( $primary_tax );
                $cat_title       = ( $primary_tax_obj && ! empty( $primary_tax_obj->labels->name ) ) ? $primary_tax_obj->labels->name : esc_html__( 'Categories', 'advanced-product-filter-for-woocommerce' );
                echo '<div class="apfw-filter-group filter-group apfw-group-categories"><label class="apfw-group-label">' . esc_html( $cat_title ) . '</label>';
                if ( 'dropdown' === $settings['cat_display_style'] ) {
                    echo '<div class="apfw-select-wrap">';
                    echo '<select name="apfw_category" class="apfw-select apfw-category-select apfw-auto-submit" aria-label="' . esc_attr( $cat_title ) . '">';
                    echo '<option value="">' . esc_html__( 'All', 'advanced-product-filter-for-woocommerce' ) . '</option>';
                    foreach ( $categories as $cat ) {
                        $selected = ( $url_cat === $cat->slug ) ? ' selected' : '';
                        echo '<option value="' . esc_attr( $cat->slug ) . '"' . $selected . ' data-tax="' . esc_attr( $primary_tax ) . '" data-slug="' . esc_attr( $cat->slug ) . '" data-name="' . esc_attr( $cat->name ) . '">' . esc_html( $cat->name ) . ' (' . absint( $cat->count ) . ')</option>';
                    }
                    echo '</select>';
                    echo '</div>';
                } else {
                    echo '<div class="apfw-btn-group btn-group" role="group" aria-label="' . esc_attr( $cat_title ) . '">';
                    $all_active  = empty( $url_cat ) ? ' active apfw-active' : '';
                    $all_pressed = empty( $url_cat ) ? 'true' : 'false';
                    echo '<button type="button" class="apfw-cat-btn cat-btn' . esc_attr( $all_active ) . '" data-slug="" aria-pressed="' . esc_attr( $all_pressed ) . '"><span class="apfw-cat-name">' . esc_html__( 'All', 'advanced-product-filter-for-woocommerce' ) . '</span></button>';
                    foreach ( $categories as $cat ) {
                        $is_active   = ( $url_cat === $cat->slug );
                        $btn_active  = $is_active ? ' active apfw-active' : '';
                        $btn_pressed = $is_active ? 'true' : 'false';
                        echo '<button type="button" class="apfw-cat-btn cat-btn' . esc_attr( $btn_active ) . '" data-slug="' . esc_attr( $cat->slug ) . '" data-tax="' . esc_attr( $primary_tax ) . '" aria-pressed="' . esc_attr( $btn_pressed ) . '">';
                        echo '<span class="apfw-cat-name">' . esc_html( $cat->name ) . '</span>';
                        echo '<span class="apfw-term-count" data-tax="' . esc_attr( $primary_tax ) . '" data-slug="' . esc_attr( $cat->slug ) . '">' . absint( $cat->count ) . '</span>';
                        echo '</button>';
                    }
                    echo '</div>';
                    echo '<input type="hidden" name="apfw_category" class="apfw-cat-input" value="' . esc_attr( $url_cat ) . '">';
                }
                echo '</div>';
            }
        }

        // 2. Price Range (Dual-Handle Slider + Live Range Pill + Currency Inputs)
        if ( in_array( 'price', $fields, true ) ) {
            $min_val_attr = '' !== $url_min_price ? esc_attr( $url_min_price ) : '';
            $max_val_attr = '' !== $url_max_price ? esc_attr( $url_max_price ) : '';
            $price_label  = $currency . $slider_min . ' – ' . $currency . $slider_max;
            echo '<div class="apfw-filter-group filter-group apfw-group-price">
                    <div class="apfw-group-header-row">
                        <label class="apfw-group-label">' . esc_html__( 'Price Range', 'advanced-product-filter-for-woocommerce' ) . '</label>
                        <span class="apfw-price-live-label">' . esc_html( $price_label ) . '</span>
                    </div>
                    <div class="apfw-dual-slider-wrap">
                        <div class="apfw-slider-track"></div>
                        <div class="apfw-slider-fill"></div>
                        <input type="range" min="' . esc_attr( $bounds['min'] ) . '" max="' . esc_attr( $bounds['max'] ) . '" step="' . esc_attr( $bounds['step'] ) . '" value="' . esc_attr( $slider_min ) . '" class="apfw-slider-thumb apfw-slider-min" aria-label="' . esc_attr__( 'Minimum price slider', 'advanced-product-filter-for-woocommerce' ) . '">
                        <input type="range" min="' . esc_attr( $bounds['min'] ) . '" max="' . esc_attr( $bounds['max'] ) . '" step="' . esc_attr( $bounds['step'] ) . '" value="' . esc_attr( $slider_max ) . '" class="apfw-slider-thumb apfw-slider-max" aria-label="' . esc_attr__( 'Maximum price slider', 'advanced-product-filter-for-woocommerce' ) . '">
                    </div>
                    <div class="apfw-price-range price-range">
                        <div class="apfw-input-affix">
                            <span class="apfw-affix-symbol">' . esc_html( $currency ) . '</span>
                            <input type="number" name="apfw_min_price" value="' . $min_val_attr . '" placeholder="' . esc_attr( $bounds['min'] ) . '" min="' . esc_attr( $bounds['min'] ) . '" max="' . esc_attr( $bounds['max'] ) . '" step="any" class="apfw-input apfw-min-price" aria-label="' . esc_attr__( 'Minimum price', 'advanced-product-filter-for-woocommerce' ) . '">
                        </div>
                        <span class="apfw-range-dash">&ndash;</span>
                        <div class="apfw-input-affix">
                            <span class="apfw-affix-symbol">' . esc_html( $currency ) . '</span>
                            <input type="number" name="apfw_max_price" value="' . $max_val_attr . '" placeholder="' . esc_attr( $bounds['max'] ) . '" min="' . esc_attr( $bounds['min'] ) . '" max="' . esc_attr( $bounds['max'] ) . '" step="any" class="apfw-input apfw-max-price" aria-label="' . esc_attr__( 'Maximum price', 'advanced-product-filter-for-woocommerce' ) . '">
                        </div>
                    </div>
                  </div>';
        }

        // 3. Automated Product Attributes (Auto Color Swatches, Size Tiles & Checkboxes)
        $rendered_taxonomies = [];

        if ( in_array( 'size', $fields, true ) && ! empty( $settings['size_attribute'] ) && taxonomy_exists( $settings['size_attribute'] ) ) {
            $terms = get_terms( [ 'taxonomy' => $settings['size_attribute'], 'hide_empty' => true ] );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                $rendered_taxonomies[] = $settings['size_attribute'];
                echo '<div class="apfw-filter-group filter-group apfw-group-size" data-group-label="' . esc_attr__( 'Size', 'advanced-product-filter-for-woocommerce' ) . '"><label class="apfw-group-label">' . esc_html__( 'Size', 'advanced-product-filter-for-woocommerce' ) . '</label><div class="apfw-tile-group">';
                foreach ( $terms as $term ) {
                    $checked = in_array( $term->slug, $url_sizes, true ) ? ' checked' : '';
                    echo '<label class="apfw-tile-item"><input type="checkbox" name="apfw_size[]" value="' . esc_attr( $term->slug ) . '" class="apfw-auto-submit"' . $checked . '><span class="apfw-tile-box">' . esc_html( $term->name ) . '</span></label>';
                }
                echo '</div><input type="hidden" name="apfw_size_attr" value="' . esc_attr( $settings['size_attribute'] ) . '"></div>';
            }
        }

        if ( in_array( 'color', $fields, true ) && ! empty( $settings['color_attribute'] ) && taxonomy_exists( $settings['color_attribute'] ) ) {
            $terms = get_terms( [ 'taxonomy' => $settings['color_attribute'], 'hide_empty' => true ] );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                $rendered_taxonomies[] = $settings['color_attribute'];
                echo '<div class="apfw-filter-group filter-group apfw-group-color" data-group-label="' . esc_attr__( 'Color', 'advanced-product-filter-for-woocommerce' ) . '"><label class="apfw-group-label">' . esc_html__( 'Color', 'advanced-product-filter-for-woocommerce' ) . '</label><div class="apfw-swatch-group">';
                foreach ( $terms as $term ) {
                    $checked   = ( $url_color === $term->slug ) ? ' checked' : '';
                    $color_css = self::resolve_term_color_css( $term );
                    echo '<label class="apfw-swatch-item" title="' . esc_attr( $term->name ) . '"><input type="radio" name="apfw_color" value="' . esc_attr( $term->slug ) . '" class="apfw-auto-submit"' . $checked . '><span class="apfw-swatch-circle" style="background:' . esc_attr( $color_css ) . ';"></span><span class="apfw-check-label">' . esc_html( $term->name ) . '</span></label>';
                }
                echo '</div><input type="hidden" name="apfw_color_attr" value="' . esc_attr( $settings['color_attribute'] ) . '"></div>';
            }
        }

        if ( 'yes' === $settings['auto_detect_attributes'] && ( in_array( 'attributes', $fields, true ) || in_array( 'size', $fields, true ) || in_array( 'color', $fields, true ) ) ) {
            if ( 'product' === $post_type ) {
                $discovered_attributes = self::get_populated_attributes();
            } else {
                $discovered_attributes = self::get_populated_cpt_taxonomies( $post_type, $primary_tax );
            }
            foreach ( $discovered_attributes as $taxonomy => $attr_data ) {
                if ( in_array( $taxonomy, $rendered_taxonomies, true ) ) {
                    continue;
                }
                $active_attr_terms = isset( $url_attrs[ $taxonomy ] ) ? array_map( 'sanitize_text_field', (array) $url_attrs[ $taxonomy ] ) : [];
                $display_type      = $attr_data['type'];

                echo '<div class="apfw-filter-group filter-group apfw-group-attribute apfw-attr-type-' . esc_attr( $display_type ) . '" data-taxonomy="' . esc_attr( $taxonomy ) . '" data-group-label="' . esc_attr( $attr_data['label'] ) . '">';
                echo '<label class="apfw-group-label">' . esc_html( $attr_data['label'] ) . '</label>';

                if ( 'color' === $display_type ) {
                    echo '<div class="apfw-swatch-group">';
                    foreach ( $attr_data['terms'] as $term ) {
                        $checked   = in_array( $term->slug, $active_attr_terms, true ) ? ' checked' : '';
                        $color_css = self::resolve_term_color_css( $term );
                        $is_white  = ( '#ffffff' === strtolower( $color_css ) || '#fffff0' === strtolower( $color_css ) ) ? ' apfw-swatch-light' : '';
                        echo '<label class="apfw-swatch-item' . esc_attr( $is_white ) . '" title="' . esc_attr( $term->name . ' (' . $term->count . ')' ) . '">';
                        echo '<input type="checkbox" name="apfw_attr[' . esc_attr( $taxonomy ) . '][]" value="' . esc_attr( $term->slug ) . '" class="apfw-auto-submit apfw-attr-checkbox" data-attr-label="' . esc_attr( $attr_data['label'] ) . '" data-term-name="' . esc_attr( $term->name ) . '"' . $checked . '>';
                        echo '<span class="apfw-swatch-circle" style="background:' . esc_attr( $color_css ) . ';"></span>';
                        echo '<span class="apfw-check-label">' . esc_html( $term->name ) . '</span>';
                        echo '<span class="apfw-term-count" data-tax="' . esc_attr( $taxonomy ) . '" data-slug="' . esc_attr( $term->slug ) . '">' . absint( $term->count ) . '</span>';
                        echo '</label>';
                    }
                    echo '</div>';
                } elseif ( 'tile' === $display_type ) {
                    echo '<div class="apfw-tile-group">';
                    foreach ( $attr_data['terms'] as $term ) {
                        $checked = in_array( $term->slug, $active_attr_terms, true ) ? ' checked' : '';
                        echo '<label class="apfw-tile-item" title="' . esc_attr( $term->name . ' (' . $term->count . ')' ) . '">';
                        echo '<input type="checkbox" name="apfw_attr[' . esc_attr( $taxonomy ) . '][]" value="' . esc_attr( $term->slug ) . '" class="apfw-auto-submit apfw-attr-checkbox" data-attr-label="' . esc_attr( $attr_data['label'] ) . '" data-term-name="' . esc_attr( $term->name ) . '"' . $checked . '>';
                        echo '<span class="apfw-tile-box"><span class="apfw-check-label">' . esc_html( $term->name ) . '</span><small class="apfw-term-count" data-tax="' . esc_attr( $taxonomy ) . '" data-slug="' . esc_attr( $term->slug ) . '">' . absint( $term->count ) . '</small></span>';
                        echo '</label>';
                    }
                    echo '</div>';
                } else {
                    echo '<div class="apfw-checkbox-group checkbox-group">';
                    foreach ( $attr_data['terms'] as $term ) {
                        $checked = in_array( $term->slug, $active_attr_terms, true ) ? ' checked' : '';
                        echo '<label class="apfw-checkbox-item checkbox-item">';
                        echo '<input type="checkbox" name="apfw_attr[' . esc_attr( $taxonomy ) . '][]" value="' . esc_attr( $term->slug ) . '" class="apfw-auto-submit apfw-attr-checkbox" data-attr-label="' . esc_attr( $attr_data['label'] ) . '" data-term-name="' . esc_attr( $term->name ) . '"' . $checked . '> ';
                        echo '<span class="apfw-check-label">' . esc_html( $term->name ) . '</span>';
                        echo '<span class="apfw-term-count" data-tax="' . esc_attr( $taxonomy ) . '" data-slug="' . esc_attr( $term->slug ) . '">(' . absint( $term->count ) . ')</span>';
                        echo '</label>';
                    }
                    echo '</div>';
                }
                echo '</div>';
            }
        }

        // 4. Customer Rating Stars (Click-to-Deselect + Live Status Badge)
        if ( in_array( 'rating', $fields, true ) ) {
            $rating_hint = ! empty( $url_rating )
                ? sprintf( '%d★ %s', absint( $url_rating ), esc_html__( '& up', 'advanced-product-filter-for-woocommerce' ) )
                : esc_html__( 'Any rating', 'advanced-product-filter-for-woocommerce' );
            echo '<div class="apfw-filter-group filter-group apfw-group-rating">
                    <div class="apfw-group-header-row">
                        <label class="apfw-group-label">' . esc_html__( 'Customer Rating', 'advanced-product-filter-for-woocommerce' ) . '</label>
                        <span class="apfw-rating-hint">' . esc_html( $rating_hint ) . '</span>
                    </div>
                    <div class="apfw-rating-stars rating-stars" role="radiogroup" aria-label="' . esc_attr__( 'Minimum rating', 'advanced-product-filter-for-woocommerce' ) . '">';
            for ( $i = 5; $i >= 1; $i-- ) {
                $star_id = 'star' . $i . '_' . $instance_id;
                $checked = ( (string) $i === (string) $url_rating ) ? ' checked' : '';
                /* translators: %d: number of stars */
                $aria_label = sprintf( esc_attr__( '%d stars and above', 'advanced-product-filter-for-woocommerce' ), $i );
                echo '<input type="radio" name="apfw_rating" id="' . esc_attr( $star_id ) . '" value="' . esc_attr( $i ) . '" class="apfw-auto-submit apfw-rating-radio"' . $checked . ' aria-label="' . $aria_label . '"><label for="' . esc_attr( $star_id ) . '" title="' . $aria_label . '">★</label>';
            }
            echo '</div></div>';
        }

        // 5. Availability & Deals (Animated Toggle Switches for In Stock & On Sale)
        if ( in_array( 'stock', $fields, true ) || in_array( 'sale', $fields, true ) ) {
            $stock_checked = $url_in_stock ? ' checked' : '';
            $sale_checked  = $url_on_sale ? ' checked' : '';
            echo '<div class="apfw-filter-group filter-group apfw-group-stock">
                    <label class="apfw-group-label">' . esc_html__( 'Availability & Offers', 'advanced-product-filter-for-woocommerce' ) . '</label>
                    <div class="apfw-switches-stack">';
            if ( in_array( 'stock', $fields, true ) ) {
                echo '<label class="apfw-switch-item">
                        <input type="checkbox" name="apfw_in_stock" value="1" class="apfw-auto-submit apfw-switch-input"' . $stock_checked . '>
                        <span class="apfw-switch-slider" aria-hidden="true"></span>
                        <span class="apfw-check-label">' . esc_html__( 'In stock only', 'advanced-product-filter-for-woocommerce' ) . '</span>
                      </label>';
            }
            if ( 'product' === $post_type && $has_sale_items ) {
                echo '<label class="apfw-switch-item">
                        <input type="checkbox" name="apfw_on_sale" value="1" class="apfw-auto-submit apfw-switch-input"' . $sale_checked . '>
                        <span class="apfw-switch-slider apfw-switch-sale" aria-hidden="true"></span>
                        <span class="apfw-check-label">' . esc_html__( 'On sale / discounted', 'advanced-product-filter-for-woocommerce' ) . '</span>
                      </label>';
            } elseif ( 'product' !== $post_type ) {
                $featured_checked = ! empty( $_GET['apfw_featured'] ) ? ' checked' : '';
                echo '<label class="apfw-switch-item">
                        <input type="checkbox" name="apfw_featured" value="1" class="apfw-auto-submit apfw-switch-input"' . $featured_checked . '>
                        <span class="apfw-switch-slider apfw-switch-sale" aria-hidden="true"></span>
                        <span class="apfw-check-label">' . esc_html__( 'Featured items only', 'advanced-product-filter-for-woocommerce' ) . '</span>
                      </label>';
            }
            echo '</div></div>';
        }

        echo '</div>'; // .apfw-filter-grid

        // Sticky Mobile Drawer Footer CTA (Only shown inside mobile drawer; hidden on desktop where updates are instant)
        echo '<div class="apfw-filter-actions filter-actions apfw-mobile-footer">
                <button type="button" class="apfw-btn-link btn-link apfw-reset-filters">
                    <span>' . esc_html__( 'Reset', 'advanced-product-filter-for-woocommerce' ) . '</span>
                </button>
                <button type="submit" class="apfw-btn-primary btn-primary apfw-apply-filters">
                    <span class="apfw-apply-btn-text">' . esc_html__( 'Show Products', 'advanced-product-filter-for-woocommerce' ) . '</span>
                    <span class="apfw-apply-btn-count">' . ( null !== $initial_count ? '(' . absint( $initial_count ) . ')' : '' ) . '</span>
                </button>
              </div>';
        echo '</form>';
        echo '</div>'; // .apfw-body
        echo '</div>'; // .apfw-wrapper
    }
}
