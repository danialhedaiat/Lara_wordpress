<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WSR_Recommendation_Engine {
    private $rules;

    public function __construct() { $this->rules = new WSR_Rule_Engine(); }

    public function recommend( WC_Product $product, $debug = false ) {
        $rule = $this->rules->matched_rule_for_product( $product );
        if ( ! $rule ) { return array( 'rule' => null, 'items' => array() ); }

        $strategy = wp_parse_args( $rule['strategy'], WSR_Installer::default_strategy() );
        $display  = wp_parse_args( $rule['display'], WSR_Installer::default_display() );
        // اگر کاربر مثلاً 6 کارت دسکتاپ خواسته باشد، موتور حداقل 6 نتیجه آماده می‌کند.
        $limit = max( 1, min( 24, max( absint( $strategy['limit'] ), absint( $display['desktop'] ) ) ) );
        $manual = WSR_Helper::manual_recommendations( $product->get_id() );

        if ( 'manual' === $strategy['mode'] ) {
            return array( 'rule' => $rule, 'items' => $this->manual_items( $manual, $limit ) );
        }

        $scores = $this->base_scores( $product, $strategy );
        $history = $this->history_ids();
        if ( $history && in_array( $strategy['mode'], array( 'hybrid', 'history' ), true ) ) {
            foreach ( $history as $hid ) {
                if ( $hid === $product->get_id() ) { continue; }
                $hp = wc_get_product( $hid );
                if ( ! $hp || ! $hp->is_visible() || ! $hp->is_in_stock() ) { continue; }
                if ( ! $this->passes_strategy_filters( $hid, $strategy ) ) { continue; }
                $sim = $this->score_product( $product, $hp, $strategy );
                if ( $sim <= 0 ) { continue; }
                $scores[ $hid ] = max( (float) ( $scores[ $hid ] ?? 0 ), $sim ) + (float) $strategy['weight_history'];
            }
        }

        $crowd_scores = array();
        if ( in_array( $strategy['mode'], array( 'hybrid', 'crowd' ), true ) && (float) $strategy['weight_crowd'] > 0 ) {
            $crowd_scores = $this->crowd_scores( $product->get_id(), $strategy );
            foreach ( $crowd_scores as $cid => $bonus ) {
                if ( ! $this->passes_strategy_filters( $cid, $strategy ) ) { continue; }
                $cp = wc_get_product( $cid );
                if ( ! $cp || ! $cp->is_visible() || ! $cp->is_in_stock() ) { continue; }
                $base = $this->score_product( $product, $cp, $strategy );
                if ( $base <= 0 ) { continue; }
                $scores[ $cid ] = max( (float) ( $scores[ $cid ] ?? 0 ), $base ) + $bonus;
            }
        }

        if ( 'history' === $strategy['mode'] ) {
            $scores = array_intersect_key( $scores, array_flip( $history ) );
        } elseif ( 'crowd' === $strategy['mode'] ) {
            $scores = array_intersect_key( $scores, $crowd_scores );
        }

        if ( ! empty( $strategy['manual_first'] ) && $manual ) {
            $boost = 10000;
            foreach ( array_reverse( $manual ) as $mid ) {
                $mp = wc_get_product( $mid );
                if ( $mp && $mp->is_visible() && $mp->is_in_stock() ) { $scores[ $mid ] = $boost++; }
            }
        }

        return array( 'rule' => $rule, 'items' => $this->scores_to_items( $scores, $limit ) );
    }

    public function recommend_for_post( WP_Post $post, $debug = false ) {
        $rule = $this->rules->matched_rule_for_post( $post );
        if ( ! $rule ) { return array( 'rule' => null, 'items' => array() ); }

        $strategy = wp_parse_args( $rule['strategy'], WSR_Installer::default_strategy() );
        $display  = wp_parse_args( $rule['display'], WSR_Installer::default_display() );
        $limit = max( 1, min( 24, max( absint( $strategy['limit'] ), absint( $display['desktop'] ) ) ) );
        $scores = $this->post_scores( $post, $strategy );
        return array( 'rule' => $rule, 'items' => $this->scores_to_items( $scores, $limit ) );
    }

    private function manual_items( $ids, $limit ) {
        $items = array();
        foreach ( WSR_Helper::array_ints( $ids ) as $id ) {
            $p = wc_get_product( $id );
            if ( $p && $p->is_visible() && $p->is_in_stock() ) { $items[] = array( 'id' => $id, 'score' => 10000 ); }
            if ( count( $items ) >= $limit ) { break; }
        }
        return $items;
    }

    private function scores_to_items( array $scores, $limit ) {
        arsort( $scores, SORT_NUMERIC );
        $items = array();
        foreach ( $scores as $id => $score ) {
            if ( count( $items ) >= $limit ) { break; }
            $p = wc_get_product( $id );
            if ( ! $p || ! $p->is_visible() || ! $p->is_in_stock() ) { continue; }
            $items[] = array( 'id' => (int) $id, 'score' => round( (float) $score, 2 ) );
        }
        return $items;
    }

    private function base_scores( WC_Product $product, array $strategy ) {
        $settings = WSR_Helper::settings();
        $key = 'wsr_scores_' . md5( implode( ':', array( $settings['cache_version'], $product->get_id(), wp_json_encode( $strategy ) ) ) );
        $cached = get_transient( $key );
        if ( is_array( $cached ) ) { return $cached; }

        $candidate_ids = $this->candidate_ids( $product, $strategy );
        $scores = array();
        foreach ( $candidate_ids as $id ) {
            $candidate = wc_get_product( $id );
            if ( ! $candidate || ! $candidate->is_visible() || ! $candidate->is_in_stock() ) { continue; }
            $score = $this->score_product( $product, $candidate, $strategy );
            if ( $score > 0 ) { $scores[ $id ] = $score; }
        }
        arsort( $scores, SORT_NUMERIC );
        $hours = max( 1, min( 168, absint( $settings['cache_hours'] ) ) );
        set_transient( $key, array_slice( $scores, 0, 120, true ), $hours * HOUR_IN_SECONDS );
        return $scores;
    }

    private function candidate_ids( WC_Product $product, array $strategy ) {
        $limit = max( 10, min( 250, absint( $strategy['candidate_limit'] ) ) );
        $exclude = array_values( array_unique( array_merge(
            array( $product->get_id() ),
            WSR_Helper::array_ints( $strategy['exclude_product_ids'] ?? array() )
        ) ) );
        $target_products   = WSR_Helper::array_ints( $strategy['target_product_ids'] ?? array() );
        $target_categories = WSR_Helper::array_ints( $strategy['target_categories'] ?? array() );
        $target_brands     = ! empty( $strategy['target_brand_refs'] ) ? WSR_Helper::sanitize_brand_refs( $strategy['target_brand_refs'] ) : WSR_Helper::array_ints( $strategy['target_brands'] ?? array() );

        if ( $target_products ) {
            $ids = wc_get_products( array(
                'status' => 'publish', 'stock_status' => 'instock',
                'include' => array_values( array_diff( $target_products, $exclude ) ),
                'limit' => $limit, 'return' => 'ids', 'orderby' => 'include',
            ) );
            return $this->filter_target_terms( $ids, $target_categories, $target_brands, $exclude, $limit );
        }

        if ( $target_categories ) {
            $ids = $this->query_by_categories( $target_categories, $exclude, $limit, $target_brands );
        } else {
            // ابتدا عمیق‌ترین دسته‌های محصول فعلی بررسی می‌شوند تا «بادی اسپلش» با «عطر» عمومی قاطی نشود.
            $current_categories = WSR_Helper::product_terms( $product->get_id(), 'product_cat' );
            usort( $current_categories, function( $a, $b ) {
                return count( get_ancestors( $b, 'product_cat' ) ) <=> count( get_ancestors( $a, 'product_cat' ) );
            } );
            $ids = $this->query_by_categories( $current_categories, $exclude, $limit, $target_brands );
        }

        // در نسخه 1 اگر کاندیدا کم بود کل فروشگاه جستجو می‌شد؛ این باعث پیشنهادهای بی‌ربط می‌شد.
        // در v2 این fallback فقط با انتخاب صریح مدیر فعال می‌شود.
        if ( count( $ids ) < min( 8, $limit ) && ! empty( $strategy['fallback_all_store'] ) ) {
            $fallback = wc_get_products( array(
                'status' => 'publish', 'stock_status' => 'instock',
                'exclude' => array_merge( $exclude, $ids ), 'limit' => $limit,
                'return' => 'ids', 'orderby' => 'date', 'order' => 'DESC',
            ) );
            $fallback = $this->filter_target_terms( $fallback, array(), $target_brands, $exclude, $limit );
            $ids = array_merge( $ids, $fallback );
        }

        return array_slice( array_values( array_unique( array_map( 'intval', $ids ) ) ), 0, $limit );
    }

    private function query_by_categories( array $category_ids, array $exclude, $limit, array $target_brands = array() ) {
        $out = array();
        foreach ( $category_ids as $category_id ) {
            $term = get_term( $category_id, 'product_cat' );
            if ( ! $term || is_wp_error( $term ) ) { continue; }
            $args = array(
                'status' => 'publish', 'stock_status' => 'instock', 'exclude' => array_merge( $exclude, $out ),
                'category' => array( $term->slug ), 'limit' => $limit, 'return' => 'ids',
                'orderby' => 'date', 'order' => 'DESC',
            );
            $ids = wc_get_products( $args );
            $ids = $this->filter_target_terms( $ids, array(), $target_brands, $exclude, $limit );
            $out = array_merge( $out, $ids );
            if ( count( $out ) >= $limit ) { break; }
        }
        return array_slice( array_values( array_unique( $out ) ), 0, $limit );
    }

    private function filter_target_terms( $ids, $categories, $brands, $exclude, $limit ) {
        $ids = array_values( array_diff( WSR_Helper::array_ints( $ids ), WSR_Helper::array_ints( $exclude ) ) );
        $out = array();
        foreach ( $ids as $id ) {
            if ( $categories && ! array_intersect( $categories, WSR_Helper::product_terms( $id, 'product_cat' ) ) ) { continue; }
            if ( $brands && ! WSR_Helper::product_matches_brand_filter( $id, $brands, $brands ) ) { continue; }
            $out[] = $id;
            if ( count( $out ) >= $limit ) { break; }
        }
        return $out;
    }

    private function score_product( WC_Product $current, WC_Product $candidate, array $s ) {
        $cid = $current->get_id();
        $id  = $candidate->get_id();
        $score = 0.0;

        $cp = (float) $current->get_price();
        $ap = (float) $candidate->get_price();
        if ( $cp > 0 && $ap > 0 ) {
            $diff = abs( $ap - $cp ) / $cp * 100;
            $hard = max( 0, (float) ( $s['price_hard_limit'] ?? 100 ) );
            if ( $hard > 0 && $diff > $hard ) { return 0; }
            $tol = max( 1, (float) ( $s['price_tolerance'] ?? 40 ) );
            if ( $diff <= $tol ) { $score += (float) $s['weight_price'] * ( 1 - ( $diff / $tol ) ); }
        }

        $current_cats = WSR_Helper::product_terms( $cid, 'product_cat' );
        $candidate_cats = WSR_Helper::product_terms( $id, 'product_cat' );
        if ( $current_cats && $candidate_cats ) {
            $shared = array_intersect( $current_cats, $candidate_cats );
            if ( $shared ) {
                $depth_bonus = 0.0;
                foreach ( $shared as $term_id ) { $depth_bonus = max( $depth_bonus, 1 + count( get_ancestors( $term_id, 'product_cat' ) ) * 0.35 ); }
                $score += (float) $s['weight_category'] * min( 1.35, $depth_bonus );
            }
        }

        $ca = WSR_Helper::attribute_terms( $cid );
        $aa = WSR_Helper::attribute_terms( $id );
        $matches = 0; $possible = 0;
        foreach ( $ca as $tax => $terms ) {
            if ( empty( $aa[ $tax ] ) ) { continue; }
            $possible += max( 1, count( $terms ) );
            $matches += count( array_intersect( $terms, $aa[ $tax ] ) );
        }
        if ( $matches ) { $score += (float) $s['weight_attribute'] * min( 1, $matches / max( 1, $possible ) ); }

        if ( empty( $s['same_brand'] ) && WSR_Helper::products_share_brand( $cid, $id ) ) { return 0; }

        $sales = max( 0, (int) $candidate->get_total_sales() );
        if ( $sales ) { $score += min( (float) $s['weight_sales'], log10( $sales + 1 ) * ( (float) $s['weight_sales'] / 4 ) ); }
        return round( $score, 4 );
    }

    private function post_scores( WP_Post $post, array $strategy ) {
        $settings = WSR_Helper::settings();
        $key = 'wsr_post_scores_' . md5( implode( ':', array( $settings['cache_version'], $post->ID, wp_json_encode( $strategy ) ) ) );
        $cached = get_transient( $key );
        if ( is_array( $cached ) ) { return $cached; }

        $candidate_limit  = max( 10, min( 250, absint( $strategy['candidate_limit'] ) ) );
        $target_products  = WSR_Helper::array_ints( $strategy['target_product_ids'] ?? array() );
        $target_cats      = WSR_Helper::array_ints( $strategy['target_categories'] ?? array() );
        $target_brands    = ! empty( $strategy['target_brand_refs'] ) ? WSR_Helper::sanitize_brand_refs( $strategy['target_brand_refs'] ) : WSR_Helper::array_ints( $strategy['target_brands'] ?? array() );
        $exclude          = WSR_Helper::array_ints( $strategy['exclude_product_ids'] ?? array() );

        // اگر مدیر دسته محصول تعیین نکرده باشد، نام/slug دسته مقاله با product_cat مپ می‌شود.
        if ( ! $target_cats ) { $target_cats = WSR_Helper::matched_product_categories_from_post( $post ); }

        if ( $target_products ) {
            $candidate_ids = wc_get_products( array(
                'status' => 'publish', 'stock_status' => 'instock', 'include' => array_values( array_diff( $target_products, $exclude ) ),
                'limit' => $candidate_limit, 'return' => 'ids', 'orderby' => 'include',
            ) );
        } elseif ( $target_cats ) {
            $candidate_ids = $this->query_by_categories( $target_cats, $exclude, $candidate_limit, $target_brands );
        } else {
            $candidate_ids = wc_get_products( array(
                'status' => 'publish', 'stock_status' => 'instock', 'exclude' => $exclude,
                'limit' => $candidate_limit, 'return' => 'ids', 'orderby' => 'date', 'order' => 'DESC',
            ) );
        }
        $candidate_ids = $this->filter_target_terms( $candidate_ids, $target_cats, $target_brands, $exclude, $candidate_limit );

        $mode = sanitize_key( $strategy['post_rank_mode'] ?? 'smart' );
        $scores = array();
        foreach ( $candidate_ids as $index => $id ) {
            $p = wc_get_product( $id );
            if ( ! $p || ! $p->is_visible() || ! $p->is_in_stock() ) { continue; }
            if ( 'newest' === $mode ) {
                $score = (float) get_post_time( 'U', true, $id );
            } elseif ( 'random' === $mode ) {
                $score = (float) wp_rand( 1, 1000000 );
            } elseif ( 'best_selling' === $mode ) {
                $score = (float) $p->get_total_sales();
            } else {
                $score = 10.0;
                if ( $target_cats && array_intersect( $target_cats, WSR_Helper::product_terms( $id, 'product_cat' ) ) ) {
                    $score += (float) $strategy['weight_category'];
                }
                $score += min( 30, log10( max( 0, (int) $p->get_total_sales() ) + 1 ) * 8 );
                $score += max( 0, 5 - ( $index / 10 ) );
            }
            if ( $target_products ) { $score += max( 0, 1000 - $index ); }
            $scores[ $id ] = $score;
        }
        arsort( $scores, SORT_NUMERIC );
        $hours = max( 1, min( 168, absint( $settings['cache_hours'] ) ) );
        if ( 'random' !== $mode ) { set_transient( $key, array_slice( $scores, 0, 120, true ), $hours * HOUR_IN_SECONDS ); }
        return $scores;
    }

    private function crowd_scores( $product_id, array $strategy ) {
        $settings = WSR_Helper::settings();
        if ( empty( $settings['crowd_enabled'] ) ) { return array(); }
        global $wpdb;
        $table = $wpdb->prefix . 'wsr_pairs';
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT related_id, views FROM {$table} WHERE product_id=%d ORDER BY views DESC LIMIT 40",
            absint( $product_id )
        ), ARRAY_A );
        if ( ! $rows ) { return array(); }
        $max = max( array_map( 'intval', wp_list_pluck( $rows, 'views' ) ) );
        $weight = max( 0, (float) ( $strategy['weight_crowd'] ?? 25 ) );
        $out = array();
        foreach ( $rows as $row ) {
            $out[ absint( $row['related_id'] ) ] = $max > 0 ? $weight * ( (int) $row['views'] / $max ) : 0;
        }
        return $out;
    }

    private function passes_strategy_filters( $product_id, array $strategy ) {
        $id = absint( $product_id );
        if ( ! $id ) { return false; }
        if ( in_array( $id, WSR_Helper::array_ints( $strategy['exclude_product_ids'] ?? array() ), true ) ) { return false; }
        $targets = WSR_Helper::array_ints( $strategy['target_product_ids'] ?? array() );
        if ( $targets && ! in_array( $id, $targets, true ) ) { return false; }
        $cats = WSR_Helper::array_ints( $strategy['target_categories'] ?? array() );
        if ( $cats && ! array_intersect( $cats, WSR_Helper::product_terms( $id, 'product_cat' ) ) ) { return false; }
        $brands = ! empty( $strategy['target_brand_refs'] ) ? WSR_Helper::sanitize_brand_refs( $strategy['target_brand_refs'] ) : WSR_Helper::array_ints( $strategy['target_brands'] ?? array() );
        if ( $brands && ! WSR_Helper::product_matches_brand_filter( $id, $brands, $brands ) ) { return false; }
        return true;
    }

    private function history_ids() {
        $settings = WSR_Helper::settings();
        if ( empty( $settings['history_enabled'] ) ) { return array(); }
        $raw = '';
        if ( ! empty( $_COOKIE['wsr_recent_viewed'] ) ) { $raw = sanitize_text_field( wp_unslash( $_COOKIE['wsr_recent_viewed'] ) ); }
        elseif ( ! empty( $_COOKIE['tsr_recent_viewed'] ) ) { $raw = sanitize_text_field( wp_unslash( $_COOKIE['tsr_recent_viewed'] ) ); }
        if ( ! $raw ) { return array(); }
        return array_slice( WSR_Helper::array_ints( explode( ',', $raw ) ), 0, max( 1, absint( $settings['history_limit'] ) ) );
    }
}
