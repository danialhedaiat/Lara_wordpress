<?php
/**
 * Plugin Name: بن‌های راهکاران لارا
 * Version: 2.0.0
 */

defined('ABSPATH') || exit;

function lara_rms_is_shared_coupon(string $code): bool
{
    $codes = get_option('lara_rms_allowed_codes', []);
    return isset($codes[wc_format_coupon_code($code)]);
}

function lara_rms_campaign_active(): bool
{
    $end = (string) get_option('lara_rms_campaign_end', '');
    return $end === '' || wp_date('Y-m-d') <= $end;
}

function lara_rms_excel_only(): bool
{
    return get_option('lara_rms_coupon_mode', 'excel_only') === 'excel_only';
}

add_action('admin_menu', static function () {
    add_submenu_page('woocommerce', 'بن‌های مجاز راهکاران', 'بن‌های مجاز راهکاران',
        'manage_woocommerce', 'lara-rms-codes', 'lara_rms_import_page');
});

function lara_rms_import_page(): void
{
    if (!current_user_can('manage_woocommerce')) {
        return;
    }
    echo '<div class="wrap"><h1>بن‌های مجاز راهکاران</h1>';
    if (isset($_POST['lara_rms_save_settings'])) {
        check_admin_referer('lara_rms_settings');
        $mode = (string) ($_POST['lara_rms_mode'] ?? '');
        $end = sanitize_text_field(wp_unslash($_POST['lara_rms_end'] ?? ''));
        $date = $end === '' ? null : DateTimeImmutable::createFromFormat('!Y-m-d', $end);
        if (in_array($mode, ['excel_only', 'mixed'], true)
            && ($end === '' || ($date && $date->format('Y-m-d') === $end))) {
            update_option('lara_rms_coupon_mode', $mode, false);
            update_option('lara_rms_campaign_end', $end, false);
            echo '<div class="notice notice-success"><p>تنظیمات ذخیره شد.</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>حالت یا تاریخ واردشده معتبر نیست.</p></div>';
        }
    }
    echo '<p>استعلام این نسخه از سرویس بن راهکاران انجام می‌شود. مصرف بن فقط با ثبت صحیح تسویهٔ Coupon در فاکتور راهکاران انجام می‌شود.</p>';
    echo '<p>برای حفظ حروف بزرگ و کوچک سریال‌های واردشده در نسخهٔ قدیمی، در صورت نیاز همان اکسل را دوباره وارد کنید.</p>';
    echo '<form method="post">';
    wp_nonce_field('lara_rms_settings');
    echo '<p><label>حالت کوپن‌ها <select name="lara_rms_mode">';
    echo '<option value="excel_only" ' . selected(lara_rms_excel_only(), true, false) . '>فقط کدهای اکسل</option>';
    echo '<option value="mixed" ' . selected(lara_rms_excel_only(), false, false) . '>کدهای اکسل و کوپن‌های عادی</option>';
    echo '</select></label></p>';
    echo '<p><label>آخرین روز اعتبار کدهای اکسل (میلادی) <input type="date" name="lara_rms_end" value="'
        . esc_attr(get_option('lara_rms_campaign_end', '')) . '"></label> تا پایان روز به وقت وردپرس. خالی یعنی بدون تاریخ پایان.</p>';
    submit_button('ذخیره تنظیمات', 'primary', 'lara_rms_save_settings');
    echo '</form><hr>';
    if (isset($_POST['lara_rms_import'])) {
        check_admin_referer('lara_rms_import');
        try {
            $file = $_FILES['lara_codes'] ?? [];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                || !is_uploaded_file($file['tmp_name']) || $file['size'] > 2000000
                || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'xlsx') {
                throw new RuntimeException('فایل XLSX معتبر حداکثر ۲ مگابایت انتخاب کنید.');
            }
            $incoming = lara_rms_read_xlsx($file['tmp_name']);
            $current = get_option('lara_rms_allowed_codes', []);
            $codes = isset($_POST['lara_rms_replace']) ? $incoming : $current + $incoming;
            update_option('lara_rms_allowed_codes', $codes, false);
            echo '<div class="notice notice-success"><p>لیست ذخیره شد.</p></div>';
        } catch (Throwable $e) {
            echo '<div class="notice notice-error"><p>' . esc_html($e->getMessage()) . '</p></div>';
        }
    }
    echo '<p>تعداد کدهای مجاز: ' . count(get_option('lara_rms_allowed_codes', [])) . '</p>';
    echo '<form method="post" enctype="multipart/form-data">';
    wp_nonce_field('lara_rms_import');
    echo '<p><input type="file" name="lara_codes" accept=".xlsx" required></p>';
    echo '<p><label><input type="checkbox" name="lara_rms_replace"> جایگزینی کل لیست قبلی</label></p>';
    submit_button('وارد کردن اکسل', 'primary', 'lara_rms_import');
    echo '</form></div>';
}

