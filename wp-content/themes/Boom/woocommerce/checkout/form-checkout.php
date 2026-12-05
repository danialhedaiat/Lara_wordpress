<?php
defined('ABSPATH') || exit;

do_action('woocommerce_before_checkout_form', $checkout);

if (!$checkout->is_registration_enabled() && $checkout->is_registration_required() && !is_user_logged_in()) {
    echo '<div class="boom-card boom-co-note">' . esc_html(apply_filters('woocommerce_checkout_must_be_logged_in_message', __('You must be logged in to checkout.', 'woocommerce'))) . '</div>';
    return;
}

$checkout_options        = get_option('boom_checkout_options', []);
$texts                   = $checkout_options['texts'] ?? [];
$map_settings            = $checkout_options['map'] ?? [];
$default_fields_settings = $checkout_options['fields'] ?? [];
$boom_custom_fields      = $checkout_options['custom_fields'] ?? [];

$address_popup_title       = $texts['address_popup_title'] ?? 'انتخاب آدرس';
$select_address_btn        = $texts['select_address_btn'] ?? 'انتخاب از آدرس‌های ذخیره شده';
$add_new_address_btn       = $texts['add_new_address_btn'] ?? '+ افزودن آدرس جدید';
$billing_title             = $texts['billing_title'] ?? 'اطلاعات پرداخت';
$order_title               = $texts['order_title'] ?? 'سفارش شما';
$select_on_map_btn         = $texts['select_on_map_btn'] ?? 'انتخاب روی نقشه';
$change_address_btn        = $texts['change_address_btn'] ?? 'تغییر آدرس';
$guest_login_prompt        = $texts['guest_login_prompt'] ?? 'برای ذخیره آدرس وارد شوید';
$address_title_label       = $texts['address_title_label'] ?? 'عنوان آدرس';
$address_title_placeholder = $texts['address_title_placeholder'] ?? 'مثال: خانه، محل کار';

$map_enabled  = !empty($map_settings['enabled']);
$is_logged_in = is_user_logged_in();

$boom_field_defaults = [
    'first_name' => ['billing_first_name', 'نام', true],
    'last_name'  => ['billing_last_name', 'نام خانوادگی', true],
    'company'    => ['billing_company', 'نام شرکت', false],
    'email'      => ['billing_email', 'ایمیل', false],
    'state'      => ['billing_state', 'استان', true],
    'city'       => ['billing_city', 'شهر', true],
    'address'    => ['billing_address_1', 'آدرس', true],
    'postcode'   => ['billing_postcode', 'کد پستی', true],
    'phone'      => ['billing_phone', 'شماره تماس', true],
];
$boom_billing_fields = (array) $checkout->get_checkout_fields('billing');
$field_labels = $enabled_fields = $required_fields = [];
foreach ($boom_field_defaults as $k => [$wc_key, $label, $on]) {
    $s                   = $default_fields_settings[$wc_key] ?? [];
    $field_labels[$k]    = !empty($s['label']) ? $s['label'] : $label;
    $enabled_fields[$k]  = isset($s['enabled']) ? (bool) $s['enabled'] : $on;
    $required_fields[$k] = isset($boom_billing_fields[$wc_key]) ? !empty($boom_billing_fields[$wc_key]['required']) : !empty($s['required']);
}

$enabled_custom = array_values(array_filter((array) $boom_custom_fields, function ($cf) {
    return !empty($cf['enabled']) && !empty($cf['key']) && !empty($cf['label']);
}));

