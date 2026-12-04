<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WSR_Plugin {
    private static $instance;

    public static function instance() {
        if ( ! self::$instance ) { self::$instance = new self(); }
        return self::$instance;
    }

    private function __construct() {
        load_plugin_textdomain( 'woo-smart-recommendation', false, dirname( plugin_basename( WSR_FILE ) ) . '/languages' );
        ( new WSR_Tracker() )->hooks();
        ( new WSR_Frontend() )->hooks();
        if ( is_admin() ) { ( new WSR_Admin() )->hooks(); }
        add_action( 'save_post_product', array( $this, 'product_changed' ), 20, 3 );
        add_action( 'save_post_post', array( $this, 'post_changed' ), 20, 3 );
        add_action( 'created_product_cat', array( $this, 'taxonomy_changed' ) );
        add_action( 'edited_product_cat', array( $this, 'taxonomy_changed' ) );
    }

    public function product_changed( $post_id, $post, $update ) {
        if ( wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
        WSR_Helper::bump_cache();
    }

    public function post_changed( $post_id, $post, $update ) {
        if ( wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
        WSR_Helper::bump_cache();
    }

    public function taxonomy_changed() { WSR_Helper::bump_cache(); }
}
