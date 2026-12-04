<?php
/**
 * Plugin Name: Tara Delivery Time for WooCommerce
 * Description: انتخاب تاریخ شمسی و بازه زمانی تحویل فقط برای مشتریان استان تهران و شهر تهران. سازگار با HPOS و PHP 7.4.
 * Version: 1.2.1
 * Author: Tara Custom
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 * Text Domain: tara-delivery-time
 */

if (!defined('ABSPATH')) exit;

final class Tara_Delivery_Time {
    const VERSION = '1.2.1';
    const DB_OPTION = 'tdt_settings_v2_json';
    const OPTION  = 'tdt_settings';
    const META_DATE = '_tdt_delivery_date';
    const META_SLOT = '_tdt_delivery_slot';
    const META_LABEL = '_delivery_time';
    const META_LOCATION_MODE = '_tdt_location_mode';

    private static $instance = null;
    private static $status_guard_lock = false;

    public static function instance() {
        if (null === self::$instance) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action('before_woocommerce_init', array($this, 'declare_compatibility'));

        // Register the admin page independently from WooCommerce boot timing.
        // This keeps "WooCommerce > زمان تحویل" visible even when another
        // plugin changes plugin-load order or WooCommerce initializes late.
        add_action('admin_menu', array($this, 'admin_menu'), 99);
        add_action('admin_init', array($this, 'maybe_save_settings'), 20);
        add_action('admin_post_tdt_save_settings', array($this, 'save_settings_action'));
        add_action('admin_enqueue_scripts', array($this, 'admin_assets'));

        add_action('plugins_loaded', array($this, 'boot'), 20);
        register_activation_hook(__FILE__, array($this, 'activate'));
    }

