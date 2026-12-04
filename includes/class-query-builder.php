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

/**
 * Universal Query Builder & CPT Engine
 *
 * Provides post-type agnostic query construction, dynamic taxonomy facet counting,
 * numeric meta range filtering, and template rendering for standard posts,
 * custom post types (real estate, events, vehicles, portfolios), and Elementor loops.
 */
class APFW_Query_Builder {

    /**
     * Build WP_Query arguments for any post type from filter parameters.
     *
     * @param array $params Filter parameters.
     * @return array WP_Query arguments.
     */
    public static function build_query_args( $params ) {
        $post_type = ! empty( $params['post_type'] ) ? sanitize_key( $params['post_type'] ) : 'post';
        if ( ! post_type_exists( $post_type ) && 'any' !== $post_type ) {
            $post_type = 'post';
        }

        $paged = isset( $params['paged'] ) ? max( 1, absint( $params['paged'] ) ) : 1;
        $posts_per_page = isset( $params['posts_per_page'] ) ? intval( $params['posts_per_page'] ) : (int) get_option( 'posts_per_page', 10 );

        $args = [
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'paged'          => $paged,
            'posts_per_page' => $posts_per_page,
            'tax_query'      => [ 'relation' => 'AND' ],
            'meta_query'     => [ 'relation' => 'AND' ],
        ];

        // 1. Keyword Full-Text Search
        if ( ! empty( $params['apfw_search'] ) ) {
            $args['s'] = sanitize_text_field( $params['apfw_search'] );
        }

        // 2. Primary Category / Taxonomy Filter
        if ( ! empty( $params['apfw_category'] ) ) {
            $cat_tax = ! empty( $params['primary_tax'] ) ? sanitize_key( $params['primary_tax'] ) : self::get_primary_taxonomy( $post_type );
            $slugs   = array_filter( array_map( 'sanitize_title', explode( ',', (string) $params['apfw_category'] ) ) );
            if ( ! empty( $slugs ) && taxonomy_exists( $cat_tax ) ) {
                $args['tax_query'][] = [
                    'taxonomy' => $cat_tax,
                    'field'    => 'slug',
                    'terms'    => $slugs,
                    'operator' => 'IN',
                ];
            }
        }

        // 3. Dynamic Custom Taxonomies (e.g. apfw_tax[property_type][], apfw_attr[pa_color][])
        $dynamic_taxes = [];
        if ( ! empty( $params['apfw_tax'] ) && is_array( $params['apfw_tax'] ) ) {
            $dynamic_taxes = array_merge( $dynamic_taxes, $params['apfw_tax'] );
        }
        if ( ! empty( $params['apfw_attr'] ) && is_array( $params['apfw_attr'] ) ) {
            $dynamic_taxes = array_merge( $dynamic_taxes, $params['apfw_attr'] );
        }

        foreach ( $dynamic_taxes as $tax_name => $terms ) {
            $tax_name = sanitize_key( $tax_name );
            if ( ! taxonomy_exists( $tax_name ) ) {
                continue;
            }

            if ( is_string( $terms ) ) {
                $terms = array_filter( array_map( 'trim', explode( ',', $terms ) ) );
            }

            if ( is_array( $terms ) && ! empty( $terms ) ) {
                $clean_terms = array_map( 'sanitize_title', $terms );
                $args['tax_query'][] = [
                    'taxonomy' => $tax_name,
                    'field'    => 'slug',
                    'terms'    => $clean_terms,
                    'operator' => 'IN',
                ];
            }
        }

        // 4. Numeric Range (e.g. Price, Mileage, SqFt, Bedrooms)
        $meta_num_key = ! empty( $params['meta_num_key'] ) ? sanitize_key( $params['meta_num_key'] ) : ( 'product' === $post_type ? '_price' : 'price' );
        $min_val      = isset( $params['apfw_min_price'] ) && '' !== $params['apfw_min_price'] ? (float) $params['apfw_min_price'] : null;
        $max_val      = isset( $params['apfw_max_price'] ) && '' !== $params['apfw_max_price'] ? (float) $params['apfw_max_price'] : null;

        if ( null !== $min_val && null !== $max_val ) {
            $args['meta_query'][] = [
                'key'     => $meta_num_key,
                'value'   => [ $min_val, $max_val ],
                'type'    => 'NUMERIC',
                'compare' => 'BETWEEN',
            ];
        } elseif ( null !== $min_val ) {
            $args['meta_query'][] = [
                'key'     => $meta_num_key,
                'value'   => $min_val,
                'type'    => 'NUMERIC',
                'compare' => '>=',
            ];
        } elseif ( null !== $max_val ) {
            $args['meta_query'][] = [
                'key'     => $meta_num_key,
                'value'   => $max_val,
                'type'    => 'NUMERIC',
                'compare' => '<=',
            ];
        }

        // 5. Rating Filter (if post meta exists e.g. '_wc_average_rating' or 'rating')
        if ( ! empty( $params['apfw_rating'] ) ) {
            $rating_val = (float) $params['apfw_rating'];
            $rating_key = 'product' === $post_type ? '_wc_average_rating' : 'rating';
            $args['meta_query'][] = [
                'key'     => $rating_key,
                'value'   => $rating_val,
                'type'    => 'DECIMAL(3,2)',
                'compare' => '>=',
            ];
        }

        // 6. Boolean Toggle Switches (e.g. "Featured", "In Stock", "Active Sale")
        if ( ! empty( $params['apfw_featured'] ) ) {
            $args['meta_query'][] = [
                'key'     => 'featured',
                'value'   => [ '1', 'yes', 'true' ],
                'compare' => 'IN',
            ];
        }

        if ( ! empty( $params['apfw_in_stock'] ) && 'product' !== $post_type ) {
            $args['meta_query'][] = [
                'key'     => 'in_stock',
                'value'   => [ '1', 'yes', 'true', 'instock' ],
                'compare' => 'IN',
            ];
        }

        // 7. Sorting / Orderby
        $orderby = ! empty( $params['orderby'] ) ? sanitize_key( $params['orderby'] ) : 'date';
        switch ( $orderby ) {
            case 'title':
            case 'title_asc':
                $args['orderby'] = 'title';
                $args['order']   = 'ASC';
                break;
            case 'title_desc':
                $args['orderby'] = 'title';
                $args['order']   = 'DESC';
                break;
            case 'price_asc':
            case 'price':
                $args['meta_key'] = $meta_num_key;
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'ASC';
                break;
            case 'price_desc':
                $args['meta_key'] = $meta_num_key;
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'date_asc':
                $args['orderby'] = 'date';
                $args['order']   = 'ASC';
                break;
            case 'date':
            case 'date_desc':
            default:
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
        }

        return apply_filters( 'apfw_query_args', $args, $params );
    }