$boom_render_custom_field = function (array $cf, $mode) {
    $key         = (string) $cf['key'];
    $type        = $cf['type'] ?? 'text';
    $required    = !empty($cf['required']);
    $placeholder = $cf['placeholder'] ?? '';
    $options     = array_filter(array_map('trim', explode('|', (string) ($cf['options'] ?? ''))), 'strlen');
    if ($mode === 'checkout') {
        $id    = 'boom_custom_' . sanitize_key($key);
        $attrs = 'name="' . esc_attr($id) . '" id="' . esc_attr($id) . '"';
        $extra = '';
        $radio_name = $id;
    } else {
        $id    = 'new-address-custom-' . $key;
        $attrs = 'id="' . esc_attr($id) . '" data-field-name="' . esc_attr($key) . '"';
        $extra = ' boom-custom-field-input';
        $radio_name = $id;
    }
    $req = $required ? ' required' : '';
    $mark = $required ? ' <span class="boom-req">*</span>' : '';

    echo '<div class="boom-field' . ($type === 'checkbox' ? ' boom-field--check' : '') . '">';
    if ($type !== 'checkbox') {
        echo '<label class="boom-label"' . ($type !== 'radio' ? ' for="' . esc_attr($id) . '"' : '') . '>' . esc_html($cf['label']) . $mark . '</label>';
    }
    switch ($type) {
        case 'textarea':
            echo '<textarea ' . $attrs . ' rows="3" class="boom-input' . $extra . '" placeholder="' . esc_attr($placeholder) . '"' . $req . '></textarea>';
            break;
        case 'number':
            echo '<input type="number" ' . $attrs . ' class="boom-input' . $extra . '" placeholder="' . esc_attr($placeholder) . '"'
                . (isset($cf['min']) && $cf['min'] !== '' ? ' min="' . esc_attr($cf['min']) . '"' : '')
                . (isset($cf['max']) && $cf['max'] !== '' ? ' max="' . esc_attr($cf['max']) . '"' : '') . $req . ' dir="ltr">';
            break;
        case 'email':
        case 'tel':
            echo '<input type="' . $type . '" ' . $attrs . ' class="boom-input' . $extra . '" placeholder="' . esc_attr($placeholder) . '"' . $req . ' dir="ltr">';
            break;
        case 'date':
            echo '<input type="text" ' . $attrs . ' class="boom-input boom-persian-date' . $extra . '" placeholder="انتخاب تاریخ"' . ($mode === 'address' ? ' readonly' : '') . $req . '>';
            break;
        case 'time':
            echo '<input type="time" ' . $attrs . ' class="boom-input' . $extra . '"'
                . (!empty($cf['min_time']) ? ' min="' . esc_attr($cf['min_time']) . '"' : '')
                . (!empty($cf['max_time']) ? ' max="' . esc_attr($cf['max_time']) . '"' : '') . $req . ' dir="ltr">';
            break;
        case 'select':
            if ($options) {
                echo '<select ' . $attrs . ' class="boom-input' . $extra . '"' . $req . '><option value="">انتخاب کنید…</option>';
                foreach ($options as $opt) {
                    echo '<option value="' . esc_attr($opt) . '">' . esc_html($opt) . '</option>';
                }
                echo '</select>';
            }
            break;
        case 'radio':
            if ($options) {
                echo '<div class="boom-choices">';
                foreach (array_values($options) as $i => $opt) {
                    echo '<label class="boom-choice"><input type="radio" name="' . esc_attr($radio_name) . '" value="' . esc_attr($opt) . '"'
                        . ($mode === 'address' ? ' class="boom-custom-field-input" data-field-name="' . esc_attr($key) . '"' : '')
                        . ($required && $i === 0 ? ' required' : '') . '><span>' . esc_html($opt) . '</span></label>';
                }
                echo '</div>';
            }
            break;
        case 'checkbox':
            echo '<label class="boom-check"><input type="checkbox" ' . $attrs . ' value="1" class="boom-checkbox' . $extra . '"' . $req . '><span>'
                . esc_html(!empty($cf['checkbox_text']) ? $cf['checkbox_text'] : $cf['label']) . $mark . '</span></label>';
            break;
        default:
            echo '<input type="text" ' . $attrs . ' class="boom-input' . $extra . '" placeholder="' . esc_attr($placeholder) . '"' . $req . '>';
    }
    echo '</div>';
};

$boom_icon = [
    'user'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>',
    'pin'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
    'list'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>',
    'note'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/></svg>',
    'map'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 4 3 6.5v13L9 17l6 2.5 6-2.5V4l-6 2.5L9 4z"/><path d="M9 4v13M15 6.5v13"/></svg>',
    'bag'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>',
    'login' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M15 3h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-3"/><path d="M10 17l5-5-5-5M15 12H4"/></svg>',
    'close' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6 6 18"/></svg>',
    'plus'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>',
    'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M5 12l5 5L20 7"/></svg>',
];
?>

