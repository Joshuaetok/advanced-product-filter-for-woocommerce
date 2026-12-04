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

class APFW_Filter_Ajax {

    /**
     * Active price filter parameters for posts_clauses filter.
     *
     * @var array
     */
    protected static $active_price_filter = [];

    public function __construct() {
        add_action( 'wp_ajax_apfw_filter_products', [ $this, 'ajax_filter_products' ] );
        add_action( 'wp_ajax_nopriv_apfw_filter_products', [ $this, 'ajax_filter_products' ] );

        // Automatic Server-Side URL State Synchronization for standard WooCommerce archives
        add_action( 'woocommerce_product_query', [ $this, 'filter_woocommerce_archive_query' ] );
    }

    /**
     * Check whether any APFW filter parameters exist in the given array.
     *
     * @param array $params Request parameters.
     * @return bool
     */
    public static function has_active_filters( $params ) {
        return ! empty( $params['apfw_category'] )
            || ( isset( $params['apfw_min_price'] ) && '' !== $params['apfw_min_price'] )
            || ( isset( $params['apfw_max_price'] ) && '' !== $params['apfw_max_price'] )
            || ! empty( $params['apfw_attr'] )
            || ! empty( $params['apfw_size'] )
            || ! empty( $params['apfw_color'] )
            || ! empty( $params['apfw_rating'] )
            || ! empty( $params['apfw_in_stock'] )
            || ! empty( $params['apfw_on_sale'] )
            || ! empty( $params['apfw_search'] );
    }

    /**
     * Apply URL parameters to WooCommerce main shop/archive query on initial page loads.
     *
     * @param WP_Query $query The main WooCommerce product query.
     */
    public function filter_woocommerce_archive_query( $query ) {
        if ( is_admin() || ! $query->is_main_query() ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $get_params = wp_unslash( $_GET );
        if ( self::has_active_filters( $get_params ) ) {
            self::apply_product_filters( $query, $get_params );

            if ( ! empty( $get_params['apfw_search'] ) && empty( $query->get( 's' ) ) ) {
                $query->set( 's', sanitize_text_field( $get_params['apfw_search'] ) );
            }

            if ( ( isset( $get_params['apfw_min_price'] ) && '' !== $get_params['apfw_min_price'] ) || ( isset( $get_params['apfw_max_price'] ) && '' !== $get_params['apfw_max_price'] ) ) {
                self::prepare_price_filter( $get_params );
                $query->set( 'apfw_filter_query', true );
                add_filter( 'posts_clauses', [ __CLASS__, 'filter_price_clauses' ], 20, 2 );
            }
        }
    }

    /**
     * Handler for standard WooCommerce admin-ajax requests.
     */
    public function ajax_filter_products() {
        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'adv_filter_nonce' ) && ! wp_verify_nonce( $nonce, 'apfw_filter_nonce' ) ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Security check failed. Please refresh the page.', 'advanced-product-filter-for-woocommerce' ) ] );
            return;
        }

