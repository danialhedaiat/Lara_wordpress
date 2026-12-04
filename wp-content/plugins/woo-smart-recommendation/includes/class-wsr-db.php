<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WSR_DB {
    public static function table() { global $wpdb; return $wpdb->prefix . 'wsr_rules'; }

    public static function get_rules( $enabled_only = false ) {
        global $wpdb;
        $table = self::table();
        $where = $enabled_only ? 'WHERE enabled = 1' : '';
        $rows = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY priority ASC, id ASC", ARRAY_A );
        return array_map( array( __CLASS__, 'decode_rule' ), $rows ?: array() );
    }

    public static function get_rule( $id ) {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id=%d', $id ), ARRAY_A );
        return $row ? self::decode_rule( $row ) : null;
    }

    public static function decode_rule( $row ) {
        foreach ( array( 'conditions', 'strategy', 'display' ) as $key ) {
            $decoded = json_decode( (string) $row[ $key ], true );
            $row[ $key ] = is_array( $decoded ) ? $decoded : array();
        }
        $row['conditions'] = wp_parse_args( $row['conditions'], array(
            'context' => 'product', 'stock_status' => 'any', 'product_ids' => array(), 'categories' => array(),
            'brands' => array(), 'brand_refs' => array(), 'attributes' => array(), 'post_categories' => array(),
        ) );
        $row['strategy'] = wp_parse_args( $row['strategy'], WSR_Installer::default_strategy() );
        $row['display'] = wp_parse_args( $row['display'], WSR_Installer::default_display() );
        $row['id'] = (int) $row['id'];
        $row['enabled'] = (int) $row['enabled'];
        $row['priority'] = (int) $row['priority'];
        return $row;
    }

    public static function save_rule( $data, $id = 0 ) {
        global $wpdb;
        $now = current_time( 'mysql' );
        $db = array(
            'name'       => sanitize_text_field( $data['name'] ?? 'قانون بدون نام' ),
            'enabled'    => empty( $data['enabled'] ) ? 0 : 1,
            'priority'   => (int) ( $data['priority'] ?? 10 ),
            'conditions' => wp_json_encode( $data['conditions'] ?? array() ),
            'strategy'   => wp_json_encode( $data['strategy'] ?? array() ),
            'display'    => wp_json_encode( $data['display'] ?? array() ),
            'updated_at' => $now,
        );
        if ( $id ) {
            $wpdb->update( self::table(), $db, array( 'id' => $id ) );
            return $id;
        }
        $db['created_at'] = $now;
        $wpdb->insert( self::table(), $db );
        return (int) $wpdb->insert_id;
    }

    public static function delete_rule( $id ) {
        global $wpdb;
        return $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
    }
}