<form name="checkout" method="post" class="checkout woocommerce-checkout boom-co" action="<?php echo esc_url(wc_get_checkout_url()); ?>" enctype="multipart/form-data" aria-label="پرداخت" novalidate>

    <div class="boom-co-grid">
        <div class="boom-co-main-col">
            <?php if ($checkout->get_checkout_fields()) : ?>

                <?php do_action('woocommerce_checkout_before_customer_details'); ?>

                <div id="customer_details" class="boom-co-stack">

                    <section class="boom-card">
                        <header class="boom-card__head">
                            <span class="boom-card__icon"><?php echo $boom_icon['user']; ?></span>
                            <div>
                                <h2 class="boom-card__title"><?php echo esc_html($billing_title); ?></h2>
                                <p class="boom-card__sub">سفارش به این نشانی و با این مشخصات ارسال می‌شود.</p>
                            </div>
                        </header>

                        <?php if ($is_logged_in) : ?>
                            <div id="boom-address-preview" class="hidden">
                                <div class="boom-address-preview">
                                    <span class="boom-address-preview__icon"><?php echo $boom_icon['pin']; ?></span>
                                    <div class="boom-address-preview__body">
                                        <div class="boom-address-preview__top">
                                            <span id="boom-preview-title" class="boom-address-preview__title"></span>
                                            <button type="button" id="boom-change-address-btn" class="boom-link-btn"><?php echo esc_html($change_address_btn); ?></button>
                                        </div>
                                        <div id="boom-preview-details" class="boom-address-preview__details"></div>
                                    </div>
                                </div>
                            </div>

                            <div id="boom-select-address-container">
                                <button type="button" id="boom-select-address-btn" class="boom-dashed-btn">
                                    <?php echo $boom_icon['pin']; ?>
                                    <span><?php echo esc_html($select_address_btn); ?></span>
                                </button>
                            </div>

                            <div id="boom-billing-fields-wrapper" class="boom-co-fields">
                                <?php do_action('woocommerce_checkout_billing'); ?>
                            </div>
                        <?php else : ?>
                            <a href="<?php echo esc_url(home_url('/sign?redirect=' . rawurlencode(wp_make_link_relative(wc_get_checkout_url())))); ?>" class="boom-login-banner">
                                <span class="boom-login-banner__icon"><?php echo $boom_icon['login']; ?></span>
                                <span class="boom-login-banner__text">
                                    <strong>حساب کاربری دارید؟</strong>
                                    <span><?php echo esc_html($guest_login_prompt); ?></span>
                                </span>
                                <span class="boom-login-banner__cta">ورود</span>
                            </a>
                            <div class="boom-co-fields">
                                <?php do_action('woocommerce_checkout_billing'); ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <?php if ($enabled_custom) : ?>
                        <section class="boom-card boom-custom-fields-section">
                            <header class="boom-card__head">
                                <span class="boom-card__icon"><?php echo $boom_icon['list']; ?></span>
                                <div>
                                    <h2 class="boom-card__title">اطلاعات تکمیلی</h2>
                                </div>
                            </header>
                            <div class="boom-co-form-grid">
                                <?php foreach ($enabled_custom as $cf) {
                                    echo '<div class="boom-custom-field-wrapper' . (in_array($cf['type'] ?? 'text', ['textarea', 'radio', 'checkbox'], true) ? ' is-wide' : '') . '">';
                                    $boom_render_custom_field($cf, 'checkout');
                                    echo '</div>';
                                } ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <?php if ($map_enabled) : ?>
                        <section class="boom-card boom-map-section">
                            <header class="boom-card__head">
                                <span class="boom-card__icon"><?php echo $boom_icon['map']; ?></span>
                                <div>
                                    <h2 class="boom-card__title">موقعیت روی نقشه</h2>
                                    <p class="boom-card__sub">پیک دقیق‌تر به نشانی شما می‌رسد.</p>
                                </div>
                            </header>
                            <div id="boom-map-select-container">
                                <button type="button" id="boom-open-map-btn" class="boom-dashed-btn">
                                    <?php echo $boom_icon['map']; ?>
                                    <span><?php echo esc_html($select_on_map_btn); ?></span>
                                </button>
                            </div>
                            <div id="boom-map-preview-container" class="hidden">
                                <div class="boom-map-preview">
                                    <div id="boom-mini-map" class="boom-map-preview__map"></div>
                                    <div class="boom-map-preview__bar">
                                        <span class="boom-ok-text"><?php echo $boom_icon['check']; ?> موقعیت انتخاب شد</span>
                                        <button type="button" id="boom-edit-location-btn" class="boom-link-btn">ویرایش موقعیت</button>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="boom_location_lat" id="boom_location_lat" value="">
                            <input type="hidden" name="boom_location_lng" id="boom_location_lng" value="">
                            <input type="hidden" name="boom_location_address" id="boom_location_address" value="">
                        </section>
                    <?php endif; ?>

                    <?php

                    $oc_settings = $default_fields_settings['order_comments'] ?? [];
                    $oc_enabled  = isset($oc_settings['enabled']) ? !empty($oc_settings['enabled']) : true;
                    $oc_label    = !empty($oc_settings['label']) ? $oc_settings['label'] : 'توضیحات سفارش';
                    ?>
                    <section class="boom-card woocommerce-additional-fields">
                        <?php do_action('woocommerce_before_order_notes', $checkout); ?>
                        <?php if ($oc_enabled) : ?>
                            <div class="boom-order-comments-wrapper">
                                <header class="boom-card__head">
                                    <span class="boom-card__icon"><?php echo $boom_icon['note']; ?></span>
                                    <div>
                                        <h2 class="boom-card__title"><label for="order_comments"><?php echo esc_html($oc_label); ?></label></h2>
                                        <p class="boom-card__sub">اختیاری — مثلاً ساعت مناسب تحویل یا نکته‌ای برای پیک.</p>
                                    </div>
                                </header>
                                <textarea name="order_comments" id="order_comments" rows="3" class="boom-input" placeholder="یادداشت سفارش…"><?php echo esc_textarea((string) $checkout->get_value('order_comments')); ?></textarea>
                            </div>
                        <?php endif; ?>
                        <?php do_action('woocommerce_after_order_notes', $checkout); ?>
                    </section>
                </div>

                <?php do_action('woocommerce_checkout_after_customer_details'); ?>

            <?php endif; ?>
        </div>

        <aside class="boom-co-side-col boom-order-column">
            <div class="boom-co-sticky">
                <section class="boom-card boom-card--summary">
                    <?php do_action('woocommerce_checkout_before_order_review_heading'); ?>
                    <header class="boom-card__head">
                        <span class="boom-card__icon"><?php echo $boom_icon['bag']; ?></span>
                        <div>
                            <h2 id="order_review_heading" class="boom-card__title"><?php echo esc_html($order_title); ?></h2>
                            <p class="boom-card__sub"><?php echo esc_html(sprintf('%s کالا در سبد', number_format_i18n(WC()->cart ? WC()->cart->get_cart_contents_count() : 0))); ?></p>
                        </div>
                        <a class="boom-link-btn boom-card__action" href="<?php echo esc_url(home_url('/cart')); ?>">ویرایش سبد</a>
                    </header>

                    <?php do_action('woocommerce_checkout_before_order_review'); ?>
                    <div id="order_review" class="woocommerce-checkout-review-order">
                        <?php do_action('woocommerce_checkout_order_review'); ?>
                    </div>
                    <?php do_action('woocommerce_checkout_after_order_review'); ?>
                </section>

                <ul class="boom-trust">
                    <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>پرداخت امن</li>
                    <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/></svg>ارسال سریع</li>
                    <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>ضمانت اصالت</li>
                </ul>
            </div>
        </aside>
    </div>