        $params = wp_unslash( $_POST );
        $this->process_filter_request( $params );
    }

    /**
     * Compute live facet counts for categories and attributes based on active filter context.
     *
     * @param array $params Active request parameters.
     * @return array [ taxonomy => [ slug => count ] ]
     */
    protected static function compute_facet_counts( $params ) {
        $counts = [];

        // 1. Category counts (computed with all current filters except apfw_category)
        $cat_params = $params;
        unset( $cat_params['apfw_category'] );
        $cat_ids = self::get_matching_product_ids( $cat_params );

        $categories = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false ] );
        if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
            $counts['product_cat'] = [];
            foreach ( $categories as $cat ) {
                $counts['product_cat'][ $cat->slug ] = 0;
            }
            if ( ! empty( $cat_ids ) ) {
                $term_rows = wp_get_object_terms( $cat_ids, 'product_cat', [ 'fields' => 'all_with_object_id' ] );
                if ( ! is_wp_error( $term_rows ) ) {
                    $seen = [];
                    foreach ( $term_rows as $tr ) {
                        $seen[ $tr->slug ][ $tr->object_id ] = true;
                    }
                    foreach ( $seen as $slug => $obj_map ) {
                        $counts['product_cat'][ $slug ] = count( $obj_map );
                    }
                }
            }
        }

        // 2. Attribute counts (computed per attribute taxonomy, excluding self filter so multi-select works)
        if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
            $attr_taxonomies = wc_get_attribute_taxonomies();
            if ( ! empty( $attr_taxonomies ) ) {
                foreach ( $attr_taxonomies as $tax_obj ) {
                    $tax_name = wc_attribute_taxonomy_name( $tax_obj->attribute_name );
                    if ( ! taxonomy_exists( $tax_name ) ) {
                        continue;
                    }
                    $terms = get_terms( [ 'taxonomy' => $tax_name, 'hide_empty' => false ] );
                    if ( empty( $terms ) || is_wp_error( $terms ) ) {
                        continue;
                    }

                    $attr_params = $params;
                    if ( isset( $attr_params['apfw_attr'][ $tax_name ] ) ) {
                        unset( $attr_params['apfw_attr'][ $tax_name ] );
                    }
                    $matching_ids = self::get_matching_product_ids( $attr_params );

                    $counts[ $tax_name ] = [];
                    foreach ( $terms as $t ) {
                        $counts[ $tax_name ][ $t->slug ] = 0;
                    }

                    if ( ! empty( $matching_ids ) ) {
                        $term_rows = wp_get_object_terms( $matching_ids, $tax_name, [ 'fields' => 'all_with_object_id' ] );
                        if ( ! is_wp_error( $term_rows ) ) {
                            $seen = [];
                            foreach ( $term_rows as $tr ) {
                                $seen[ $tr->slug ][ $tr->object_id ] = true;
                            }
                            foreach ( $seen as $slug => $obj_map ) {
                                $counts[ $tax_name ][ $slug ] = count( $obj_map );
                            }
                        }
                    }
                }
            }
        }

        return $counts;
    }

    /**
     * Helper to fetch matching product IDs for facet counting.
     *
     * @param array $params Filter parameters.
     * @return int[]
     */
    protected static function get_matching_product_ids( $params ) {
        $args = [
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => 1000,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'ignore_sticky_posts'    => true,
            'apfw_filter_query'      => true,
        ];

        $search = ! empty( $params['apfw_search'] ) ? sanitize_text_field( $params['apfw_search'] ) : ( ! empty( $params['s'] ) ? sanitize_text_field( $params['s'] ) : '' );
        if ( '' !== $search ) {
            $args['s'] = $search;
        }

        $temp_query = new WP_Query();
        self::apply_product_filters( $temp_query, $params );
        $args['tax_query']  = $temp_query->get( 'tax_query' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
        $args['meta_query'] = $temp_query->get( 'meta_query' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        if ( ! empty( $temp_query->get( 'post__in' ) ) ) {
            $args['post__in'] = $temp_query->get( 'post__in' );
        }

        self::prepare_price_filter( $params );
        add_filter( 'posts_clauses', [ __CLASS__, 'filter_price_clauses' ], 20, 2 );

        $q = new WP_Query( $args );

        remove_filter( 'posts_clauses', [ __CLASS__, 'filter_price_clauses' ], 20 );
        self::$active_price_filter = [];

        return ! empty( $q->posts ) ? array_map( 'absint', $q->posts ) : [];
    }

    /**
     * Core filter processor for standard WooCommerce loops and Custom Post Types.
     *
     * @param array $params Request parameters.
     */
    public function process_filter_request( $params ) {
        $post_type = ! empty( $params['post_type'] ) ? sanitize_key( $params['post_type'] ) : 'product';

        // Route non-WooCommerce post types (or when WooCommerce is inactive) to Universal CPT processor
        if ( 'product' !== $post_type || ! class_exists( 'WooCommerce' ) ) {
            $this->process_cpt_filter_request( $params, $post_type );
            return;
        }

        $paged    = isset( $params['paged'] ) && absint( $params['paged'] ) > 0 ? absint( $params['paged'] ) : 1;
        $page_url = isset( $params['page_url'] ) ? esc_url_raw( $params['page_url'] ) : '';

        // Sanitize dynamic attribute array
        $clean_attrs = [];
        if ( ! empty( $params['apfw_attr'] ) && is_array( $params['apfw_attr'] ) ) {
            foreach ( $params['apfw_attr'] as $tax => $terms ) {
                $clean_tax = sanitize_key( $tax );
                if ( taxonomy_exists( $clean_tax ) && ! empty( $terms ) ) {
                    $clean_attrs[ $clean_tax ] = array_values( array_filter( array_map( 'sanitize_text_field', (array) $terms ) ) );
                }
            }
        }

        $search_keyword = ! empty( $params['apfw_search'] )
            ? sanitize_text_field( $params['apfw_search'] )
            : ( ! empty( $params['s'] ) ? sanitize_text_field( $params['s'] ) : '' );

        // Whitelist cache parameters to prevent transient spam & cache pollution
        $cache_params = [
            'category'   => isset( $params['apfw_category'] ) ? sanitize_text_field( $params['apfw_category'] ) : '',
            'attr'       => $clean_attrs,
            'size'       => isset( $params['apfw_size'] ) ? array_map( 'sanitize_text_field', (array) $params['apfw_size'] ) : [],
            'size_attr'  => isset( $params['apfw_size_attr'] ) ? sanitize_text_field( $params['apfw_size_attr'] ) : '',
            'color'      => isset( $params['apfw_color'] ) ? sanitize_text_field( $params['apfw_color'] ) : '',
            'color_attr' => isset( $params['apfw_color_attr'] ) ? sanitize_text_field( $params['apfw_color_attr'] ) : '',
            'rating'     => isset( $params['apfw_rating'] ) ? sanitize_text_field( $params['apfw_rating'] ) : '',
            'in_stock'   => isset( $params['apfw_in_stock'] ) ? sanitize_text_field( $params['apfw_in_stock'] ) : '',
            'on_sale'    => isset( $params['apfw_on_sale'] ) ? sanitize_text_field( $params['apfw_on_sale'] ) : '',
            'min_price'  => isset( $params['apfw_min_price'] ) ? sanitize_text_field( $params['apfw_min_price'] ) : '',
            'max_price'  => isset( $params['apfw_max_price'] ) ? sanitize_text_field( $params['apfw_max_price'] ) : '',
            'orderby'    => isset( $params['orderby'] ) ? sanitize_text_field( $params['orderby'] ) : '',
            's'          => $search_keyword,
            'paged'      => $paged,
        ];

        $cache_version = get_option( 'apfw_cache_version', '1' );
        $cache_key     = 'apfw_q_' . md5( wp_json_encode( $cache_params ) . '_' . $cache_version );
        $has_cb        = isset( $params['_cb'] );

        if ( ! $has_cb ) {
            $cached = get_transient( $cache_key );
            if ( false !== $cached ) {
                wp_send_json_success( $cached );
                return;
            }
        }

        $default_per_page = wc_get_default_products_per_row() * wc_get_default_product_rows_per_page();
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        $posts_per_page   = apply_filters( 'loop_shop_per_page', $default_per_page );

        $args = [
            'post_type'           => 'product',
            'post_status'         => 'publish',
            'posts_per_page'      => $posts_per_page,
            'paged'               => $paged,
            'ignore_sticky_posts' => true,
            'tax_query'           => [ 'relation' => 'AND' ], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            'meta_query'          => [ 'relation' => 'AND' ], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            'apfw_filter_query'   => true,
        ];

        // Preserve WooCommerce catalog ordering
        if ( ! empty( $params['orderby'] ) && function_exists( 'WC' ) ) {
            $ordering_args   = WC()->query->get_catalog_ordering_args( sanitize_text_field( $params['orderby'] ) );
            $args['orderby'] = $ordering_args['orderby'];
            $args['order']   = $ordering_args['order'];
            if ( isset( $ordering_args['meta_key'] ) ) {
                $args['meta_key'] = $ordering_args['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            }
        }

        // Preserve search keyword
        if ( '' !== $search_keyword ) {
            $args['s'] = $search_keyword;
        }

        $temp_query = new WP_Query();
        self::apply_product_filters( $temp_query, $params );

        $args['tax_query']  = $temp_query->get( 'tax_query' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
        $args['meta_query'] = $temp_query->get( 'meta_query' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        if ( ! empty( $temp_query->get( 'post__in' ) ) ) {
            $args['post__in'] = $temp_query->get( 'post__in' );
        }

        // Setup high-speed price lookup filter via posts_clauses
        self::prepare_price_filter( $params );
        add_filter( 'posts_clauses', [ __CLASS__, 'filter_price_clauses' ], 20, 2 );

        $query = new WP_Query( $args );

        remove_filter( 'posts_clauses', [ __CLASS__, 'filter_price_clauses' ], 20 );
        self::$active_price_filter = [];

        // Setup standard WooCommerce loop properties so theme columns and classes work natively
        if ( function_exists( 'wc_setup_loop' ) ) {
            wc_setup_loop( [
                'columns'      => wc_get_default_products_per_row(),
                'name'         => 'products',
                'is_shortcode' => false,
                'is_paginated' => true,
                'total'        => $query->found_posts,
                'total_pages'  => $query->max_num_pages,
                'per_page'     => $posts_per_page,
                'current_page' => $paged,
            ] );
        }

        $loop_template_id = self::resolve_elementor_loop_template_id( $params );
        if ( $loop_template_id > 0 ) {
            $html = self::render_elementor_loop_items( $query, $loop_template_id );
        } else {
            ob_start();
            global $wp_query;
            $temp_global_query = $wp_query;
            $wp_query          = $query;

            if ( $query->have_posts() ) {
                while ( $query->have_posts() ) {
                    $query->the_post();
                    wc_get_template_part( 'content', 'product' );
                }
            } else {
                echo '<li class="woocommerce-info apfw-no-products" style="list-style:none; grid-column: 1 / -1; width: 100%;">
                        <div class="apfw-empty-state">
                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
                            <p>' . esc_html__( 'No products match your selected filters.', 'advanced-product-filter-for-woocommerce' ) . '</p>
                            <button type="button" class="apfw-empty-reset-btn">' . esc_html__( 'Reset all filters', 'advanced-product-filter-for-woocommerce' ) . '</button>
                        </div>
                      </li>';
            }
            $html = ob_get_clean();
            $wp_query = $temp_global_query;
            wp_reset_postdata();
        }

        // Render standard WooCommerce Pagination with base URL
        ob_start();
        if ( $query->have_posts() && $query->max_num_pages > 1 ) {
            if ( ! empty( $page_url ) ) {
                $clean_base = strtok( $page_url, '?' );
                $clean_base = preg_replace( '#/page/\d+/?$#', '/', $clean_base );
                $base       = trailingslashit( $clean_base ) . '%_%';
                echo '<nav class="woocommerce-pagination">';
                echo paginate_links( [ // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    'base'      => $base,
                    'format'    => 'page/%#%/',
                    'current'   => max( 1, $paged ),
                    'total'     => $query->max_num_pages,
                    'type'      => 'list',
                    'prev_text' => is_rtl() ? '&rarr;' : '&larr;',
                    'next_text' => is_rtl() ? '&larr;' : '&rarr;',
                ] );
                echo '</nav>';
            } else {
                woocommerce_pagination();
            }
        }
        $pagination = ob_get_clean();

        // Render WooCommerce Result Count
        ob_start();
        if ( function_exists( 'woocommerce_result_count' ) ) {
            woocommerce_result_count();
        }
        $result_count = ob_get_clean();

        $wp_query = $temp_global_query;
        wp_reset_postdata();
        if ( function_exists( 'wc_reset_loop' ) ) {
            wc_reset_loop();
        }

        // Compute dynamic facet counts
        $facet_counts = self::compute_facet_counts( $params );

        $response = [
            'success'           => true,
            'html'              => $html,
            'pagination'        => $pagination,
            'result_count_html' => $result_count,
            'count'             => $query->found_posts,
            'max_num_pages'     => $query->max_num_pages,
            'facet_counts'      => $facet_counts,
        ];

        if ( ! $has_cb ) {
            set_transient( $cache_key, $response, 10 * MINUTE_IN_SECONDS );
        }

        wp_send_json_success( $response );
    }

    /**
     * Universal Filter Processor for Custom Post Types & Elementor Grids.
     *
     * @param array  $params    Filter parameters.
     * @param string $post_type Target post type.
     */
    public function process_cpt_filter_request( $params, $post_type ) {
        if ( ! class_exists( 'APFW_Query_Builder' ) ) {
            require_once APFW_PLUGIN_DIR . 'includes/class-query-builder.php';
        }

        $paged = isset( $params['paged'] ) && absint( $params['paged'] ) > 0 ? absint( $params['paged'] ) : 1;
        $args  = APFW_Query_Builder::build_query_args( $params );

        $query = new WP_Query( $args );

        // If an Elementor Loop Grid is active on the page, render using its exact Elementor Loop Item template design
        $loop_template_id = self::resolve_elementor_loop_template_id( $params );
        if ( $loop_template_id > 0 ) {
            $html = self::render_elementor_loop_items( $query, $loop_template_id );
        } else {
            $html = APFW_Query_Builder::render_cpt_cards( $query );
        }

        $pagination   = APFW_Query_Builder::render_pagination( $query, $paged );
        $facet_counts = APFW_Query_Builder::compute_cpt_facet_counts( $params, $post_type );

        $response = [
            'success'           => true,
            'html'              => $html,
            'pagination'        => $pagination,
            'result_count_html' => '',
            'count'             => (int) $query->found_posts,
            'max_num_pages'     => (int) $query->max_num_pages,
            'facet_counts'      => $facet_counts,
        ];

        wp_send_json_success( $response );
    }

    /**
     * Attempt to resolve an Elementor Loop Item template ID from the active widget.
     *
     * @param array $params Request parameters containing page_id and element_id.
     * @return int Template ID, or 0 if not found.
     */
    public static function resolve_elementor_loop_template_id( $params ) {
        if ( empty( $params['element_id'] ) || empty( $params['page_id'] ) || ! class_exists( '\Elementor\Plugin' ) ) {
            return 0;
        }

        $page_id    = absint( $params['page_id'] );
        $element_id = sanitize_text_field( $params['element_id'] );

        $document = \Elementor\Plugin::$instance->documents->get( $page_id );
        if ( ! $document ) {
            return 0;
        }

        $elements_data = $document->get_elements_data();
        $widget_data   = \Elementor\Utils::find_element_recursive( $elements_data, $element_id );

        if ( ! empty( $widget_data['settings']['template_id'] ) ) {
            return absint( $widget_data['settings']['template_id'] );
        }

        return 0;
    }

    /**
     * Render items using Elementor's native Loop Item template builder.
     *
     * @param WP_Query $query       Filtered query.
     * @param int      $template_id Elementor Loop Item template ID.
     * @return string HTML rendered loop items.
     */
    public static function render_elementor_loop_items( $query, $template_id ) {
        ob_start();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id      = get_the_ID();
                $post_classes = get_post_class( [ 'elementor-loop-item', 'e-loop-item', 'elementor-grid-item', 'post-' . $post_id ], $post_id );
                ?>
                <div class="<?php echo esc_attr( implode( ' ', $post_classes ) ); ?>" data-id="<?php echo esc_attr( $post_id ); ?>">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor rendered markup
                    echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id, true );
                    ?>
                </div>
                <?php
            }
            wp_reset_postdata();
        } else {
            echo self::render_empty_state_html();
        }
        return ob_get_clean();
    }

    /**
     * Store sanitized min and max prices for the posts_clauses filter.
     *
     * @param array $params Filter parameters.
     */
    protected static function prepare_price_filter( $params ) {
        self::$active_price_filter = [];

        $has_min = isset( $params['apfw_min_price'] ) && '' !== $params['apfw_min_price'];
        $has_max = isset( $params['apfw_max_price'] ) && '' !== $params['apfw_max_price'];

        if ( $has_min || $has_max ) {
            $min = $has_min ? (float) $params['apfw_min_price'] : 0.0;
            $max = $has_max ? (float) $params['apfw_max_price'] : 0.0;

            if ( $has_min && $has_max && $min > $max ) {
                $tmp = $min;
                $min = $max;
                $max = $tmp;
            }

            self::$active_price_filter = [
                'has_min' => $has_min,
                'has_max' => $has_max,
                'min'     => $min,
                'max'     => $max,
            ];
        }
    }

    /**
     * Optimized SQL query for price filtering using WooCommerce's lookup table.
     *
     * @param array    $clauses  Query clauses.
     * @param WP_Query $wp_query The query object.
     * @return array
     */
    public static function filter_price_clauses( $clauses, $wp_query ) {
        if ( empty( self::$active_price_filter ) || ! $wp_query->get( 'apfw_filter_query' ) ) {
            return $clauses;
        }

        global $wpdb;

        $has_min = self::$active_price_filter['has_min'];
        $has_max = self::$active_price_filter['has_max'];
        $min     = self::$active_price_filter['min'];
        $max     = self::$active_price_filter['max'];

        if ( ! empty( $wpdb->wc_product_meta_lookup ) ) {
            if ( ! strstr( $clauses['join'], 'wc_product_meta_lookup' ) ) {
                $clauses['join'] .= " LEFT JOIN {$wpdb->wc_product_meta_lookup} wc_lookup ON {$wpdb->posts}.ID = wc_lookup.product_id ";
            }

            if ( $has_min && $has_max ) {
                $clauses['where'] .= $wpdb->prepare(
                    ' AND NOT ( %f < wc_lookup.min_price OR %f > wc_lookup.max_price ) ',
                    $max,
                    $min
                );
            } elseif ( $has_min ) {
                $clauses['where'] .= $wpdb->prepare( ' AND wc_lookup.max_price >= %f ', $min );
            } elseif ( $has_max ) {
                $clauses['where'] .= $wpdb->prepare( ' AND wc_lookup.min_price <= %f ', $max );
            }
        }

        return $clauses;
    }

    /**
     * Build tax_query, meta_query, and sale post__in from filter parameters.
     *
     * @param WP_Query $query  The query to configure.
     * @param array    $params Sanitized filter parameters.
     */
    public static function apply_product_filters( $query, $params ) {
        $tax_query  = $query->get( 'tax_query' ) ?: [];
        $meta_query = $query->get( 'meta_query' ) ?: [];

        if ( ! is_array( $tax_query ) ) {
            $tax_query = [];
        }
        if ( ! is_array( $meta_query ) ) {
            $meta_query = [];
        }

        $tax_query['relation']  = 'AND';
        $meta_query['relation'] = 'AND';

        // Catalog Visibility & Hidden Product Protection
        if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
            $visibility_terms = wc_get_product_visibility_term_ids();
            $exclude_terms    = [];

            if ( ! empty( $visibility_terms['exclude-from-catalog'] ) ) {
                $exclude_terms[] = $visibility_terms['exclude-from-catalog'];
            }

            $hide_out_of_stock = ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) );
            if ( ! empty( $params['apfw_in_stock'] ) || $hide_out_of_stock ) {
                if ( ! empty( $visibility_terms['outofstock'] ) ) {
                    $exclude_terms[] = $visibility_terms['outofstock'];
                }
            }

            if ( ! empty( $exclude_terms ) ) {
                $tax_query[] = [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'term_taxonomy_id',
                    'terms'    => $exclude_terms,
                    'operator' => 'NOT IN',
                ];
            }
        }

        // Category Filter
        if ( ! empty( $params['apfw_category'] ) ) {
            $tax_query[] = [
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => sanitize_text_field( $params['apfw_category'] ),
            ];
        }

        // Automated Dynamic Product Attributes (`apfw_attr[pa_xxx][]`)
        if ( ! empty( $params['apfw_attr'] ) && is_array( $params['apfw_attr'] ) ) {
            foreach ( $params['apfw_attr'] as $taxonomy => $terms ) {
                $clean_tax = sanitize_key( $taxonomy );
                if ( taxonomy_exists( $clean_tax ) && ! empty( $terms ) ) {
                    $clean_terms = array_filter( array_map( 'sanitize_text_field', (array) $terms ) );
                    if ( ! empty( $clean_terms ) ) {
                        $tax_query[] = [
                            'taxonomy' => $clean_tax,
                            'field'    => 'slug',
                            'terms'    => $clean_terms,
                            'operator' => 'IN',
                        ];
                    }
                }
            }
        }

        // Legacy explicit Size Attribute Filter
        if ( ! empty( $params['apfw_size'] ) && ! empty( $params['apfw_size_attr'] ) ) {
            $size_attr = sanitize_text_field( $params['apfw_size_attr'] );
            if ( taxonomy_exists( $size_attr ) ) {
                $tax_query[] = [
                    'taxonomy' => $size_attr,
                    'field'    => 'slug',
                    'terms'    => array_map( 'sanitize_text_field', (array) $params['apfw_size'] ),
                ];
            }
        }

        // Legacy explicit Color Attribute Filter
        if ( ! empty( $params['apfw_color'] ) && ! empty( $params['apfw_color_attr'] ) ) {
            $color_attr = sanitize_text_field( $params['apfw_color_attr'] );
            if ( taxonomy_exists( $color_attr ) ) {
                $tax_query[] = [
                    'taxonomy' => $color_attr,
                    'field'    => 'slug',
                    'terms'    => sanitize_text_field( $params['apfw_color'] ),
                ];
            }
        }

        // Customer Rating Filter
        if ( ! empty( $params['apfw_rating'] ) ) {
            $meta_query[] = [
                'key'     => '_wc_average_rating',
                'value'   => (float) $params['apfw_rating'],
                'compare' => '>=',
                'type'    => 'NUMERIC',
            ];
        }

        // In Stock Filter
        if ( ! empty( $params['apfw_in_stock'] ) ) {
            $meta_query[] = [
                'key'     => '_stock_status',
                'value'   => 'instock',
                'compare' => '=',
            ];
        }

        // On Sale Filter
        if ( ! empty( $params['apfw_on_sale'] ) && function_exists( 'wc_get_product_ids_on_sale' ) ) {
            $sale_ids = wc_get_product_ids_on_sale();
            if ( ! empty( $sale_ids ) ) {
                $existing_in = $query->get( 'post__in' );
                $merged_in   = ! empty( $existing_in ) ? array_intersect( (array) $existing_in, $sale_ids ) : $sale_ids;
                $query->set( 'post__in', ! empty( $merged_in ) ? $merged_in : [ 0 ] );
            } else {
                $query->set( 'post__in', [ 0 ] );
            }
        }

        // Fallback price query for environments where wc_product_meta_lookup is not present
        global $wpdb;
        if ( empty( $wpdb->wc_product_meta_lookup ) ) {
            $has_min = isset( $params['apfw_min_price'] ) && '' !== $params['apfw_min_price'];
            $has_max = isset( $params['apfw_max_price'] ) && '' !== $params['apfw_max_price'];

            if ( $has_min || $has_max ) {
                $min = $has_min ? (float) $params['apfw_min_price'] : 0.0;
                $max = $has_max ? (float) $params['apfw_max_price'] : 0.0;
                if ( $has_min && $has_max && $min > $max ) {
                    $tmp = $min;
                    $min = $max;
                    $max = $tmp;
                }

                if ( $has_min && $has_max ) {
                    $meta_query[] = [
                        'key'     => '_price',
                        'value'   => [ $min, $max ],
                        'compare' => 'BETWEEN',
                        'type'    => 'NUMERIC',
                    ];
                } elseif ( $has_min ) {
                    $meta_query[] = [
                        'key'     => '_price',
                        'value'   => $min,
                        'compare' => '>=',
                        'type'    => 'NUMERIC',
                    ];
                } else {
                    $meta_query[] = [
                        'key'     => '_price',
                        'value'   => $max,
                        'compare' => '<=',
                        'type'    => 'NUMERIC',
                    ];
                }
            }
        }

        if ( count( $tax_query ) > 1 ) {
            $query->set( 'tax_query', $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
        }
        if ( count( $meta_query ) > 1 ) {
            $query->set( 'meta_query', $meta_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        }
    }
}