    /**
     * Auto-detect the primary hierarchical taxonomy for a given post type.
     *
     * @param string $post_type Post type slug.
     * @return string Taxonomy slug.
     */
    public static function get_primary_taxonomy( $post_type ) {
        if ( 'product' === $post_type ) {
            return 'product_cat';
        }
        if ( 'post' === $post_type ) {
            return 'category';
        }

        $taxonomies = get_object_taxonomies( $post_type, 'objects' );
        foreach ( $taxonomies as $tax ) {
            if ( $tax->public && $tax->hierarchical ) {
                return $tax->name;
            }
        }
        // Fallback to first public taxonomy
        foreach ( $taxonomies as $tax ) {
            if ( $tax->public ) {
                return $tax->name;
            }
        }

        return '';
    }

    /**
     * Compute dynamic live facet counts for arbitrary post types and taxonomies.
     *
     * @param array  $params    Active filter parameters.
     * @param string $post_type Target post type.
     * @return array [ taxonomy => [ term_slug => count ] ]
     */
    public static function compute_cpt_facet_counts( $params, $post_type ) {
        $counts = [];
        $taxonomies = get_object_taxonomies( $post_type, 'names' );
        if ( empty( $taxonomies ) ) {
            return $counts;
        }

        // Base query matching all active filters EXCEPT the specific taxonomy being tallied
        foreach ( $taxonomies as $tax ) {
            if ( ! taxonomy_exists( $tax ) ) {
                continue;
            }

            $terms = get_terms( [
                'taxonomy'   => $tax,
                'hide_empty' => false,
            ] );

            if ( empty( $terms ) || is_wp_error( $terms ) ) {
                continue;
            }

            // Exclude this specific taxonomy from the facet count query to see available counts
            $filtered_params = $params;
            if ( isset( $filtered_params['apfw_tax'][ $tax ] ) ) {
                unset( $filtered_params['apfw_tax'][ $tax ] );
            }
            if ( isset( $filtered_params['apfw_attr'][ $tax ] ) ) {
                unset( $filtered_params['apfw_attr'][ $tax ] );
            }
            if ( 'category' === $tax || 'product_cat' === $tax ) {
                unset( $filtered_params['apfw_category'] );
            }

            $count_args = self::build_query_args( $filtered_params );
            $count_args['posts_per_page'] = -1;
            $count_args['fields']         = 'ids';
            $count_args['no_found_rows']  = true;

            $matching_ids = ( new WP_Query( $count_args ) )->posts;

            if ( empty( $matching_ids ) ) {
                foreach ( $terms as $term ) {
                    $counts[ $tax ][ $term->slug ] = 0;
                }
                continue;
            }

            global $wpdb;
            $id_placeholders = implode( ',', array_map( 'absint', $matching_ids ) );

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $term_results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT t.slug, COUNT(DISTINCT tr.object_id) as term_count
                     FROM {$wpdb->terms} t
                     INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id
                     INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
                     WHERE tt.taxonomy = %s
                       AND tr.object_id IN ({$id_placeholders})
                     GROUP BY t.slug",
                    $tax
                )
            );

