<?php
defined('ABSPATH') || exit;

$totals = $order->get_order_item_totals();
unset($totals['payment_method']);
?>
<form id="order_review" method="post" class="boom-co boom-pay">
    <div class="boom-co-grid">
        <div class="boom-co-stack">
            <section class="boom-card">
                <div class="boom-card__head">
                    <span class="boom-card__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3 10h18M7 15h3" stroke-linecap="round"/></svg></span>
                    <div>
                        <h2 class="boom-card__title">پرداخت سفارش #<?php echo esc_html($order->get_order_number()); ?></h2>
                        <p class="boom-card__sub">روش پرداخت را انتخاب کنید و سفارش را پرداخت کنید.</p>
                    </div>
                </div>

                <?php do_action('woocommerce_pay_order_before_payment'); ?>

                <div id="payment" class="woocommerce-checkout-payment">
                    <?php if ($order->needs_payment()) : ?>
                        <ul class="wc_payment_methods payment_methods methods">
                            <?php
                            if (!empty($available_gateways)) {
                                foreach ($available_gateways as $gateway) {
                                    wc_get_template('checkout/payment-method.php', ['gateway' => $gateway]);
                                }
                            } else {
                                echo '<li class="woocommerce-notice woocommerce-notice--info woocommerce-info">' . apply_filters('woocommerce_no_available_payment_methods_message', esc_html__('Sorry, it seems that there are no available payment methods. Please contact us if you require assistance.', 'woocommerce')) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            }
                            ?>
                        </ul>
                    <?php endif; ?>

                    <div class="form-row place-order">
                        <input type="hidden" name="woocommerce_pay" value="1" />

                        <?php wc_get_template('checkout/terms.php'); ?>

                        <?php do_action('woocommerce_pay_order_before_submit'); ?>

                        <?php if ($order->needs_payment()) : ?>
                            <button type="submit" class="button alt<?php echo esc_attr(wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : ''); ?>" id="place_order" value="<?php echo esc_attr($order_button_text); ?>" data-value="<?php echo esc_attr($order_button_text); ?>"><?php echo esc_html($order_button_text); ?></button>
                        <?php endif; ?>

                        <?php do_action('woocommerce_pay_order_after_submit'); ?>

                        <?php wp_nonce_field('woocommerce-pay', 'woocommerce-pay-nonce'); ?>
                    </div>
                </div>

                <?php do_action('woocommerce_pay_order_after_payment'); ?>
            </section>
        </div>

        <aside class="boom-co-side-col">
            <div class="boom-co-sticky">
                <section class="boom-card">
                    <h2 class="boom-card__title boom-pay__title">خلاصه‌ی سفارش</h2>
                    <ul class="boom-ty-lines">
                        <?php foreach ($order->get_items() as $item_id => $item) :
                            if (!apply_filters('woocommerce_order_item_visible', true, $item)) {
                                continue;
                            }
                            $product = $item->get_product(); ?>
                            <li class="boom-ty-line <?php echo esc_attr(apply_filters('woocommerce_order_item_class', 'order_item', $item, $order)); ?>">
                                <span class="boom-ci-thumb"><?php echo $product ? $product->get_image('woocommerce_gallery_thumbnail', ['class' => 'boom-ci-img', 'loading' => 'lazy', 'alt' => '']) : wc_placeholder_img('woocommerce_gallery_thumbnail'); ?></span>
                                <div class="boom-ty-line__body">
                                    <p class="boom-ty-line__name"><?php echo wp_kses_post(apply_filters('woocommerce_order_item_name', $item->get_name(), $item, false)); ?></p>
                                    <p class="boom-ty-line__qty"><?php echo apply_filters('woocommerce_order_item_quantity_html', 'تعداد: ' . esc_html($item->get_quantity()), $item); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
                                    <?php
                                    do_action('woocommerce_order_item_meta_start', $item_id, $item, $order, false);
                                    wc_display_item_meta($item);
                                    do_action('woocommerce_order_item_meta_end', $item_id, $item, $order, false);
                                    ?>
                                </div>
                                <div class="boom-ty-line__total"><?php echo wp_kses_post($order->get_formatted_line_subtotal($item)); ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($totals) : ?>
                        <dl class="boom-ty-totals">
                            <?php foreach ($totals as $key => $total) : ?>
                                <div class="is-<?php echo esc_attr($key); ?>">
                                    <dt><?php echo esc_html(rtrim(wp_strip_all_tags($total['label']), ':')); ?></dt>
                                    <dd><?php echo wp_kses_post($total['value']); ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php endif; ?>
                </section>
            </div>
        </aside>
    </div>
</form>