function lara_rms_xlsx_xml(ZipArchive $zip, string $name): SimpleXMLElement
{
    $entry = $zip->statName($name);
    if (!$entry || $entry['size'] > 8000000) {
        throw new RuntimeException('ساختار یا حجم فایل اکسل قابل پردازش نیست.');
    }
    $xml = @simplexml_load_string($zip->getFromName($name), 'SimpleXMLElement', LIBXML_NONET);
    if (!$xml) {
        throw new RuntimeException('فایل اکسل قابل خواندن نیست.');
    }
    return $xml;
}

function lara_rms_read_xlsx(string $path): array
{
    if (!class_exists('ZipArchive') || !function_exists('simplexml_load_string')) {
        throw new RuntimeException('افزونه‌های PHP به نام zip و SimpleXML لازم هستند.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::RDONLY) !== true) {
        throw new RuntimeException('فایل XLSX باز نشد.');
    }
    try {
        $strings = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $shared = lara_rms_xlsx_xml($zip, 'xl/sharedStrings.xml');
            foreach ($shared->xpath('//*[local-name()="si"]') as $item) {
                $strings[] = implode('', array_map('strval', $item->xpath('.//*[local-name()="t"]')));
            }
        }
        $sheet = lara_rms_xlsx_xml($zip, 'xl/worksheets/sheet1.xml');
        $column = null;
        $codes = [];
        foreach ($sheet->xpath('//*[local-name()="row"]') as $row) {
            foreach ($row->xpath('./*[local-name()="c"]') as $cell) {
                $ref = preg_replace('/[0-9]+$/', '', (string) $cell['r']);
                $value = (string) ($cell->xpath('./*[local-name()="v"]')[0] ?? '');
                if ((string) $cell['t'] === 's') {
                    $value = $strings[(int) $value] ?? '';
                } elseif ((string) $cell['t'] === 'inlineStr') {
                    $value = implode('', array_map('strval', $cell->xpath('.//*[local-name()="t"]')));
                }
                $value = trim($value);
                if ($column === null && in_array($value, ['کد تخفیف', 'code', 'serial', 'سریال بن'], true)) {
                    $column = $ref;
                    break;
                }
                if ($column === null || $column !== $ref || $value === '') {
                    continue;
                }
                if (!preg_match('/\A[a-zA-Z0-9_-]{1,64}\z/', $value)
                    || $cell->xpath('./*[local-name()="f"]')) {
                    throw new RuntimeException('ستون کد تخفیف باید حاوی کدهای متنی معتبر باشد.');
                }
                $codes[wc_format_coupon_code($value)] = $value;
            }
        }
        if (!$codes) {
            throw new RuntimeException('در شیت اول ستونی با عنوان کد تخفیف یا code و دادهٔ معتبر پیدا نشد.');
        }
        return $codes;
    } finally {
        $zip->close();
    }
}

function lara_rms_voucher_serial(string $code): string
{
    $codes = get_option('lara_rms_allowed_codes', []);
    $key = wc_format_coupon_code($code);
    $stored = $codes[$key] ?? null;
    // New imports retain the original serial case; existing list keys still work.
    return is_string($stored) && $stored !== '' ? $stored : $key;
}

function lara_rms_coupon_status(string $code, WC_Cart $cart, bool $fresh = false): string
{
    static $results = [];
    $coupon = new WC_Coupon($code);
    if ($coupon->get_discount_type() !== 'fixed_cart') {
        return 'unsupported_type';
    }
    $currency = get_woocommerce_currency();
    if (!in_array($currency, ['IRT', 'IRR'], true)) {
        return 'unavailable';
    }
    $factor = $currency === 'IRT' ? 10 : 1;
    $gross = 0.0;
    foreach ($cart->get_cart() as $item) {
        $gross += (float) wc_get_price_including_tax($item['data'], ['qty' => $item['quantity']]);
    }
    $amount = (int) round(min((float) $coupon->get_amount(), $gross) * $factor);
    $serial = lara_rms_voucher_serial($code);
    $key = $serial . ':' . $amount;
    if (!$fresh && isset($results[$key])) {
        return $results[$key];
    }
    if (!defined('LARA_COUPON_TOKEN') || LARA_COUPON_TOKEN === '' || $amount <= 0) {
        return 'unavailable';
    }
    // Keep the existing protected bridge route, but require the new protocol in both directions.
    $response = wp_remote_post('https://api.larastores.ir/api/lara/discount-cards/validate', [
        'timeout' => 30,
        'redirection' => 0,
        'headers' => ['Accept' => 'application/json', 'X-Lara-Coupon-Token' => LARA_COUPON_TOKEN],
        'body' => ['kind' => 'Coupon', 'code' => $serial, 'amount_rial' => $amount],
    ]);
    if (is_wp_error($response)) {
        return $results[$key] = 'unavailable';
    }
    $http = wp_remote_retrieve_response_code($response);
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (function_exists('wc_get_logger')) {
        wc_get_logger()->info('استعلام بن راهکاران — HTTP ' . $http,
            ['source' => 'lara-rms-vouchers']);
    }
    if ($http !== 200 || !is_array($data) || ($data['kind'] ?? '') !== 'Coupon') {
        return $results[$key] = 'unavailable';
    }
    $allowed = ['valid', 'used', 'expired', 'not_yet_valid', 'insufficient', 'invalid', 'unavailable'];
    $status = $data['status'] ?? 'unavailable';
    return $results[$key] = in_array($status, $allowed, true) ? $status : 'unavailable';
}

