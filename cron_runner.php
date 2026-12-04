<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| LaraStores Cron Runner - Optimized / Protected
|--------------------------------------------------------------------------
|
| cPanel Cron:
| * * * * * /usr/local/bin/php /home/h415632/public_html/cron_runner.php
|
| نکات:
| - فقط از CLI اجرا می‌شود؛ اجرای مستقیم از مرورگر مسدود است.
| - SYNC_API_TOKEN مستقیماً از /home/h415632/api/.env خوانده می‌شود.
| - توکن داخل URL قرار نمی‌گیرد و با Header ارسال می‌شود.
| - همزمان فقط یک Cron Runner اجرا می‌شود.
| - در هر اجرا حداکثر چند Job اجرا می‌شود تا Load ناگهانی ایجاد نشود.
| - State و Error Log خارج از public_html نگهداری می‌شوند.
|
*/

// -------------------------------------------------------------------------
// فقط CLI - جلوگیری از اجرای cron_runner.php از طریق وب
// -------------------------------------------------------------------------
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Asia/Tehran');

// -------------------------------------------------------------------------
// تنظیمات اصلی
// -------------------------------------------------------------------------
const API_BASE = 'https://api.larastores.ir/api';
const LARAVEL_ENV_FILE = '/home/h415632/api/.env';
const RUNTIME_DIR = '/home/h415632/cron_runtime';

// برای جلوگیری از Burst، در هر اجرای cron بیشتر از این تعداد Job اجرا نشود.
const MAX_JOBS_PER_RUN = 3;

// بعد از این مدت، Job جدیدی در همان Runner شروع نشود.
// Job در حال اجرا قطع نمی‌شود؛ فقط Job بعدی به Cron بعدی موکول می‌شود.
const MAX_RUN_SECONDS = 180;

// فاصله‌ی خیلی کوتاه بین درخواست‌ها برای اینکه پشت‌سرهم Hammer نشوند.
const PAUSE_BETWEEN_JOBS_US = 300000;


// -------------------------------------------------------------------------
// Helper Functions
// -------------------------------------------------------------------------

function readEnvValue(string $file, string $key): ?string
{
    if (!is_file($file) || !is_readable($file)) {
        return null;
    }

    $lines = @file($file, FILE_IGNORE_NEW_LINES);

    if (!is_array($lines)) {
        return null;
    }

    $prefix = $key . '=';

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '' || strpos($trimmed, '#') === 0) {
            continue;
        }

        if (strpos($trimmed, $prefix) !== 0) {
            continue;
        }

        $value = trim(substr($trimmed, strlen($prefix)));

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];

            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        return trim($value);
    }

    return null;
}

function loadCronState(string $stateFile): array
{
    if (!is_file($stateFile)) {
        return [];
    }

    $decoded = json_decode((string) @file_get_contents($stateFile), true);

    return is_array($decoded) ? $decoded : [];
}

function saveCronState(string $stateFile, array $state): void
{
    $json = json_encode(
        $state,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    );

    if (!is_string($json)) {
        return;
    }

    $tmpFile = $stateFile . '.tmp';

    if (@file_put_contents($tmpFile, $json, LOCK_EX) !== false) {
        @rename($tmpFile, $stateFile);
    }
}

function responsePreview($response, int $maxLength = 1500): string
{
    if (!is_string($response)) {
        return '';
    }

    $text = trim(strip_tags($response));

    if (strlen($text) > $maxLength) {
        $text = substr($text, 0, $maxLength) . '...';
    }

    return $text;
}

function responseLooksSuccessful($response, int $httpCode, int $curlErrno): bool
{
    if ($response === false || $curlErrno !== 0) {
        return false;
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        return false;
    }

    $body = trim((string) $response);

    // بعضی endpointهای موفق مثل sendOrders پاسخ خالی دارند.
    if ($body === '') {
        return true;
    }

    $decoded = json_decode($body, true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        if (array_key_exists('success', $decoded) && $decoded['success'] === false) {
            return false;
        }

        return true;
    }

    // Endpointهای متنی قدیمی همیشه HTTP status دقیق ندارند،
    // بنابراین خطاهای شناخته‌شده را از متن هم تشخیص می‌دهیم.
    $lower = strtolower($body);

    $failureMarkers = [
        'invalid shop',
        'not supported',
        'rahkaran login failed',
        'login failed',
        'cashier login failed',
        'credentials are not configured',
        'no stock response',
        'no price response',
        'sync_api_token is not configured',
        'unauthorized sync request',
        'fatal error',
        'uncaught exception',
    ];

    foreach ($failureMarkers as $marker) {
        if (strpos($lower, $marker) !== false) {
            return false;
        }
    }

    return true;
}

