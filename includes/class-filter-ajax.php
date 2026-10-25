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

    /**
     * Guards the zero-config pre_get_posts catch-all so it only auto-filters the
     * first secondary (non-main) product query per request, instead of leaking
     * into every unrelated product widget/grid present on the same page.
     *
     * @var bool
     */
    protected static $secondary_query_filtered = false;

    public function __construct() {
        add_action( 'wp_ajax_apfw_filter_products', [ $this, 'ajax_filter_products' ] );
        add_action( 'wp_ajax_nopriv_apfw_filter_products', [ $this, 'ajax_filter_products' ] );

        // REST Route for Elementor Loop Grids & headless setups
        add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );

        // 100% Automatic Elementor & WooCommerce SSR Synchronization (Zero Manual Config Needed)
        add_action( 'woocommerce_product_query', [ $this, 'filter_woocommerce_archive_query' ] );
        add_action( 'pre_get_posts', [ $this, 'auto_filter_any_product_query' ], 10, 1 );

        // Automatically hook any Elementor Query ID if specified in URL or via Elementor action
        if ( ! empty( $_GET['apfw_query_id'] ) ) {
            self::register_elementor_query_hook( sanitize_key( wp_unslash( $_GET['apfw_query_id'] ) ) );
        }
    }

    public function register_rest_routes() {
        register_rest_route( 'advanced-filter/v1', '/elementor-loop', [
            'methods'             => 'POST',
            'callback'            => [ $this, 'rest_filter_products' ],
            'permission_callback' => '__return_true',
        ] );
    }

    /**
     * Register an Elementor Query hook for SSR and initial page loads.
     *
     * @param string $query_id The Elementor Loop Grid query ID.
     */
    public static function register_elementor_query_hook( $query_id ) {
        $query_id = sanitize_key( $query_id );
        if ( empty( $query_id ) ) {
            return;
        }

        add_action( 'elementor/query/' . $query_id, function( $query ) {
            if ( ! empty( $_GET ) ) {
                self::apply_elementor_filters( $query, wp_unslash( $_GET ) );
            }
        } );
    }

    /**
     * Automatically intercept ANY product loop query on the page (Elementor Loop Grid,
     * Elementor Products, or theme archives) without requiring any manual Query ID setup.
     *
     * @param WP_Query $query The query object.
     */
    public function auto_filter_any_product_query( $query ) {
        if ( is_admin() || ! ( $query instanceof WP_Query ) ) {
            return;
        }

        // Avoid filtering nav menus or secondary attachments
        $post_type = $query->get( 'post_type' );
        $is_product = ( 'product' === $post_type || ( is_array( $post_type ) && in_array( 'product', $post_type, true ) ) );

        if ( ! $is_product ) {
            return;
        }

        // The main query is already handled by filter_woocommerce_archive_query()
        // via the dedicated woocommerce_product_query hook; skip it here to avoid
        // applying the same filters twice.
        if ( $query->is_main_query() ) {
            return;
        }

        // Don't filter single product page's own secondary queries (related/upsells)
        if ( function_exists( 'is_product' ) && is_product() ) {
            return;
        }

        // Only auto-filter the first secondary product grid encountered on the page
        // (the zero-config Elementor Loop Grid use case). Without this guard, every
        // other unrelated product widget/grid further down the same page would also
        // get silently filtered/emptied whenever an apfw_* param is present in the URL.
        if ( self::$secondary_query_filtered ) {
            return;
        }

        if ( self::apply_url_filters_if_present( $query ) ) {
            self::$secondary_query_filtered = true;
        }
    }

    /**
     * Apply URL parameters to WooCommerce main shop/archive query for initial page loads.
     *
     * @param WP_Query $query The main query.
     */
    public function filter_woocommerce_archive_query( $query ) {
        if ( is_admin() || ! $query->is_main_query() ) {
            return;
        }

        self::apply_url_filters_if_present( $query );
    }

    /**
     * Apply tax/meta/price filters from the current $_GET to a product query, if any
     * apfw_* filter parameter is present. Shared by the main-query and secondary-query hooks.
     *
     * @param WP_Query $query The query to filter.
     * @return bool Whether any filter parameter was present and applied.
     */
    protected static function apply_url_filters_if_present( $query ) {
        if ( empty( $_GET['apfw_category'] ) && empty( $_GET['apfw_min_price'] ) && empty( $_GET['apfw_max_price'] ) && empty( $_GET['apfw_size'] ) && empty( $_GET['apfw_color'] ) && empty( $_GET['apfw_rating'] ) && empty( $_GET['apfw_in_stock'] ) ) {
            return false;
        }

        self::apply_elementor_filters( $query, wp_unslash( $_GET ) );

        if ( ! empty( $_GET['apfw_min_price'] ) || ! empty( $_GET['apfw_max_price'] ) ) {
            self::prepare_price_filter( wp_unslash( $_GET ) );
            $query->set( 'apfw_filter_query', true );
            add_filter( 'posts_clauses', [ __CLASS__, 'filter_price_clauses' ], 20, 2 );
        }

        return true;
    }

    /**
     * Handler for admin-ajax requests.
     */
    public function ajax_filter_products() {
        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'adv_filter_nonce' ) && ! wp_verify_nonce( $nonce, 'apfw_filter_nonce' ) ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Security check failed. Please refresh the page.', 'advanced-product-filter-for-woocommerce' ) ] );
            return;
        }

        $params = wp_unslash( $_POST );
        $this->process_filter_request( $params, false );
    }

    /**
     * Handler for REST API requests.
     *
     * @param WP_REST_Request $request The REST request.
     * @return WP_REST_Response
     */
    public function rest_filter_products( $request ) {
        $params = $request->get_params();
        return $this->process_filter_request( $params, true );
    }

    /**
     * Auto-detect Elementor Loop item template ID from the active page document data.
     *
     * @param int $page_id The post ID of the page.
     * @return int
     */
    public static function auto_detect_elementor_loop_template_id( $page_id ) {
        if ( ! class_exists( '\Elementor\Plugin' ) || empty( $page_id ) ) {
            return 0;
        }

        $document = \Elementor\Plugin::$instance->documents->get( $page_id );
        if ( ! $document ) {
            return 0;
        }

        $elements = $document->get_elements_data();
        return self::find_loop_template_recursive( $elements );
    }

    /**
     * Recursively search Elementor element tree for a loop-grid widget and its template_id.
     *
     * @param array $elements Element tree.
     * @return int
     */
    protected static function find_loop_template_recursive( $elements ) {
        if ( ! is_array( $elements ) ) {
            return 0;
        }

        foreach ( $elements as $element ) {
            if ( isset( $element['widgetType'] ) && 'loop-grid' === $element['widgetType'] ) {
                if ( ! empty( $element['settings']['template_id'] ) ) {
                    return (int) $element['settings']['template_id'];
                }
            }
            if ( ! empty( $element['elements'] ) ) {
                $found = self::find_loop_template_recursive( $element['elements'] );
                if ( $found > 0 ) {
                    return $found;
                }
            }
        }
        return 0;
    }

    /**
     * Core filter processor shared between AJAX and REST.
     *
     * @param array $params  Request parameters.
     * @param bool  $is_rest Whether this is a REST request.
     * @return mixed
     */
    public function process_filter_request( $params, $is_rest = false ) {
        $paged       = isset( $params['paged'] ) ? absint( $params['paged'] ) : 1;
        $filter_mode = isset( $params['filter_mode'] ) ? sanitize_text_field( $params['filter_mode'] ) : 'standard';
        $template_id = isset( $params['template_id'] ) ? absint( $params['template_id'] ) : 0;
        $page_url    = isset( $params['page_url'] ) ? esc_url_raw( $params['page_url'] ) : '';

        // AUTOMATIC ELEMENTOR SYNC: If template_id is missing, auto-detect it from the page or store
        if ( empty( $template_id ) && class_exists( '\Elementor\Plugin' ) ) {
            if ( ! empty( $page_url ) ) {
                $page_id = url_to_postid( $page_url );
                if ( $page_id ) {
                    $detected = self::auto_detect_elementor_loop_template_id( $page_id );
                    if ( $detected > 0 ) {
                        $template_id = $detected;
                        $filter_mode = 'elementor';
                    }
                }
            }

            // Fallback: check if there is an active loop-item template in the store
            if ( empty( $template_id ) && 'elementor' === $filter_mode ) {
                $loop_templates = get_posts( [
                    'post_type'      => 'elementor_library',
                    'post_status'    => 'publish',
                    'posts_per_page' => 1,
                    'meta_key'       => '_elementor_template_type',
                    'meta_value'     => 'loop-item',
                    'fields'         => 'ids',
                ] );
                if ( ! empty( $loop_templates ) ) {
                    $template_id = (int) $loop_templates[0];
                }
            }
        }

        // Security check: validate template_id permissions and existence
        if ( 'elementor' === $filter_mode && $template_id > 0 ) {
            $template_post = get_post( $template_id );
            if ( ! $template_post || 'publish' !== $template_post->post_status || post_password_required( $template_post ) || 'elementor_library' !== $template_post->post_type ) {
                $template_id = 0;
                $filter_mode = 'standard';
            }
        }

        // Whitelist cache parameters to prevent transient spam & cache pollution
        $cache_params = [
            'category'    => isset( $params['apfw_category'] ) ? sanitize_text_field( $params['apfw_category'] ) : '',
            'size'        => isset( $params['apfw_size'] ) ? (array) $params['apfw_size'] : [],
            'size_attr'   => isset( $params['apfw_size_attr'] ) ? sanitize_text_field( $params['apfw_size_attr'] ) : '',
            'color'       => isset( $params['apfw_color'] ) ? sanitize_text_field( $params['apfw_color'] ) : '',
            'color_attr'  => isset( $params['apfw_color_attr'] ) ? sanitize_text_field( $params['apfw_color_attr'] ) : '',
            'rating'      => isset( $params['apfw_rating'] ) ? sanitize_text_field( $params['apfw_rating'] ) : '',
            'in_stock'    => isset( $params['apfw_in_stock'] ) ? sanitize_text_field( $params['apfw_in_stock'] ) : '',
            'min_price'   => isset( $params['apfw_min_price'] ) ? sanitize_text_field( $params['apfw_min_price'] ) : '',
            'max_price'   => isset( $params['apfw_max_price'] ) ? sanitize_text_field( $params['apfw_max_price'] ) : '',
            'orderby'     => isset( $params['orderby'] ) ? sanitize_text_field( $params['orderby'] ) : '',
            's'           => isset( $params['s'] ) ? sanitize_text_field( $params['s'] ) : '',
            'paged'       => $paged,
            'filter_mode' => $filter_mode,
            'template_id' => $template_id,
        ];

        $cache_version = get_option( 'apfw_cache_version', '1' );
        $cache_key     = 'apfw_q_' . md5( wp_json_encode( $cache_params ) . '_' . $cache_version );
        $has_cb        = isset( $params['_cb'] );

        if ( ! $has_cb ) {
            $cached = get_transient( $cache_key );
            if ( false !== $cached ) {
                if ( $is_rest ) {
                    return rest_ensure_response( $cached );
                }
                wp_send_json_success( $cached );
                return;
            }
        }

        // Determine products per page
        $default_per_page = wc_get_default_products_per_row() * wc_get_default_product_rows_per_page();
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

        // Ordering support
        if ( ! empty( $params['orderby'] ) && function_exists( 'WC' ) ) {
            $ordering_args   = WC()->query->get_catalog_ordering_args( sanitize_text_field( $params['orderby'] ) );
            $args['orderby'] = $ordering_args['orderby'];
            $args['order']   = $ordering_args['order'];
            if ( isset( $ordering_args['meta_key'] ) ) {
                $args['meta_key'] = $ordering_args['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            }
        }

        // Search support
        if ( ! empty( $params['s'] ) ) {
            $args['s'] = sanitize_text_field( $params['s'] );
        }

        $temp_query = new WP_Query();
        self::apply_elementor_filters( $temp_query, $params );

        $args['tax_query']  = $temp_query->get( 'tax_query' );
        $args['meta_query'] = $temp_query->get( 'meta_query' );

        // Setup price lookup filter via posts_clauses
        self::prepare_price_filter( $params );
        add_filter( 'posts_clauses', [ __CLASS__, 'filter_price_clauses' ], 20, 2 );

        $query = new WP_Query( $args );

        // Remove posts_clauses filter immediately after query execution
        remove_filter( 'posts_clauses', [ __CLASS__, 'filter_price_clauses' ], 20 );
        self::$active_price_filter = [];

        // Setup WooCommerce loop globals so themes and templates render cleanly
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

        ob_start();
        global $wp_query;
        $temp_global_query = $wp_query;
        $wp_query          = $query;

        if ( $query->have_posts() ) {
            if ( 'elementor' === $filter_mode && $template_id && class_exists( '\Elementor\Plugin' ) ) {
                while ( $query->have_posts() ) {
                    $query->the_post();
                    echo '<div class="e-loop-item e-loop-item-' . esc_attr( get_the_ID() ) . ' elementor-repeater-item-' . esc_attr( get_the_ID() ) . '">';
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id, true );
                    echo '</div>';
                }
            } else {
                while ( $query->have_posts() ) {
                    $query->the_post();
                    wc_get_template_part( 'content', 'product' );
                }
            }
        } else {
            echo '<li class="woocommerce-info apfw-no-products" style="list-style:none; grid-column: 1 / -1;">' . esc_html__( 'No products were found matching your selection.', 'advanced-product-filter-for-woocommerce' ) . '</li>';
        }
        $html = ob_get_clean();

        // Render Pagination with custom base URL if provided
        ob_start();
        if ( $query->have_posts() && $query->max_num_pages > 1 ) {
            if ( ! empty( $page_url ) ) {
                $base = trailingslashit( strtok( $page_url, '?' ) ) . '%_%';
                echo paginate_links( [ // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    'base'      => $base,
                    'format'    => 'page/%#%/',
                    'current'   => max( 1, $paged ),
                    'total'     => $query->max_num_pages,
                    'type'      => 'list',
                    'prev_text' => is_rtl() ? '&rarr;' : '&larr;',
                    'next_text' => is_rtl() ? '&larr;' : '&rarr;',
                ] );
            } else {
                woocommerce_pagination();
            }
        }
        $pagination = ob_get_clean();

        // Render Result Count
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

        $response = [
            'success'           => true,
            'html'              => $html,
            'pagination'        => $pagination,
            'result_count_html' => $result_count,
            'count'             => $query->found_posts,
            'max_num_pages'     => $query->max_num_pages,
            'detected_template' => $template_id,
        ];

        // Cache response for 10 minutes (only if cache-busting _cb was not requested)
        if ( ! $has_cb ) {
            set_transient( $cache_key, $response, 10 * MINUTE_IN_SECONDS );
        }

        if ( $is_rest ) {
            return rest_ensure_response( $response );
        }
        wp_send_json_success( $response );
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
     * @param array    $clauses Query clauses.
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

        // Use wc_product_meta_lookup if available for ultra-fast variation and product price filtering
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
     * Build tax_query and meta_query from filter parameters.
     *
     * @param WP_Query $query  The query to configure.
     * @param array    $params Sanitized filter parameters.
     */
    public static function apply_elementor_filters( $query, $params ) {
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

            // Exclude out of stock items if requested or configured site-wide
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

        // Size / Custom Attribute Filter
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

        // Color / Custom Attribute Filter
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

        // Rating Filter
        if ( ! empty( $params['apfw_rating'] ) ) {
            $meta_query[] = [
                'key'     => '_wc_average_rating',
                'value'   => (float) $params['apfw_rating'],
                'compare' => '>=',
                'type'    => 'NUMERIC',
            ];
        }

        // In Stock Filter (Explicit meta check in addition to visibility term)
        if ( ! empty( $params['apfw_in_stock'] ) ) {
            $meta_query[] = [
                'key'     => '_stock_status',
                'value'   => 'instock',
                'compare' => '=',
            ];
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
