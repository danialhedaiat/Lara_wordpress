<?php
/**
 * Plugin Name: Woo Smart Recommendation
 * Description: پیشنهاد هوشمند و سبک محصولات ووکامرس با قوانین بصری، پیشنهاد دستی، رفتار کاربر، کارت/کاروسل قابل شخصی‌سازی و پیشنهاد محصول در مقالات.
 * Version: 2.0.1
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: Tara Radsafa
 * Text Domain: woo-smart-recommendation
 * Domain Path: /languages
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'WSR_VERSION', '2.0.1' );
define( 'WSR_FILE', __FILE__ );
define( 'WSR_PATH', plugin_dir_path( __FILE__ ) );
define( 'WSR_URL', plugin_dir_url( __FILE__ ) );

require_once WSR_PATH . 'includes/class-wsr-installer.php';
register_activation_hook( __FILE__, array( 'WSR_Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WSR_Installer', 'deactivate' ) );

add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function () {
            if ( current_user_can( 'activate_plugins' ) ) {
                echo '<div class="notice notice-error"><p><strong>Woo Smart Recommendation:</strong> برای اجرا به WooCommerce نیاز دارد.</p></div>';
            }
        } );
        return;
    }

    require_once WSR_PATH . 'includes/class-wsr-db.php';
    require_once WSR_PATH . 'includes/class-wsr-helper.php';
    require_once WSR_PATH . 'includes/class-wsr-rule-engine.php';
    require_once WSR_PATH . 'includes/class-wsr-recommendation-engine.php';
    require_once WSR_PATH . 'includes/class-wsr-tracker.php';
    require_once WSR_PATH . 'includes/class-wsr-frontend.php';
    require_once WSR_PATH . 'admin/class-wsr-admin.php';
    require_once WSR_PATH . 'includes/class-wsr-plugin.php';

    WSR_Installer::maybe_upgrade();
    WSR_Plugin::instance();
}, 20 );