function writeCronError(
    string $logFile,
    string $name,
    string $url,
    int $httpCode,
    int $curlErrno,
    string $curlError,
    float $duration,
    $response
): void {
    $body = responsePreview($response, 2000);

    $log =
        "\n\n========================================\n" .
        "DATE: " . date('Y-m-d H:i:s') . "\n" .
        "JOB: {$name}\n" .
        "URL: {$url}\n" .
        "HTTP: {$httpCode}\n" .
        "CURL_ERRNO: {$curlErrno}\n" .
        "CURL_ERROR: {$curlError}\n" .
        "DURATION: {$duration}s\n" .
        "RESPONSE:\n{$body}\n" .
        "========================================\n";

    @file_put_contents($logFile, $log, FILE_APPEND | LOCK_EX);
}

function writeFatalCronError(string $logFile, string $message): void
{
    $log =
        "\n[" . date('Y-m-d H:i:s') . "] FATAL: {$message}\n";

    @file_put_contents($logFile, $log, FILE_APPEND | LOCK_EX);
}

function jobLastTouch(array $state, string $name): int
{
    if (!isset($state[$name]) || !is_array($state[$name])) {
        return 0;
    }

    $jobState = $state[$name];

    return max(
        (int) ($jobState['last_attempt'] ?? 0),
        (int) ($jobState['last_completed'] ?? 0),
        (int) ($jobState['last_run'] ?? 0) // سازگاری با cron_state قدیمی
    );
}


// -------------------------------------------------------------------------
// Runtime directory - خارج از public_html
// -------------------------------------------------------------------------
if (!is_dir(RUNTIME_DIR)) {
    @mkdir(RUNTIME_DIR, 0700, true);
}

if (!is_dir(RUNTIME_DIR) || !is_writable(RUNTIME_DIR)) {
    error_log('LaraStores cron: runtime directory is not writable: ' . RUNTIME_DIR);
    exit(1);
}

$lockFile = RUNTIME_DIR . '/larastores_cron_runner.lock';
$stateFile = RUNTIME_DIR . '/cron_state.json';
$logFile = RUNTIME_DIR . '/cron_errors.log';


// -------------------------------------------------------------------------
// Token را از .env خود Laravel بخوان
// -------------------------------------------------------------------------
$syncToken = readEnvValue(LARAVEL_ENV_FILE, 'SYNC_API_TOKEN');

if (
    $syncToken === null ||
    $syncToken === '' ||
    preg_match('/[\r\n]/', $syncToken)
) {
    writeFatalCronError(
        $logFile,
        'SYNC_API_TOKEN could not be read safely from ' . LARAVEL_ENV_FILE
    );
    exit(1);
}


// -------------------------------------------------------------------------
// cURL لازم است
// -------------------------------------------------------------------------
if (!function_exists('curl_init')) {
    writeFatalCronError($logFile, 'PHP cURL extension is not available.');
    exit(1);
}


// -------------------------------------------------------------------------
// جلوگیری از اجرای همزمان دو Cron Runner
// -------------------------------------------------------------------------
$lock = @fopen($lockFile, 'c');

if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit;
}


