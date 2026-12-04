<?php

namespace AMC;

class API
{
    private $base_url, $client_id, $client_secret;

    public function __construct($base_url, $client_id, $client_secret)
    {
        $this->base_url = self::normalize_base_url($base_url);
        $this->client_id = (string)$client_id;
        $this->client_secret = (string)$client_secret;
    }

    public function create_session(array $payload)
    {
        $token = $this->get_access_token();
        return is_wp_error($token) ? $token : $this->request('POST', '/wpg/session', $payload, ['Authorization' => 'Bearer ' . $token]);
    }

    public function get_session($token)
    {
        $access_token = $this->get_access_token();
        return is_wp_error($access_token) ? $access_token : $this->request('GET', '/wpg/session/' . rawurlencode($token) . '/verify', [], ['Authorization' => 'Bearer ' . $access_token]);
    }

    public function confirm_session($session_token, $merchant_order_id)
    {
        $access_token = $this->get_access_token();
        return is_wp_error($access_token) ? $access_token : $this->request('POST', '/wpg/session/' . rawurlencode($session_token) . '/confirm', ['merchantOrderId' => $merchant_order_id], ['Authorization' => 'Bearer ' . $access_token]);
    }

    /** Tests merchant credentials without creating a payment session. */
    public static function test_credentials($base_url, $client_id, $client_secret)
    {
        $response = wp_remote_post(self::normalize_base_url($base_url) . '/api/v1/vendors/auth/login', [
            'timeout' => 30,
            'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body' => wp_json_encode(['username' => $client_id, 'password' => $client_secret]),
        ]);
        if (is_wp_error($response)) {
            return new \WP_Error('aldypay_credential_connection', 'خطا در اتصال به آلدی‌پی: ' . $response->get_error_message());
        }
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (wp_remote_retrieve_response_code($response) >= 200 && wp_remote_retrieve_response_code($response) < 300 && is_array($body) && !empty($body['access_token'])) {
            return true;
        }
        return new \WP_Error('aldypay_credentials_invalid', (string)($body['detail'] ?? $body['title'] ?? $body['message']['description'] ?? 'نام کاربری یا رمز عبور آلدی‌پی معتبر نیست.'));
    }

    private function get_access_token()
    {
        $key = 'aldypay_wpg_token_' . md5($this->base_url . $this->client_id);
        if ($token = get_transient($key)) {
            return $token;
        }
        $res = wp_remote_post($this->base_url . '/api/v1/vendors/auth/login', [
            'timeout' => 30, 'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body' => wp_json_encode(['username' => $this->client_id, 'password' => $this->client_secret]),
        ]);
        $body = $this->decode($res);
        if (is_wp_error($body)) {
            return $body;
        }
        if (empty($body['access_token'])) {
            return new \WP_Error('aldypay_auth', $this->message($body, 'احراز هویت آلدی‌پی ناموفق بود.'));
        }
        set_transient($key, $body['access_token'], max(60, (int)($body['expires_in'] ?? 300) - 60));
        return $body['access_token'];
    }

    private function request($method, $path, $data = [], $headers = [])
    {
        $args = ['method' => $method, 'timeout' => 30, 'headers' => array_merge(['Accept' => 'application/json'], $headers)];
        $url = $this->base_url . '/api/v1' . $path;
        if ('GET' !== $method) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body'] = wp_json_encode($data);
        }
        return $this->decode(wp_remote_request($url, $args));
    }

    private function decode($response)
    {
        if (is_wp_error($response)) {
            return $response;
        }
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($body)) {
            return new \WP_Error('aldypay_response', 'پاسخ نامعتبر از آلدی‌پی دریافت شد.');
        }
        $code = wp_remote_retrieve_response_code($response);
        return $code >= 200 && $code < 300 ? $body : new \WP_Error('aldypay_api', $this->message($body, 'خطا در ارتباط با آلدی‌پی.'), ['status' => $code]);
    }

    private function message($body, $fallback)
    {
        return (string)($body['detail'] ?? $body['title'] ?? $body['message']['description'] ?? $body['message']['code'] ?? $fallback);
    }

    /** Legacy wallet-refund API kept for orders paid using the previous flow. */
    public static function legacy_wallet_refund(array $settings, $invoice_number, $amount, $description)
    {
        $base = self::normalize_base_url($settings['base_url'] ?? 'https://bo.aldypay.com');
        $login = wp_remote_post($base . '/api/v1/vendors/auth/login', [
            'timeout' => 30,
            'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body' => wp_json_encode(['username' => $settings['username'] ?? '', 'password' => $settings['password'] ?? '']),
        ]);
        if (is_wp_error($login)) {
            return $login;
        }
        $login_body = json_decode(wp_remote_retrieve_body($login), true);
        if (!is_array($login_body) || empty($login_body['access_token'])) {
            return new \WP_Error('aldypay_refund_auth', 'خطا در احراز هویت مرجوعی آلدی‌پی.');
        }
        $refund = wp_remote_post($base . '/api/v1/vendors/aldypay/refund', [
            'timeout' => 30,
            'headers' => ['Authorization' => 'Bearer ' . $login_body['access_token'], 'Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body' => wp_json_encode(['amount' => (string)$amount, 'store_code' => $settings['storeID'] ?? '', 'description' => $description, 'invoice_number' => (string)$invoice_number]),
        ]);
        if (is_wp_error($refund)) {
            return $refund;
        }
        $body = json_decode(wp_remote_retrieve_body($refund), true);
        if (!is_array($body)) {
            return new \WP_Error('aldypay_refund_response', 'پاسخ نامعتبر از آلدی‌پی دریافت شد.');
        }
        $success = wp_remote_retrieve_response_code($refund) >= 200 && wp_remote_retrieve_response_code($refund) < 300 && (($body['message']['code'] ?? '') === 'Payments.RefundProcessed' || !empty($body['success']) || (int)($body['code'] ?? 0) === 200);
        return $success ? $body : new \WP_Error('aldypay_refund_failed', (string)($body['data']['description'] ?? $body['message']['description'] ?? $body['detail'] ?? 'مرجوعی آلدی‌پی ناموفق بود.'));
    }

    private static function normalize_base_url($base_url)
    {
        return preg_replace('#/api/v1$#', '', rtrim((string)$base_url, '/'));
    }
}
