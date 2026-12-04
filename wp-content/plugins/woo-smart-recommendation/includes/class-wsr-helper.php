<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WSR_Helper {
    public static function settings() {
        return wp_parse_args( get_option( 'wsr_settings', array() ), WSR_Installer::default_settings() );
    }

    /**
     * تمام taxonomyهایی که می‌توانند نقش برند محصول را داشته باشند.
     * هیچ taxonomy به صورت کورکورانه «اصلی» فرض نمی‌شود.
     */
    public static function brand_taxonomies() {
        $candidates = array( 'product_brand', 'pa_brand', 'pwb-brand', 'yith_product_brand' );
        $found = array();
        foreach ( $candidates as $tax ) {
            if ( taxonomy_exists( $tax ) ) { $found[] = $tax; }
        }
        foreach ( get_object_taxonomies( 'product', 'objects' ) as $tax => $obj ) {
            if ( in_array( $tax, $found, true ) || in_array( $tax, array( 'product_cat', 'product_tag' ), true ) ) { continue; }
            $label = strtolower( (string) ( $obj->labels->singular_name ?? $obj->label ?? '' ) );
            if ( false !== strpos( $label, 'brand' ) || false !== strpos( $label, 'برند' ) ) { $found[] = $tax; }
        }
        return array_values( array_unique( array_filter( $found ) ) );
    }

    /**
     * فقط برای سازگاری با نسخه‌های قبلی. در منطق جدید از تمام taxonomyهای برند استفاده می‌شود.
     */
    public static function primary_brand_taxonomy() {
        $taxes = self::brand_taxonomies();
        if ( ! $taxes ) { return ''; }

        // اگر فقط یکی وجود دارد همان را برگردان.
        if ( 1 === count( $taxes ) ) { return $taxes[0]; }

        // taxonomyای که termهای استفاده‌شده بیشتری دارد احتمالاً منبع واقعی برند فروشگاه است.
        $best = $taxes[0];
        $best_count = -1;
        foreach ( $taxes as $tax ) {
            $count_raw = wp_count_terms( array( 'taxonomy' => $tax, 'hide_empty' => true ) );
            $count = is_wp_error( $count_raw ) ? 0 : (int) $count_raw;
            if ( $count > $best_count ) {
                $best = $tax;
                $best_count = $count;
            }
        }
        return $best;
    }

    public static function taxonomy_label( $taxonomy ) {
        $obj = get_taxonomy( $taxonomy );
        return $obj ? (string) ( $obj->labels->singular_name ?? $obj->label ?? $taxonomy ) : $taxonomy;
    }

    public static function product_terms( $product_id, $taxonomy ) {
        if ( ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) { return array(); }
        $ids = wp_get_post_terms( $product_id, $taxonomy, array( 'fields' => 'ids' ) );
        return is_wp_error( $ids ) ? array() : array_map( 'intval', $ids );
    }

    /**
     * فرمت جدید فیلتر برند: taxonomy:term_id
     * مثال: pa_brand:42
     */
    public static function sanitize_brand_refs( $value ) {
        if ( ! is_array( $value ) ) { $value = array( $value ); }
        $out = array();
        foreach ( $value as $ref ) {
            $ref = sanitize_text_field( (string) $ref );
            if ( ! preg_match( '/^([a-zA-Z0-9_\-]+):(\d+)$/', $ref, $m ) ) { continue; }
            $tax = sanitize_key( $m[1] );
            $term_id = absint( $m[2] );
            if ( $term_id && taxonomy_exists( $tax ) && term_exists( $term_id, $tax ) ) {
                $out[] = $tax . ':' . $term_id;
            }
        }
        return array_values( array_unique( $out ) );
    }

    public static function brand_ref_term_ids( $refs ) {
        $ids = array();
        foreach ( self::sanitize_brand_refs( $refs ) as $ref ) {
            $parts = explode( ':', $ref, 2 );
            if ( ! empty( $parts[1] ) ) { $ids[] = absint( $parts[1] ); }
        }
        return array_values( array_unique( array_filter( $ids ) ) );
    }

    /**
     * برندهای واقعی ثبت‌شده روی یک محصول از تمام taxonomyهای برند.
     */
    public static function product_brand_refs( $product_id ) {
        $refs = array();
        foreach ( self::brand_taxonomies() as $tax ) {
            foreach ( self::product_terms( $product_id, $tax ) as $term_id ) {
                $refs[] = $tax . ':' . absint( $term_id );
            }
        }
        return array_values( array_unique( $refs ) );
    }

    /**
     * برای تشخیص «همان برند» بین چند سیستم برند مختلف، slug برندها مقایسه می‌شود.
     */
    public static function product_brand_slugs( $product_id ) {
        $slugs = array();
        foreach ( self::brand_taxonomies() as $tax ) {
            $terms = wp_get_post_terms( $product_id, $tax, array( 'fields' => 'all' ) );
            if ( is_wp_error( $terms ) ) { continue; }
            foreach ( $terms as $term ) {
                if ( ! empty( $term->slug ) ) { $slugs[] = sanitize_title( $term->slug ); }
            }
        }
        return array_values( array_unique( array_filter( $slugs ) ) );
    }

    public static function product_brand_names( $product_id ) {
        $names = array();
        foreach ( self::brand_taxonomies() as $tax ) {
            $terms = wp_get_post_terms( $product_id, $tax, array( 'fields' => 'names' ) );
            if ( is_wp_error( $terms ) ) { continue; }
            $names = array_merge( $names, array_map( 'sanitize_text_field', $terms ) );
        }
        return array_values( array_unique( array_filter( $names ) ) );
    }

    public static function products_share_brand( $product_a, $product_b ) {
        $a = self::product_brand_slugs( $product_a );
        $b = self::product_brand_slugs( $product_b );
        return (bool) ( $a && $b && array_intersect( $a, $b ) );
    }

    /**
     * فیلتر جدید brand_refs را بررسی می‌کند و اگر قانون قدیمی باشد، term IDهای legacy را روی تمام taxonomyها می‌سنجد.
     */
    public static function product_matches_brand_filter( $product_id, $brand_refs = array(), $legacy_ids = array() ) {
        $refs = self::sanitize_brand_refs( $brand_refs );
        if ( $refs ) {
            return (bool) array_intersect( $refs, self::product_brand_refs( $product_id ) );
        }

        $legacy_ids = self::array_ints( $legacy_ids );
        if ( ! $legacy_ids ) { return true; }

        // سازگاری v2.0.0: ممکن است term با یک ID از taxonomy اشتباه ذخیره شده باشد.
        // علاوه بر ID، slug همان term را در تمام منابع برند پیدا می‌کنیم و با برند واقعی محصول می‌سنجیم.
        $wanted_slugs = array();
        foreach ( self::brand_taxonomies() as $tax ) {
            if ( array_intersect( $legacy_ids, self::product_terms( $product_id, $tax ) ) ) { return true; }
            foreach ( $legacy_ids as $legacy_id ) {
                $term = get_term( $legacy_id, $tax );
                if ( $term && ! is_wp_error( $term ) && ! empty( $term->slug ) ) { $wanted_slugs[] = sanitize_title( $term->slug ); }
            }
        }
        $wanted_slugs = array_values( array_unique( array_filter( $wanted_slugs ) ) );
        return (bool) ( $wanted_slugs && array_intersect( $wanted_slugs, self::product_brand_slugs( $product_id ) ) );
    }

    /**
     * برای نمایش قوانین قدیمی در UI، IDهای قبلی را تا حد ممکن به ref دقیق تبدیل می‌کند.
     */
    public static function legacy_brand_refs( $legacy_ids, $product_ids = array() ) {
        $legacy_ids = self::array_ints( $legacy_ids );
        if ( ! $legacy_ids ) { return array(); }
        $product_ids = self::array_ints( $product_ids );
        $refs = array();

        // slugهای termهای نسخه قدیمی را هم پیدا می‌کنیم؛ چون ممکن است ID بین taxonomyها متفاوت باشد.
        $legacy_slugs = array();
        foreach ( self::brand_taxonomies() as $tax ) {
            foreach ( $legacy_ids as $legacy_id ) {
                $term = get_term( $legacy_id, $tax );
                if ( $term && ! is_wp_error( $term ) && ! empty( $term->slug ) ) { $legacy_slugs[] = sanitize_title( $term->slug ); }
            }
        }
        $legacy_slugs = array_values( array_unique( array_filter( $legacy_slugs ) ) );

        // اگر محصول مشخص داریم، taxonomy واقعی همان محصول اولویت دارد؛ ID یا slug می‌تواند Match شود.
        foreach ( $product_ids as $product_id ) {
            foreach ( self::product_brand_refs( $product_id ) as $ref ) {
                list( $tax, $term_id ) = explode( ':', $ref, 2 );
                $term = get_term( absint( $term_id ), $tax );
                $slug_match = $term && ! is_wp_error( $term ) && in_array( sanitize_title( $term->slug ), $legacy_slugs, true );
                if ( in_array( absint( $term_id ), $legacy_ids, true ) || $slug_match ) { $refs[] = $ref; }
            }
        }
        if ( $refs ) { return array_values( array_unique( $refs ) ); }

        // در غیر این صورت اولین منبع معتبر هر term را برمی‌گردانیم.
        foreach ( $legacy_ids as $term_id ) {
            foreach ( self::brand_taxonomies() as $tax ) {
                if ( term_exists( $term_id, $tax ) ) {
                    $refs[] = $tax . ':' . $term_id;
                    break;
                }
            }
        }
        return array_values( array_unique( $refs ) );
    }

    public static function attribute_terms( $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product ) { return array(); }
        $result = array();
        foreach ( $product->get_attributes() as $attribute ) {
            if ( ! $attribute->is_taxonomy() ) { continue; }
            $tax = $attribute->get_name();
            $ids = self::product_terms( $product_id, $tax );
            if ( $ids ) { $result[ $tax ] = $ids; }
        }
        return $result;
    }

    public static function bump_cache() {
        $settings = self::settings();
        $settings['cache_version'] = time();
        update_option( 'wsr_settings', $settings );
    }

    public static function array_ints( $value ) {
        if ( ! is_array( $value ) ) { $value = preg_split( '/[\s,]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY ); }
        return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
    }

    public static function sanitize_css_color( $value, $fallback ) {
        $value = sanitize_hex_color( $value );
        return $value ?: $fallback;
    }

    public static function manual_recommendations( $product_id ) {
        $ids = self::array_ints( get_post_meta( $product_id, '_wsr_manual_recommendations', true ) );
        if ( ! $ids ) {
            $old = self::array_ints( get_post_meta( $product_id, '_tsr_manual_recommendations', true ) );
            if ( $old ) {
                update_post_meta( $product_id, '_wsr_manual_recommendations', $old );
                $ids = $old;
            }
        }
        return $ids;
    }

    public static function matched_product_categories_from_post( WP_Post $post ) {
        $post_terms = wp_get_post_terms( $post->ID, 'category' );
        if ( is_wp_error( $post_terms ) || ! $post_terms ) { return array(); }
        $ids = array();
        foreach ( $post_terms as $term ) {
            $product_term = get_term_by( 'slug', $term->slug, 'product_cat' );
            if ( ! $product_term ) { $product_term = get_term_by( 'name', $term->name, 'product_cat' ); }
            if ( $product_term && ! is_wp_error( $product_term ) ) { $ids[] = (int) $product_term->term_id; }
        }
        return array_values( array_unique( $ids ) );
    }
}