// -------------------------------------------------------------------------
// JOBS
// -------------------------------------------------------------------------
//
// ترتیب اولویت:
// 1) سفارش‌ها
// 2) Stock / Price / Website Update
// 3) Source Product Sync
// 4) Rahkaran Product ID
//
// خود Laravel هم برای هر فروشگاه shop-heavy-sync lock دارد.
// این Runner نیز درخواست‌ها را Sequential می‌فرستد.
//
// Batchهای فعلی از .env:
// LARA_SYNC_BATCH=150
// TABIATSHOP_SYNC_BATCH=200
//
$jobs = [

    // =========================================================
    // ORDERS
    // =========================================================

    'orders_sync_lara' => [
        'enabled' => true,
        'path' => '/orders/sync/lara',
        'interval_seconds' => 300,
        'timeout' => 180,
        'priority' => 10,
    ],

    'orders_send_lara' => [
        'enabled' => true,
        'path' => '/orders/send/lara',
        'interval_seconds' => 600, // هر 10 دقیقه
        'timeout' => 300,
        'priority' => 11,
    ],

    'orders_sync_tabiatshop' => [
        'enabled' => true,
        'path' => '/orders/sync/tabiatshop',
        'interval_seconds' => 300,
        'timeout' => 180,
        'priority' => 10,
    ],

    'orders_send_tabiatshop' => [
        'enabled' => true,
        'path' => '/orders/send/tabiatshop',
        'interval_seconds' => 360, // هر 6 دقیقه
        'timeout' => 300,
        'priority' => 11,
    ],


    // =========================================================
    // TABIATSHOP - PRICE / STOCK / WEBSITE
    // Batch = 200
    // =========================================================

    'stock_tabiatshop' => [
        'enabled' => true,
        'path' => '/products/sync/stock/tabiatshop',
        'interval_seconds' => 300,
        'timeout' => 300,
        'priority' => 20,
    ],

    'price_tabiatshop' => [
        'enabled' => true,
        'path' => '/products/sync/price/tabiatshop',
        'interval_seconds' => 800,
        'timeout' => 300,
        'priority' => 21,
    ],

    'tabiat_update' => [
        'enabled' => true,
        // از Route عمومی و تست‌شده استفاده می‌کنیم.
        'path' => '/products/update/site/tabiatshop',
        'interval_seconds' => 300,
        'timeout' => 300,
        'priority' => 22,
    ],


    // =========================================================
    // LARA - PRICE / STOCK / WEBSITE
    // Batch = 150
    // =========================================================

    'stock_lara' => [
        'enabled' => true,
        'path' => '/products/sync/stock/lara',
        'interval_seconds' => 300,
        'timeout' => 300,
        'priority' => 20,
    ],

    'price_lara' => [
        'enabled' => true,
        'path' => '/products/sync/price/lara',
        // Batch بزرگ‌تر است؛ اجازه بده اجرای قبلی کامل شود.
        'interval_seconds' => 180,
        'timeout' => 300,
        'priority' => 21,
    ],

    'lara_update' => [
        'enabled' => true,
        'path' => '/products/update/site/lara',
        // بعد از refresh قیمت، فرصت کافی برای ارسال به سایت وجود داشته باشد.
        'interval_seconds' => 180,
        'timeout' => 300,
        'priority' => 22,
    ],


    // =========================================================
    // PRODUCT SOURCE SYNC
    // =========================================================

    'tabiat_sync_products' => [
        'enabled' => true,
        'path' => '/tabiat/sync/products',
        'interval_seconds' => 3600, // هر 1 ساعت
        'timeout' => 300,
        'priority' => 40,
    ],

    'lara_sync_products' => [
        'enabled' => true,
        'path' => '/lara/sync/products',
        'interval_seconds' => 3600, // هر 1 ساعت
        'timeout' => 300,
        'priority' => 40,
    ],


    // =========================================================
    // RAHKARAN PRODUCT ID
    // =========================================================

    'products_sync_id' => [
        'enabled' => true,
        'path' => '/products/sync/id',
        'interval_seconds' => 1800, // هر 10 دقیقه
        'timeout' => 300,
        'priority' => 50,
    ],
];