</form>

<div class="boom-co-mobilebar">
    <div class="boom-co-mobilebar__total">
        <span>مبلغ قابل پرداخت</span>
        <strong id="boom-mobile-total"></strong>
    </div>
    <button type="button" class="boom-btn-primary boom-co-mobilebar__btn" id="boom-mobile-pay">ادامه و پرداخت</button>
</div>

<div id="boom-address-popup" class="boom-modal hidden" role="dialog" aria-modal="true" aria-labelledby="boom-address-popup-title">
    <div class="boom-popup-content boom-modal__panel">
        <div class="boom-modal__head">
            <h3 id="boom-address-popup-title"><?php echo esc_html($address_popup_title); ?></h3>
            <button type="button" id="boom-close-address-popup" class="boom-icon-btn" aria-label="بستن"><?php echo $boom_icon['close']; ?></button>
        </div>
        <div class="boom-modal__body" id="boom-address-list">
            <div class="boom-empty"><span class="boom-spinner"></span>در حال بارگذاری…</div>
        </div>
        <div class="boom-modal__foot">
            <button type="button" id="boom-add-new-address" class="boom-btn-primary boom-btn-block"><?php echo $boom_icon['plus']; ?><?php echo esc_html(ltrim($add_new_address_btn, "+ ")); ?></button>
        </div>
    </div>
