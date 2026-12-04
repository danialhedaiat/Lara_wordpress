<?php
/**
 * Plugin Name: Third Party Order Status
 * Description: نمایش وضعیت ارسال سفارش‌ها به سیستم مالی روی ستون سفارش‌های ووکامرس.
 * Version: 1.2.1
 * Author: Lenava
 * Text Domain: thirdparty-order-status
 */


if (!defined('ABSPATH')) {
    exit;
}


/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function tpos_get_order_id($order_or_id)
{
    // HPOS / WC_Order
    if (is_object($order_or_id) && method_exists($order_or_id, 'get_id')) {
        return (int) $order_or_id->get_id();
    }

    // Classic orders / WP_Post
    if ($order_or_id instanceof WP_Post) {
        return (int) $order_or_id->ID;
    }

    // سازگاری با آبجکت‌هایی که فقط ID دارند
    if (is_object($order_or_id) && isset($order_or_id->ID)) {
        return (int) $order_or_id->ID;
    }

    // اگر مستقیم شناسه عددی داده شده
    if (is_numeric($order_or_id)) {
        return (int) $order_or_id;
    }

    return 0;
}


function tpos_is_completed_order($order_id)
{
    if (!$order_id) {
        return false;
    }

    $order = wc_get_order($order_id);

    if (!$order) {
        return false;
    }

    return $order->get_status() === 'completed';
}


function tpos_get_status_data($order_id)
{
    $order_id = (int) $order_id;

    if (!$order_id) {
        return [];
    }

    $meta = null;

    /*
     * اول از خود WC_Order می‌خوانیم تا با HPOS سازگار باشد.
     */
    if (function_exists('wc_get_order')) {
        $order = wc_get_order($order_id);

        if ($order && method_exists($order, 'get_meta')) {
            $meta = $order->get_meta('thirdparty_synced', true);
        }
    }

    /*
     * سازگاری با داده‌های قدیمی که مستقیم در postmeta ذخیره شده‌اند.
     */
    if (empty($meta)) {
        $meta = get_post_meta(
            $order_id,
            'thirdparty_synced',
            true
        );
    }

    if (is_string($meta)) {
        $meta = maybe_unserialize($meta);
    }

    if (is_string($meta) && $meta !== '') {
        $decoded = json_decode($meta, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $meta = $decoded;
        }
    }

    return is_array($meta) ? $meta : [];
}


function tpos_format_date($date)
{
    if (empty($date)) {
        return '';
    }

    $timestamp = strtotime($date);

    if (!$timestamp) {
        return '';
    }

    /*
     * اگر parsidate موجود بود شمسی نمایش بده.
     * در غیر این صورت تاریخ عادی.
     */
    if (function_exists('parsidate')) {
        return parsidate(
            'Y/m/d H:i',
            $timestamp
        );
    }

    return date_i18n(
        'Y/m/d H:i',
        $timestamp
    );
}


/*
|--------------------------------------------------------------------------
| نمایش وضعیت
|--------------------------------------------------------------------------
*/