            $term_counts = [];
            if ( ! empty( $term_results ) ) {
                foreach ( $term_results as $tr ) {
                    $term_counts[ $tr->slug ] = (int) $tr->term_count;
                }
            }

            foreach ( $terms as $term ) {
                $counts[ $tax ][ $term->slug ] = isset( $term_counts[ $term->slug ] ) ? $term_counts[ $term->slug ] : 0;
            }
        }

        return $counts;
    }

    /**
     * Render responsive fallback cards for Custom Post Types when filtering
     * outside standard WooCommerce product loops.
     *
     * @param WP_Query $query Executed query.
     * @return string HTML cards markup.
     */
    public static function render_cpt_cards( $query ) {
        ob_start();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id    = get_the_ID();
                $permalink  = get_permalink();
                $title      = get_the_title();
                $thumb_id   = get_post_thumbnail_id();
                $thumb_url  = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'medium' ) : '';
                $excerpt    = wp_trim_words( get_the_excerpt(), 18, '...' );
                $post_type  = get_post_type();
                $date       = get_the_date();

                // Custom Meta fields (e.g. price, location, bedrooms)
                $price_meta = get_post_meta( $post_id, 'price', true );
                if ( empty( $price_meta ) ) {
                    $price_meta = get_post_meta( $post_id, '_price', true );
                }

                ?>
                <article id="post-<?php echo esc_attr( $post_id ); ?>" class="apfw-cpt-card apfw-card-animate">
                    <div class="apfw-cpt-card-inner">
                        <?php if ( $thumb_url ) : ?>
                            <div class="apfw-cpt-card-thumb">
                                <a href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" aria-hidden="true">
                                    <img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
                                </a>
                                <?php if ( ! empty( $price_meta ) ) : ?>
                                    <span class="apfw-cpt-badge apfw-cpt-price-badge">
                                        <?php echo esc_html( is_numeric( $price_meta ) ? '$' . number_format_i18n( (float) $price_meta, 2 ) : $price_meta ); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="apfw-cpt-card-content">
                            <div class="apfw-cpt-card-meta">
                                <span class="apfw-cpt-type-tag"><?php echo esc_html( ucfirst( $post_type ) ); ?></span>
                                <time class="apfw-cpt-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( $date ); ?></time>
                            </div>

                            <h3 class="apfw-cpt-card-title">
                                <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
                            </h3>

                            <?php if ( $excerpt ) : ?>
                                <p class="apfw-cpt-card-excerpt"><?php echo esc_html( $excerpt ); ?></p>
                            <?php endif; ?>

                            <div class="apfw-cpt-card-footer">
                                <a href="<?php echo esc_url( $permalink ); ?>" class="apfw-cpt-read-more">
                                    <?php esc_html_e( 'View Details', 'advanced-product-filter-for-woocommerce' ); ?>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
                <?php
            }
            wp_reset_postdata();
        } else {
            ?>
            <div class="apfw-no-results apfw-empty-state">
                <div class="apfw-empty-icon" aria-hidden="true">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                </div>
                <h3 class="apfw-empty-title"><?php esc_html_e( 'No matching results found', 'advanced-product-filter-for-woocommerce' ); ?></h3>
                <p class="apfw-empty-desc"><?php esc_html_e( 'Try clearing some filters or searching for different keywords.', 'advanced-product-filter-for-woocommerce' ); ?></p>
                <button type="button" class="apfw-empty-reset-btn"><?php esc_html_e( 'Reset All Filters', 'advanced-product-filter-for-woocommerce' ); ?></button>
            </div>
            <?php
        }

        return ob_get_clean();
    }

    /**
     * Render universal pagination for CPT query results.
     *
     * @param WP_Query $query Executed query.
     * @param int      $paged Current page.
     * @return string Pagination HTML.
     */
    public static function render_pagination( $query, $paged ) {
        $total_pages = (int) $query->max_num_pages;
        if ( $total_pages <= 1 ) {
            return '';
        }

        $pagination_links = paginate_links( [
            'base'      => esc_url_raw( add_query_arg( 'paged', '%#%' ) ),
            'format'    => '?paged=%#%',
            'current'   => max( 1, $paged ),
            'total'     => $total_pages,
            'prev_text' => '&larr; ' . esc_html__( 'Previous', 'advanced-product-filter-for-woocommerce' ),
            'next_text' => esc_html__( 'Next', 'advanced-product-filter-for-woocommerce' ) . ' &rarr;',
            'type'      => 'list',
        ] );

        if ( empty( $pagination_links ) ) {
            return '';
        }

        return '<nav class="apfw-pagination woocommerce-pagination" aria-label="' . esc_attr__( 'Results pagination', 'advanced-product-filter-for-woocommerce' ) . '">' . $pagination_links . '</nav>';
    }
}
