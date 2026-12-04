<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WSR_Rule_Engine {
    public function matched_rule( WC_Product $product ) {
        return $this->matched_rule_for_product( $product );
    }

    public function matched_rule_for_product( WC_Product $product ) {
        foreach ( WSR_DB::get_rules( true ) as $rule ) {
            if ( ( $rule['conditions']['context'] ?? 'product' ) !== 'product' ) { continue; }
            if ( $this->matches_product( $product, $rule['conditions'] ) ) { return $rule; }
        }
        return null;
    }

    public function matched_rule_for_post( WP_Post $post ) {
        foreach ( WSR_DB::get_rules( true ) as $rule ) {
            if ( ( $rule['conditions']['context'] ?? 'product' ) !== 'post' ) { continue; }
            if ( $this->matches_post( $post, $rule['conditions'] ) ) { return $rule; }
        }
        return null;
    }

    public function matches_product( WC_Product $product, array $conditions ) {
        $id = $product->get_id();
        $stock = $conditions['stock_status'] ?? 'any';
        if ( 'any' !== $stock && $product->get_stock_status() !== $stock ) { return false; }

        $products = WSR_Helper::array_ints( $conditions['product_ids'] ?? array() );
        if ( $products && ! in_array( $id, $products, true ) ) { return false; }

        $cats = WSR_Helper::array_ints( $conditions['categories'] ?? array() );
        if ( $cats && ! array_intersect( $cats, WSR_Helper::product_terms( $id, 'product_cat' ) ) ) { return false; }

        $brand_refs = $conditions['brand_refs'] ?? array();
        $legacy_brands = WSR_Helper::array_ints( $conditions['brands'] ?? array() );
        if ( ( $brand_refs || $legacy_brands ) && ! WSR_Helper::product_matches_brand_filter( $id, $brand_refs, $legacy_brands ) ) {
            return false;
        }

        $attrs = is_array( $conditions['attributes'] ?? null ) ? $conditions['attributes'] : array();
        foreach ( $attrs as $tax => $wanted ) {
            $wanted = WSR_Helper::array_ints( $wanted );
            if ( $wanted && ! array_intersect( $wanted, WSR_Helper::product_terms( $id, sanitize_key( $tax ) ) ) ) { return false; }
        }
        return true;
    }

    public function matches_post( WP_Post $post, array $conditions ) {
        if ( 'post' !== $post->post_type || 'publish' !== $post->post_status ) { return false; }
        $wanted = WSR_Helper::array_ints( $conditions['post_categories'] ?? array() );
        if ( ! $wanted ) { return true; }
        $actual = wp_get_post_terms( $post->ID, 'category', array( 'fields' => 'ids' ) );
        if ( is_wp_error( $actual ) ) { return false; }
        return (bool) array_intersect( $wanted, array_map( 'intval', $actual ) );
    }
}
