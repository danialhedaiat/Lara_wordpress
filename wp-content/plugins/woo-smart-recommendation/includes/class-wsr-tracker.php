<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WSR_Tracker {
    public function hooks() {
        add_action( 'template_redirect', array( $this, 'track' ), 20 );
        add_action( 'wsr_record_pairs', array( $this, 'record_pairs' ), 10, 2 );
    }

    public function track() {
        $settings = WSR_Helper::settings();
        if ( ( empty( $settings['history_enabled'] ) && empty( $settings['crowd_enabled'] ) ) || ! is_product() ) { return; }
        global $post;
        if ( ! $post ) { return; }
        $id = absint( $post->ID );
        $ids = array();
        $cookie = '';
        if ( ! empty( $_COOKIE['wsr_recent_viewed'] ) ) { $cookie = sanitize_text_field( wp_unslash( $_COOKIE['wsr_recent_viewed'] ) ); }
        elseif ( ! empty( $_COOKIE['tsr_recent_viewed'] ) ) { $cookie = sanitize_text_field( wp_unslash( $_COOKIE['tsr_recent_viewed'] ) ); }
        if ( $cookie ) { $ids = WSR_Helper::array_ints( explode( ',', $cookie ) ); }

        $previous = array_values( array_diff( $ids, array( $id ) ) );
        if ( ! empty( $settings['crowd_enabled'] ) && $previous ) {
            $window = max( 1, min( 10, absint( $settings['crowd_window'] ?? 3 ) ) );
            $pair_ids = array_slice( $previous, 0, $window );
            if ( function_exists( 'as_enqueue_async_action' ) && ( ! class_exists( 'Action_Scheduler' ) || Action_Scheduler::is_initialized() ) ) {
                as_enqueue_async_action( 'wsr_record_pairs', array( $id, $pair_ids ), 'woo-smart-recommendation', false, 10 );
            } else {
                wp_schedule_single_event( time() + 5, 'wsr_record_pairs', array( $id, $pair_ids ) );
            }
        }

        $ids = $previous;
        array_unshift( $ids, $id );
        $ids = array_slice( $ids, 0, max( 1, min( 30, absint( $settings['history_limit'] ) ) ) );
        $value = implode( ',', $ids );
        wc_setcookie( 'wsr_recent_viewed', $value, time() + MONTH_IN_SECONDS, is_ssl(), true );
        $_COOKIE['wsr_recent_viewed'] = $value;
    }

    public function record_pairs( $product_id, $previous_ids ) {
        global $wpdb;
        $product_id = absint( $product_id );
        $previous_ids = WSR_Helper::array_ints( $previous_ids );
        if ( ! $product_id || ! $previous_ids ) { return; }
        $table = $wpdb->prefix . 'wsr_pairs';
        $now = current_time( 'mysql' );
        foreach ( $previous_ids as $related_id ) {
            if ( ! $related_id || $related_id === $product_id ) { continue; }
            $sql = $wpdb->prepare(
                "INSERT INTO {$table} (product_id, related_id, views, updated_at) VALUES (%d,%d,1,%s)
                 ON DUPLICATE KEY UPDATE views = views + 1, updated_at = VALUES(updated_at)",
                $product_id, $related_id, $now
            );
            $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $reverse = $wpdb->prepare(
                "INSERT INTO {$table} (product_id, related_id, views, updated_at) VALUES (%d,%d,1,%s)
                 ON DUPLICATE KEY UPDATE views = views + 1, updated_at = VALUES(updated_at)",
                $related_id, $product_id, $now
            );
            $wpdb->query( $reverse ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        }
    }
}
