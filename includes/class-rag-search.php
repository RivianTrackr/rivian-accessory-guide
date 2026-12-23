<?php
/**
 * Search: the text each card is matched on, and a line on the site's search
 * results that points to matching accessories in the guide.
 *
 * Accessories are kept out of WordPress search (they have no pages of their
 * own), so a reader searching "mud flaps" only saw articles. When a search
 * matches guide items, the results page now opens with one line linking to
 * the guide with that search filled in.
 *
 * @package Rivian_Accessory_Guide
 */

defined( 'ABSPATH' ) || exit;

class RAG_Search {

    /**
     * Whether the results line was already printed on this request.
     *
     * @var bool
     */
    private static $shown = false;

    /**
     * Hook the results line. Blocksy's archive hook runs with and without
     * results; loop_start covers other themes.
     */
    public static function register() {
        add_action( 'blocksy:archive:top', array( __CLASS__, 'maybe_render_notice' ) );
        add_action( 'loop_start', array( __CLASS__, 'maybe_render_notice_in_loop' ), 5 );
    }

    /**
     * Lowercase, accents kept, everything but letters and digits turned into
     * single spaces, so "Full-Size" matches "full size". Keep in step with
     * normalize() in frontend/js/rag-frontend.js.
     *
     * @param string $text Raw text.
     */
    public static function normalize( $text ) {
        $text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
        $text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
        $text = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $text );
        return trim( $text );
    }

    /**
     * Query words: normalized, and a plural "s" dropped from words over three
     * letters so "flaps" also finds "flap". Keep in step with the JS.
     *
     * @param string $query Search text.
     * @return string[]
     */
    public static function words( $query ) {
        $words = array();
        foreach ( explode( ' ', self::normalize( $query ) ) as $word ) {
            if ( '' === $word ) {
                continue;
            }
            if ( strlen( $word ) > 3 && 's' === substr( $word, -1 ) ) {
                $word = substr( $word, 0, -1 );
            }
            $words[] = $word;
        }
        return $words;
    }

    /**
     * The text a card is matched on: name, store, categories and vehicles.
     *
     * @param int $post_id Accessory post ID.
     */
    public static function card_text( $post_id ) {
        $parts = array(
            get_the_title( $post_id ),
            get_post_meta( $post_id, '_rag_vendor', true ),
        );
        foreach ( array( 'rivian_accessory_category', 'rivian_accessory_vehicle' ) as $taxonomy ) {
            $terms = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'names' ) );
            if ( ! is_wp_error( $terms ) ) {
                $parts = array_merge( $parts, $terms );
            }
        }
        return self::normalize( implode( ' ', $parts ) );
    }

    /**
     * Whether every query word appears in the text.
     *
     * @param string   $text  Normalized card text.
     * @param string[] $words Query words.
     */
    public static function matches( $text, $words ) {
        if ( empty( $words ) ) {
            return false;
        }
        foreach ( $words as $word ) {
            if ( false === strpos( $text, $word ) ) {
                return false;
            }
        }
        return true;
    }

    /**
     * A shop link (a whole store, not one product) is an accessory with no
     * category and no price range. These sit in a line under the grid.
     *
     * @param int $post_id Accessory post ID.
     */
    public static function is_shop_link( $post_id ) {
        $tier = (int) get_post_meta( $post_id, '_rag_price_tier', true );
        if ( $tier >= 1 && $tier <= 4 ) {
            return false;
        }
        $categories = wp_get_object_terms( $post_id, 'rivian_accessory_category', array( 'fields' => 'ids' ) );
        return ! is_wp_error( $categories ) && empty( $categories );
    }

    /**
     * Address of the published page holding the guide shortcode. Filter with
     * `rag_guide_url`.
     */
    public static function guide_url() {
        $url = get_transient( 'rag_guide_url' );
        if ( false === $url ) {
            global $wpdb;
            $id  = (int) $wpdb->get_var(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[rivian\\_accessories%' ORDER BY ID ASC LIMIT 1"
            );
            $url = $id ? get_permalink( $id ) : '';
            set_transient( 'rag_guide_url', $url, DAY_IN_SECONDS );
        }
        return (string) apply_filters( 'rag_guide_url', $url );
    }

    /**
     * How many products in the guide match a search. Shop links don't count:
     * they are not cards.
     *
     * @param string $query Search text.
     */
    public static function count_matches( $query ) {
        $words = self::words( $query );
        if ( empty( $words ) ) {
            return 0;
        }
        $ids = get_posts( array(
            'post_type'      => 'rivian_accessory',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ) );
        $count = 0;
        foreach ( $ids as $id ) {
            if ( ! self::is_shop_link( $id ) && self::matches( self::card_text( $id ), $words ) ) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * loop_start passes the query; only the main search query counts.
     *
     * @param WP_Query $query Query starting its loop.
     */
    public static function maybe_render_notice_in_loop( $query ) {
        if ( $query instanceof WP_Query && $query->is_main_query() ) {
            self::maybe_render_notice();
        }
    }

    /**
     * Print the line on the first page of search results when the guide has
     * matches.
     */
    public static function maybe_render_notice() {
        if ( self::$shown || ! is_search() || is_admin() || is_feed() || is_paged() ) {
            return;
        }
        $query = trim( get_search_query( false ) );
        $url   = self::guide_url();
        if ( '' === $query || '' === $url ) {
            return;
        }
        $count = self::count_matches( $query );
        if ( $count < 1 ) {
            return;
        }
        self::$shown = true;

        $link = add_query_arg( 'q', rawurlencode( $query ), $url );
        $text = sprintf(
            /* translators: %d: number of products. */
            _n( '%d product in the accessory guide matches this search.', '%d products in the accessory guide match this search.', $count, 'rivian-accessory-guide' ),
            $count
        );
        ?>
        <style>
            .rag-search-notice {
                margin: 0 0 24px;
                padding: 12px 14px;
                border-radius: 12px;
                border: 1px solid var(--rtc-callout-line, #fba91966);
                background: var(--rtc-callout-bg, #26231e);
                color: var(--rtc-text, #ece9e4);
                font-size: 14px;
                line-height: 1.5;
            }
            .rag-search-notice a {
                color: var(--rtc-accent-text, #fba919);
                font-weight: 600;
            }
        </style>
        <p class="rag-search-notice" role="status"><?php echo esc_html( $text ); ?> <a href="<?php echo esc_url( $link ); ?>">See them in the guide</a></p>
        <?php
    }
}
