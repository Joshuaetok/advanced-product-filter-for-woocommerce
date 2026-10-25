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
            'show_title'           => 'yes',
            'title_text'           => 'Filter Products',
            'target_container'     => '',
            'fields_to_show'       => [ 'categories', 'price', 'size', 'color', 'rating', 'stock' ],
            'cat_display_style'    => 'buttons',
            'size_attribute'       => '',
            'color_attribute'      => '',
            'filter_mode'          => 'standard',
            'loop_query_id'        => '',
            'loop_template_id'     => '',
            'enable_cache_busting' => 'yes',
            'show_active_chips'    => APFW_Main::get_setting( 'apfw_show_active_chips', '', 'yes' ),
            'enable_mobile_drawer' => APFW_Main::get_setting( 'apfw_enable_mobile_drawer', '', 'yes' ),
            'instance_id'          => '',
        ];
    }

    /**
     * Dynamically fetch min and max product prices across the store catalog.
     *
     * @return array [ 'min' => float, 'max' => float ]
     */
    public static function get_price_bounds() {
        $cached = get_transient( 'apfw_price_bounds' );
        if ( false !== $cached && is_array( $cached ) && isset( $cached['min'], $cached['max'] ) ) {
            return $cached;
        }

        global $wpdb;
        $min = 0.0;
        $max = 1000.0;

        if ( ! empty( $wpdb->wc_product_meta_lookup ) ) {
            $row = $wpdb->get_row( "SELECT MIN(min_price) as min_p, MAX(max_price) as max_p FROM {$wpdb->wc_product_meta_lookup} WHERE min_price > 0" );
            if ( $row ) {
                if ( null !== $row->min_p ) {
                    $min = (float) floor( $row->min_p );
                }
                if ( null !== $row->max_p ) {
                    $max = (float) ceil( $row->max_p );
                }
            }
        }

        if ( $max <= $min ) {
            $max = $min + 100.0;
        }

        $bounds = [ 'min' => $min, 'max' => $max ];
        set_transient( 'apfw_price_bounds', $bounds, 12 * HOUR_IN_SECONDS );
        return $bounds;
    }

    public static function render_form( $args ) {
        $defaults = self::get_default_settings();
        $settings = wp_parse_args( $args, $defaults );
        $fields   = (array) $settings['fields_to_show'];

        $target      = $settings['target_container'];
        $mode        = $settings['filter_mode'];
        $query_id    = $settings['loop_query_id'];
        $template_id = $settings['loop_template_id'];
        $cache_bust  = $settings['enable_cache_busting'];
        $instance_id = ! empty( $settings['instance_id'] ) ? $settings['instance_id'] : wp_unique_id( 'apfw_' );

        $bounds   = self::get_price_bounds();
        $currency = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';

        // Pre-fill active values from URL parameters (SSR / direct link sharing)
        $url_cat       = isset( $_GET['apfw_category'] ) ? sanitize_text_field( wp_unslash( $_GET['apfw_category'] ) ) : '';
        $url_min_price = ( isset( $_GET['apfw_min_price'] ) && '' !== $_GET['apfw_min_price'] ) ? (float) $_GET['apfw_min_price'] : '';
        $url_max_price = ( isset( $_GET['apfw_max_price'] ) && '' !== $_GET['apfw_max_price'] ) ? (float) $_GET['apfw_max_price'] : '';
        $url_sizes     = isset( $_GET['apfw_size'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_GET['apfw_size'] ) ) : [];
        $url_color     = isset( $_GET['apfw_color'] ) ? sanitize_text_field( wp_unslash( $_GET['apfw_color'] ) ) : '';
        $url_rating    = isset( $_GET['apfw_rating'] ) ? sanitize_text_field( wp_unslash( $_GET['apfw_rating'] ) ) : '';
        $url_in_stock  = ! empty( $_GET['apfw_in_stock'] );

        $slider_min = '' !== $url_min_price ? $url_min_price : $bounds['min'];
        $slider_max = '' !== $url_max_price ? $url_max_price : $bounds['max'];

        $show_chips  = 'yes' === $settings['show_active_chips'];
        $show_drawer = 'yes' === $settings['enable_mobile_drawer'];

        echo '<div class="filter-form apfw-wrapper" 
                role="region" 
                aria-label="' . esc_attr__( 'Product Filters', 'advanced-product-filter-for-woocommerce' ) . '"
                data-instance="' . esc_attr( $instance_id ) . '"
                data-container="' . esc_attr( $target ) . '"
                data-mode="' . esc_attr( $mode ) . '" 
                data-query-id="' . esc_attr( $query_id ) . '"
                data-template-id="' . esc_attr( $template_id ) . '" 
                data-cache-busting="' . esc_attr( $cache_bust ) . '"
                data-price-min="' . esc_attr( $bounds['min'] ) . '"
                data-price-max="' . esc_attr( $bounds['max'] ) . '">';

        // Mobile Filter Toggle Button
        if ( $show_drawer ) {
            echo '<button type="button" class="apfw-mobile-toggle" aria-expanded="false" aria-controls="apfw-form-' . esc_attr( $instance_id ) . '">
                    <svg class="apfw-icon-filter" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                    <span class="apfw-toggle-text">' . esc_html__( 'Filters', 'advanced-product-filter-for-woocommerce' ) . '</span>
                    <span class="apfw-badge apfw-active-count" style="display:none;">0</span>
                  </button>';
        }

        // Active Filter Chips Container
        if ( $show_chips ) {
            echo '<div class="apfw-active-chips" aria-label="' . esc_attr__( 'Active filters', 'advanced-product-filter-for-woocommerce' ) . '" style="display:none;"></div>';
        }

        echo '<div class="apfw-body" id="apfw-form-' . esc_attr( $instance_id ) . '">';

        if ( 'yes' === $settings['show_title'] ) {
            echo '<div class="apfw-header">';
            echo '<h2 class="apfw-title">' . esc_html( $settings['title_text'] ) . '</h2>';
            echo '<button type="button" class="apfw-mobile-close" aria-label="' . esc_attr__( 'Close filters', 'advanced-product-filter-for-woocommerce' ) . '">&times;</button>';
            echo '</div>';
        }

        echo '<form class="apfw-form" method="GET" action="">';
        echo '<div class="apfw-filter-grid filter-grid">';

        // 1. Categories
        if ( in_array( 'categories', $fields, true ) ) {
            $categories = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true ] );
            if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
                echo '<div class="apfw-filter-group filter-group apfw-group-categories"><label class="apfw-group-label">' . esc_html__( 'Categories', 'advanced-product-filter-for-woocommerce' ) . '</label>';
                if ( 'dropdown' === $settings['cat_display_style'] ) {
                    echo '<div class="apfw-select-wrap">';
                    echo '<select name="apfw_category" class="apfw-select apfw-category-select apfw-auto-submit" aria-label="' . esc_attr__( 'Filter by category', 'advanced-product-filter-for-woocommerce' ) . '">';
                    echo '<option value="">' . esc_html__( 'All Categories', 'advanced-product-filter-for-woocommerce' ) . '</option>';
                    foreach ( $categories as $cat ) {
                        $selected = ( $url_cat === $cat->slug ) ? ' selected' : '';
                        echo '<option value="' . esc_attr( $cat->slug ) . '"' . $selected . '>' . esc_html( $cat->name ) . ' (' . esc_html( $cat->count ) . ')</option>';
                    }
                    echo '</select>';
                    echo '</div>';
                } else {
                    echo '<div class="apfw-btn-group btn-group" role="group" aria-label="' . esc_attr__( 'Categories', 'advanced-product-filter-for-woocommerce' ) . '">';
                    $all_active  = empty( $url_cat ) ? ' active apfw-active' : '';
                    $all_pressed = empty( $url_cat ) ? 'true' : 'false';
                    echo '<button type="button" class="apfw-cat-btn cat-btn' . esc_attr( $all_active ) . '" data-slug="" aria-pressed="' . esc_attr( $all_pressed ) . '">' . esc_html__( 'All', 'advanced-product-filter-for-woocommerce' ) . '</button>';
                    foreach ( $categories as $cat ) {
                        $is_active   = ( $url_cat === $cat->slug );
                        $btn_active  = $is_active ? ' active apfw-active' : '';
                        $btn_pressed = $is_active ? 'true' : 'false';
                        echo '<button type="button" class="apfw-cat-btn cat-btn' . esc_attr( $btn_active ) . '" data-slug="' . esc_attr( $cat->slug ) . '" aria-pressed="' . esc_attr( $btn_pressed ) . '">' . esc_html( $cat->name ) . '</button>';
                    }
                    echo '</div>';
                    echo '<input type="hidden" name="apfw_category" class="apfw-cat-input" value="' . esc_attr( $url_cat ) . '">';
                }
                echo '</div>';
            }
        }

        // 2. Price Range (Dual-handle Slider + Numeric Inputs)
        if ( in_array( 'price', $fields, true ) ) {
            $min_val_attr = '' !== $url_min_price ? esc_attr( $url_min_price ) : '';
            $max_val_attr = '' !== $url_max_price ? esc_attr( $url_max_price ) : '';
            echo '<div class="apfw-filter-group filter-group apfw-group-price">
                    <label class="apfw-group-label">' . esc_html__( 'Price Range', 'advanced-product-filter-for-woocommerce' ) . '</label>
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
                    <div class="apfw-dual-slider-wrap">
                        <div class="apfw-slider-track"></div>
                        <div class="apfw-slider-fill"></div>
                        <input type="range" min="' . esc_attr( $bounds['min'] ) . '" max="' . esc_attr( $bounds['max'] ) . '" step="1" value="' . esc_attr( $slider_min ) . '" class="apfw-slider-thumb apfw-slider-min" aria-label="' . esc_attr__( 'Minimum price slider', 'advanced-product-filter-for-woocommerce' ) . '">
                        <input type="range" min="' . esc_attr( $bounds['min'] ) . '" max="' . esc_attr( $bounds['max'] ) . '" step="1" value="' . esc_attr( $slider_max ) . '" class="apfw-slider-thumb apfw-slider-max" aria-label="' . esc_attr__( 'Maximum price slider', 'advanced-product-filter-for-woocommerce' ) . '">
                    </div>
                  </div>';
        }

        // 3. Size Attribute
        if ( in_array( 'size', $fields, true ) && ! empty( $settings['size_attribute'] ) ) {
            $terms = get_terms( [ 'taxonomy' => $settings['size_attribute'], 'hide_empty' => true ] );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                echo '<div class="apfw-filter-group filter-group apfw-group-size"><label class="apfw-group-label">' . esc_html__( 'Size', 'advanced-product-filter-for-woocommerce' ) . '</label><div class="apfw-checkbox-group checkbox-group">';
                foreach ( $terms as $term ) {
                    $checked = in_array( $term->slug, $url_sizes, true ) ? ' checked' : '';
                    echo '<label class="apfw-checkbox-item checkbox-item"><input type="checkbox" name="apfw_size[]" value="' . esc_attr( $term->slug ) . '" class="apfw-auto-submit"' . $checked . '> <span class="apfw-check-label">' . esc_html( $term->name ) . '</span></label>';
                }
                echo '</div><input type="hidden" name="apfw_size_attr" value="' . esc_attr( $settings['size_attribute'] ) . '"></div>';
            }
        }

        // 4. Color Attribute
        if ( in_array( 'color', $fields, true ) && ! empty( $settings['color_attribute'] ) ) {
            $terms = get_terms( [ 'taxonomy' => $settings['color_attribute'], 'hide_empty' => true ] );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                echo '<div class="apfw-filter-group filter-group apfw-group-color"><label class="apfw-group-label">' . esc_html__( 'Color', 'advanced-product-filter-for-woocommerce' ) . '</label><div class="apfw-radio-group radio-group">';
                foreach ( $terms as $term ) {
                    $checked = ( $url_color === $term->slug ) ? ' checked' : '';
                    echo '<label class="apfw-radio-item radio-item"><input type="radio" name="apfw_color" value="' . esc_attr( $term->slug ) . '" class="apfw-auto-submit"' . $checked . '> <span class="apfw-check-label">' . esc_html( $term->name ) . '</span></label>';
                }
                echo '</div><input type="hidden" name="apfw_color_attr" value="' . esc_attr( $settings['color_attribute'] ) . '"></div>';
            }
        }

        // 5. Rating Stars
        if ( in_array( 'rating', $fields, true ) ) {
            echo '<div class="apfw-filter-group filter-group apfw-group-rating"><label class="apfw-group-label">' . esc_html__( 'Customer Rating', 'advanced-product-filter-for-woocommerce' ) . '</label>
                  <div class="apfw-rating-stars rating-stars" role="radiogroup" aria-label="' . esc_attr__( 'Minimum rating', 'advanced-product-filter-for-woocommerce' ) . '">';
            for ( $i = 5; $i >= 1; $i-- ) {
                $star_id = 'star' . $i . '_' . $instance_id;
                $checked = ( (string) $i === (string) $url_rating ) ? ' checked' : '';
                /* translators: %d: number of stars */
                $aria_label = sprintf( esc_attr__( '%d stars and above', 'advanced-product-filter-for-woocommerce' ), $i );
                echo '<input type="radio" name="apfw_rating" id="' . esc_attr( $star_id ) . '" value="' . esc_attr( $i ) . '" class="apfw-auto-submit"' . $checked . ' aria-label="' . $aria_label . '"><label for="' . esc_attr( $star_id ) . '" title="' . $aria_label . '">★</label>';
            }
            echo '</div></div>';
        }

        // 6. Stock Status
        if ( in_array( 'stock', $fields, true ) ) {
            $checked = $url_in_stock ? ' checked' : '';
            echo '<div class="apfw-filter-group filter-group apfw-group-stock"><label class="apfw-group-label">' . esc_html__( 'Availability', 'advanced-product-filter-for-woocommerce' ) . '</label>
                    <label class="apfw-checkbox-item checkbox-item apfw-stock-toggle"><input type="checkbox" name="apfw_in_stock" value="1" class="apfw-auto-submit"' . $checked . '> <span class="apfw-check-label">' . esc_html__( 'In stock only', 'advanced-product-filter-for-woocommerce' ) . '</span></label>
                  </div>';
        }

        echo '</div>'; // .apfw-filter-grid

        echo '<div class="apfw-filter-actions filter-actions">
                <button type="submit" class="apfw-btn-primary btn-primary apfw-apply-filters">
                    <svg class="apfw-btn-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span>' . esc_html__( 'Apply Filters', 'advanced-product-filter-for-woocommerce' ) . '</span>
                </button>
                <button type="button" class="apfw-btn-link btn-link apfw-reset-filters">
                    <svg class="apfw-btn-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path></svg>
                    <span>' . esc_html__( 'Reset Filters', 'advanced-product-filter-for-woocommerce' ) . '</span>
                </button>
              </div>';
        echo '</form>';
        echo '</div>'; // .apfw-body
        echo '</div>'; // .apfw-wrapper
    }
}
