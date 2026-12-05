<?php
defined('ABSPATH') || exit;

$checkout_options = get_option('boom_checkout_options', []);
$default_fields_settings = $checkout_options['fields'] ?? [];
$custom_fields = $checkout_options['custom_fields'] ?? [];
$map_settings = $checkout_options['map'] ?? [];

if (!function_exists('convert_numbers_to_persian')) {
    function convert_numbers_to_persian($string)
    {
        return str_replace(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'], (string) $string);
    }
}

if (!function_exists('gregorian_to_jalali')) {
    function gregorian_to_jalali($gy, $gm, $gd)
    {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $jy = ($gy <= 1600) ? 0 : 979;
        $gy -= ($gy <= 1600) ? 621 : 1600;
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = (365 * $gy) + ((int) (($gy2 + 3) / 4)) - ((int) (($gy2 + 99) / 100)) + ((int) (($gy2 + 399) / 400)) - 80 + $gd + $g_d_m[$gm - 1];
        $jy += 33 * ((int) ($days / 12053));
        $days %= 12053;
        $jy += 4 * ((int) ($days / 1461));
        $days %= 1461;
        $jy += (int) (($days - 1) / 365);
        if ($days > 365) {
            $days = ($days - 1) % 365;
        }
        $jm = ($days < 186) ? 1 + (int) ($days / 31) : 7 + (int) (($days - 186) / 30);
        $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
        return [$jy, $jm, $jd];
    }
}

if (!function_exists('format_jalali_date')) {
    function format_jalali_date($timestamp = null, $format = 'Y/m/d - H:i')
    {
        $months = [1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
        $weekdays = ['Saturday' => 'شنبه', 'Sunday' => 'یکشنبه', 'Monday' => 'دوشنبه', 'Tuesday' => 'سه‌شنبه', 'Wednesday' => 'چهارشنبه', 'Thursday' => 'پنج‌شنبه', 'Friday' => 'جمعه'];
        $dt = new DateTime('@' . ($timestamp ?: time()));
        $dt->setTimezone(function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone(date_default_timezone_get()));
        [$jy, $jm, $jd] = gregorian_to_jalali((int) $dt->format('Y'), (int) $dt->format('n'), (int) $dt->format('j'));
        return str_replace(
            ['Y', 'm', 'd', 'H', 'i', 's', 'M', 'D'],
            [
                convert_numbers_to_persian($jy),
                convert_numbers_to_persian(sprintf('%02d', $jm)),
                convert_numbers_to_persian(sprintf('%02d', $jd)),
                convert_numbers_to_persian($dt->format('H')),
                convert_numbers_to_persian($dt->format('i')),
                convert_numbers_to_persian($dt->format('s')),
                $months[$jm],
                $weekdays[$dt->format('l')],
            ],
            $format
        );
    }
}

$boom_ty_icon = [
    'check'  => '<svg viewBox="0 0 52 52" class="boom-ty-check" aria-hidden="true"><circle cx="26" cy="26" r="24" fill="none"/><path fill="none" d="m15 27 7 7 15-15"/></svg>',
    'clock'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round"/></svg>',
    'cross'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6" stroke-linecap="round"/></svg>',
    'box'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" stroke-linejoin="round"/><path d="m3 8 9 5 9-5M12 13v8"/></svg>',
    'user'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0" stroke-linecap="round"/></svg>',
    'pin'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
    'list'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2.5"/><path d="M8 8h8M8 12h8M8 16h5" stroke-linecap="round"/></svg>',
    'note'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4Z" stroke-linejoin="round"/></svg>',
    'home'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 11 12 4l9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9Z" stroke-linejoin="round"/></svg>',
    'bag'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 8h14l-1 12H6L5 8Z" stroke-linejoin="round"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>',
    'card'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3 10h18M7 15h3" stroke-linecap="round"/></svg>',
    'mail'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6" stroke-linejoin="round"/></svg>',
];
?>

<div class="boom-ty">
<?php if ($order) :
    do_action('woocommerce_before_thankyou', $order->get_id());

    $status = $order->get_status();
    $is_cod = $order->get_payment_method() === 'cod';
    if ($order->has_status('failed')) {
        $state = 'failed';
        $title = 'پرداخت ناموفق بود';
        $subtitle = 'بانک یا درگاه پرداخت تراکنش را تأیید نکرد. می‌توانید دوباره پرداخت کنید.';
    } elseif ($is_cod && !$order->has_status(['completed', 'cancelled', 'refunded'])) {
        $state = 'success';
        $title = 'سفارش شما ثبت شد';
        $subtitle = 'مبلغ سفارش هنگام تحویل پرداخت می‌شود.';
    } elseif ($order->is_paid()) {
        $state = 'success';
        $title = 'پرداخت با موفقیت انجام شد';
        $subtitle = 'سفارش شما ثبت شد و به‌زودی پردازش می‌شود.';
    } elseif ($order->has_status('on-hold')) {
        $state = 'pending';
        $title = 'سفارش شما ثبت شد';
        $subtitle = 'پس از تأیید پرداخت، سفارش پردازش می‌شود.';
    } elseif ($order->needs_payment()) {
        $state = 'pending';
        $title = 'سفارش در انتظار پرداخت است';
        $subtitle = 'پرداخت هنوز کامل نشده است؛ می‌توانید همین حالا پرداخت کنید.';
    } else {
        $state = 'success';
        $title = 'سفارش شما ثبت شد';
        $subtitle = 'وضعیت سفارش: ' . wc_get_order_status_name($status);
    }

    $date = $order->get_date_created();
    $transaction_id = $order->get_transaction_id();
    $theme_opts = get_option('custom_theme_options', []);
    $orders_url = (!empty($theme_opts['custom_urls_enabled']) && $theme_opts['custom_urls_enabled'] === 'yes' && !empty($theme_opts['url_thankyou_orders'])) ? $theme_opts['url_thankyou_orders'] : '/account?tab=orders';
    $billing_email = $order->get_billing_email();
    $real_email = $billing_email && substr($billing_email, -13) !== '@mobile.local';
    $show_email_note = $state !== 'failed' && $real_email;
    ?>

    <section class="boom-card boom-ty-hero is-<?php echo esc_attr($state); ?>">
        <div class="boom-ty-hero__head">
            <div class="boom-ty-hero__icon">
                <?php echo $state === 'success' ? $boom_ty_icon['check'] : ($state === 'failed' ? $boom_ty_icon['cross'] : $boom_ty_icon['clock']); ?>
            </div>
            <div class="boom-ty-hero__text">
                <h1 class="boom-ty-hero__title"><?php echo esc_html($title); ?></h1>
                <p class="boom-ty-hero__sub"><?php echo esc_html($subtitle); ?></p>
            </div>
        </div>

        <dl class="boom-ty-overview">
            <div>
                <dt>شماره سفارش</dt>
                <dd class="is-strong">#<?php echo esc_html(convert_numbers_to_persian($order->get_order_number())); ?></dd>
            </div>
            <?php if ($date) : ?>
            <div>
                <dt>تاریخ</dt>
                <dd><?php echo esc_html(format_jalali_date($date->getTimestamp(), 'd M Y - H:i')); ?></dd>
            </div>
            <?php endif; ?>
            <div>
                <dt>مبلغ کل</dt>
                <dd class="is-strong"><?php echo wp_kses_post($order->get_formatted_order_total()); ?></dd>
            </div>
            <?php if ($order->get_payment_method_title()) : ?>
            <div>
                <dt>روش پرداخت</dt>
                <dd><?php echo esc_html($order->get_payment_method_title()); ?></dd>
            </div>
            <?php endif; ?>
            <?php if ($transaction_id) : ?>
            <div>
                <dt>کد پیگیری</dt>
                <dd class="is-mono"><?php echo esc_html(convert_numbers_to_persian($transaction_id)); ?></dd>
            </div>
            <?php endif; ?>
        </dl>

        <div class="boom-ty-actions">
            <?php if ($state === 'failed' || ($state === 'pending' && $order->needs_payment() && !$order->has_status('on-hold'))) : ?>
                <a class="boom-btn-primary" href="<?php echo esc_url($order->get_checkout_payment_url()); ?>"><?php echo $boom_ty_icon['card']; ?><span>پرداخت دوباره</span></a>
            <?php endif; ?>
            <a class="<?php echo $state === 'success' ? 'boom-btn-primary' : 'boom-btn-ghost'; ?>" href="<?php echo esc_url(home_url($orders_url)); ?>"><?php echo $boom_ty_icon['bag']; ?><span>پیگیری سفارش</span></a>
            <a class="boom-btn-ghost" href="<?php echo esc_url(home_url('/')); ?>"><?php echo $boom_ty_icon['home']; ?><span>بازگشت به فروشگاه</span></a>
        </div>

        <?php if ($show_email_note) : ?>
            <p class="boom-ty-note"><?php echo $boom_ty_icon['mail']; ?><span>جزئیات سفارش به <bdi><?php echo esc_html($billing_email); ?></bdi> فرستاده شد.</span></p>
        <?php endif; ?>
    </section>

    <?php

    remove_action('woocommerce_thankyou', 'woocommerce_order_details_table', 10);
    ob_start();
    do_action('woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id());
    do_action('woocommerce_thankyou', $order->get_id());
    $hooks_html = trim(ob_get_clean());
    if ($hooks_html !== '') {
        echo '<section class="boom-card boom-ty-gateway">' . $hooks_html . '</section>';
    }
    ?>

    <div class="boom-ty-grid">
        <section class="boom-card boom-ty-items">
            <h2 class="boom-card__title"><span class="boom-card__icon"><?php echo $boom_ty_icon['box']; ?></span>محصولات سفارش</h2>

            <?php do_action('woocommerce_order_details_before_order_table', $order); ?>
            <ul class="boom-ty-lines">
                <?php
                do_action('woocommerce_order_details_before_order_table_items', $order);
                foreach ($order->get_items(apply_filters('woocommerce_purchase_order_item_types', 'line_item')) as $item_id => $item) :
                    $product = $item->get_product();
                    if (!apply_filters('woocommerce_order_item_visible', true, $item)) {
                        continue;
                    }
                    $is_visible = $product && $product->is_visible();
                    $permalink = apply_filters('woocommerce_order_item_permalink', $is_visible ? $product->get_permalink($item) : '', $item, $order);
                    $qty = $item->get_quantity();
                    $refunded_qty = $order->get_qty_refunded_for_item($item_id);
                    ?>
                    <li class="boom-ty-line">
                        <span class="boom-ci-thumb"><?php echo $product ? $product->get_image('woocommerce_gallery_thumbnail', ['class' => 'boom-ci-img', 'loading' => 'lazy', 'alt' => '']) : wc_placeholder_img('woocommerce_gallery_thumbnail'); ?></span>
                        <div class="boom-ty-line__body">
                            <p class="boom-ty-line__name"><?php echo wp_kses_post(apply_filters('woocommerce_order_item_name', $permalink ? sprintf('<a href="%s">%s</a>', esc_url($permalink), esc_html($item->get_name())) : esc_html($item->get_name()), $item, $is_visible)); ?></p>
                            <p class="boom-ty-line__qty">
                                <?php
                                $qty_html = $refunded_qty ? '<del>' . esc_html($qty) . '</del> <ins>' . esc_html($qty - ($refunded_qty * -1)) . '</ins>' : esc_html($qty);
                                echo wp_kses_post(apply_filters('woocommerce_order_item_quantity_html', 'تعداد: ' . convert_numbers_to_persian($qty_html), $item));
                                ?>
                            </p>
                            <?php
                            do_action('woocommerce_order_item_meta_start', $item_id, $item, $order, false);
                            wc_display_item_meta($item);
                            do_action('woocommerce_order_item_meta_end', $item_id, $item, $order, false);
                            ?>
                        </div>
                        <div class="boom-ty-line__total"><?php echo wp_kses_post($order->get_formatted_line_subtotal($item)); ?></div>
                    </li>
                <?php endforeach;
                do_action('woocommerce_order_details_after_order_table_items', $order);
                ?>
            </ul>

            <dl class="boom-ty-totals">
                <?php
                $order_totals = $order->get_order_item_totals();
                unset($order_totals['payment_method']);
                foreach ($order_totals as $key => $total) : ?>
                    <div class="is-<?php echo esc_attr($key); ?>">
                        <dt><?php echo esc_html(rtrim(wp_strip_all_tags($total['label']), ':')); ?></dt>
                        <dd><?php echo wp_kses_post($total['value']); ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
            <?php do_action('woocommerce_order_details_after_order_table', $order); ?>

            <?php if ($order->has_downloadable_item() && $order->is_download_permitted()) :
                wc_get_template('order/order-downloads.php', ['downloads' => $order->get_downloadable_items(), 'show_title' => true]);
            endif; ?>
        </section>

        <div class="boom-ty-side">
            <section class="boom-card">
                <h2 class="boom-card__title"><span class="boom-card__icon"><?php echo $boom_ty_icon['user']; ?></span>گیرنده</h2>
                <dl class="boom-ty-kv">
                    <?php
                    $enabled = function ($key, $default = true) use ($default_fields_settings) {
                        return isset($default_fields_settings[$key]['enabled']) ? (bool) $default_fields_settings[$key]['enabled'] : $default;
                    };
                    $label = function ($key, $fallback) use ($default_fields_settings) {
                        return !empty($default_fields_settings[$key]['label']) ? $default_fields_settings[$key]['label'] : $fallback;
                    };
                    $full_name = trim($order->get_formatted_billing_full_name());
                    if (($enabled('billing_first_name') || $enabled('billing_last_name')) && $full_name) : ?>
                        <div><dt>نام</dt><dd><?php echo esc_html($full_name); ?></dd></div>
                    <?php endif;
                    if ($enabled('billing_phone') && $order->get_billing_phone()) : ?>
                        <div><dt><?php echo esc_html($label('billing_phone', 'تلفن')); ?></dt><dd><bdi><?php echo esc_html(convert_numbers_to_persian($order->get_billing_phone())); ?></bdi></dd></div>
                    <?php endif;
                    if ($enabled('billing_email') && $real_email) : ?>
                        <div><dt><?php echo esc_html($label('billing_email', 'ایمیل')); ?></dt><dd><bdi><?php echo esc_html($billing_email); ?></bdi></dd></div>
                    <?php endif;
                    if ($enabled('billing_company', false) && $order->get_billing_company()) : ?>
                        <div><dt><?php echo esc_html($label('billing_company', 'شرکت')); ?></dt><dd><?php echo esc_html($order->get_billing_company()); ?></dd></div>
                    <?php endif; ?>
                </dl>
            </section>

            <?php

            $addr = [
                'state'    => $order->get_shipping_state(),
                'city'     => $order->get_shipping_city(),
                'address1' => $order->get_shipping_address_1(),
                'address2' => $order->get_shipping_address_2(),
                'postcode' => $order->get_shipping_postcode(),
                'country'  => $order->get_shipping_country(),
            ];
            if (!$addr['address1'] && !$addr['city']) {
                $addr = [
                    'state'    => $order->get_billing_state(),
                    'city'     => $order->get_billing_city(),
                    'address1' => $order->get_billing_address_1(),
                    'address2' => $order->get_billing_address_2(),
                    'postcode' => $order->get_billing_postcode(),
                    'country'  => $order->get_billing_country(),
                ];
            }
            $states = $addr['country'] ? WC()->countries->get_states($addr['country']) : [];
            $parts = [];
            if ($enabled('billing_state') && $addr['state']) {
                $parts[] = $states[$addr['state']] ?? $addr['state'];
            }
            if ($enabled('billing_city') && $addr['city']) {
                $parts[] = $addr['city'];
            }
            if ($enabled('billing_address_1') && $addr['address1']) {
                $parts[] = $addr['address1'];
            }
            if ($addr['address2']) {
                $parts[] = $addr['address2'];
            }
            $location_lat = $order->get_meta('_boom_location_lat');
            $location_lng = $order->get_meta('_boom_location_lng');
            if ($parts || $location_lat) : ?>
            <section class="boom-card">
                <h2 class="boom-card__title"><span class="boom-card__icon"><?php echo $boom_ty_icon['pin']; ?></span>نشانی تحویل</h2>
                <?php if ($parts) : ?>
                    <p class="boom-ty-address"><?php echo esc_html(implode('، ', $parts)); ?></p>
                <?php endif; ?>
                <?php if ($enabled('billing_postcode') && $addr['postcode']) : ?>
                    <p class="boom-ty-address__meta"><?php echo esc_html($label('billing_postcode', 'کد پستی')); ?>: <bdi><?php echo esc_html(convert_numbers_to_persian($addr['postcode'])); ?></bdi></p>
                <?php endif; ?>
                <?php $shipping_method = $order->get_shipping_method(); if ($shipping_method) : ?>
                    <p class="boom-ty-address__meta">روش ارسال: <?php echo esc_html($shipping_method); ?></p>
                <?php endif; ?>
                <?php if ($location_lat && $location_lng) :
                    $map_provider = $map_settings['provider'] ?? 'leaflet'; ?>
                    <div id="thankyou-map" class="boom-ty-map" role="img" aria-label="موقعیت روی نقشه"></div>
                    <script>
                        window.boomThankyouConfig = <?php echo wp_json_encode([
                            'hasMap'      => true,
                            'lat'         => (float) $location_lat,
                            'lng'         => (float) $location_lng,
                            'mapProvider' => $map_provider,
                            'mapApiKey'   => $map_provider === 'neshan' ? (string) ($map_settings['api_key'] ?? '') : '',
                        ]); ?>;
                    </script>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php
            $custom_rows = [];
            foreach ((array) $custom_fields as $field) {
                if (empty($field['enabled']) || empty($field['key'])) {
                    continue;
                }
                $field_key = 'boom_custom_' . sanitize_key($field['key']);
                $value = $order->get_meta('_' . $field_key);
                if ($value === '' || $value === null) {
                    continue;
                }
                if (($field['type'] ?? 'text') === 'checkbox') {
                    $value = ($value === '1' || $value === 'yes') ? 'بله' : 'خیر';
                }
                $custom_rows[] = [$order->get_meta('_' . $field_key . '_label') ?: ($field['label'] ?? $field['key']), $value];
            }
            if ($custom_rows) : ?>
            <section class="boom-card">
                <h2 class="boom-card__title"><span class="boom-card__icon"><?php echo $boom_ty_icon['list']; ?></span>اطلاعات تکمیلی</h2>
                <dl class="boom-ty-kv">
                    <?php foreach ($custom_rows as [$row_label, $row_value]) : ?>
                        <div><dt><?php echo esc_html($row_label); ?></dt><dd><?php echo esc_html($row_value); ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>
            <?php endif; ?>

            <?php if ($order->get_customer_note()) : ?>
            <section class="boom-card">
                <h2 class="boom-card__title"><span class="boom-card__icon"><?php echo $boom_ty_icon['note']; ?></span>یادداشت سفارش</h2>
                <p class="boom-ty-address"><?php echo wp_kses_post(nl2br(wptexturize($order->get_customer_note()))); ?></p>
            </section>
            <?php endif; ?>
        </div>
    </div>

<?php else : ?>

    <section class="boom-card boom-ty-hero is-failed">
        <div class="boom-ty-hero__head">
            <div class="boom-ty-hero__icon"><?php echo $boom_ty_icon['cross']; ?></div>
            <div class="boom-ty-hero__text">
                <h1 class="boom-ty-hero__title">سفارش پیدا نشد</h1>
                <p class="boom-ty-hero__sub">نشانی این صفحه کامل نیست یا سفارش به حساب دیگری تعلق دارد. سفارش‌هایتان را از پنل کاربری ببینید.</p>
            </div>
        </div>
        <div class="boom-ty-actions">
            <a class="boom-btn-primary" href="<?php echo esc_url(home_url('/account?tab=orders')); ?>"><?php echo $boom_ty_icon['bag']; ?><span>سفارش‌های من</span></a>
            <a class="boom-btn-ghost" href="<?php echo esc_url(home_url('/')); ?>"><?php echo $boom_ty_icon['home']; ?><span>بازگشت به فروشگاه</span></a>
        </div>
    </section>

<?php endif; ?>
</div>

<script>
    ['cartPolaris', 'itemsCart'].forEach(function (name) {
        document.cookie = name + '=; Path=/; Expires=Thu, 01 Jan 1970 00:00:01 GMT;';
    });
</script>
