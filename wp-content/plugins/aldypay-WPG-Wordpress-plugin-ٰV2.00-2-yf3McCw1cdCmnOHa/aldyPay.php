<?php
/**
 * Plugin Name: AldyPay for WooCommerce
 * Description: Hosted payment gateway for AldyPay.
 * Version: 2.0.0
 * Author: Pedram nasertorabi
 * Text Domain: aldypay
 * WC requires at least: 7.0
 * Requires PHP: 7.4
 */

namespace AMC;
defined('ABSPATH') || exit;
define('ALDYPAY_DIR', plugin_dir_path(__FILE__));
require_once ALDYPAY_DIR . 'core/api-class.php';

add_action('before_woocommerce_init', function () {
    if (class_exists('\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});
add_action('plugins_loaded', function () {
    if (class_exists('WC_Payment_Gateway')) {
        require_once ALDYPAY_DIR . 'core/gateway-class.php';
    }
});
add_filter('woocommerce_payment_gateways', function ($gateways) {
    $gateways[] = 'WC_Gateway_AldyPay';
    return $gateways;
});
add_action('woocommerce_api_aldypay_webhook', __NAMESPACE__ . '\\handle_webhook');
add_action('woocommerce_api_aldypay_return', __NAMESPACE__ . '\\handle_return');
add_action('woocommerce_thankyou_aldypay', __NAMESPACE__ . '\\show_pending_payment_notice');
add_action('add_meta_boxes', __NAMESPACE__ . '\\add_legacy_refund_metabox', 10, 2);
add_action('admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_refund_assets');
add_action('wp_ajax_aldypay_do_refund', __NAMESPACE__ . '\\process_legacy_refund');

function gateway()
{
    return new \WC_Gateway_AldyPay();
}

function get_order_from_return()
{
    $id = absint($_REQUEST['order_id'] ?? 0);
    $key = wc_clean(wp_unslash($_REQUEST['key'] ?? ''));
    $order = $id ? wc_get_order($id) : false;
    return $order && hash_equals($order->get_order_key(), $key) ? $order : false;
}

function session_status(array $data)
{
    return preg_replace('/[^a-z]/', '', strtolower((string)($data['status'] ?? '')));
}

function debug_log($message, array $context = [])
{
    $settings = get_option('woocommerce_aldypay_settings', []);
    if (!is_array($settings) || 'yes' !== ($settings['debug'] ?? 'no') || !function_exists('wc_get_logger')) {
        return;
    }
    wc_get_logger()->debug($message, array_merge(['source' => 'aldypay'], $context));
}

function session_matches_order($order, array $data)
{
    $gateway = gateway();
    return (string)($data['sessionToken'] ?? '') === (string)$order->get_meta('_aldypay_session_token')
        && (string)($data['merchantOrderId'] ?? '') === (string)$order->get_meta('_aldypay_merchant_order_id')
        && abs((float)($data['amount'] ?? 0) - $gateway->amount($order)) <= 0.01;
}

function record_captured_payment($order, array $data)
{
    $order->update_meta_data('_aldypay_invoice_id', sanitize_text_field((string)($data['invoiceId'] ?? '')));
    $order->update_meta_data('_aldypay_ledger_transaction_ids', wp_json_encode($data['ledgerTransactionIds'] ?? []));
    $order->update_meta_data('_aldypay_captured_at_utc', sanitize_text_field((string)($data['capturedAtUtc'] ?? '')));
    $order->update_meta_data('_aldypay_confirmation_deadline_utc', sanitize_text_field((string)($data['confirmationDeadlineUtc'] ?? '')));
    $order->save();
}

function empty_cart_after_confirmed_payment()
{
    if (function_exists('WC') && WC()->cart) {
        WC()->cart->empty_cart();
    }
}

function mark_confirmed_payment($order, array $data, $source)
{
    if ('confirmed' !== session_status($data) || !session_matches_order($order, $data)) {
        debug_log('Confirmed payment response did not match the order.', ['order_id' => $order->get_id(), 'source' => $source, 'status' => session_status($data)]);
        return false;
    }
    record_captured_payment($order, $data);
    if (!$order->is_paid()) {
        $order->update_meta_data('_aldypay_payment_source', $source);
        $order->add_order_note('پرداخت آلدی‌پی پس از تأیید merchant ثبت شد (' . $source . ').');
        $order->payment_complete((string)($data['invoiceId'] ?? $data['sessionToken']));
        $order->save();
    }
    empty_cart_after_confirmed_payment();
    return true;
}

function confirm_captured_payment($order, array $data, $source)
{
    if (!session_matches_order($order, $data)) {
        debug_log('Verify response did not match the order.', ['order_id' => $order->get_id(), 'source' => $source, 'status' => session_status($data)]);
        return false;
    }
    if ('confirmed' === session_status($data)) {
        return mark_confirmed_payment($order, $data, $source);
    }
    if (!in_array(session_status($data), ['awaitingmerchantconfirmation', 'waitingmerchantconfirmation'], true)) {
        debug_log('Verify returned a non-confirmable payment status.', ['order_id' => $order->get_id(), 'source' => $source, 'status' => session_status($data)]);
        return false;
    }

    record_captured_payment($order, $data);
    $confirmed = gateway()->api()->confirm_session($data['sessionToken'], $data['merchantOrderId']);
    if (is_wp_error($confirmed)) {
        debug_log('Confirm API request failed.', ['order_id' => $order->get_id(), 'source' => $source, 'error' => $confirmed->get_error_message()]);
        return false;
    }
    if (empty($confirmed['data'])) {
        debug_log('Confirm API response did not contain data.', ['order_id' => $order->get_id(), 'source' => $source]);
        return false;
    }
    debug_log('Confirm API response received.', ['order_id' => $order->get_id(), 'source' => $source, 'status' => session_status($confirmed['data'])]);
    return mark_confirmed_payment($order, $confirmed['data'], $source . '-confirm');
}

function verify_and_confirm_payment($order, $source)
{
    $verified = gateway()->api()->get_session($order->get_meta('_aldypay_session_token'));
    if (is_wp_error($verified)) {
        debug_log('Verify API request failed.', ['order_id' => $order->get_id(), 'source' => $source, 'error' => $verified->get_error_message()]);
        return false;
    }
    if (empty($verified['data'])) {
        debug_log('Verify API response did not contain data.', ['order_id' => $order->get_id(), 'source' => $source]);
        return false;
    }
    debug_log('Verify API response received.', ['order_id' => $order->get_id(), 'source' => $source, 'status' => session_status($verified['data'])]);
    return confirm_captured_payment($order, $verified['data'], $source);
}

function handle_return()
{
    $order = get_order_from_return();
    if (!$order || 'aldypay' !== $order->get_payment_method()) {
        wp_safe_redirect(wc_get_page_permalink('checkout'));
        exit;
    }
    if ($order->is_paid()) {
        wp_safe_redirect($order->get_checkout_order_received_url());
        exit;
    }
    $result = gateway()->api()->get_session($order->get_meta('_aldypay_session_token'));
    if (!is_wp_error($result) && !empty($result['data']) && confirm_captured_payment($order, $result['data'], 'return')) {
        wp_safe_redirect($order->get_checkout_order_received_url());
        exit;
    }
    $status = is_wp_error($result) || empty($result['data']) ? '' : session_status($result['data']);
    debug_log('Browser returned before payment confirmation completed.', ['order_id' => $order->get_id(), 'status' => $status, 'error' => is_wp_error($result) ? $result->get_error_message() : '']);
    if (in_array($status, ['failed', 'expired'], true)) {
        wc_add_notice('پرداخت ناموفق یا منقضی شده است.', 'error');
        wp_safe_redirect($order->get_checkout_payment_url());
        exit;
    }
    wp_safe_redirect(add_query_arg('aldypay_status', 'pending', $order->get_checkout_order_received_url()));
    exit;
}

function show_pending_payment_notice($order_id)
{
    if ('pending' === sanitize_key(wp_unslash($_GET['aldypay_status'] ?? ''))) {
        wc_print_notice('پرداخت شما در حال اعتبارسنجی است.', 'notice');
    }
}

function handle_webhook()
{
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    $timestamp = isset($_SERVER['HTTP_X_WPG_TIMESTAMP']) ? (int)$_SERVER['HTTP_X_WPG_TIMESTAMP'] : 0;
    $signature = strtolower(trim((string)($_SERVER['HTTP_X_WPG_SIGNATURE'] ?? '')));
    $secret = \WC_Gateway_AldyPay::decrypt(gateway()->get_option('webhook_secret'));
    if (!is_array($payload) || ($secret && (!$timestamp || abs(time() - $timestamp) > 300 || !hash_equals(hash_hmac('sha256', $timestamp . '.' . $raw, $secret), $signature)))) {
        status_header(400);
        exit;
    }
    $orders = wc_get_orders(['limit' => 1, 'meta_key' => '_aldypay_merchant_order_id', 'meta_value' => sanitize_text_field($payload['merchant_order_id'] ?? ''), 'return' => 'objects']);
    if (!$orders) {
        status_header(404);
        exit;
    }
    $data = ['sessionToken' => $payload['session_token'] ?? '', 'merchantOrderId' => $payload['merchant_order_id'] ?? '', 'status' => $payload['status'] ?? '', 'amount' => $payload['amount'] ?? 0, 'invoiceId' => $payload['invoice_id'] ?? '', 'ledgerTransactionIds' => $payload['ledger_transaction_ids'] ?? [], 'capturedAtUtc' => $payload['captured_at_utc'] ?? '', 'confirmationDeadlineUtc' => $payload['confirmation_deadline_utc'] ?? ''];
    if (!session_matches_order($orders[0], $data) || !verify_and_confirm_payment($orders[0], 'webhook')) {
        status_header(400);
        exit;
    }
    status_header(200);
    exit;
}

function enqueue_refund_assets()
{
    $screen = get_current_screen();
    if ($screen && in_array($screen->id, ['shop_order', 'woocommerce_page_wc-orders'], true)) {
        wp_enqueue_script('aldypay-admin', plugin_dir_url(__FILE__) . 'assets/js/admin.js', ['jquery'], null, true);
        wp_localize_script('aldypay-admin', 'aldypayAdmin', ['ajaxUrl' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('aldypay_refund_nonce')]);
    }
}

function add_legacy_refund_metabox($post_type, $post_or_order)
{
    $order = $post_or_order instanceof \WP_Post ? wc_get_order($post_or_order->ID) : (is_object($post_or_order) && method_exists($post_or_order, 'get_id') ? wc_get_order($post_or_order->get_id()) : false);
    if (!$order || 'aldypay' !== $order->get_payment_method() || (!$order->get_meta('_aldypay_wallet_amount') && !$order->get_meta('_aldypay_session_token'))) {
        return;
    }
    $screen = class_exists('\\Automattic\\WooCommerce\\Utilities\\OrderUtil') && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? wc_get_page_screen_id('shop-order') : 'shop_order';
    add_meta_box('aldypay_refund', 'AldyPay refund', __NAMESPACE__ . '\\render_legacy_refund_metabox', $screen, 'side', 'default');
}

function render_legacy_refund_metabox($post_or_order)
{
    $order = $post_or_order instanceof \WP_Post ? wc_get_order($post_or_order->ID) : (is_object($post_or_order) && method_exists($post_or_order, 'get_id') ? wc_get_order($post_or_order->get_id()) : false);
    if (!$order) {
        return;
    }
    $is_legacy = (bool)$order->get_meta('_aldypay_wallet_amount');
    $amount = $is_legacy ? (int)$order->get_meta('_aldypay_wallet_amount') : gateway()->amount($order);
    $tid = $is_legacy ? $order->get_meta('_aldypay_wallet_tid') : $order->get_transaction_id();
    ?>
    <p><strong><?php echo $is_legacy ? 'Wallet payment:' : 'Full payment:'; ?></strong> <?php echo esc_html(number_format($amount)); ?> IRR</p>
    <p><small>Reference: <?php echo esc_html($tid); ?></small></p>
    <?php if ('yes' === $order->get_meta('_aldypay_refunded')) : ?>
        <p style="color:#46b450;">This order has already been refunded.</p>
    <?php else : ?>
        <button type="button" class="button button-secondary aldypay-refund-btn" data-order-id="<?php echo esc_attr($order->get_id()); ?>">Refund</button>
        <span class="spinner" style="float:none;display:none;"></span><p class="aldypay-refund-msg" style="display:none;"></p>
    <?php endif;
}

function process_legacy_refund()
{
    if (!current_user_can('manage_woocommerce') || !wp_verify_nonce($_POST['nonce'] ?? '', 'aldypay_refund_nonce')) {
        wp_send_json_error(['message' => 'دسترسی یا درخواست نامعتبر است.']);
    }
    $order = wc_get_order(absint($_POST['order_id'] ?? 0));
    if (!$order || 'aldypay' !== $order->get_payment_method()) {
        wp_send_json_error(['message' => 'سفارش یافت نشد.']);
    }
    if ('yes' === $order->get_meta('_aldypay_refunded')) {
        wp_send_json_error(['message' => 'این سفارش قبلاً مرجوع شده است.']);
    }
    $is_legacy = (bool)$order->get_meta('_aldypay_wallet_amount');
    if (!$is_legacy && !$order->get_meta('_aldypay_session_token')) {
        wp_send_json_error(['message' => 'اطلاعات پرداخت آلدی‌پی یافت نشد.']);
    }
    $amount = $is_legacy ? (int)$order->get_meta('_aldypay_wallet_amount') : gateway()->amount($order);
    $settings = get_option('woocommerce_aldypay_settings', []);
    $settings = [
        'base_url' => $settings['base_url'] ?? 'https://bo.aldypay.com',
        'username' => $settings['username'] ?? '',
        'password' => $settings['password'] ?? '',
        'storeID' => $settings['storeID'] ?? '',
    ];
    if (!$amount || empty($settings['username']) || empty($settings['password']) || empty($settings['storeID'])) {
        wp_send_json_error(['message' => 'تنظیمات API مرجوعی کامل نیست.']);
    }
    $settings['password'] = \WC_Gateway_AldyPay::decrypt($settings['password']);
    $result = API::legacy_wallet_refund($settings, $order->get_id(), $amount, 'مرجوعی سفارش شماره ' . $order->get_order_number());
    if (is_wp_error($result)) {
        $order->add_order_note('مرجوعی آلدی‌پی ناموفق بود: ' . $result->get_error_message());
        wp_send_json_error(['message' => $result->get_error_message()]);
    }
    $order->update_status('refunded', 'مرجوعی آلدی‌پی با موفقیت انجام شد.');
    $order->update_meta_data('_aldypay_refunded', 'yes');
    $order->save();
    wp_send_json_success(['message' => 'مرجوعی با موفقیت انجام شد.']);
}