    public function declare_compatibility() {
        if (class_exists('Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
            Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        }
    }

    public function activate() {
        // v1.2 stores the complete configuration in one JSON row and reads it
        // directly from the database. Existing settings are imported only once.
        $this->ensure_v2_storage();
    }

    public function boot() {
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', function () {
                if (current_user_can('activate_plugins')) {
                    echo '<div class="notice notice-error"><p>افزونه Tara Delivery Time برای اجرا به WooCommerce نیاز دارد.</p></div>';
                }
            });
            return;
        }

        // Product preparation delay.
        add_action('woocommerce_product_options_shipping', array($this, 'product_field'));
        add_action('woocommerce_admin_process_product_object', array($this, 'save_product_field'));

        // Checkout selector and validation.
        add_action('woocommerce_before_checkout_billing_form', array($this, 'checkout_field'), 5);
        add_action('woocommerce_checkout_process', array($this, 'validate_checkout_process'), 5);
        add_action('woocommerce_after_checkout_validation', array($this, 'validate_checkout'), 25, 2);
        add_action('woocommerce_checkout_create_order', array($this, 'save_checkout_to_order'), 25, 2);
        add_action('wp_enqueue_scripts', array($this, 'frontend_assets'));

        // Order/admin/email display.
        add_action('woocommerce_admin_order_data_after_billing_address', array($this, 'show_order_delivery'), 25);
        add_action('woocommerce_order_details_after_order_table', array($this, 'show_order_delivery'), 25);
        add_action('woocommerce_email_after_order_table', array($this, 'show_email_delivery'), 25, 4);

        // Orders list column, both HPOS and classic orders.
        add_filter('manage_woocommerce_page_wc-orders_columns', array($this, 'hpos_columns'));
        add_action('manage_woocommerce_page_wc-orders_custom_column', array($this, 'hpos_column_content'), 10, 2);
        add_filter('manage_edit-shop_order_columns', array($this, 'legacy_columns'));
        add_action('manage_shop_order_posts_custom_column', array($this, 'legacy_column_content'), 10, 2);

        // Keep paid physical orders in Processing and fix cancelled->completed race path.
        add_filter('woocommerce_payment_complete_order_status', array($this, 'force_processing_after_payment'), 999, 3);
        add_action('woocommerce_order_status_changed', array($this, 'guard_cancelled_to_completed'), 999, 4);
    }

    private function defaults() {
        return array(
            'enabled' => 'yes',
            'required' => 'yes',
            'title' => 'انتخاب زمان تحویل',
            'start_days' => 1,
            'show_days' => 7,
            'lead_hours' => 2,
            'excluded_weekdays' => array('friday'),
            'excluded_dates' => '', // Stored internally as Gregorian YYYY-MM-DD.
            'slot_capacity' => 0,
            'force_processing' => 'yes',
            'fix_cancelled_completed' => 'yes',
            'slots' => array(
                'saturday'  => '09:00-12:00,12:00-15:00,15:00-18:00,18:00-21:00',
                'sunday'    => '09:00-12:00,12:00-15:00,15:00-18:00,18:00-21:00',
                'monday'    => '09:00-12:00,12:00-15:00,15:00-18:00,18:00-21:00',
                'tuesday'   => '09:00-12:00,12:00-15:00,15:00-18:00,18:00-21:00',
                'wednesday' => '09:00-12:00,12:00-15:00,15:00-18:00,18:00-21:00',
                'thursday'  => '09:00-12:00,12:00-15:00,15:00-18:00,18:00-21:00',
                'friday'    => '',
            ),
        );
    }


    /**
     * v1.2 persistence
     * ----------------
     * The old versions mixed defaults, a serialized option and multiple flat
     * options. If one option was missing/cached as missing, defaults could be
     * loaded again and appear to "win" over the administrator's values.
     *
     * v1.2 has one canonical JSON row. Runtime reads and writes it directly
     * through $wpdb, bypassing the WordPress object-cache for this setting.
     * Defaults are used only for keys that have NEVER been stored.
     */
    private function flat_key($suffix) {
        return 'tdt_cfg_' . $suffix;
    }

    private function direct_option_value($name, $missing = null) {
        global $wpdb;
        $raw = $wpdb->get_var($wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
            $name
        ));
        if ($raw === null) return $missing;
        return maybe_unserialize($raw);
    }

    private function read_v2_settings() {
        global $wpdb;
        $raw = $wpdb->get_var($wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
            self::DB_OPTION
        ));
        if ($raw === null || $raw === '') return null;
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function write_v2_settings($settings) {
        global $wpdb;
        $json = wp_json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json) || $json === '') return false;

        $sql = $wpdb->prepare(
            "INSERT INTO {$wpdb->options} (option_name, option_value, autoload)
             VALUES (%s, %s, 'no')
             ON DUPLICATE KEY UPDATE option_value = VALUES(option_value), autoload = 'no'",
            self::DB_OPTION,
            $json
        );
        $result = $wpdb->query($sql);

        // Clear every options cache bucket that can remember an old/missing row.
        wp_cache_delete(self::DB_OPTION, 'options');
        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');

        if ($result === false) return false;
        $check = $this->read_v2_settings();
        return is_array($check) && wp_json_encode($check, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) === $json;
    }

    private function legacy_settings_for_migration() {
        $d = $this->defaults();
        $base = $d;

        // First import the old bundled option, if it exists.
        $legacy = $this->direct_option_value(self::OPTION, null);
        if (is_array($legacy)) {
            foreach ($d as $key => $default_value) {
                if ($key === 'slots') continue;
                if (array_key_exists($key, $legacy)) $base[$key] = $legacy[$key];
            }
            if (isset($legacy['slots']) && is_array($legacy['slots'])) {
                $base['slots'] = array_replace($d['slots'], $legacy['slots']);
            }
        }

        // Then overlay v1.1.3-v1.1.5 flat options. Direct DB reads are used so
        // stale object-cache entries cannot turn a saved value into a default.
        foreach (array('enabled','required','title','start_days','show_days','lead_hours','excluded_dates','slot_capacity','force_processing','fix_cancelled_completed') as $key) {
            $value = $this->direct_option_value($this->flat_key($key), null);
            if ($value !== null) $base[$key] = $value;
        }

        $weekdays = $this->direct_option_value($this->flat_key('excluded_weekdays'), null);
        if ($weekdays !== null) {
            $weekdays = (string) $weekdays;
            $base['excluded_weekdays'] = $weekdays === '' ? array() : array_values(array_filter(array_map('trim', explode(',', $weekdays))));
        }

        foreach (array_keys($this->day_labels()) as $day) {
            $value = $this->direct_option_value($this->flat_key('slot_' . $day), null);
            if ($value !== null) $base['slots'][$day] = (string) $value;
        }

        return $base;
    }

    private function ensure_v2_storage() {
        $stored = $this->read_v2_settings();
        if (is_array($stored)) return true;
        return $this->write_v2_settings($this->legacy_settings_for_migration());
    }

    private function settings() {
        $this->ensure_v2_storage();
        $d = $this->defaults();
        $stored = $this->read_v2_settings();
        if (!is_array($stored)) $stored = array();

        // Stored values always win. Defaults only fill genuinely absent keys.
        $s = $d;
        foreach ($d as $key => $default_value) {
            if ($key === 'slots') continue;
            if (array_key_exists($key, $stored)) $s[$key] = $stored[$key];
        }
        $stored_slots = isset($stored['slots']) && is_array($stored['slots']) ? $stored['slots'] : array();
        $s['slots'] = array_replace($d['slots'], $stored_slots);

        $s['excluded_weekdays'] = isset($stored['excluded_weekdays']) && is_array($stored['excluded_weekdays'])
            ? array_values($stored['excluded_weekdays'])
            : $d['excluded_weekdays'];
        $s['start_days'] = (int) $s['start_days'];
        $s['show_days'] = (int) $s['show_days'];
        $s['lead_hours'] = (int) $s['lead_hours'];
        $s['slot_capacity'] = (int) $s['slot_capacity'];
        return $s;
    }

    private function admin_capability() {
        // Administrator always has manage_options. Shop managers normally have
        // manage_woocommerce. Using the capability the current user actually
        // has avoids the submenu disappearing on sites with customized roles.
        return current_user_can('manage_woocommerce') ? 'manage_woocommerce' : 'manage_options';
    }

    private function can_manage_settings() {
        return current_user_can('manage_woocommerce') || current_user_can('manage_options');
    }

    public function admin_menu() {
        add_submenu_page(
            'woocommerce',
            'زمان تحویل',
            'زمان تحویل',
            $this->admin_capability(),
            'tara-delivery-time',
            array($this, 'settings_page')
        );
    }

    public function admin_assets($hook) {
        if (strpos((string) $hook, 'tara-delivery-time') === false) return;
        wp_enqueue_style('tdt-admin', plugin_dir_url(__FILE__) . 'assets/admin.css', array(), self::VERSION);
        wp_enqueue_script('tdt-admin', plugin_dir_url(__FILE__) . 'assets/admin.js', array('jquery'), self::VERSION, true);

        $now = new DateTimeImmutable('today', wp_timezone());
        list($jy, $jm, $jd) = $this->gregorian_to_jalali((int) $now->format('Y'), (int) $now->format('m'), (int) $now->format('d'));
        wp_localize_script('tdt-admin', 'TDTAdmin', array(
            'today' => array('jy' => $jy, 'jm' => $jm, 'jd' => $jd),
            'excluded' => $this->excluded_dates_as_jalali_array(),
        ));
    }

    public function settings_page() {
        if (!$this->can_manage_settings()) {
            wp_die('شما اجازه دسترسی به این صفحه را ندارید.');
        }
        $s = $this->settings();
        $days = $this->day_labels();
        ?>
        <div class="wrap tdt-admin-wrap" dir="rtl">
            <!-- Keep the native admin H1 outside custom cards so WordPress/plugin notices never get injected into the green header area. -->
            <h1 class="tdt-wp-page-title">زمان تحویل</h1>

            <?php if (!empty($_GET['tdt_saved'])): ?>
                <div class="notice notice-success is-dismissible"><p>تنظیمات در دیتابیس ذخیره شد. شروع انتخاب فعلی: <strong><?php echo esc_html($this->fa_digits((string) $s['start_days'])); ?></strong> روز بعد.</p></div>
            <?php elseif (!empty($_GET['tdt_save_error'])): ?>
                <div class="notice notice-error is-dismissible"><p>ذخیره تنظیمات تأیید نشد. لطفاً دوباره تلاش کنید.</p></div>
            <?php endif; ?>

            <div class="tdt-admin-hero">
                <div>
                    <span class="tdt-kicker">Tara Delivery Time</span>
                    <h2>مدیریت زمان تحویل</h2>
                    <p>تنظیم تاریخ شمسی، روزهای غیرفعال و بازه‌های ارسال تهران.</p>
                </div>
                <div class="tdt-hero-badge">نسخه ۱.۲.۱</div>
            </div>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="tdt_save_settings">
                <input type="hidden" name="tdt_do_save" value="1">
                <?php wp_nonce_field('tdt_save_settings', 'tdt_settings_nonce'); ?>

                <div class="tdt-admin-grid">
                    <section class="tdt-card tdt-card-main">
                        <div class="tdt-card-head"><span class="tdt-icon">✓</span><div><h2>تنظیمات عمومی</h2><p>قواعد اصلی نمایش و انتخاب زمان تحویل</p></div></div>
                        <div class="tdt-grid">
                            <?php $this->yes_no('enabled', 'فعال بودن انتخاب زمان تحویل', $s['enabled']); ?>
                            <?php $this->yes_no('required', 'اجباری بودن انتخاب تاریخ/ساعت', $s['required']); ?>
                            <label><span>عنوان باکس در تسویه حساب</span><input type="text" name="tdt_title" value="<?php echo esc_attr($s['title']); ?>"></label>
                            <label><span>شروع انتخاب از چند روز بعد</span><input type="number" min="0" max="60" name="tdt_start_days" value="<?php echo esc_attr($s['start_days']); ?>"></label>
                            <label><span>تعداد روزهای قابل انتخاب</span><input type="number" min="1" max="60" name="tdt_show_days" value="<?php echo esc_attr($s['show_days']); ?>"></label>
                            <label><span>حداقل فاصله تا شروع بازه (ساعت)</span><input type="number" min="0" max="72" name="tdt_lead_hours" value="<?php echo esc_attr($s['lead_hours']); ?>"></label>
                            <label><span>ظرفیت هر بازه زمانی</span><input type="number" min="0" max="9999" name="tdt_slot_capacity" value="<?php echo esc_attr($s['slot_capacity']); ?>"><small>۰ یعنی بدون محدودیت ظرفیت.</small></label>
                        </div>
                        <div class="tdt-info-strip"><strong>قانون منطقه:</strong> انتخاب روز و ساعت فقط وقتی نمایش داده می‌شود که استان «تهران» و شهر «تهران» هر دو انتخاب شده باشند. برای سایر شهرها و استان‌ها هیچ زمان تحویلی ذخیره نمی‌شود.</div>
                    </section>

                    <section class="tdt-card">
                        <div class="tdt-card-head"><span class="tdt-icon">×</span><div><h2>روزهای هفتگی غیرفعال</h2><p>مثلاً جمعه‌ها را به‌طور کامل ببند.</p></div></div>
                        <div class="tdt-checks">
                            <?php foreach ($days as $key => $label): ?>
                                <label><input type="checkbox" name="tdt_excluded_weekdays[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, (array) $s['excluded_weekdays'], true)); ?>> <span><?php echo esc_html($label); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>

                <section class="tdt-card tdt-calendar-card">
                    <div class="tdt-card-head"><span class="tdt-icon">ش</span><div><h2>تقویم روزهای غیرفعال</h2><p>روی هر تاریخ شمسی کلیک کن تا آن روز برای ارسال غیرفعال یا دوباره فعال شود.</p></div></div>
                    <input type="hidden" id="tdt_excluded_jalali" name="tdt_excluded_jalali_dates" value="<?php echo esc_attr(implode(',', $this->excluded_dates_as_jalali_array())); ?>">
                    <div class="tdt-calendar-shell">
                        <div class="tdt-calendar-toolbar">
                            <button type="button" class="button tdt-cal-next" aria-label="ماه بعد">‹</button>
                            <strong class="tdt-cal-title"></strong>
                            <button type="button" class="button tdt-cal-prev" aria-label="ماه قبل">›</button>
                        </div>
                        <div class="tdt-cal-weekdays"><span>ش</span><span>ی</span><span>د</span><span>س</span><span>چ</span><span>پ</span><span>ج</span></div>
                        <div id="tdt-admin-calendar" class="tdt-admin-calendar"></div>
                    </div>
                    <div class="tdt-disabled-summary">
                        <div><strong>تاریخ‌های غیرفعال انتخاب‌شده</strong><small>برای فعال‌کردن مجدد، روی همان روز در تقویم یا روی × کنار تاریخ بزن.</small></div>
                        <button type="button" class="button tdt-clear-disabled">پاک کردن همه</button>
                    </div>
                    <div id="tdt-disabled-chips" class="tdt-disabled-chips"></div>
                </section>

                <section class="tdt-card">
                    <div class="tdt-card-head"><span class="tdt-icon">⌚</span><div><h2>بازه‌های تحویل شهر تهران</h2><p>این بازه‌ها فقط برای مشتریانی که شهر «تهران» را انتخاب کرده‌اند نمایش داده می‌شوند.</p></div></div>
                    <p class="description">هر بازه را با کاما جدا کن. مثال: <code>09:00-12:00,12:00-15:00</code></p>
                    <div class="tdt-slots-grid">
                        <?php foreach ($days as $key => $label): ?>
                            <label><span><?php echo esc_html($label); ?></span><textarea name="tdt_slot_<?php echo esc_attr($key); ?>" rows="2"><?php echo esc_textarea(isset($s['slots'][$key]) ? $s['slots'][$key] : ''); ?></textarea></label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="tdt-card tdt-safety">
                    <div class="tdt-card-head"><span class="tdt-icon">!</span><div><h2>کنترل وضعیت سفارش بعد از پرداخت</h2><p>برای جلوگیری از تکمیل خودکار اشتباه سفارش‌های پرداخت‌شده.</p></div></div>
                    <div class="tdt-grid">
                        <?php $this->yes_no('force_processing', 'بعد از پرداخت، سفارش فیزیکی «در حال انجام» بماند', $s['force_processing']); ?>
                        <?php $this->yes_no('fix_cancelled_completed', 'Cancelled → Completed خودکار به Processing برگردد', $s['fix_cancelled_completed']); ?>
                    </div>
                </section>

                <div class="tdt-savebar"><?php submit_button('ذخیره تنظیمات', 'primary', 'submit', false); ?><span>پس از ذخیره، تقویم و تسویه حساب بلافاصله با تنظیمات جدید کار می‌کنند.</span></div>
            </form>
        </div>
        <?php
    }

    private function yes_no($key, $label, $value) {
        ?>
        <label><span><?php echo esc_html($label); ?></span>
            <select name="tdt_<?php echo esc_attr($key); ?>">
                <option value="yes" <?php selected($value, 'yes'); ?>>بله</option>
                <option value="no" <?php selected($value, 'no'); ?>>خیر</option>
            </select>
        </label>
        <?php
    }

    private function collect_posted_settings() {
        // Start from what is ACTUALLY stored, not from defaults. Therefore if
        // a browser/plugin omits one field from POST, that field is preserved
        // instead of silently snapping back to its default value.
        $clean = $this->settings();
        $d = $this->defaults();

        foreach (array('enabled','required','force_processing','fix_cancelled_completed') as $k) {
            $field = 'tdt_' . $k;
            if (isset($_POST[$field])) {
                $value = sanitize_key(wp_unslash($_POST[$field]));
                $clean[$k] = ($value === 'no') ? 'no' : 'yes';
            }
        }

        if (isset($_POST['tdt_title'])) {
            $clean['title'] = sanitize_text_field(wp_unslash($_POST['tdt_title']));
        }
        if (isset($_POST['tdt_start_days'])) {
            $clean['start_days'] = $this->clean_int(wp_unslash($_POST['tdt_start_days']), 0, 60, $clean['start_days']);
        }
        if (isset($_POST['tdt_show_days'])) {
            $clean['show_days'] = $this->clean_int(wp_unslash($_POST['tdt_show_days']), 1, 60, $clean['show_days']);
        }
        if (isset($_POST['tdt_lead_hours'])) {
            $clean['lead_hours'] = $this->clean_int(wp_unslash($_POST['tdt_lead_hours']), 0, 72, $clean['lead_hours']);
        }
        if (isset($_POST['tdt_slot_capacity'])) {
            $clean['slot_capacity'] = $this->clean_int(wp_unslash($_POST['tdt_slot_capacity']), 0, 9999, $clean['slot_capacity']);
        }

        $allowed_days = array_keys($this->day_labels());
        // Checkboxes intentionally become empty when none are checked.
        $excluded_weekdays = isset($_POST['tdt_excluded_weekdays']) ? (array) wp_unslash($_POST['tdt_excluded_weekdays']) : array();
        $clean['excluded_weekdays'] = array_values(array_intersect($allowed_days, array_map('sanitize_key', $excluded_weekdays)));

        if (isset($_POST['tdt_excluded_jalali_dates'])) {
            $clean['excluded_dates'] = $this->jalali_dates_to_gregorian_string(wp_unslash($_POST['tdt_excluded_jalali_dates']));
        }

        if (!isset($clean['slots']) || !is_array($clean['slots'])) $clean['slots'] = $d['slots'];
        foreach ($allowed_days as $day) {
            $field = 'tdt_slot_' . $day;
            if (isset($_POST[$field])) {
                $clean['slots'][$day] = $this->sanitize_slots_string(wp_unslash($_POST[$field]));
            }
        }
        return $clean;
    }

    private function verify_save_request() {
        if (!$this->can_manage_settings()) wp_die('Access denied');
        if (empty($_POST['tdt_settings_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tdt_settings_nonce'])), 'tdt_save_settings')) {
            wp_die('Security check failed');
        }
    }

    private function finish_settings_save() {
        $this->verify_save_request();
        $clean = $this->collect_posted_settings();
        $persisted = $this->write_v2_settings($clean);
        $stored = $this->read_v2_settings();

        $verified = $persisted && is_array($stored)
            && (int) $stored['start_days'] === (int) $clean['start_days']
            && (int) $stored['show_days'] === (int) $clean['show_days']
            && (string) $stored['excluded_dates'] === (string) $clean['excluded_dates']
            && wp_json_encode($stored['excluded_weekdays']) === wp_json_encode($clean['excluded_weekdays'])
            && wp_json_encode($stored['slots']) === wp_json_encode($clean['slots']);

        $args = array('page' => 'tara-delivery-time');
        $args[$verified ? 'tdt_saved' : 'tdt_save_error'] = 1;
        wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
        exit;
    }

    public function save_settings_action() {
        if (strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') !== 'POST') {
            wp_safe_redirect(add_query_arg('page', 'tara-delivery-time', admin_url('admin.php')));
            exit;
        }
        $this->finish_settings_save();
    }

    public function maybe_save_settings() {
        // Backwards compatibility with old v1.1.x forms that posted directly
        // to admin.php?page=tara-delivery-time.
        if (!is_admin()) return;
        if (strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') !== 'POST') return;
        if (empty($_POST['tdt_do_save'])) return;
        if (!empty($_POST['action']) && sanitize_key(wp_unslash($_POST['action'])) === 'tdt_save_settings') return;
        if (empty($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== 'tara-delivery-time') return;
        $this->finish_settings_save();
    }

    private function clean_int($value, $min, $max, $default) {
        $value = trim($this->latin_digits((string) $value));
        if ($value === '' || !preg_match('/^-?\d+$/', $value)) {
            $value = (string) $default;
        }
        $value = (int) $value;
        return min((int) $max, max((int) $min, $value));
    }

    private function sanitize_slots_string($value) {
        $items = preg_split('/[,\n\r]+/', sanitize_textarea_field((string) $value));
        $out = array();
        foreach ($items as $item) {
            $item = trim($this->latin_digits($item));
            if (preg_match('/^(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/', $item, $m)) {
                $h1 = min(23, (int) $m[1]); $m1 = min(59, (int) $m[2]);
                $h2 = min(23, (int) $m[3]); $m2 = min(59, (int) $m[4]);
                $out[] = sprintf('%02d:%02d-%02d:%02d', $h1, $m1, $h2, $m2);
            }
        }
        return implode(',', array_values(array_unique($out)));
    }

    private function jalali_dates_to_gregorian_string($value) {
        $items = preg_split('/[,\n\r]+/', sanitize_textarea_field((string) $value));
        $out = array();
        foreach ($items as $item) {
            $item = trim($this->latin_digits(str_replace('-', '/', $item)));
            if (!preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $item, $m)) continue;
            $jy = (int) $m[1]; $jm = (int) $m[2]; $jd = (int) $m[3];
            if ($jm < 1 || $jm > 12 || $jd < 1 || $jd > 31) continue;
            list($gy, $gm, $gd) = $this->jalali_to_gregorian($jy, $jm, $jd);
            list($rjy, $rjm, $rjd) = $this->gregorian_to_jalali($gy, $gm, $gd);
            if ($rjy !== $jy || $rjm !== $jm || $rjd !== $jd) continue;
            $out[] = sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
        }
        return implode(', ', array_values(array_unique($out)));
    }

    private function excluded_dates_as_jalali_array() {
        $s = $this->settings();
        $out = array();
        $items = array_filter(array_map('trim', explode(',', (string) $s['excluded_dates'])));
        foreach ($items as $date) {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) continue;
            list($jy, $jm, $jd) = $this->gregorian_to_jalali((int) $m[1], (int) $m[2], (int) $m[3]);
            $out[] = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
        }
        return array_values(array_unique($out));
    }

    public function product_field() {
        woocommerce_wp_text_input(array(
            'id' => '_tdt_ready_days',
            'label' => 'آماده‌سازی برای ارسال (روز)',
            'description' => 'اگر این محصول دیرتر آماده می‌شود، تعداد روز تأخیر را وارد کنید.',
            'desc_tip' => true,
            'type' => 'number',
            'custom_attributes' => array('min' => '0', 'max' => '60', 'step' => '1'),
        ));
    }

    public function save_product_field($product) {
        if (isset($_POST['_tdt_ready_days'])) {
            $product->update_meta_data('_tdt_ready_days', min(60, max(0, absint($_POST['_tdt_ready_days']))));
        }
    }

    public function frontend_assets() {
        if (!is_checkout()) return;
        wp_enqueue_style('tdt-front', plugin_dir_url(__FILE__) . 'assets/frontend.css', array(), self::VERSION);
        wp_enqueue_script('tdt-front', plugin_dir_url(__FILE__) . 'assets/frontend.js', array('jquery'), self::VERSION, true);
        wp_localize_script('tdt-front', 'TDTFront', array(
            'tehranOnlyText' => 'انتخاب زمان تحویل فقط برای استان تهران و شهر تهران فعال است.',
            'tehranText' => 'برای شهر تهران، انتخاب روز تحویل و بازه ساعت الزامی است.',
            'required' => $this->settings()['required'],
        ));
    }

    private function cart_needs_delivery() {
        if (!WC()->cart) return false;
        foreach (WC()->cart->get_cart() as $item) {
            $product = isset($item['data']) ? $item['data'] : null;
            if ($product && $product->needs_shipping()) return true;
        }
        return false;
    }

    private function cart_extra_ready_days() {
        $max = 0;
        if (!WC()->cart) return $max;
        foreach (WC()->cart->get_cart() as $item) {
            $product = isset($item['data']) ? $item['data'] : null;
            if (!$product) continue;
            $value = $product->get_meta('_tdt_ready_days', true);
            if ($value === '' && $product->get_id()) $value = get_post_meta($product->get_id(), '_delivery_ready_in_days', true);
            $max = max($max, absint($value));
        }
        return min(60, $max);
    }

    public function checkout_field() {
        $s = $this->settings();
        if ($s['enabled'] !== 'yes' || !$this->cart_needs_delivery()) return;
        $dates = $this->available_dates(false);
        ?>
        <section id="tdt-checkout" class="tdt-checkout" dir="rtl" data-required="<?php echo esc_attr($s['required']); ?>" style="display:none;">
            <div class="tdt-box-head">
                <div class="tdt-box-icon">✓</div>
                <div class="tdt-box-title">
                    <div class="tdt-title-line">
                        <h3><?php echo esc_html($s['title']); ?></h3>
                        <?php if ($s['required'] === 'yes'): ?><span class="tdt-required-badge">اجباری</span><?php endif; ?>
                    </div>
                    <p id="tdt-location-note"></p>
                    <?php if ($s['required'] === 'yes'): ?>
                        <p class="tdt-required-note">برای ثبت سفارش در شهر تهران، هم روز تحویل و هم بازه ساعت را حتماً انتخاب کنید.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div id="tdt-client-error" class="tdt-client-error" style="display:none;"></div>
            <div class="tdt-selector">
                <?php if (!$dates): ?>
                    <div class="tdt-empty">در حال حاضر تاریخ قابل انتخابی وجود ندارد.</div>
                <?php else: ?>
                    <div class="tdt-section-title"><span>۱</span> تاریخ ارسال</div>
                    <div class="tdt-days" role="list">
                        <?php foreach ($dates as $date): ?>
                            <button type="button" class="tdt-day<?php echo empty($date['slots']) ? ' tdt-no-slots' : ''; ?>" data-date="<?php echo esc_attr($date['date']); ?>" data-jalali="<?php echo esc_attr($date['jalali_numeric']); ?>" data-slots="<?php echo esc_attr(wp_json_encode($date['slots'])); ?>">
                                <span class="tdt-weekday"><?php echo esc_html($date['weekday']); ?></span>
                                <strong><?php echo esc_html($date['jalali_short']); ?></strong>
                                <small><?php echo esc_html($date['jalali_year']); ?></small>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="tdt-time-section">
                        <div class="tdt-section-title"><span>۲</span> بازه ساعت تحویل <em class="tdt-must-select">انتخاب الزامی</em></div>
                        <div class="tdt-slot-help">بعد از انتخاب روز، روی بازه ساعت تحویل هم بزنید؛ بدون انتخاب ساعت امکان ثبت سفارش نیست.</div>
                        <div id="tdt-time-buttons" class="tdt-time-buttons"></div>
                    </div>
                <?php endif; ?>
            </div>
            <input type="hidden" id="tdt_delivery_date" name="tdt_delivery_date" value="">
            <input type="hidden" id="tdt_delivery_jalali" name="tdt_delivery_jalali" value="">
            <input type="hidden" id="tdt_delivery_slot" name="tdt_delivery_slot" value="">
            <input type="hidden" id="tdt_location_mode" name="tdt_location_mode" value="none">
            <?php wp_nonce_field('tdt_checkout', 'tdt_nonce'); ?>
        </section>
        <?php
    }

    private function available_dates($require_slots) {
        $s = $this->settings();
        $start_days = max(absint($s['start_days']), $this->cart_extra_ready_days());
        $want = max(1, absint($s['show_days']));
        $excluded_weekdays = (array) $s['excluded_weekdays'];
        $excluded_dates = array_filter(array_map('trim', explode(',', (string) $s['excluded_dates'])));
        $out = array();
        $cursor = new DateTimeImmutable('today', wp_timezone());
        $cursor = $cursor->modify('+' . $start_days . ' days');
        $iterations = 0;

        while (count($out) < $want && $iterations < 180) {
            $iterations++;
            $date = $cursor->format('Y-m-d');
            $day = strtolower($cursor->format('l'));
            if (!in_array($day, $excluded_weekdays, true) && !in_array($date, $excluded_dates, true)) {
                $slots = $this->slots_for_date($date, $day);
                if (!$require_slots || $slots) {
                    list($jy, $jm, $jd) = $this->gregorian_to_jalali((int) $cursor->format('Y'), (int) $cursor->format('m'), (int) $cursor->format('d'));
                    $out[] = array(
                        'date' => $date,
                        'weekday' => isset($this->day_labels()[$day]) ? $this->day_labels()[$day] : $cursor->format('l'),
                        'jalali_numeric' => sprintf('%04d/%02d/%02d', $jy, $jm, $jd),
                        'jalali_short' => $this->fa_digits($jd . ' ' . $this->jalali_month_name($jm)),
                        'jalali_year' => $this->fa_digits((string) $jy),
                        'slots' => $slots,
                    );
                }
            }
            $cursor = $cursor->modify('+1 day');
        }
        return $out;
    }

    private function slots_for_date($date, $day) {
        $s = $this->settings();
        $raw = isset($s['slots'][$day]) ? $s['slots'][$day] : '';
        $slots = array_values(array_filter(array_map('trim', explode(',', (string) $raw))));
        $result = array();
        foreach ($slots as $slot) {
            if (!$this->slot_passes_lead_time($date, $slot, absint($s['lead_hours']))) continue;
            if (!$this->slot_has_capacity($date, $slot, absint($s['slot_capacity']))) continue;
            $result[] = $slot;
        }
        return $result;
    }

    private function slot_passes_lead_time($date, $slot, $lead_hours) {
        if (!preg_match('/^(\d{2}):(\d{2})-(\d{2}):(\d{2})$/', $slot, $m)) return false;
        $start = DateTimeImmutable::createFromFormat('Y-m-d H:i', $date . ' ' . $m[1] . ':' . $m[2], wp_timezone());
        if (!$start) return false;
        $threshold = (new DateTimeImmutable('now', wp_timezone()))->modify('+' . max(0, $lead_hours) . ' hours');
        return $start > $threshold;
    }

    private function slot_has_capacity($date, $slot, $capacity) {
        if ($capacity <= 0) return true;
        $orders = wc_get_orders(array(
            'limit' => $capacity,
            'return' => 'ids',
            'status' => array('pending','on-hold','processing','completed'),
            'meta_query' => array(
                'relation' => 'AND',
                array('key' => self::META_DATE, 'value' => $date),
                array('key' => self::META_SLOT, 'value' => $slot),
            ),
        ));
        return count($orders) < $capacity;
    }

    private function posted_location($data) {
        $data = is_array($data) ? $data : array();
        $ship_diff = !empty($data['ship_to_different_address']) || !empty($_POST['ship_to_different_address']);

        $state_key = $ship_diff ? 'shipping_state' : 'billing_state';
        $city_key  = $ship_diff ? 'shipping_city' : 'billing_city';

        $state = isset($data[$state_key]) ? $data[$state_key] : '';
        $city  = isset($data[$city_key]) ? $data[$city_key] : '';

        if ($state === '' && isset($_POST[$state_key])) $state = sanitize_text_field(wp_unslash($_POST[$state_key]));
        if ($city === '' && isset($_POST[$city_key])) $city = sanitize_text_field(wp_unslash($_POST[$city_key]));

        // Last fallback for heavily customized checkout pages.
        if (($state === '' || $city === '') && function_exists('WC') && WC()->customer) {
            if ($ship_diff) {
                if ($state === '') $state = WC()->customer->get_shipping_state();
                if ($city === '') $city = WC()->customer->get_shipping_city();
            } else {
                if ($state === '') $state = WC()->customer->get_billing_state();
                if ($city === '') $city = WC()->customer->get_billing_city();
            }
        }

        return array($state, $city);
    }

    private function is_tehran_state($state) {
        $raw = $this->normalize_place($state);
        if (in_array($raw, array('تهران','tehran','thr','teh','ir07','ir-07','07'), true)) return true;
        if (strpos($raw, 'تهران') !== false || strpos($raw, 'tehran') !== false) return true;

        if (function_exists('WC') && WC()->countries) {
            $states = WC()->countries->get_states('IR');
            if (is_array($states)) {
                foreach ($states as $code => $label) {
                    if ((string) $code === (string) $state && strpos($this->normalize_place($label), 'تهران') !== false) return true;
                }
            }
        }
        return false;
    }

    private function is_tehran_city($city) {
        $raw = $this->normalize_place($city);
        if ($raw === '') return false;
        return in_array($raw, array('تهران','شهرتهران','tehran','tehrancity'), true) || strpos($raw, 'شهرتهران') !== false;
    }

    private function is_tehran_location($state, $city) {
        return $this->is_tehran_state($state) && $this->is_tehran_city($city);
    }

    private function normalize_place($value) {
        $value = $this->latin_digits((string) $value);
        $value = str_replace(array('ي','ك','ۀ','ة'), array('ی','ک','ه','ه'), $value);
        $value = preg_replace('/[\s_\-]+/u', '', trim($value));
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    public function validate_checkout_process() {
        $s = $this->settings();
        if ($s['enabled'] !== 'yes' || $s['required'] !== 'yes' || !$this->cart_needs_delivery()) return;

        $posted = array();
        foreach (array('billing_state','billing_city','shipping_state','shipping_city','ship_to_different_address') as $key) {
            if (isset($_POST[$key])) $posted[$key] = sanitize_text_field(wp_unslash($_POST[$key]));
        }

        list($state, $city) = $this->posted_location($posted);

        // فقط استان تهران + شهر تهران مشمول انتخاب زمان تحویل است.
        // مقدار hidden سمت مرورگر هیچ‌وقت جای آدرس واقعی را نمی‌گیرد.
        if (!$this->is_tehran_location($state, $city)) return;

        $date = isset($_POST['tdt_delivery_date']) ? sanitize_text_field(wp_unslash($_POST['tdt_delivery_date'])) : '';
        $slot = isset($_POST['tdt_delivery_slot']) ? sanitize_text_field(wp_unslash($_POST['tdt_delivery_slot'])) : '';

        if (!$date) {
            $msg = 'لطفاً روز تحویل را انتخاب کنید؛ بدون انتخاب روز امکان پرداخت وجود ندارد.';
            if (!function_exists('wc_has_notice') || !wc_has_notice($msg, 'error')) wc_add_notice($msg, 'error');
            return;
        }

        if (!$slot) {
            $msg = 'لطفاً بازه ساعت تحویل را انتخاب کنید؛ بدون انتخاب ساعت امکان پرداخت وجود ندارد.';
            if (!function_exists('wc_has_notice') || !wc_has_notice($msg, 'error')) wc_add_notice($msg, 'error');
        }
    }

    public function validate_checkout($data, $errors) {
        $s = $this->settings();
        if ($s['enabled'] !== 'yes' || !$this->cart_needs_delivery()) return;

        list($state, $city) = $this->posted_location($data);
        if (!$this->is_tehran_location($state, $city)) return;

        if (empty($_POST['tdt_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tdt_nonce'])), 'tdt_checkout')) {
            $errors->add('tdt_nonce', 'لطفاً صفحه پرداخت را تازه‌سازی کنید و زمان تحویل را دوباره انتخاب کنید.');
            return;
        }

        $date = isset($_POST['tdt_delivery_date']) ? sanitize_text_field(wp_unslash($_POST['tdt_delivery_date'])) : '';
        $slot = isset($_POST['tdt_delivery_slot']) ? sanitize_text_field(wp_unslash($_POST['tdt_delivery_slot'])) : '';

        if ($s['required'] === 'yes' && !$date) {
            $errors->add('tdt_required_date', 'لطفاً روز تحویل را انتخاب کنید.');
            return;
        }
        if (!$date) return;

        $valid_date = false;
        $valid_slot = false;
        foreach ($this->available_dates(false) as $d) {
            if ($d['date'] !== $date) continue;
            $valid_date = true;
            if ($slot && in_array($slot, $d['slots'], true)) $valid_slot = true;
            break;
        }
        if (!$valid_date) {
            $errors->add('tdt_invalid_date', 'تاریخ انتخاب‌شده دیگر در دسترس نیست. لطفاً تاریخ دیگری انتخاب کنید.');
            return;
        }
        if ($s['required'] === 'yes' && !$slot) {
            $errors->add('tdt_required_slot', 'لطفاً بازه ساعت تحویل را انتخاب کنید.');
            return;
        }
        if ($slot && !$valid_slot) {
            $errors->add('tdt_invalid_slot', 'بازه ساعت انتخاب‌شده دیگر در دسترس نیست. لطفاً بازه دیگری انتخاب کنید.');
        }
    }

    public function save_checkout_to_order($order, $data) {
        list($state, $city) = $this->posted_location($data);

        // اگر کاربر بعد از انتخاب زمان، استان یا شهر را عوض کرده باشد،
        // هر مقدار قبلی را صریحاً از Order پاک می‌کنیم تا چیزی در دیتابیس باقی نماند.
        if (!$this->is_tehran_location($state, $city)) {
            $order->delete_meta_data(self::META_DATE);
            $order->delete_meta_data(self::META_SLOT);
            $order->delete_meta_data(self::META_LOCATION_MODE);
            $order->delete_meta_data(self::META_LABEL);
            return;
        }

        $date = isset($_POST['tdt_delivery_date']) ? sanitize_text_field(wp_unslash($_POST['tdt_delivery_date'])) : '';
        $slot = isset($_POST['tdt_delivery_slot']) ? sanitize_text_field(wp_unslash($_POST['tdt_delivery_slot'])) : '';

        // اطلاعات ناقص یا stale هرگز ذخیره نشود.
        if (!$date || !$slot) {
            $order->delete_meta_data(self::META_DATE);
            $order->delete_meta_data(self::META_SLOT);
            $order->delete_meta_data(self::META_LOCATION_MODE);
            $order->delete_meta_data(self::META_LABEL);
            return;
        }

        $jalali = $this->jalali_label_from_date($date);
        $label = $jalali . ' | ' . $this->slot_label($slot);

        $order->update_meta_data(self::META_DATE, $date);
        $order->update_meta_data(self::META_SLOT, $slot);
        $order->update_meta_data(self::META_LOCATION_MODE, 'tehran');
        $order->update_meta_data(self::META_LABEL, $label);
    }

    private function jalali_label_from_date($date) {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, wp_timezone());
        if (!$dt) return $date;
        list($jy, $jm, $jd) = $this->gregorian_to_jalali((int) $dt->format('Y'), (int) $dt->format('m'), (int) $dt->format('d'));
        return $this->fa_digits(sprintf('%04d/%02d/%02d', $jy, $jm, $jd));
    }

    private function slot_label($slot) {
        if (preg_match('/^(\d{2}:\d{2})-(\d{2}:\d{2})$/', $slot, $m)) return $this->fa_digits($m[1] . ' تا ' . $m[2]);
        return $this->fa_digits($slot);
    }

    public function show_order_delivery($order) {
        if (is_numeric($order)) $order = wc_get_order($order);
        if (!$order) return;
        $label = $order->get_meta(self::META_LABEL, true);
        if (!$label) return;
        echo '<div class="tdt-admin-order-box"><strong>تاریخ / ساعت ارسال:</strong><br>' . esc_html($label) . '</div>';
    }

    public function show_email_delivery($order, $sent_to_admin, $plain_text, $email) {
        if (!$order) return;
        $label = $order->get_meta(self::META_LABEL, true);
        if (!$label) return;
        if ($plain_text) echo "\nتاریخ / ساعت ارسال: " . wp_strip_all_tags($label) . "\n";
        else echo '<p><strong>تاریخ / ساعت ارسال:</strong> ' . esc_html($label) . '</p>';
    }

    public function hpos_columns($columns) {
        $new = array();
        foreach ($columns as $k => $v) {
            $new[$k] = $v;
            if ($k === 'order_date') $new['tdt_delivery_time'] = 'تاریخ / ساعت ارسال';
        }
        if (!isset($new['tdt_delivery_time'])) $new['tdt_delivery_time'] = 'تاریخ / ساعت ارسال';
        return $new;
    }

    public function hpos_column_content($column, $order) {
        if ($column !== 'tdt_delivery_time') return;
        if (is_numeric($order)) $order = wc_get_order($order);
        $label = $order ? $order->get_meta(self::META_LABEL, true) : '';
        echo $label ? '<strong class="tdt-order-list-value">' . esc_html($label) . '</strong>' : '—';
    }

    public function legacy_columns($columns) { return $this->hpos_columns($columns); }

    public function legacy_column_content($column, $post_id) {
        if ($column !== 'tdt_delivery_time') return;
        $order = wc_get_order($post_id);
        $label = $order ? $order->get_meta(self::META_LABEL, true) : '';
        echo $label ? '<strong class="tdt-order-list-value">' . esc_html($label) . '</strong>' : '—';
    }

    public function force_processing_after_payment($status, $order_id, $order) {
        $s = $this->settings();
        if ($s['force_processing'] !== 'yes') return $status;
        if (!$order instanceof WC_Order) $order = wc_get_order($order_id);
        if (!$order) return $status;
        $needs_shipping = false;
        foreach ($order->get_items() as $item) {
            $p = $item->get_product();
            if ($p && $p->needs_shipping()) { $needs_shipping = true; break; }
        }
        return $needs_shipping ? 'processing' : $status;
    }

    public function guard_cancelled_to_completed($order_id, $old_status, $new_status, $order) {
        if (self::$status_guard_lock) return;
        $s = $this->settings();
        if ($s['fix_cancelled_completed'] !== 'yes') return;
        if ($old_status !== 'cancelled' || $new_status !== 'completed') return;
        if (is_admin() && current_user_can('manage_woocommerce') && !wp_doing_ajax()) return;
        if (!$order instanceof WC_Order) $order = wc_get_order($order_id);
        if (!$order || !$order->is_paid()) return;
        $paid = $order->get_date_paid();
        if ($paid && abs(time() - $paid->getTimestamp()) > 15 * MINUTE_IN_SECONDS) return;

        self::$status_guard_lock = true;
        $order->update_status('processing', 'اصلاح خودکار: سفارش پرداخت‌شده از «لغو شده» مستقیم «تکمیل شده» بود و به «در حال انجام» برگشت.');
        self::$status_guard_lock = false;
    }

    private function day_labels() {
        return array(
            'saturday' => 'شنبه', 'sunday' => 'یکشنبه', 'monday' => 'دوشنبه', 'tuesday' => 'سه‌شنبه',
            'wednesday' => 'چهارشنبه', 'thursday' => 'پنجشنبه', 'friday' => 'جمعه'
        );
    }

    private function jalali_month_name($month) {
        $months = array(1=>'فروردین',2=>'اردیبهشت',3=>'خرداد',4=>'تیر',5=>'مرداد',6=>'شهریور',7=>'مهر',8=>'آبان',9=>'آذر',10=>'دی',11=>'بهمن',12=>'اسفند');
        return isset($months[(int) $month]) ? $months[(int) $month] : '';
    }

    private function fa_digits($value) {
        return strtr((string) $value, array('0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹'));
    }

    private function latin_digits($value) {
        return strtr((string) $value, array('۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'));
    }

    private function gregorian_to_jalali($gy, $gm, $gd) {
        $g_d_m = array(0,31,59,90,120,151,181,212,243,273,304,334);
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + 33 * intdiv($days, 12053); $days %= 12053;
        $jy += 4 * intdiv($days, 1461); $days %= 1461;
        if ($days > 365) { $jy += intdiv($days - 1, 365); $days = ($days - 1) % 365; }
        if ($days < 186) { $jm = 1 + intdiv($days, 31); $jd = 1 + ($days % 31); }
        else { $jm = 7 + intdiv($days - 186, 30); $jd = 1 + (($days - 186) % 30); }
        return array($jy, $jm, $jd);
    }

    private function jalali_to_gregorian($jy, $jm, $jd) {
        $jy += 1595;
        $days = -355668 + 365 * $jy + intdiv($jy, 33) * 8 + intdiv(($jy % 33) + 3, 4) + $jd + (($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30 + 186));
        $gy = 400 * intdiv($days, 146097); $days %= 146097;
        if ($days > 36524) { $gy += 100 * intdiv(--$days, 36524); $days %= 36524; if ($days >= 365) $days++; }
        $gy += 4 * intdiv($days, 1461); $days %= 1461;
        if ($days > 365) { $gy += intdiv($days - 1, 365); $days = ($days - 1) % 365; }
        $gd = $days + 1;
        $sal_a = array(0,31,(($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0)) ? 29 : 28,31,30,31,30,31,31,30,31,30,31);
        for ($gm = 1; $gm <= 12 && $gd > $sal_a[$gm]; $gm++) $gd -= $sal_a[$gm];
        return array($gy, $gm, $gd);
    }
}

Tara_Delivery_Time::instance();