</div>

<div id="boom-new-address-popup" class="boom-modal hidden" role="dialog" aria-modal="true" aria-labelledby="boom-new-address-title">
    <div class="boom-popup-content boom-modal__panel">
        <div class="boom-modal__head">
            <h3 id="boom-new-address-title">افزودن آدرس جدید</h3>
            <button type="button" id="boom-close-new-address-popup" class="boom-icon-btn" aria-label="بستن"><?php echo $boom_icon['close']; ?></button>
        </div>
        <div class="boom-modal__body">
            <div class="boom-co-form-grid">
                <div class="boom-field is-wide">
                    <label class="boom-label" for="new-address-title"><?php echo esc_html($address_title_label); ?> <span class="boom-req">*</span></label>
                    <input type="text" id="new-address-title" class="boom-input" placeholder="<?php echo esc_attr($address_title_placeholder); ?>" required>
                </div>
                <?php
                $boom_new_fields = [
                    'first_name' => ['new-address-fname', 'text', ''],
                    'last_name'  => ['new-address-lname', 'text', ''],
                    'state'      => ['new-address-state', 'text', 'مثال: تهران'],
                    'city'       => ['new-address-city', 'text', 'مثال: تهران'],
                    'address'    => ['new-address-address', 'textarea', ''],
                    'postcode'   => ['new-address-postcode', 'text', ''],
                    'phone'      => ['new-address-phone', 'tel', ''],
                    'email'      => ['new-address-email', 'email', ''],
                    'company'    => ['new-address-company', 'text', ''],
                ];
                foreach ($boom_new_fields as $k => [$fid, $ftype, $ph]) :
                    if (!$enabled_fields[$k]) {
                        continue;
                    }
                    $req = $required_fields[$k]; ?>
                    <div class="boom-field<?php echo in_array($k, ['address', 'email', 'company'], true) ? ' is-wide' : ''; ?>">
                        <label class="boom-label" for="<?php echo esc_attr($fid); ?>"><?php echo esc_html($field_labels[$k]); ?><?php echo $req ? ' <span class="boom-req">*</span>' : ''; ?></label>
                        <?php if ($ftype === 'textarea') : ?>
                            <textarea id="<?php echo esc_attr($fid); ?>" rows="2" class="boom-input" <?php echo $req ? 'required' : ''; ?>></textarea>
                        <?php else : ?>
                            <input type="<?php echo esc_attr($ftype === 'tel' ? 'text' : $ftype); ?>" id="<?php echo esc_attr($fid); ?>" class="boom-input" placeholder="<?php echo esc_attr($ph); ?>" <?php echo in_array($k, ['postcode', 'phone', 'email'], true) ? 'dir="ltr"' : ''; ?> <?php echo $req ? 'required' : ''; ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($enabled_custom as $cf) {
                    echo '<div class="' . (in_array($cf['type'] ?? 'text', ['textarea', 'radio', 'checkbox'], true) ? 'is-wide' : '') . '">';
                    $boom_render_custom_field($cf, 'address');
                    echo '</div>';
                } ?>
            </div>
        </div>
        <div class="boom-modal__foot">
            <button type="button" id="boom-save-new-address" class="boom-btn-primary boom-btn-block">ذخیره آدرس</button>
        </div>
    </div>
</div>

<?php if ($map_enabled) : ?>
    <div id="boom-map-popup" class="boom-modal hidden" role="dialog" aria-modal="true" aria-labelledby="boom-map-popup-title">
        <div class="boom-popup-content boom-modal__panel boom-modal__panel--wide">
            <div class="boom-modal__head">
                <h3 id="boom-map-popup-title">انتخاب موقعیت روی نقشه</h3>
                <button type="button" id="boom-close-map-popup" class="boom-icon-btn" aria-label="بستن"><?php echo $boom_icon['close']; ?></button>
            </div>
            <div id="boom-map-container" class="boom-map-canvas"></div>
            <div class="boom-modal__foot">
                <p id="boom-map-selected-address" class="boom-muted">موقعیت مورد نظر را روی نقشه انتخاب کنید</p>
                <button type="button" id="boom-confirm-location" class="boom-btn-primary boom-btn-block">تایید موقعیت</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php do_action('woocommerce_after_checkout_form', $checkout); ?>
