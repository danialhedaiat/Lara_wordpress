<?php

use AMC\API;

class WC_Gateway_AldyPay extends WC_Payment_Gateway
{
    private $base_url, $client_id, $client_secret, $store_code, $webhook_secret;

    public function __construct()
    {
        $this->id = 'aldypay';
        $this->method_title = 'AldyPay';
        $this->method_description = 'درگاه پرداخت آنلاین آلدی‌پی';
        $this->has_fields = false;
        $this->supports = ['products'];
        $this->init_form_fields();
        $this->init_settings();
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        $this->enabled = $this->get_option('enabled');
        $this->base_url = rtrim((string)$this->get_option('base_url', 'https://bo.aldypay.com'), '/');
        $this->client_id = $this->get_option('username');
        $this->client_secret = self::decrypt($this->get_option('password'));
        $this->store_code = $this->get_option('storeID');
        $this->webhook_secret = $this->ensure_webhook_secret();
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields()
    {
        $this->form_fields = [
            'enabled' => ['title' => 'فعال‌سازی', 'type' => 'checkbox', 'label' => 'فعال کردن درگاه AldyPay', 'default' => 'no'],
            'title' => ['title' => 'عنوان', 'type' => 'text', 'default' => 'پرداخت با آلدی‌پی'],
            'description' => ['title' => 'توضیحات', 'type' => 'textarea', 'default' => 'پرداخت امن از طریق درگاه آلدی‌پی.'],
            'base_url' => ['title' => 'Base URL', 'type' => 'text', 'default' => 'https://bo.aldypay.com', 'description' => 'یک آدرس مشترک برای پرداخت، احراز هویت و مرجوعی. مسیر /api/v1 توسط افزونه اضافه می‌شود.'],
            'username' => ['title' => 'نام کاربری آلدی پی (Client ID)', 'type' => 'text'],
            'password' => ['title' => 'پسورد آلدی پی (Client Secret)', 'type' => 'aldypay_legacy_password'],
            'storeID' => ['title' => 'کد فروشگاه آلدی پی', 'type' => 'text'],
            'debug' => ['title' => 'گزارش خطا', 'type' => 'checkbox', 'label' => 'ثبت لاگ‌های فنی در ووکامرس', 'default' => 'no'],
        ];
    }

    public function process_admin_options()
    {
        $password_field = $this->get_field_key('password');
        $username_field = $this->get_field_key('username');
        $change_key = $password_field . '_change';
        $has_password = !empty($this->get_option('password'));
        $password_for_test = '';
        if ((!$has_password || !empty($_POST[$change_key])) && !empty($_POST[$password_field])) {
            $password_for_test = sanitize_text_field(wp_unslash($_POST[$password_field]));
            $_POST[$password_field] = self::encrypt_legacy_password($password_for_test);
        } else {
            $_POST[$password_field] = $this->get_option('password');
            $password_for_test = self::decrypt($this->get_option('password'));
        }
        $username_for_test = sanitize_text_field(wp_unslash($_POST[$username_field] ?? $this->get_option('username')));
        $base_url_for_test = esc_url_raw(wp_unslash($_POST[$this->get_field_key('base_url')] ?? $this->get_option('base_url')));
        if ($username_for_test && $password_for_test) {
            $credential_test = API::test_credentials($base_url_for_test, $username_for_test, $password_for_test);
            if (is_wp_error($credential_test)) {
                \WC_Admin_Settings::add_error($credential_test->get_error_message());
                return false;
            }
            \WC_Admin_Settings::add_message('اعتبارسنجی اطلاعات آلدی‌پی با موفقیت انجام شد.');
        }
        return parent::process_admin_options();
    }

    private function ensure_webhook_secret()
    {
        $secret = self::decrypt($this->get_option('webhook_secret'));
        if ($secret) {
            return $secret;
        }

        $secret = wp_generate_password(64, true, true);
        $settings = get_option('woocommerce_' . $this->id . '_settings', []);
        $settings = is_array($settings) ? $settings : [];
        $settings['webhook_secret'] = self::encrypt($secret);
        update_option('woocommerce_' . $this->id . '_settings', $settings);
        return $secret;
    }

    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);
        if (!$order || !$this->client_id || !$this->client_secret || !$this->store_code) {
            wc_add_notice($order ? 'تنظیمات درگاه آلدی‌پی کامل نیست.' : 'سفارش یافت نشد.', 'error');
            return ['result' => 'failure'];
        }
        $merchant_id = $this->merchant_order_id($order);