function tpos_render_status($order_id)
{
    /*
     * فقط سفارش‌های تکمیل‌شده برای راهکاران مهم هستند.
     */
    if (!tpos_is_completed_order($order_id)) {
        echo '<span style="color:#999;">—</span>';
        return;
    }


    $data = tpos_get_status_data($order_id);


    /*
     * تکمیل شده ولی هنوز هیچ وضعیتی از API ثبت نشده.
     */
    if (empty($data)) {

        echo '
        <span style="
            display:inline-block;
            padding:5px 9px;
            background:#fff3cd;
            color:#856404;
            border:1px solid #ffe69c;
            border-radius:6px;
            font-size:12px;
            white-space:nowrap;
        ">
            در انتظار ارسال
        </span>';

        return;
    }


    /*
     * مهم:
     * دیگر status خالی را success فرض نمی‌کنیم.
     */
    $status = $data['status'] ?? 'unknown';


    switch ($status) {

        /*
        |--------------------------------------------------------------------------
        | Queue
        |--------------------------------------------------------------------------
        */

        case 'queue':

            echo '
            <span style="
                display:inline-block;
                padding:5px 9px;
                background:#fff3cd;
                color:#856404;
                border:1px solid #ffe69c;
                border-radius:6px;
                font-size:12px;
                white-space:nowrap;
            ">
                در صف ارسال
            </span>';

            if (!empty($data['time'])) {

                echo '
                <div style="
                    margin-top:4px;
                    font-size:10px;
                    color:#777;
                    direction:rtl;
                    white-space:nowrap;
                ">
                    ' . esc_html(
                        tpos_format_date($data['time'])
                    ) . '
                </div>';
            }

            break;


        /*
        |--------------------------------------------------------------------------
        | Success
        |--------------------------------------------------------------------------
        */

        case 'success':

            $third_id =
                $data['third_party_id']
                ?? '';

            $sent_at =
                $data['sent_at']
                ?? ($data['time'] ?? '');


            echo '
            <span style="
                display:inline-block;
                padding:5px 9px;
                background:#198754;
                color:#fff;
                border-radius:6px;
                font-size:12px;
                font-weight:600;
                white-space:nowrap;
            ">
                ✓ ثبت شده در راهکاران
            </span>';


            if (!empty($third_id)) {

                echo '
                <div style="
                    margin-top:5px;
                    font-size:11px;
                    color:#333;
                    white-space:nowrap;
                ">
                    فاکتور: 
                    <strong>' .
                    esc_html($third_id) .
                    '</strong>
                </div>';
            }


            if (!empty($sent_at)) {

                echo '
                <div style="
                    margin-top:2px;
                    font-size:10px;
                    color:#777;
                    direction:rtl;
                    white-space:nowrap;
                ">
                    ' .
                    esc_html(
                        tpos_format_date($sent_at)
                    ) .
                    '
                </div>';
            }

            break;


        /*
        |--------------------------------------------------------------------------
        | Error
        |--------------------------------------------------------------------------
        */

        case 'error':

            $error =
                $data['error']
                ?? 'خطای نامشخص در ارسال';


            $short_error =
                mb_strlen($error) > 80
                    ? mb_substr($error, 0, 80) . '...'
                    : $error;


            echo '
            <span style="
                display:inline-block;
                padding:5px 9px;
                background:#dc3545;
                color:#fff;
                border-radius:6px;
                font-size:12px;
                font-weight:600;
                white-space:nowrap;
            ">
                ✕ خطا در ارسال
            </span>';


            echo '
            <div
                style="
                    margin-top:5px;
                    max-width:190px;
                    font-size:11px;
                    line-height:1.6;
                    color:#a61b29;
                "
                title="' .
                esc_attr($error) .
                '"
            >
                ' .
                esc_html($short_error) .
                '
            </div>';

            break;


        /*
        |--------------------------------------------------------------------------
        | Unknown
        |--------------------------------------------------------------------------
        */

        default:

            echo '
            <span style="
                display:inline-block;
                padding:5px 9px;
                background:#e2e3e5;
                color:#41464b;
                border-radius:6px;
                font-size:12px;
            ">
                وضعیت نامشخص
            </span>';

            break;
    }
}


/*
|--------------------------------------------------------------------------
| ستون وضعیت راهکاران - Classic + HPOS
|--------------------------------------------------------------------------
*/

function tpos_add_status_column($columns)
{
    if (!is_array($columns)) {
        return $columns;
    }

    if (isset($columns['thirdparty_status'])) {
        return $columns;
    }

    $new_columns = [];
    $inserted = false;

    foreach ($columns as $key => $label) {
        $new_columns[$key] = $label;

        if (!$inserted && in_array($key, ['order_status', 'status'], true)) {
            $new_columns['thirdparty_status'] = 'وضعیت راهکاران';
            $inserted = true;
        }
    }

    if (!$inserted) {
        $new_columns['thirdparty_status'] = 'وضعیت راهکاران';
    }

    return $new_columns;
}

/*
 * اگر کاربر قبلاً ستون را از Screen Options مخفی کرده باشد،
 * آن را دوباره قابل مشاهده می‌کنیم.
 */
