<?php
$rtlLicenseFilePath = __DIR__ . DIRECTORY_SEPARATOR . 'RTL_License_57fb8c81264fda5b.php';

if (is_file($rtlLicenseFilePath) && extension_loaded('ionCube Loader')) {
    require_once $rtlLicenseFilePath;
}
unset($rtlLicenseFilePath);

define('THEME_INC_PATH', get_template_directory() . '/inc/');

$boomThemeVersion = (string) wp_get_theme(get_template())->get('Version');
if ($boomThemeVersion !== '' && !defined('BOOM_VERSION')) {
    define('BOOM_VERSION', $boomThemeVersion);
}
unset($boomThemeVersion);

require_once THEME_INC_PATH . 'core/bootstrap.php';
require_once THEME_INC_PATH . 'stores/advanced.php';
require_once THEME_INC_PATH . 'stores/appearance.php';
require_once THEME_INC_PATH . 'stores/commerce.php';
require_once THEME_INC_PATH . 'stores/core-sources.php';
require_once THEME_INC_PATH . 'stores/currency.php';
require_once THEME_INC_PATH . 'stores/demos.php';
require_once THEME_INC_PATH . 'stores/developer.php';
require_once THEME_INC_PATH . 'stores/layouts.php';
require_once THEME_INC_PATH . 'stores/messaging.php';
require_once THEME_INC_PATH . 'stores/multivendor.php';
require_once THEME_INC_PATH . 'stores/optimization.php';
require_once THEME_INC_PATH . 'stores/reviews.php';
require_once THEME_INC_PATH . 'stores/shop.php';
require_once THEME_INC_PATH . 'stores/sms.php';
require_once THEME_INC_PATH . 'stores/theme.php';
require_once THEME_INC_PATH . 'stores/users.php';
require_once THEME_INC_PATH . 'stores/wallet.php';

require_once THEME_INC_PATH . 'rest-origin-guard.php';
require_once THEME_INC_PATH . 'theme-settings.php';
require_once THEME_INC_PATH . 'theme-setup.php';
require_once THEME_INC_PATH . 'pwa-manifest.php';
require_once THEME_INC_PATH . 'otp-setting.php';
require_once THEME_INC_PATH . 'api-access.php';
require_once THEME_INC_PATH . 'woocommerce-setup.php';
require_once THEME_INC_PATH . 'archive-filters.php';
require_once THEME_INC_PATH . 'cart-sync.php';
require_once THEME_INC_PATH . 'product-fields.php';
require_once THEME_INC_PATH . 'wishlist.php';
require_once THEME_INC_PATH . 'wallet.php';
require_once THEME_INC_PATH . 'currency-manager.php';
require_once THEME_INC_PATH . 'external-pages.php'; // 🔥 مدیریت صفحات خارجی
require_once THEME_INC_PATH . 'seo-product-support.php'; // 🔥 پشتیبانی SEO برای محصولات
require_once THEME_INC_PATH . 'bot-seo-fix.php'; // 🤖 رفع مشکلات SEO بات‌ها
require_once THEME_INC_PATH . 'invoice-maker.php';
require_once THEME_INC_PATH . 'address-manager.php'; // 🔥 مدیریت آدرس‌های کاربران
require_once THEME_INC_PATH . 'checkout-settings.php'; // 🔥 تنظیمات صفحه پرداخت
require_once THEME_INC_PATH . 'checkout-ui.php';
require_once THEME_INC_PATH . 'page-builder.php'; // 🔥 صفحه‌ساز محصولات و بلاگ
require_once THEME_INC_PATH . 'ai-comments.php'; // 🤖 هوش مصنوعی برای کامنت‌ها
require_once THEME_INC_PATH . 'video-tv.php';
require_once THEME_INC_PATH . 'multivendor/bootstrap.php';
require_once THEME_INC_PATH . 'theme-functions.php';