        $return_url = add_query_arg(['order_id' => $order->get_id(), 'key' => $order->get_order_key()], WC()->api_request_url('aldypay_return'));
        $cancel_url = $order->get_cancel_order_url_raw();
        $callback_url = WC()->api_request_url('aldypay_webhook');
        $payload = ['merchantOrderId' => $merchant_id, 'storeCode' => $this->store_code, 'amount' => $this->amount($order), 'returnUrl' => $return_url, 'cancelUrl' => $cancel_url, 'callbackUrl' => $callback_url, 'description' => 'Order #' . $order->get_order_number(), 'invoiceItems' => $this->invoice_items($order)];
        if ($this->webhook_secret) {
            $payload['callbackSigningSecret'] = $this->webhook_secret;
        }
        $res = $this->api()->create_session($payload);
        if (is_wp_error($res) || empty($res['data']['checkoutUrl']) || empty($res['data']['sessionToken'])) {
            wc_add_notice(is_wp_error($res) ? $res->get_error_message() : 'نشست پرداخت ایجاد نشد.', 'error');
            return ['result' => 'failure'];
        }
        $order->update_meta_data('_aldypay_session_token', sanitize_text_field($res['data']['sessionToken']));
        $order->update_meta_data('_aldypay_merchant_order_id', $merchant_id);
        $order->update_status('pending', 'کاربر به درگاه آلدی‌پی هدایت شد.');
        $order->save();
        return ['result' => 'success', 'redirect' => esc_url_raw($res['data']['checkoutUrl'])];
    }

    public function api()
    {
        return new API($this->base_url, $this->client_id, $this->client_secret);
    }

    public function merchant_order_id($order)
    {
        return (string)($order->get_meta('_aldypay_merchant_order_id') ?: mb_substr((string)$order->get_order_number(), 0, 128));
    }

    public function amount($order)
    {
        return (float)('IRR' === $order->get_currency() ? $order->get_total() : $order->get_total() * 10);
    }

    public function invoice_items($order)
    {
        $items = [];
        foreach ($order->get_items() as $item) {
            $q = (float)$item->get_quantity();
            if ($q > 0) {
                $price = (float)$item->get_total() / $q;
                if ('IRR' !== $order->get_currency()) {
                    $price *= 10;
                }
                $items[] = ['title' => mb_substr(wp_strip_all_tags($item->get_name()), 0, 200), 'unitPrice' => round($price, 2), 'quantity' => $q];
            }
        }
        $sum = array_sum(array_map(function ($i) {
            return $i['unitPrice'] * $i['quantity'];
        }, $items));
        return $items && abs($sum - $this->amount($order)) < 0.01 ? $items : [];
    }

    public static function encrypt($value)
    {
        $iv = substr(hash('sha256', wp_salt('nonce')), 0, 16);
        return $value ? 'ALDYPAY:' . base64_encode(openssl_encrypt($value, 'AES-256-CBC', wp_salt('auth'), 0, $iv)) : '';
    }

    public static function encrypt_legacy_password($value)
    {
        if (!$value) {
            return '';
        }
        $iv = openssl_random_pseudo_bytes(16);
        return 'ALDYPAP_ENC:' . base64_encode($iv . openssl_encrypt($value, 'AES-256-CBC', wp_salt('AUTH_KEY'), 0, $iv));
    }

    public static function decrypt($value)
    {
        $iv = substr(hash('sha256', wp_salt('nonce')), 0, 16);
        if (0 === strpos((string)$value, 'ALDYPAY:')) {
            return (string)openssl_decrypt(base64_decode(substr($value, 8)), 'AES-256-CBC', wp_salt('auth'), 0, $iv);
        }
        // Preserve compatibility with credentials encrypted by the previous plugin version.
        if (0 === strpos((string)$value, 'ALDYPAP_ENC:')) {
            $data = base64_decode(substr($value, 12));
            return $data ? (string)openssl_decrypt(substr($data, 16), 'AES-256-CBC', wp_salt('AUTH_KEY'), 0, substr($data, 0, 16)) : '';
        }
        return (string)$value;
    }

    public function generate_aldypay_legacy_password_html($key, $data)
    {
        $field_key = $this->get_field_key($key);
        $has_password = !empty($this->get_option('password'));
        $change_key = $field_key . '_change';
        $data = wp_parse_args($data, ['title' => '', 'class' => '', 'css' => '', 'description' => '', 'desc_tip' => false, 'custom_attributes' => []]);
        ob_start();
        ?>
        <tr valign="top"><th scope="row" class="titledesc"><label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?></label><?php echo $this->get_tooltip_html($data); ?></th><td class="forminp"><fieldset>
        <input class="input-text regular-input <?php echo esc_attr($data['class']); ?>" type="password" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" placeholder="<?php echo $has_password ? 'رمز عبور جدید را وارد کنید' : 'رمز عبور آلدی پی'; ?>" autocomplete="new-password" <?php disabled($has_password, true); ?> <?php echo $this->get_custom_attribute_html($data); ?> />
        <?php if ($has_password) : ?><p style="margin:6px 0 0;"><span style="color:#46b450;">✓ رمز عبور ذخیره شده است</span> &nbsp; <label><input type="checkbox" name="<?php echo esc_attr($change_key); ?>" value="1" onchange="document.getElementById('<?php echo esc_js($field_key); ?>').disabled = !this.checked;"> تغییر رمز عبور</label></p><?php endif; ?>
        <?php echo $this->get_description_html($data); ?></fieldset></td></tr>
        <?php
        return ob_get_clean();
    }
}