// -------------------------------------------------------------------------
// اجرا
// -------------------------------------------------------------------------
try {
    $state = loadCronState($stateFile);
    $runnerStartedAt = microtime(true);
    $now = time();

    $dueJobs = [];
    $sequence = 0;

    foreach ($jobs as $name => $job) {
        $sequence++;

        if (empty($job['enabled'])) {
            continue;
        }

        $interval = max(60, (int) ($job['interval_seconds'] ?? 60));
        $lastTouch = jobLastTouch($state, $name);

        if ($lastTouch > 0 && ($now - $lastTouch) < $interval) {
            continue;
        }

        $dueJobs[] = [
            'name' => $name,
            'job' => $job,
            'last_touch' => $lastTouch,
            'priority' => (int) ($job['priority'] ?? 100),
            'sequence' => $sequence,
        ];
    }

    /*
     * قدیمی‌ترین Jobهای Due اول اجرا می‌شوند تا Jobهای ساعتی
     * به خاطر Jobهای 2 دقیقه‌ای Starve نشوند.
     *
     * اگر چند Job هرگز اجرا نشده باشند، priority ترتیب اولیه را تعیین می‌کند.
     */
    $criticalJobRank = [
        // ابتدا تغییر قیمت لار از راهکاران خوانده شود، سپس به سایت ارسال شود.
        'price_lara' => 0,
        'lara_update' => 1,
    ];

    usort($dueJobs, static function (array $a, array $b) use ($criticalJobRank): int {
        $rankA = $criticalJobRank[$a['name']] ?? 100;
        $rankB = $criticalJobRank[$b['name']] ?? 100;

        if ($rankA !== $rankB) {
            return $rankA <=> $rankB;
        }

        if ($a['last_touch'] !== $b['last_touch']) {
            return $a['last_touch'] <=> $b['last_touch'];
        }

        if ($a['priority'] !== $b['priority']) {
            return $a['priority'] <=> $b['priority'];
        }

        return $a['sequence'] <=> $b['sequence'];
    });

    $executedJobs = 0;

    foreach ($dueJobs as $item) {
        if ($executedJobs >= MAX_JOBS_PER_RUN) {
            break;
        }

        if ((microtime(true) - $runnerStartedAt) >= MAX_RUN_SECONDS) {
            break;
        }

        $name = $item['name'];
        $job = $item['job'];
        $url = API_BASE . $job['path'];

        /*
         * قبل از HTTP ثبت می‌شود تا اگر process وسط درخواست مرد،
         * Job پشت سرهم Hammer نشود.
         */
        $startedTimestamp = time();

        $state[$name] = array_merge(
            is_array($state[$name] ?? null) ? $state[$name] : [],
            [
                'last_attempt' => $startedTimestamp,
                'last_status' => 'running',
                'last_http' => null,
                'last_duration' => null,
                'last_response' => null,
            ]
        );

        saveCronState($stateFile, $state);

        $started = microtime(true);
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,

            // API نباید Redirect داشته باشد؛ عدم Follow از نشت Header token
            // به مقصد احتمالی دیگر جلوگیری می‌کند.
            CURLOPT_FOLLOWLOCATION => false,

            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => max(30, (int) ($job['timeout'] ?? 240)),
            CURLOPT_USERAGENT => 'LaraStores-CronRunner/5.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADER => false,

            // Token در URL نیست و وارد access log / history نمی‌شود.
            CURLOPT_HTTPHEADER => [
                'X-Sync-Token: ' . $syncToken,
                'Accept: application/json, text/plain;q=0.9, */*;q=0.8',
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = (string) curl_error($ch);
        $curlErrno = (int) curl_errno($ch);

        curl_close($ch);

        $duration = round(microtime(true) - $started, 2);
        $completedTimestamp = time();

        $ok = responseLooksSuccessful(
            $response,
            $httpCode,
            $curlErrno
        );

        $state[$name] = [
            'last_attempt' => $startedTimestamp,
            'last_completed' => $completedTimestamp,
            'last_status' => $ok ? 'success' : 'error',
            'last_http' => $httpCode,
            'last_duration' => $duration,
            'last_response' => responsePreview($response),
        ];

        saveCronState($stateFile, $state);

        if (!$ok) {
            writeCronError(
                $logFile,
                $name,
                $url,
                $httpCode,
                $curlErrno,
                $curlError,
                $duration,
                $response
            );
        }

        $executedJobs++;

        if ($executedJobs < MAX_JOBS_PER_RUN) {
            usleep(PAUSE_BETWEEN_JOBS_US);
        }
    }
} catch (Throwable $e) {
    writeFatalCronError(
        $logFile,
        get_class($e) . ': ' . $e->getMessage()
    );
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
