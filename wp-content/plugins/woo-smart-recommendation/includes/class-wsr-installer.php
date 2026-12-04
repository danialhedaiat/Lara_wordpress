<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WSR_Installer {
    public static function activate() {
        if ( ! function_exists( 'deactivate_plugins' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'tara-smart-recommendations/tara-smart-recommendations.php' ) ) {
            deactivate_plugins( 'tara-smart-recommendations/tara-smart-recommendations.php', true );
        }

        self::create_tables();
        self::migrate_v1_data();

        if ( ! get_option( 'wsr_settings' ) ) {
            add_option( 'wsr_settings', self::default_settings() );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'wsr_rules';
        $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
        if ( 0 === $count ) {
            $now = current_time( 'mysql' );
            $wpdb->insert( $table, array(
                'name'       => 'محصول ناموجود - پیشنهاد مشابه',
                'enabled'    => 0,
                'priority'   => 10,
                'conditions' => wp_json_encode( array(
                    'context'        => 'product',
                    'stock_status'   => 'outofstock',
                    'product_ids'    => array(),
                    'categories'     => array(),
                    'brands'         => array(),
                    'brand_refs'     => array(),
                    'attributes'     => array(),
                    'post_categories'=> array(),
                ) ),
                'strategy'   => wp_json_encode( self::default_strategy() ),
                'display'    => wp_json_encode( self::default_display() ),
                'created_at' => $now,
                'updated_at' => $now,
            ) );
        }
        update_option( 'wsr_db_version', '2.0.1' );
    }

    public static function maybe_upgrade() {
        $version = (string) get_option( 'wsr_db_version', '' );
        if ( version_compare( $version ?: '0', '2.0.1', '<' ) ) {
            self::activate();
        }
    }

    private static function create_tables() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();

        $rules = $wpdb->prefix . 'wsr_rules';
        dbDelta( "CREATE TABLE {$rules} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL,
            enabled TINYINT(1) NOT NULL DEFAULT 0,
            priority INT NOT NULL DEFAULT 10,
            conditions LONGTEXT NULL,
            strategy LONGTEXT NULL,
            display LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY enabled_priority (enabled, priority)
        ) {$charset};" );

        $pairs = $wpdb->prefix . 'wsr_pairs';
        dbDelta( "CREATE TABLE {$pairs} (
            product_id BIGINT UNSIGNED NOT NULL,
            related_id BIGINT UNSIGNED NOT NULL,
            views BIGINT UNSIGNED NOT NULL DEFAULT 1,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (product_id, related_id),
            KEY related_views (related_id, views),
            KEY product_views (product_id, views)
        ) {$charset};" );
    }

    private static function table_exists( $table ) {
        global $wpdb;
        return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
    }

    private static function migrate_v1_data() {
        global $wpdb;
        $new_rules = $wpdb->prefix . 'wsr_rules';
        $old_rules = $wpdb->prefix . 'tsr_rules';
        if ( self::table_exists( $old_rules ) && 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$new_rules}" ) ) {
            $rows = $wpdb->get_results( "SELECT * FROM {$old_rules} ORDER BY id ASC", ARRAY_A );
            foreach ( $rows ?: array() as $row ) {
                $conditions = json_decode( (string) $row['conditions'], true );
                $strategy   = json_decode( (string) $row['strategy'], true );
                $display    = json_decode( (string) $row['display'], true );
                $conditions = is_array( $conditions ) ? $conditions : array();
                $conditions['context'] = $conditions['context'] ?? 'product';
                $conditions['post_categories'] = $conditions['post_categories'] ?? array();
                $strategy = wp_parse_args( is_array( $strategy ) ? $strategy : array(), self::default_strategy() );
                $display  = wp_parse_args( is_array( $display ) ? $display : array(), self::default_display() );
                $wpdb->insert( $new_rules, array(
                    'name'       => $row['name'],
                    'enabled'    => (int) $row['enabled'],
                    'priority'   => (int) $row['priority'],
                    'conditions' => wp_json_encode( $conditions ),
                    'strategy'   => wp_json_encode( $strategy ),
                    'display'    => wp_json_encode( $display ),
                    'created_at' => $row['created_at'],
                    'updated_at' => $row['updated_at'],
                ) );
            }
        }

        $old_settings = get_option( 'tsr_settings', array() );
        if ( ! get_option( 'wsr_settings' ) && is_array( $old_settings ) && $old_settings ) {
            update_option( 'wsr_settings', wp_parse_args( $old_settings, self::default_settings() ) );
        }

        $old_pairs = $wpdb->prefix . 'tsr_pairs';
        $new_pairs = $wpdb->prefix . 'wsr_pairs';
        if ( self::table_exists( $old_pairs ) && 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$new_pairs}" ) ) {
            $wpdb->query( "INSERT IGNORE INTO {$new_pairs} (product_id, related_id, views, updated_at) SELECT product_id, related_id, views, updated_at FROM {$old_pairs}" );
        }
    }

    public static function deactivate() {
        if ( function_exists( 'as_unschedule_all_actions' ) ) {
            as_unschedule_all_actions( 'wsr_record_pairs', array(), 'woo-smart-recommendation' );
        }
    }

    public static function default_settings() {
        return array(
            'history_enabled' => 0,
            'history_limit'   => 12,
            'crowd_enabled'   => 0,
            'crowd_window'    => 3,
            'cache_hours'     => 6,
            'lazy_load'       => 1,
            'debug'           => 0,
            'cache_version'   => time(),
        );
    }

    public static function default_strategy() {
        return array(
            'mode'                => 'hybrid',
            'manual_first'        => 1,
            'limit'               => 8,
            'candidate_limit'     => 60,
            'same_brand'          => 1,
            'weight_category'     => 35,
            'weight_attribute'    => 30,
            'weight_price'        => 25,
            'weight_sales'        => 10,
            'weight_history'      => 35,
            'weight_crowd'        => 25,
            'price_tolerance'     => 40,
            'price_hard_limit'    => 100,
            'fallback_all_store'  => 0,
            'target_product_ids'  => array(),
            'target_categories'   => array(),
            'target_brands'       => array(),
            'target_brand_refs'   => array(),
            'exclude_product_ids' => array(),
            'post_rank_mode'      => 'smart',
        );
    }

    public static function default_display() {
        return array(
            'placement'       => 'before_related',
            'layout'          => 'carousel',
            'title'           => 'محصولات پیشنهادی برای شما',
            'message'         => '',
            'desktop'         => 5,
            'tablet'          => 3,
            'mobile'          => 2,
            'autoplay'        => 0,
            'autoplay_speed'  => 4000,
            'loop'            => 0,
            'show_brand'      => 0,
            'show_rating'     => 0,
            'show_discount'   => 1,
            'show_stock'      => 0,
            'show_button'     => 0,
            'button_text'     => 'افزودن به سبد',
            'card_radius'     => 12,
            'button_radius'   => 8,
            'gap'             => 18,
            'accent'          => '#111111',
            'background'      => '#ffffff',
            'card_style'      => 'minimal',
            'image_ratio'     => '1/1',
            'image_fit'       => 'contain',
            'badge_bg'        => '#f38bb3',
            'badge_text'      => '#ffffff',
            'stock_badge_bg'  => '#ffffff',
            'stock_badge_text'=> '#1f2937',
            'price_color'     => '#ff5f8f',
            'border_color'    => '#ececec',
            'badge_position'  => 'right',
            'custom_css'      => '',
        );
    }
}
