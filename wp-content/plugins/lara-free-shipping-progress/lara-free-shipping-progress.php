<?php
/**
 * Plugin Name: Lara Free Shipping Progress
 * Description: A compact free-shipping progress bar above the storefront header.
 * Version: 1.2.1
 * Author: Tara Radsafa
 * Requires Plugins: woocommerce
 * Text Domain: lara-free-shipping-progress
 */

defined( 'ABSPATH' ) || exit;

final class Lara_Free_Shipping_Progress {
    const OPTION  = 'lara_fsp_settings';
    const VERSION = '1.2.1';
    const AJAX    = 'lara_fsp_bar';

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
        add_action( 'wp_body_open', array( __CLASS__, 'output_bar' ), 5 );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'cart_fragment' ) );
        add_filter( 'woocommerce_shipping_free_shipping_is_available', array( __CLASS__, 'free_shipping_available' ), 10, 3 );
        add_action( 'wc_ajax_' . self::AJAX, array( __CLASS__, 'ajax_bar' ) );
        add_action( 'admin_notices', array( __CLASS__, 'dependency_notice' ) );
    }

    private static function settings() {
        static $settings = null;
        if ( null === $settings ) {
            $saved    = get_option( self::OPTION, array() );
            $settings = wp_parse_args( is_array( $saved ) ? $saved : array(), array(
                'threshold'  => 3000000,
                'accent'     => '#e65291',
                'background' => '#fff0f6',
            ) );
        }
        return $settings;
    }

    public static function dependency_notice() {
        if ( ! class_exists( 'WooCommerce' ) && current_user_can( 'activate_plugins' ) ) {
            echo '<div class="notice notice-warning"><p>برای نمایش نوار ارسال رایگان لارا، ووکامرس باید فعال باشد.</p></div>';
        }
    }

    public static function admin_menu() {
        add_submenu_page( 'woocommerce', 'نوار ارسال رایگان لارا', 'نوار ارسال رایگان', 'manage_woocommerce', 'lara-free-shipping-progress', array( __CLASS__, 'settings_page' ) );
    }

    public static function register_settings() {
        register_setting( 'lara_fsp_group', self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ) ) );
    }

    public static function sanitize_settings( $input ) {
        $input     = is_array( $input ) ? $input : array();
        $old       = self::settings();
        $threshold = isset( $input['threshold'] ) ? wc_format_decimal( wp_unslash( $input['threshold'] ) ) : $old['threshold'];
        $threshold = is_numeric( $threshold ) && (float) $threshold > 0 ? (float) $threshold : (float) $old['threshold'];
        return array(
            'threshold'  => $threshold,
            'accent'     => sanitize_hex_color( $input['accent'] ?? '' ) ?: $old['accent'],
            'background' => sanitize_hex_color( $input['background'] ?? '' ) ?: $old['background'],
        );
    }

    public static function settings_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
        $settings = self::settings();
        ?>
        <div class="wrap" dir="rtl">
            <h1>نوار ارسال رایگان لارا</h1>
            <p>نوار و شرط ارسال رایگان بر اساس قیمت اصلی (Regular Price) کالاها، پیش از قیمت فروش ویژه و کوپن، محاسبه می‌شوند. مبلغ آستانه را با واحد قیمت‌های ووکامرس وارد کنید. روش «ارسال رایگان» باید در منطقه‌های حمل‌ونقل موردنظر سایت فعال باشد.</p>
            <form method="post" action="options.php">
                <?php settings_fields( 'lara_fsp_group' ); ?>
                <table class="form-table" role="presentation"><tbody>
                    <tr><th scope="row"><label for="lara-fsp-threshold">حداقل خرید برای ارسال رایگان</label></th><td><input id="lara-fsp-threshold" type="number" step="1" min="1" name="<?php echo esc_attr( self::OPTION ); ?>[threshold]" value="<?php echo esc_attr( $settings['threshold'] ); ?>" class="regular-text" /></td></tr>
                    <tr><th scope="row"><label for="lara-fsp-accent">رنگ اصلی</label></th><td><input id="lara-fsp-accent" type="color" name="<?php echo esc_attr( self::OPTION ); ?>[accent]" value="<?php echo esc_attr( $settings['accent'] ); ?>" /></td></tr>
                    <tr><th scope="row"><label for="lara-fsp-background">رنگ زمینه</label></th><td><input id="lara-fsp-background" type="color" name="<?php echo esc_attr( self::OPTION ); ?>[background]" value="<?php echo esc_attr( $settings['background'] ); ?>" /></td></tr>
                </tbody></table>
                <?php submit_button( 'ذخیره تنظیمات' ); ?>
            </form>
        </div>
        <?php
    }

    private static function cart() {
        return ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart : null;
    }

    private static function cart_amount() {
        $cart = self::cart();
        if ( ! $cart || $cart->is_empty() ) { return 0.0; }
        $amount = 0.0;
        foreach ( $cart->get_cart() as $item ) {
            $product = $item['data'] ?? null;
            if ( ! $product instanceof WC_Product ) { continue; }
            $quantity = max( 0, (float) ( $item['quantity'] ?? 0 ) );
            $regular  = $product->get_regular_price();
            $price    = '' !== $regular ? $regular : $product->get_price();
            if ( ! is_numeric( $price ) ) { continue; }
            // Original regular price before sale prices and coupons.
            $amount += (float) $price * $quantity;
        }
        return max( 0, $amount );
    }

    public static function free_shipping_available( $available, $package, $method ) {
        if ( $available ) { return true; }
        // Additionally allow free shipping at the original-price threshold.
        return self::cart_amount() >= (float) self::settings()['threshold'];
    }

    private static function bar_html() {
        $settings  = self::settings();
        $goal      = max( 1, (float) $settings['threshold'] );
        $amount    = self::cart_amount();
        $remaining = max( 0, $goal - $amount );
        $percent   = round( min( 100, max( 0, ( $amount / $goal ) * 100 ) ), 2 );
        $complete  = $remaining < 0.00001;
        $state     = $complete ? 'complete' : ( $amount > 0 ? 'progress' : 'empty' );
        $cart      = self::cart();
        $hash      = ( $cart && ! $cart->is_empty() ) ? $cart->get_cart_hash() : '';
        ob_start();
        ?>
        <div id="lara-free-shipping-bar" class="lara-fsp lara-fsp--<?php echo esc_attr( $state ); ?>" dir="rtl" data-hash="<?php echo esc_attr( $hash ); ?>" style="--lara-fsp-accent:<?php echo esc_attr( $settings['accent'] ); ?>;--lara-fsp-background:<?php echo esc_attr( $settings['background'] ); ?>">
            <div class="lara-fsp__inner">
                <div class="lara-fsp__headline">
                    <span class="lara-fsp__gift" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M4.5 13.5h23v5h-23zM6.5 18.5h19v10h-19zM16 13.5v15M16 13.5c-4.5 0-8.7-1.7-8.7-5.4A3.3 3.3 0 0 1 10.6 4C14 4 16 8.5 16 13.5Zm0 0c4.5 0 8.7-1.7 8.7-5.4A3.3 3.3 0 0 0 21.4 4C18 4 16 8.5 16 13.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <span class="lara-fsp__headline-text"><?php echo $complete ? esc_html( 'ارسال سفارشت رایگان شد!' ) : esc_html( 'ارسال رایگان از ' ) . wp_kses_post( wc_price( $goal ) ); ?></span>
                </div>
                <div class="lara-fsp__progress" role="progressbar" aria-label="پیشرفت تا ارسال رایگان" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( round( $percent ) ); ?>" style="--p:<?php echo esc_attr( $percent ); ?>">
                    <span class="lara-fsp__fill"></span>
                    <span class="lara-fsp__truck" aria-hidden="true"><svg viewBox="0 0 42 32" fill="none"><path d="M3 7.5h22.5v17H3zM25.5 12h7l5.5 6v6.5H25.5zM2 12h-2M5 3H1M22 2h-9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M28 15h4l2.5 3.5H28z" fill="#fff" stroke="currentColor" stroke-width="1.3"/><circle cx="10" cy="25" r="3" fill="#fff" stroke="currentColor" stroke-width="1.8"/><circle cx="31.5" cy="25" r="3" fill="#fff" stroke="currentColor" stroke-width="1.8"/></svg></span>
                </div>
                <div class="lara-fsp__remaining" aria-live="polite">
                    <?php if ( $complete ) : ?>
                        <strong>هورا! هزینهٔ ارسال مهمون لارا</strong>
                    <?php elseif ( $amount > 0 ) : ?>
                        <span class="lara-fsp__remaining-amount"><?php echo wp_kses_post( wc_price( $remaining ) ); ?></span><span class="lara-fsp__remaining-label"> تا ارسال رایگان</span>
                    <?php else : ?>
                        <span>با تکمیل سبدت، ارسالت رو مهمون لارا می‌شی</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
    }

    private static function should_render() {
        return class_exists( 'WooCommerce' ) && ! is_admin() && ! is_feed() && ! is_embed();
    }

    public static function output_bar() {
        if ( ! self::should_render() ) { return; }
        echo self::bar_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /** Piggy-backs on WooCommerce's own add-to-cart response: no extra request. */
    public static function cart_fragment( $fragments ) {
        $fragments['div#lara-free-shipping-bar'] = self::bar_html();
        return $fragments;
    }

    /** Lightweight endpoint: returns only the bar, not the whole mini-cart. */
    public static function ajax_bar() {
        wc_nocache_headers();
        wp_send_json( array( 'html' => self::bar_html() ) );
    }

    private static function asset( $file ) {
        $path = plugin_dir_path( __FILE__ ) . 'assets/' . $file;
        return is_readable( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
    }

    public static function assets() {
        if ( ! self::should_render() ) { return; }
        // Inline tiny assets: no render-blocking CSS request, no extra JS request.
        wp_register_style( 'lara-fsp', false, array(), self::VERSION );
        wp_enqueue_style( 'lara-fsp' );
        wp_add_inline_style( 'lara-fsp', self::asset( 'progress.css' ) );

        wp_register_script( 'lara-fsp', false, array(), self::VERSION, array( 'in_footer' => true ) );
        wp_enqueue_script( 'lara-fsp' );
        wp_add_inline_script( 'lara-fsp', 'window.laraFsp=' . wp_json_encode( array( 'url' => WC_AJAX::get_endpoint( self::AJAX ) ) ) . ';' . self::asset( 'progress.js' ) );
    }
}

add_action( 'plugins_loaded', array( 'Lara_Free_Shipping_Progress', 'init' ) );