add_filter('hidden_columns', function ($hidden, $screen) {
    if (!is_array($hidden)) {
        return $hidden;
    }

    $screen_id = is_object($screen) && isset($screen->id)
        ? (string) $screen->id
        : '';

    if (
        $screen_id === 'edit-shop_order' ||
        $screen_id === 'woocommerce_page_wc-orders'
    ) {
        $hidden = array_values(
            array_diff($hidden, ['thirdparty_status'])
        );
    }

    return $hidden;
}, 9999, 2);

/*
|--------------------------------------------------------------------------
| Classic WooCommerce Orders
|--------------------------------------------------------------------------
*/

add_filter(
    'manage_edit-shop_order_columns',
    'tpos_add_status_column',
    9999
);


add_action(
    'manage_shop_order_posts_custom_column',
    function ($column, $post_id) {

        if ($column !== 'thirdparty_status') {
            return;
        }

        tpos_render_status(
            (int) $post_id
        );

    },
    10,
    2
);


/*
|--------------------------------------------------------------------------
| HPOS Orders
|--------------------------------------------------------------------------
*/

add_filter(
    'manage_woocommerce_page_wc-orders_columns',
    'tpos_add_status_column',
    9999
);


add_action(
    'manage_woocommerce_page_wc-orders_custom_column',
    function ($column, $order) {

        if ($column !== 'thirdparty_status') {
            return;
        }

        $order_id =
            tpos_get_order_id($order);

        tpos_render_status($order_id);

    },
    10,
    2
);


/*
|--------------------------------------------------------------------------
| Meta Box
|--------------------------------------------------------------------------
*/

add_action(
    'add_meta_boxes',
    function () {

        $screens = ['shop_order'];

        /*
         * پشتیبانی از HPOS
         */
        if (
            function_exists('wc_get_page_screen_id')
        ) {

            $screens[] =
                wc_get_page_screen_id(
                    'shop-order'
                );
        }


        foreach (
            array_unique($screens)
            as $screen
        ) {

            add_meta_box(
                'thirdparty_status_box',
                'وضعیت ارسال به راهکاران',
                'tpos_render_metabox',
                $screen,
                'side',
                'high'
            );
        }
    }
);


function tpos_render_metabox($post_or_order)
{
    $order_id =
        tpos_get_order_id(
            $post_or_order
        );


    if (!$order_id) {
        echo '<p>سفارش قابل شناسایی نیست.</p>';
        return;
    }


    if (!tpos_is_completed_order($order_id)) {

        echo '
        <p style="color:#777;">
            این سفارش هنوز تکمیل نشده و وارد چرخه ارسال به راهکاران نمی‌شود.
        </p>';

        return;
    }


    $data =
        tpos_get_status_data(
            $order_id
        );


    if (empty($data)) {

        echo '
        <p style="color:#856404;">
            سفارش تکمیل شده ولی هنوز وضعیت ارسال به راهکاران برای آن ثبت نشده است.
        </p>';

        return;
    }


    echo '<ul style="line-height:1.8;">';


    echo '
    <li>
        <strong>وضعیت:</strong>
        ' .
        esc_html(
            $data['status']
            ?? 'نامشخص'
        ) .
        '
    </li>';


    if (!empty($data['time'])) {

        echo '
        <li>
            <strong>آخرین تغییر:</strong>
            ' .
            esc_html(
                tpos_format_date(
                    $data['time']
                )
            ) .
            '
        </li>';
    }


    if (
        !empty(
            $data['third_party_id']
        )
    ) {

        echo '
        <li>
            <strong>شماره فاکتور راهکاران:</strong>
            ' .
            esc_html(
                $data['third_party_id']
            ) .
            '
        </li>';
    }


    if (!empty($data['sent_at'])) {

        echo '
        <li>
            <strong>زمان ارسال:</strong>
            ' .
            esc_html(
                tpos_format_date(
                    $data['sent_at']
                )
            ) .
            '
        </li>';
    }


    if (!empty($data['error'])) {

        echo '
        <li>
            <strong>خطا:</strong>
            <div style="
                margin-top:5px;
                padding:8px;
                background:#fff1f2;
                color:#b42318;
                border-radius:6px;
                white-space:pre-wrap;
            ">' .
            esc_html(
                $data['error']
            ) .
            '
            </div>
        </li>';
    }


    echo '</ul>';
}