function lara_rms_coupon_message(string $status): string
{
    switch ($status) {
        case 'unsupported_type':
            return 'بن راهکاران باید در ووکامرس از نوع تخفیف ثابت سبد خرید باشد.';
        case 'not_yet_valid':
            return 'زمان اعتبار این بن راهکاران هنوز شروع نشده است.';
        case 'insufficient':
            return 'ماندهٔ بن راهکاران برای مبلغ مورد استفاده کافی نیست.';
        case 'expired':
            return 'مهلت استفاده از این بن راهکاران تمام شده است.';
        case 'used':
            return 'این بن راهکاران مانده یا دفعات استفاده ندارد.';
        case 'invalid':
            return 'این بن راهکاران معتبر یا قابل استفاده نیست.';
        default:
            return 'فعلاً امکان استعلام بن از راهکاران وجود ندارد. لطفاً دوباره امتحان کنید.';
    }
}

add_filter('woocommerce_coupon_is_valid', static function ($valid, $coupon) {
    if (!$valid || !WC()->cart) {
        return $valid;
    }

    $code = $coupon->get_code();
    if (!lara_rms_is_shared_coupon($code)) {
        return !lara_rms_excel_only();
    }
    if (!lara_rms_campaign_active()) {
        throw new Exception(lara_rms_coupon_message('expired'));
    }
    $status = lara_rms_coupon_status($code, WC()->cart);
    if ($status !== 'valid') {
        throw new Exception(lara_rms_coupon_message($status));
    }

    return true;
}, 999, 2);

add_action('woocommerce_before_calculate_totals', static function ($cart) {
    foreach ($cart->get_applied_coupons() as $code) {
        if (lara_rms_excel_only() && !lara_rms_is_shared_coupon($code)) {
            $cart->remove_coupon($code);
        }
    }
}, 5);

add_action('woocommerce_check_cart_items', static function () {
    if (!WC()->cart) {
        return;
    }
    foreach (WC()->cart->get_applied_coupons() as $code) {
        if (!lara_rms_is_shared_coupon($code)) {
            if (!lara_rms_excel_only()) {
                continue;
            }
            $status = 'invalid';
        } else {
            $status = lara_rms_campaign_active()
                ? lara_rms_coupon_status($code, WC()->cart, true)
                : 'expired';
        }
        if ($status !== 'valid') {
            $message = lara_rms_coupon_message($status);
            if (!wc_has_notice($message, 'error')) {
                wc_add_notice($message, 'error');
            }
        }
    }
});

add_action('woocommerce_new_order_item', static function ($itemId, $item) {
    if ($item instanceof WC_Order_Item_Coupon && lara_rms_is_shared_coupon($item->get_code())) {
        wc_add_order_item_meta($itemId, '_lara_rms_voucher', 'yes', true);
        wc_add_order_item_meta($itemId, '_lara_rms_settlement_kind', 'Coupon', true);
        wc_add_order_item_meta($itemId, '_lara_rms_voucher_serial', lara_rms_voucher_serial($item->get_code()), true);
        // Do not mark new vouchers as discount cards.
    }
}, 10, 2);

// A checkout request must query Rahkaran again; no cross-request positive cache is used.
add_action('woocommerce_checkout_process', static function () {
    if (!WC()->cart) {
        return;
    }
    foreach (WC()->cart->get_applied_coupons() as $code) {
        if (lara_rms_is_shared_coupon($code)) {
            $status = lara_rms_campaign_active()
                ? lara_rms_coupon_status($code, WC()->cart, true) : 'expired';
            if ($status !== 'valid' && !wc_has_notice(lara_rms_coupon_message($status), 'error')) {
                wc_add_notice(lara_rms_coupon_message($status), 'error');
            }
        }
    }
});
