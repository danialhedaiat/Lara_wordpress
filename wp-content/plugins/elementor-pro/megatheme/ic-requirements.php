<?php
/**
 * ic-requirements.php — ساخته‌شده توسط PHPGuard
 *
 * این فایل را کنار فایل‌های انکدشده قرار دهید و در ابتدای
 * functions.php قالب یا فایل اصلی افزونه require کنید:
 *
 *     require_once __DIR__ . '/ic-requirements.php';
 *
 * اگر PHP یا ionCube Loader میزبان کافی نباشد، در پیشخوان
 * وردپرس هشدار نشان داده می‌شود.
 */
if (!defined('ABSPATH')) return;

add_action('admin_notices', function () {
    $need_php    = '7.4';
    $need_loader = 0;
    $err = [];

    if (version_compare(PHP_VERSION, $need_php, '<')) {
        $err[] = 'نسخه PHP میزبان ' . PHP_VERSION . ' است؛ حداقل ' . $need_php . ' لازم است.';
    }
    if (!extension_loaded('ionCube Loader')) {
        $err[] = 'افزونه ionCube Loader روی این هاست نصب نیست.';
    } elseif (function_exists('ioncube_loader_version')) {
        $v = (int) ioncube_loader_version();
        if ($v < $need_loader) {
            $err[] = 'نسخه ionCube Loader نصب‌شده ' . $v . ' است؛ حداقل نسخه ' . $need_loader . ' لازم است.';
        }
    }
    if ($err) {
        echo '<div class="notice notice-error"><p><strong>پیش‌نیازها فراهم نیست:</strong></p><ul style="list-style:disc;padding-right:22px">';
        foreach ($err as $e) echo '<li>' . esc_html($e) . '</li>';
        echo '</ul></div>';
    }
});
