<?php
/**
 * Shortcode for rendering the accessory guide.
 *
 * @package Rivian_Accessory_Guide
 */

defined( 'ABSPATH' ) || exit;

class RAG_Shortcode {

    /**
     * Flag indicating the shortcode was used on this page.
     *
     * @var bool
     */
    public static $enqueued = false;

    /**
     * Register the shortcode.
     */
    public static function register() {
        add_shortcode( 'rivian_accessories', array( __CLASS__, 'render' ) );
    }

    /**
     * Render the shortcode output.
     */
    public static function render( $atts ) {
        self::$enqueued = true;

        $atts = shortcode_atts( array(
            'title'            => '',
            'subtitle'         => '',
            'limit'            => -1,
            'affiliates'          => 'true',
            'affiliates_title'    => 'Affiliate Links & Codes',
            'affiliates_subtitle' => 'auto',
            'affiliates_layout'   => 'compact',
        ), $atts, 'rivian_accessories' );

        // Site-wide affiliate links & promo codes, listed under the grid.
        $show_affiliates = filter_var( $atts['affiliates'], FILTER_VALIDATE_BOOLEAN );
        $affiliates      = $show_affiliates ? RAG_Affiliates::get_all() : array();

        $categories = get_terms( array(
            'taxonomy'   => 'rivian_accessory_category',
            'hide_empty' => true,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ) );

        if ( is_wp_error( $categories ) ) {
            $categories = array();
        }

        // Vehicles for the filter bar (only those with accessories attached).
        $vehicles = get_terms( array(
            'taxonomy'   => 'rivian_accessory_vehicle',
            'hide_empty' => true,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ) );

        if ( is_wp_error( $vehicles ) ) {
            $vehicles = array();
        }

        ob_start();
        ?>
        <div class="rag-container">

            <?php if ( '' !== $atts['title'] || '' !== $atts['subtitle'] ) : ?>
                <div class="rag-header">
                    <?php if ( '' !== $atts['title'] ) : ?>
                        <h1><?php echo esc_html( $atts['title'] ); ?></h1>
                    <?php endif; ?>
                    <?php if ( '' !== $atts['subtitle'] ) : ?>
                        <p><?php echo esc_html( $atts['subtitle'] ); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $affiliates ) && 'full' === $atts['affiliates_layout'] ) : ?>
                <?php echo RAG_Affiliates::render_panel( $affiliates, $atts['affiliates_title'], $atts['affiliates_subtitle'] ); ?>
            <?php endif; ?>

            <?php
            // Every accessory in one flat grid, in the order the old category
            // sections used: categories by name, then uncategorized, each by
            // menu order and title. An accessory in two categories shows once.
            $card_ids = array();
            foreach ( $categories as $category ) {
                $ids = get_posts( array(
                    'post_type'      => 'rivian_accessory',
                    'posts_per_page' => intval( $atts['limit'] ),
                    'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
                    'fields'         => 'ids',
                    'tax_query'      => array(
                        array(
                            'taxonomy' => 'rivian_accessory_category',
                            'terms'    => $category->term_id,
                        ),
                    ),
                ) );
                foreach ( $ids as $id ) {
                    $card_ids[ $id ] = true;
                }
            }

            $uncategorized_ids = get_posts( array(
                'post_type'      => 'rivian_accessory',
                'posts_per_page' => intval( $atts['limit'] ),
                'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
                'fields'         => 'ids',
                'tax_query'      => array(
                    array(
                        'taxonomy' => 'rivian_accessory_category',
                        'operator' => 'NOT EXISTS',
                    ),
                ),
            ) );
            // Whole-store links (no category, no price) go in a line under the
            // grid instead of a card.
            $shop_ids = array();
            foreach ( $uncategorized_ids as $i => $id ) {
                if ( RAG_Search::is_shop_link( $id ) ) {
                    $shop_ids[] = $id;
                    unset( $uncategorized_ids[ $i ] );
                }
            }
            $has_uncategorized = ! empty( $uncategorized_ids );
            foreach ( $uncategorized_ids as $id ) {
                $card_ids[ $id ] = true;
            }
            $card_ids = array_keys( $card_ids );

            // That is the "Featured" order. Cards render newest first (the
            // default sort), each carrying its featured position and publish
            // time so the sort menu can switch between them.
            $featured_pos = array_flip( $card_ids );
            $added        = array();
            foreach ( $card_ids as $id ) {
                $added[ $id ] = (int) get_post_time( 'U', true, $id );
            }
            usort(
                $card_ids,
                function ( $a, $b ) use ( $added, $featured_pos ) {
                    if ( $added[ $a ] !== $added[ $b ] ) {
                        return $added[ $b ] <=> $added[ $a ];
                    }
                    return $featured_pos[ $a ] <=> $featured_pos[ $b ];
                }
            );

            // Only worth showing a category filter when there is more than one bucket to choose from.
            $show_category_filter = ! empty( $categories ) && ( count( $categories ) > 1 || $has_uncategorized );
            ?>

            <?php if ( ! empty( $card_ids ) ) : ?>
                <div class="rag-search">
                    <svg class="rag-search-icon" viewBox="0 0 512 512" fill="none" stroke="currentColor" stroke-width="64" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="208" cy="208" r="176"></circle><path d="M337 337 480 480"></path></svg>
                    <input type="search" class="rag-search-input" data-search placeholder="Search accessories" aria-label="Search accessories" autocomplete="off" enterkeyhint="search">
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $vehicles ) || $show_category_filter ) : ?>
                <div class="rag-filters">
                    <?php if ( ! empty( $vehicles ) ) : ?>
                        <div class="rag-filter-scroll">
                            <div class="rag-filter-bar" data-filter="vehicle" role="group" aria-label="Filter accessories by vehicle">
                                <button type="button" class="rag-filter-chip is-active" data-value="all" aria-pressed="true">All vehicles</button>
                                <?php foreach ( $vehicles as $vehicle ) : ?>
                                    <button type="button" class="rag-filter-chip" data-value="<?php echo esc_attr( $vehicle->slug ); ?>" aria-pressed="false"><?php echo esc_html( $vehicle->name ); ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ( $show_category_filter ) : ?>
                        <div class="rag-filter-scroll">
                            <div class="rag-filter-bar is-chips" data-filter="category" role="group" aria-label="Filter accessories by category">
                                <button type="button" class="rag-filter-chip is-active" data-value="all" aria-pressed="true">All categories</button>
                                <?php foreach ( $categories as $category ) : ?>
                                    <button type="button" class="rag-filter-chip" data-value="<?php echo esc_attr( $category->slug ); ?>" aria-pressed="false"><?php echo esc_html( $category->name ); ?></button>
                                <?php endforeach; ?>
                                <?php if ( $has_uncategorized ) : ?>
                                    <button type="button" class="rag-filter-chip" data-value="uncategorized" aria-pressed="false">Other</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $card_ids ) ) : ?>
                <div class="rag-toolbar">
                    <p class="rag-result-count" aria-live="polite"><span class="rag-count-num"><?php echo esc_html( count( $card_ids ) ); ?></span> accessories</p>
                    <label class="rag-sort">
                        <span class="rag-sort-label">Sort</span>
                        <select class="rag-sort-select" data-sort>
                            <option value="newest" selected>Newest</option>
                            <option value="default">Featured</option>
                            <option value="price-asc">Price: low to high</option>
                            <option value="price-desc">Price: high to low</option>
                            <option value="name-asc">Name: A to Z</option>
                        </select>
                    </label>
                </div>

                <div class="rag-cards">
                    <?php foreach ( $card_ids as $id ) : ?>
                        <?php echo self::render_card( $id, $featured_pos[ $id ], $added[ $id ] ); ?>
                    <?php endforeach; ?>
                </div>
                <div class="rag-filter-empty" hidden>
                    <p class="rag-filter-empty-title">No accessories match</p>
                    <p class="rag-filter-empty-text">Try another word, or clear the search and filters.</p>
                    <button type="button" class="rag-filter-empty-button" data-clear>Clear search and filters</button>
                </div>
            <?php else : ?>
                <p class="rag-empty">No accessories found.</p>
            <?php endif; ?>

            <?php echo self::render_shop_links( $shop_ids ); ?>

            <?php
            // Partner store codes, closed, under the grid. Stores already in
            // the "More on …" line (Amazon) are left out.
            if ( ! empty( $affiliates ) && 'full' !== $atts['affiliates_layout'] ) {
                $shop_vendors = array_map( 'strtolower', array_filter( array_map( function ( $id ) {
                    return (string) get_post_meta( $id, '_rag_vendor', true );
                }, $shop_ids ) ) );
                $stores       = array_values( array_filter( $affiliates, function ( $item ) use ( $shop_vendors ) {
                    return ! in_array( strtolower( $item['name'] ), $shop_vendors, true );
                } ) );
                echo RAG_Affiliates::render_store_list( $stores );
            }
            ?>

        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Price tier labels, shared by the card and its screen-reader text.
     *
     * @var array<int,string>
     */
    const PRICE_RANGES = array(
        1 => 'Under $50',
        2 => '$50 to $150',
        3 => '$150 to $500',
        4 => '$500+',
    );

    /**
     * Days an accessory shows the "New" label after it is published.
     * Filter with `rag_new_days`; 0 turns the label off.
     */
    const NEW_DAYS = 30;

    /**
     * Whether an accessory was published within the "New" window.
     *
     * @param int $post_id Accessory post ID.
     */
    private static function is_new( $post_id ) {
        $days = (int) apply_filters( 'rag_new_days', self::NEW_DAYS );
        if ( $days <= 0 ) {
            return false;
        }
        $published = (int) get_post_time( 'U', true, $post_id );
        return $published > 0 && ( time() - $published ) < $days * DAY_IN_SECONDS;
    }

    /**
     * Render a single accessory card.
     *
     * Image on top, then category and discount, name, vendor and fit, price
     * tier with any promo code, and a Buy cue. The whole card is the link.
     */
    private static function render_card( $post_id, $featured_pos = 0, $added = 0 ) {
        $buy_link   = get_post_meta( $post_id, '_rag_buy_link', true );
        $vendor     = get_post_meta( $post_id, '_rag_vendor', true );
        $discount   = get_post_meta( $post_id, '_rag_discount', true );
        $promo_code = get_post_meta( $post_id, '_rag_promo_code', true );
        $price_tier = (int) get_post_meta( $post_id, '_rag_price_tier', true );
        $has_tier   = $price_tier >= 1 && $price_tier <= 4;
        $title      = get_the_title( $post_id );
        $has_link   = ! empty( $buy_link );

        $vehicle_terms = wp_get_object_terms( $post_id, 'rivian_accessory_vehicle' );
        if ( is_wp_error( $vehicle_terms ) ) {
            $vehicle_terms = array();
        }
        $category_terms = wp_get_object_terms( $post_id, 'rivian_accessory_category', array( 'orderby' => 'name' ) );
        if ( is_wp_error( $category_terms ) ) {
            $category_terms = array();
        }
        $category_slugs = empty( $category_terms ) ? array( 'uncategorized' ) : wp_list_pluck( $category_terms, 'slug' );
        $category_label = empty( $category_terms ) ? 'Other' : $category_terms[0]->name;

        $meta = array();
        if ( ! empty( $vendor ) ) {
            $meta[] = $vendor;
        }
        if ( ! empty( $vehicle_terms ) ) {
            $meta[] = implode( ', ', wp_list_pluck( $vehicle_terms, 'name' ) );
        }

        $tag        = $has_link ? 'a' : 'div';
        $link_attrs = $has_link
            ? ' href="' . esc_url( $buy_link ) . '" target="_blank" rel="noopener noreferrer sponsored"'
            : '';

        ob_start();
        ?>
        <<?php echo $tag; ?> class="rag-card"<?php echo $link_attrs; ?> data-vehicles="<?php echo esc_attr( implode( ' ', wp_list_pluck( $vehicle_terms, 'slug' ) ) ); ?>" data-category="<?php echo esc_attr( implode( ' ', $category_slugs ) ); ?>" data-price="<?php echo esc_attr( $has_tier ? $price_tier : '' ); ?>" data-name="<?php echo esc_attr( $title ); ?>" data-search="<?php echo esc_attr( RAG_Search::card_text( $post_id ) ); ?>" data-order="<?php echo esc_attr( (int) $featured_pos ); ?>" data-added="<?php echo esc_attr( (int) $added ); ?>">
            <div class="rag-card-image">
                <?php if ( self::is_new( $post_id ) ) : ?>
                    <span class="rag-card-new">New</span>
                <?php endif; ?>
                <?php if ( has_post_thumbnail( $post_id ) ) : ?>
                    <?php
                    echo get_the_post_thumbnail( $post_id, 'medium_large', array(
                        'loading' => 'lazy',
                        'sizes'   => '(max-width: 600px) 50vw, (max-width: 1024px) 45vw, 400px',
                        'alt'     => $title,
                    ) );
                    ?>
                <?php else : ?>
                    <svg class="rag-card-placeholder" width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M3 16l5-5 4 4 3-3 6 6" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                        <circle cx="16" cy="9" r="1.5" fill="currentColor"/>
                    </svg>
                <?php endif; ?>
            </div>
            <div class="rag-card-body">
                <div class="rag-card-top">
                    <span class="rag-card-category"><?php echo esc_html( $category_label ); ?></span>
                    <?php if ( $has_link && ! empty( $discount ) ) : ?>
                        <span class="rag-card-discount"><?php echo esc_html( $discount ); ?></span>
                    <?php endif; ?>
                </div>
                <h3 class="rag-card-title"><?php echo esc_html( $title ); ?></h3>
                <?php if ( ! empty( $meta ) ) : ?>
                    <p class="rag-card-meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p>
                <?php endif; ?>
                <?php if ( $has_tier || ! empty( $promo_code ) || $has_link ) : ?>
                    <div class="rag-card-footer">
                        <div class="rag-card-pricing">
                            <?php if ( $has_tier ) : ?>
                                <?php echo self::render_price_tier( $price_tier ); ?>
                            <?php endif; ?>
                            <?php if ( ! empty( $promo_code ) ) : ?>
                                <p class="rag-card-code">Code <span class="rag-card-code-value"><?php echo esc_html( $promo_code ); ?></span></p>
                            <?php endif; ?>
                        </div>
                        <?php if ( $has_link ) : ?>
                            <span class="rag-card-buy" aria-hidden="true">Buy</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </<?php echo $tag; ?>>
        <?php
        return ob_get_clean();
    }

    /**
     * Whole-store links as one line under the grid, grouped by store and
     * labeled by vehicle: "More on Amazon: R1S, R1T, R2". Links carry their
     * vehicles so the vehicle filter can hide the ones that don't apply.
     *
     * @param int[] $ids Shop link post IDs.
     */
    private static function render_shop_links( $ids ) {
        if ( empty( $ids ) ) {
            return '';
        }
        $groups = array();
        foreach ( $ids as $id ) {
            $link = get_post_meta( $id, '_rag_buy_link', true );
            if ( empty( $link ) ) {
                continue;
            }
            $vendor   = get_post_meta( $id, '_rag_vendor', true );
            $vehicles = wp_get_object_terms( $id, 'rivian_accessory_vehicle' );
            $vehicles = is_wp_error( $vehicles ) ? array() : $vehicles;
            $label    = empty( $vehicles ) ? get_the_title( $id ) : implode( ', ', wp_list_pluck( $vehicles, 'name' ) );
            $groups[ $vendor ? $vendor : '' ][] = array(
                'link'     => $link,
                'label'    => $label,
                'vehicles' => implode( ' ', wp_list_pluck( $vehicles, 'slug' ) ),
            );
        }
        if ( empty( $groups ) ) {
            return '';
        }
        ksort( $groups );

        $out = '';
        foreach ( $groups as $vendor => $links ) {
            usort( $links, function ( $a, $b ) {
                return strnatcasecmp( $a['label'], $b['label'] );
            } );
            $items = array();
            foreach ( $links as $item ) {
                $items[] = '<a class="rag-more-link" href="' . esc_url( $item['link'] ) . '" target="_blank" rel="noopener noreferrer sponsored" data-vehicles="' . esc_attr( $item['vehicles'] ) . '">' . esc_html( $item['label'] ) . '</a>';
            }
            $lead = '' === $vendor ? 'More to browse' : 'More on ' . $vendor;
            $out .= '<p class="rag-more" data-shop-links>' . esc_html( $lead ) . ': <span class="rag-more-links">' . implode( '<span class="rag-more-sep">, </span>', $items ) . '</span></p>';
        }
        return $out;
    }

    /**
     * Render the price tier: four $ glyphs, the first $tier filled, then the range.
     *
     * @param int $tier Price tier, 1–4.
     */
    private static function render_price_tier( $tier ) {
        $tier  = max( 1, min( 4, (int) $tier ) );
        $label = self::PRICE_RANGES[ $tier ];

        $out = '<p class="rag-card-price"><span class="rag-price-glyphs" role="img" aria-label="' . esc_attr( 'Price range: ' . $label ) . '">';
        for ( $i = 1; $i <= 4; $i++ ) {
            $out .= '<span class="' . ( $i <= $tier ? 'rag-price-on' : 'rag-price-off' ) . '">$</span>';
        }
        $out .= '</span><span class="rag-price-range" aria-hidden="true">' . esc_html( $label ) . '</span></p>';

        return $out;
    }
}
