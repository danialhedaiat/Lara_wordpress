<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WSR_Frontend {
    private $engine;
    private $rendered_product = false;
    private $rendered_post = false;

    public function __construct() { $this->engine = new WSR_Recommendation_Engine(); }

    public function hooks() {
        add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'woocommerce_after_single_product_summary', array( $this, 'after_summary_15' ), 15 );
        add_action( 'woocommerce_after_single_product_summary', array( $this, 'after_summary_19' ), 19 );
        add_action( 'woocommerce_after_single_product_summary', array( $this, 'after_summary_20' ), 20 );
        add_action( 'woocommerce_after_single_product_summary', array( $this, 'after_summary_25' ), 25 );
        add_action( 'wp', array( $this, 'prepare_replace_related' ), 20 );
        add_filter( 'the_content', array( $this, 'append_to_post_content' ), 30 );
    }

    public function assets() {
        if ( ! is_product() && ! is_singular( 'post' ) ) { return; }
        wp_enqueue_style( 'wsr-frontend', WSR_URL . 'assets/css/frontend.css', array(), WSR_VERSION );
        wp_enqueue_script( 'wsr-frontend', WSR_URL . 'assets/js/frontend.js', array(), WSR_VERSION, true );
    }

    public function after_summary_15() { $this->maybe_render_product( 'after_summary' ); }
    public function after_summary_19() { $this->maybe_render_product( 'before_related' ); }
    public function after_summary_20() { $this->maybe_render_product( 'replace_related' ); }
    public function after_summary_25() { $this->maybe_render_product( 'after_tabs' ); }

    public function prepare_replace_related() {
        if ( ! is_product() ) { return; }
        $id = get_queried_object_id();
        $product = $id ? wc_get_product( $id ) : null;
        if ( ! $product ) { return; }
        $rule = ( new WSR_Rule_Engine() )->matched_rule_for_product( $product );
        if ( $rule && ( $rule['display']['placement'] ?? '' ) === 'replace_related' ) {
            remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
        }
    }

    private function maybe_render_product( $placement ) {
        if ( $this->rendered_product ) { return; }
        global $product;
        if ( ! $product instanceof WC_Product ) { return; }
        $result = $this->engine->recommend( $product );
        if ( empty( $result['rule'] ) || empty( $result['items'] ) ) { return; }
        $display = wp_parse_args( $result['rule']['display'], WSR_Installer::default_display() );
        if ( ( $display['placement'] ?? 'before_related' ) !== $placement ) { return; }
        $this->rendered_product = true;
        echo $this->render_markup( 'product-' . $product->get_id(), $result['items'], $display ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public function append_to_post_content( $content ) {
        if ( $this->rendered_post || is_admin() || is_feed() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
        $post = get_post();
        if ( ! $post instanceof WP_Post ) { return $content; }
        $result = $this->engine->recommend_for_post( $post );
        if ( empty( $result['rule'] ) || empty( $result['items'] ) ) { return $content; }
        $this->rendered_post = true;
        $display = wp_parse_args( $result['rule']['display'], WSR_Installer::default_display() );
        return $content . $this->render_markup( 'post-' . $post->ID, $result['items'], $display );
    }

    private function render_markup( $source_key, array $items, array $d ) {
        $d = wp_parse_args( $d, WSR_Installer::default_display() );
        $uid = 'wsr-' . sanitize_html_class( $source_key ) . '-' . wp_rand( 100, 999 );
        $ratio = in_array( $d['image_ratio'] ?? '1/1', array( '1/1', '4/5', '3/4', '16/9' ), true ) ? $d['image_ratio'] : '1/1';
        $fit = in_array( $d['image_fit'] ?? 'contain', array( 'contain', 'cover' ), true ) ? $d['image_fit'] : 'contain';
        $badge_pos = in_array( $d['badge_position'] ?? 'right', array( 'right', 'left' ), true ) ? $d['badge_position'] : 'right';
        $style = sprintf(
            '--wsr-accent:%s;--wsr-bg:%s;--wsr-radius:%dpx;--wsr-btn-radius:%dpx;--wsr-gap:%dpx;--wsr-desktop:%d;--wsr-tablet:%d;--wsr-mobile:%d;--wsr-ratio:%s;--wsr-image-fit:%s;--wsr-badge-bg:%s;--wsr-badge-text:%s;--wsr-stock-bg:%s;--wsr-stock-text:%s;--wsr-price:%s;--wsr-border:%s;',
            esc_attr( WSR_Helper::sanitize_css_color( $d['accent'], '#111111' ) ),
            esc_attr( WSR_Helper::sanitize_css_color( $d['background'], '#ffffff' ) ),
            absint( $d['card_radius'] ), absint( $d['button_radius'] ), absint( $d['gap'] ),
            max( 1, min( 10, absint( $d['desktop'] ) ) ), max( 1, min( 6, absint( $d['tablet'] ) ) ), max( 1, min( 3, absint( $d['mobile'] ) ) ),
            esc_attr( $ratio ), esc_attr( $fit ),
            esc_attr( WSR_Helper::sanitize_css_color( $d['badge_bg'], '#f38bb3' ) ),
            esc_attr( WSR_Helper::sanitize_css_color( $d['badge_text'], '#ffffff' ) ),
            esc_attr( WSR_Helper::sanitize_css_color( $d['stock_badge_bg'], '#ffffff' ) ),
            esc_attr( WSR_Helper::sanitize_css_color( $d['stock_badge_text'], '#1f2937' ) ),
            esc_attr( WSR_Helper::sanitize_css_color( $d['price_color'], '#ff5f8f' ) ),
            esc_attr( WSR_Helper::sanitize_css_color( $d['border_color'], '#ececec' ) )
        );

        $layout = in_array( $d['layout'], array( 'carousel', 'grid' ), true ) ? $d['layout'] : 'carousel';
        $card_style = in_array( $d['card_style'], array( 'clean', 'minimal', 'soft' ), true ) ? $d['card_style'] : 'minimal';
        ob_start();
        echo '<section id="' . esc_attr( $uid ) . '" class="wsr-wrap wsr-layout-' . esc_attr( $layout ) . ' wsr-style-' . esc_attr( $card_style ) . ' wsr-badge-' . esc_attr( $badge_pos ) . '" style="' . esc_attr( $style ) . '" data-autoplay="' . esc_attr( ! empty( $d['autoplay'] ) ? absint( $d['autoplay_speed'] ) : 0 ) . '" data-loop="' . esc_attr( ! empty( $d['loop'] ) ? 1 : 0 ) . '">';
        echo '<div class="wsr-head"><div><h2>' . esc_html( $d['title'] ) . '</h2>';
        if ( ! empty( $d['message'] ) ) { echo '<p>' . esc_html( $d['message'] ) . '</p>'; }
        echo '</div>';
        if ( 'carousel' === $layout && count( $items ) > max( 1, absint( $d['desktop'] ) ) ) {
            echo '<div class="wsr-nav"><button type="button" class="wsr-prev" aria-label="قبلی">‹</button><button type="button" class="wsr-next" aria-label="بعدی">›</button></div>';
        }
        echo '</div><div class="wsr-track">';
        foreach ( $items as $item ) { $this->card( absint( $item['id'] ), $d ); }
        echo '</div></section>';
        if ( ! empty( $d['custom_css'] ) ) {
            $css = wp_strip_all_tags( $d['custom_css'] );
            $css = str_replace( array( '<', '>' ), '', $css );
            echo '<style>#' . esc_attr( $uid ) . '{' . $css . '}</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        return ob_get_clean();
    }

    private function card( $id, array $d ) {
        $p = wc_get_product( $id );
        if ( ! $p ) { return; }
        $url = get_permalink( $id );
        echo '<article class="wsr-card">';
        $settings = WSR_Helper::settings();
        $img_attrs = empty( $settings['lazy_load'] ) ? array() : array( 'loading' => 'lazy' );
        echo '<div class="wsr-media"><a class="wsr-image" href="' . esc_url( $url ) . '">' . wp_kses_post( $p->get_image( 'woocommerce_thumbnail', $img_attrs ) ) . '</a>';

        if ( ! empty( $d['show_discount'] ) && $p->is_on_sale() ) {
            $reg = (float) $p->get_regular_price(); $sale = (float) $p->get_sale_price();
            if ( $reg > 0 && $sale > 0 ) { echo '<span class="wsr-discount">-' . esc_html( round( ( ( $reg - $sale ) / $reg ) * 100 ) ) . '%</span>'; }
        }
        if ( ! empty( $d['show_stock'] ) ) {
            $stock_text = $p->is_in_stock() ? ( $p->managing_stock() && $p->get_stock_quantity() !== null && $p->get_stock_quantity() <= wc_get_low_stock_amount( $p ) ? 'موجودی محدود' : 'موجود' ) : 'اتمام موجودی';
            echo '<span class="wsr-stock-badge">' . esc_html( $stock_text ) . '</span>';
        }
        echo '</div><div class="wsr-body">';

        if ( ! empty( $d['show_brand'] ) ) {
            $terms = WSR_Helper::product_brand_names( $id );
            if ( $terms ) { echo '<div class="wsr-brand">' . esc_html( implode( '، ', array_slice( $terms, 0, 1 ) ) ) . '</div>'; }
        }
        echo '<h3><a href="' . esc_url( $url ) . '">' . esc_html( $p->get_name() ) . '</a></h3>';
        if ( ! empty( $d['show_rating'] ) && wc_review_ratings_enabled() ) {
            echo '<div class="wsr-rating">' . wp_kses_post( wc_get_rating_html( $p->get_average_rating(), $p->get_rating_count() ) ) . '</div>';
        }
        echo '<div class="wsr-price">' . wp_kses_post( $p->get_price_html() ) . '</div>';

        if ( ! empty( $d['show_button'] ) ) {
            if ( $p->is_purchasable() && $p->is_in_stock() && $p->is_type( 'simple' ) ) {
                echo '<a href="' . esc_url( $p->add_to_cart_url() ) . '" data-quantity="1" data-product_id="' . esc_attr( $id ) . '" class="button wsr-button add_to_cart_button ajax_add_to_cart">' . esc_html( $d['button_text'] ) . '</a>';
            } else {
                echo '<a href="' . esc_url( $url ) . '" class="button wsr-button">مشاهده محصول</a>';
            }
        }
        echo '</div></article>';
    }
}
