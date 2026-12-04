<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WSR_Admin {
    public function hooks() {
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'admin_post_wsr_save_rule', array( $this, 'save_rule' ) );
        add_action( 'admin_post_wsr_delete_rule', array( $this, 'delete_rule' ) );
        add_action( 'admin_post_wsr_toggle_rule', array( $this, 'toggle_rule' ) );
        add_action( 'admin_post_wsr_save_settings', array( $this, 'save_settings' ) );
        add_action( 'add_meta_boxes_product', array( $this, 'metabox' ) );
        add_action( 'save_post_product', array( $this, 'save_metabox' ), 10, 2 );
    }

    public function menu() {
        add_menu_page( 'Woo Smart Recommendation', 'Woo Smart', 'manage_woocommerce', 'woo-smart-recommendation', array( $this, 'page' ), 'dashicons-randomize', 56 );
    }

    public function assets( $hook ) {
        if ( false === strpos( $hook, 'woo-smart-recommendation' ) && ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) { return; }
        wp_enqueue_style( 'wsr-admin', WSR_URL . 'assets/css/admin.css', array(), WSR_VERSION );
        wp_enqueue_script( 'wsr-admin', WSR_URL . 'assets/js/admin.js', array( 'jquery' ), WSR_VERSION, true );
        if ( function_exists( 'WC' ) ) {
            wp_enqueue_style( 'woocommerce_admin_styles' );
            wp_enqueue_script( 'wc-enhanced-select' );
        }
    }

    private function url( $args = array() ) {
        return add_query_arg( array_merge( array( 'page' => 'woo-smart-recommendation' ), $args ), admin_url( 'admin.php' ) );
    }

    public function page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
        $tab = sanitize_key( $_GET['tab'] ?? 'rules' );
        echo '<div class="wrap wsr-admin" dir="rtl">';
        echo '<header class="wsr-titlebar"><div class="wsr-brandmark"><span class="dashicons dashicons-randomize"></span><div><h1>Woo Smart Recommendation</h1><p>پیشنهاد هوشمند محصول برای ووکامرس و مقالات، بدون کدنویسی</p></div></div><div class="wsr-version"><strong>v' . esc_html( WSR_VERSION ) . '</strong><span>توسعه‌دهنده: Tara Radsafa</span></div></header>';
        echo '<nav class="wsr-tabs">';
        foreach ( array( 'rules' => 'قوانین', 'settings' => 'تنظیمات و عملکرد', 'test' => 'تست پیشنهاد' ) as $key => $label ) {
            echo '<a class="' . ( $tab === $key ? 'active' : '' ) . '" href="' . esc_url( $this->url( array( 'tab' => $key ) ) ) . '">' . esc_html( $label ) . '</a>';
        }
        echo '</nav>';
        if ( isset( $_GET['saved'] ) ) { echo '<div class="wsr-toast">✓ تنظیمات با موفقیت ذخیره شد.</div>'; }
        if ( 'settings' === $tab ) { $this->settings_tab(); }
        elseif ( 'test' === $tab ) { $this->test_tab(); }
        else { $this->rules_tab(); }
        echo '</div>';
    }

    private function help( $text ) { echo '<span class="wsr-help">' . esc_html( $text ) . '</span>'; }
    private function field_open( $label, $help = '', $class = '' ) { echo '<label class="wsr-field ' . esc_attr( $class ) . '"><span class="wsr-label">' . esc_html( $label ) . '</span>'; if ( $help ) { $this->help( $help ); } }
    private function field_close() { echo '</label>'; }

    private function text_field( $name, $value, $label, $help, $placeholder = '' ) {
        $this->field_open( $label, $help );
        echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
        $this->field_close();
    }

    private function number_field( $name, $value, $label, $help, $min = 0, $max = 999, $step = 1 ) {
        $this->field_open( $label, $help );
        echo '<input type="number" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" step="' . esc_attr( $step ) . '">';
        $this->field_close();
    }

    private function select_field( $name, $value, $label, $help, array $options, $class = '' ) {
        $this->field_open( $label, $help, $class );
        echo '<select name="' . esc_attr( $name ) . '">';
        foreach ( $options as $key => $text ) { echo '<option value="' . esc_attr( $key ) . '" ' . selected( $value, $key, false ) . '>' . esc_html( $text ) . '</option>'; }
        echo '</select>';
        $this->field_close();
    }

    private function color_field( $name, $value, $label, $help ) {
        $this->field_open( $label, $help, 'wsr-color-field' );
        echo '<div class="wsr-color-row"><input type="color" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"><code>' . esc_html( $value ) . '</code></div>';
        $this->field_close();
    }

    private function check_field( $name, $checked, $label, $help, $class = '' ) {
        echo '<label class="wsr-check-card ' . esc_attr( $class ) . '"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( ! empty( $checked ), true, false ) . '><span><strong>' . esc_html( $label ) . '</strong><small>' . esc_html( $help ) . '</small></span></label>';
    }

    private function rules_tab() {
        $edit_id = absint( $_GET['edit'] ?? 0 );
        if ( isset( $_GET['new'] ) || $edit_id ) { $this->rule_form( $edit_id ); return; }
        $rules = WSR_DB::get_rules();
        echo '<div class="wsr-page-head"><div><h2>قوانین پیشنهاد</h2><p>هر قانون تعیین می‌کند در چه صفحه‌ای، چه محصولاتی و با چه ظاهری پیشنهاد داده شوند.</p></div><a class="button button-primary wsr-primary" href="' . esc_url( $this->url( array( 'tab' => 'rules', 'new' => 1 ) ) ) . '">+ قانون جدید</a></div>';
        echo '<div class="wsr-rule-list">';
        foreach ( $rules as $r ) {
            $context = ( $r['conditions']['context'] ?? 'product' ) === 'post' ? 'مقاله' : 'محصول';
            $cond = array();
            if ( 'مقاله' === $context && ! empty( $r['conditions']['post_categories'] ) ) { $cond[] = 'دسته مقاله'; }
            if ( 'محصول' === $context && ( $r['conditions']['stock_status'] ?? 'any' ) !== 'any' ) { $cond[] = 'موجودی'; }
            if ( ! empty( $r['conditions']['categories'] ) ) { $cond[] = 'دسته محصول'; }
            if ( ! empty( $r['conditions']['brand_refs'] ) || ! empty( $r['conditions']['brands'] ) ) { $cond[] = 'برند'; }
            echo '<article class="wsr-rule-card"><div class="wsr-rule-main"><div class="wsr-rule-meta"><span class="wsr-rule-status ' . ( $r['enabled'] ? 'on' : 'off' ) . '">' . ( $r['enabled'] ? 'فعال' : 'غیرفعال' ) . '</span><span class="wsr-context-badge">' . esc_html( $context ) . '</span></div><h3>' . esc_html( $r['name'] ) . '</h3><p>' . esc_html( $cond ? implode( ' + ', $cond ) : 'بدون محدودیت خاص' ) . ' · اولویت ' . absint( $r['priority'] ) . '</p></div><div class="wsr-row-actions">';
            echo '<a class="button" href="' . esc_url( $this->url( array( 'tab' => 'rules', 'edit' => $r['id'] ) ) ) . '">ویرایش</a>';
            echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wsr_toggle_rule&id=' . $r['id'] ), 'wsr_toggle_' . $r['id'] ) ) . '">' . ( $r['enabled'] ? 'غیرفعال کن' : 'فعال کن' ) . '</a>';
            echo '<a class="button wsr-danger" onclick="return confirm(\'این قانون حذف شود؟\')" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wsr_delete_rule&id=' . $r['id'] ), 'wsr_delete_' . $r['id'] ) ) . '">حذف</a>';
            echo '</div></article>';
        }
        if ( ! $rules ) { echo '<div class="wsr-empty"><span class="dashicons dashicons-randomize"></span><h3>هنوز قانونی ساخته نشده</h3><p>اولین قانون پیشنهاد خودت را بساز.</p></div>'; }
        echo '</div>';
    }

    private function rule_form( $id = 0 ) {
        $rule = $id ? WSR_DB::get_rule( $id ) : null;
        $c = wp_parse_args( $rule['conditions'] ?? array(), array( 'context' => 'product', 'stock_status' => 'any', 'product_ids' => array(), 'categories' => array(), 'brands' => array(), 'brand_refs' => array(), 'attributes' => array(), 'post_categories' => array() ) );
        $s = wp_parse_args( $rule['strategy'] ?? array(), WSR_Installer::default_strategy() );
        $d = wp_parse_args( $rule['display'] ?? array(), WSR_Installer::default_display() );
        $brand_taxes = WSR_Helper::brand_taxonomies();
        $condition_brand_refs = WSR_Helper::sanitize_brand_refs( $c['brand_refs'] ?? array() );
        if ( ! $condition_brand_refs && ! empty( $c['brands'] ) ) { $condition_brand_refs = WSR_Helper::legacy_brand_refs( $c['brands'], $c['product_ids'] ); }
        $target_brand_refs = WSR_Helper::sanitize_brand_refs( $s['target_brand_refs'] ?? array() );
        if ( ! $target_brand_refs && ! empty( $s['target_brands'] ) ) { $target_brand_refs = WSR_Helper::legacy_brand_refs( $s['target_brands'] ); }

        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wsr-rule-form">';
        wp_nonce_field( 'wsr_save_rule' );
        echo '<input type="hidden" name="action" value="wsr_save_rule"><input type="hidden" name="id" value="' . absint( $id ) . '">';
        echo '<div class="wsr-page-head wsr-sticky-head"><div><a class="wsr-back" href="' . esc_url( $this->url( array( 'tab' => 'rules' ) ) ) . '">→ بازگشت به قوانین</a><h2>' . ( $id ? 'ویرایش قانون' : 'قانون جدید' ) . '</h2><p>هر گزینه یک توضیح کوتاه دارد؛ لازم نیست حدس بزنی چه کاری انجام می‌دهد.</p></div><button class="button button-primary wsr-primary">ذخیره قانون</button></div>';

        echo '<section class="wsr-panel wsr-panel-accent"><div class="wsr-panel-title"><span>1</span><div><h3>مشخصات و محل اجرا</h3><p>اول تعیین کن این قانون برای صفحه محصول است یا برای مقاله.</p></div></div><div class="wsr-grid-3">';
        $this->text_field( 'name', $rule['name'] ?? '', 'نام قانون', 'فقط در پنل مدیریت نمایش داده می‌شود تا بعداً قانون را راحت پیدا کنی.', 'مثلاً محصولات جایگزین بادی اسپلش' );
        $this->select_field( 'context', $c['context'], 'نوع صفحه', 'محصول: پیشنهاد داخل صفحه محصول. مقاله: پیشنهاد خرید در انتهای نوشته‌های وبلاگ.', array( 'product' => 'صفحه محصول ووکامرس', 'post' => 'مقاله / نوشته وردپرس' ), 'wsr-context-select' );
        $this->number_field( 'priority', $rule['priority'] ?? 10, 'اولویت قانون', 'اگر چند قانون با یک صفحه Match شوند، عدد کمتر زودتر بررسی می‌شود.', 1, 999 );
        echo '</div>';
        $this->check_field( 'enabled', ! empty( $rule['enabled'] ), 'قانون فعال باشد', 'تا وقتی فعال نباشد هیچ چیزی در سایت نمایش نمی‌دهد.' );
        echo '</section>';

        echo '<section class="wsr-panel wsr-context-product"><div class="wsr-panel-title"><span>2</span><div><h3>شرط اجرای صفحه محصول</h3><p>مشخص کن این پیشنهاد دقیقاً روی چه محصولاتی ظاهر شود.</p></div></div><div class="wsr-grid-2">';
        $this->select_field( 'stock_status', $c['stock_status'], 'وضعیت موجودی محصول فعلی', 'مثلاً برای جایگزین محصول ناموجود، گزینه «ناموجود» را انتخاب کن.', array( 'any' => 'هر وضعیت', 'instock' => 'موجود', 'outofstock' => 'ناموجود', 'onbackorder' => 'پیش‌سفارش' ) );
        $this->product_search( 'product_ids[]', $c['product_ids'], 'فقط محصولات مشخص', 'اگر چیزی انتخاب نکنی قانون بر اساس شرط‌های دیگر اجرا می‌شود. برای محدود کردن به چند محصول خاص استفاده کن.' );
        $this->term_select( 'categories[]', 'product_cat', $c['categories'], 'دسته‌بندی محصول فعلی', 'قانون فقط روی محصولاتی اجرا می‌شود که در یکی از این دسته‌ها باشند.' );
        if ( $brand_taxes ) { $this->brand_select( 'brand_refs[]', $condition_brand_refs, 'اجرای قانون روی برندهای', 'این شرط مشخص می‌کند قانون روی محصولات کدام برند اجرا شود. منبع واقعی برند کنار هر گروه نوشته شده و افزونه همه سیستم‌های برند سایت را بررسی می‌کند.' ); }
        if ( count( $brand_taxes ) > 1 ) {
            $labels = array();
            foreach ( $brand_taxes as $bt ) { $labels[] = WSR_Helper::taxonomy_label( $bt ) . ' (' . $bt . ')'; }
            echo '<div class="wsr-info wsr-brand-info"><strong>منابع برند شناسایی‌شده:</strong> ' . esc_html( implode( '، ', $labels ) ) . '<br><small>v2.0.1 دیگر یک taxonomy را به‌صورت ثابت انتخاب نمی‌کند و برند واقعی هر محصول را در همه این منابع بررسی می‌کند.</small></div>';
        }
        if ( ! empty( $c['product_ids'] ) && $condition_brand_refs ) {
            $brand_match = false;
            foreach ( WSR_Helper::array_ints( $c['product_ids'] ) as $pid ) {
                if ( WSR_Helper::product_matches_brand_filter( $pid, $condition_brand_refs ) ) { $brand_match = true; break; }
            }
            if ( ! $brand_match ) {
                echo '<div class="wsr-warning"><strong>هشدار:</strong> هیچ‌کدام از «محصولات مشخص» انتخاب‌شده، برند انتخاب‌شده در این قانون را ندارند. با این ترکیب، قانون روی آن محصولات اجرا نمی‌شود.</div>';
            }
        }
        echo '</div><details class="wsr-details"><summary>شرط ویژگی‌های محصول</summary><p>برای مثال نوع پوست، نوع مو، SPF یا هر Attribute استاندارد ووکامرس را می‌توانی شرط کنی.</p><div class="wsr-grid-3">';
        foreach ( wc_get_attribute_taxonomies() as $a ) {
            $tax = wc_attribute_taxonomy_name( $a->attribute_name );
            if ( taxonomy_exists( $tax ) ) { $this->term_select( 'attributes[' . $tax . '][]', $tax, $c['attributes'][ $tax ] ?? array(), $a->attribute_label, 'اگر انتخاب شود، محصول فعلی باید حداقل یکی از این مقادیر را داشته باشد.' ); }
        }
        echo '</div></details></section>';

        echo '<section class="wsr-panel wsr-context-post"><div class="wsr-panel-title"><span>2</span><div><h3>انتخاب مقالات</h3><p>پیشنهاد خرید فقط به انتهای مقاله‌های دسته‌های انتخاب‌شده اضافه می‌شود.</p></div></div>';
        $this->term_select( 'post_categories[]', 'category', $c['post_categories'], 'دسته‌بندی مقاله', 'مثلاً اگر «مراقبت پوست» را انتخاب کنی، این قانون فقط پایین مقالات همان دسته اجرا می‌شود. خالی = همه مقالات.' );
        echo '<div class="wsr-info">اگر دسته محصول پیشنهادی را در مرحله بعد خالی بگذاری، افزونه سعی می‌کند دسته مقاله را با دسته محصول هم‌نام/هم‌اسلاگ به‌صورت خودکار مپ کند.</div></section>';

        echo '<section class="wsr-panel"><div class="wsr-panel-title"><span>3</span><div><h3>موتور انتخاب محصولات</h3><p>اینجا تعیین می‌کنی چه محصولاتی کاندید شوند و چه چیزی مهم‌تر باشد.</p></div></div>';
        echo '<div class="wsr-grid-3">';
        echo '<div class="wsr-context-product">';
        $this->select_field( 'strategy[mode]', $s['mode'], 'روش پیشنهاد', 'ترکیبی برای اکثر فروشگاه‌ها مناسب است. حالت‌های History و رفتار جمعی فقط در صورت فعال بودن Tracking کار می‌کنند.', array( 'hybrid' => 'ترکیبی (پیشنهادی)', 'similar' => 'فقط شباهت محصول', 'history' => 'بازدیدهای مرتبط همین کاربر', 'crowd' => 'کاربرانی که این را دیدند...', 'manual' => 'فقط انتخاب دستی' ) );
        echo '</div><div class="wsr-context-post">';
        $this->select_field( 'strategy[post_rank_mode]', $s['post_rank_mode'], 'رتبه‌بندی محصولات مقاله', 'هوشمند = دسته محصول + فروش. می‌توانی فقط پرفروش‌ترین یا جدیدترین‌ها را هم نمایش بدهی.', array( 'smart' => 'هوشمند: ارتباط دسته + فروش', 'best_selling' => 'پرفروش‌ترین', 'newest' => 'جدیدترین', 'random' => 'تصادفی' ) );
        echo '</div>';
        $this->number_field( 'strategy[limit]', $s['limit'], 'تعداد محصول خروجی', 'حداکثر چند محصول آماده نمایش شود. اگر تعداد کارت دسکتاپ بیشتر باشد، افزونه خودکار حداقل همان تعداد را آماده می‌کند.', 1, 24 );
        $this->number_field( 'strategy[candidate_limit]', $s['candidate_limit'], 'حداکثر کاندیدا', 'برای Performance، الگوریتم فقط این تعداد محصول را بررسی می‌کند. معمولاً 40 تا 100 کافی است.', 10, 250 );
        echo '</div>';

        echo '<h4>محدوده محصولات پیشنهادی</h4><p class="wsr-subhelp">این بخش مشخص می‌کند الگوریتم اجازه دارد از کدام محصولات برای پیشنهاد استفاده کند.</p><div class="wsr-grid-3">';
        $this->product_search( 'strategy[target_product_ids][]', $s['target_product_ids'], 'فقط از بین محصولات مشخص', 'اگر محصول انتخاب کنی، کاندیدها به همین لیست محدود می‌شوند. برای مقاله می‌تواند نقش انتخاب دستی محصولات را داشته باشد.' );
        $this->term_select( 'strategy[target_categories][]', 'product_cat', $s['target_categories'], 'دسته‌های محصول پیشنهادی', 'برای مثال مقاله‌های «مراقبت پوست» را به محصولات دسته «کرم و سرم» وصل کن.' );
        if ( $brand_taxes ) { $this->brand_select( 'strategy[target_brand_refs][]', $target_brand_refs, 'پیشنهاد محصول از برندهای', 'این گزینه مربوط به خروجی است؛ اگر انتخاب شود فقط محصولات همین برندها می‌توانند پیشنهاد شوند. با شرط «اجرای قانون روی برندهای» اشتباه نکن.' ); }
        echo '</div>';
        $this->product_search( 'strategy[exclude_product_ids][]', $s['exclude_product_ids'], 'محصولات ممنوع در پیشنهاد', 'محصولاتی که تحت هیچ شرایطی نباید توسط این قانون نمایش داده شوند.' );

        echo '<div class="wsr-context-product"><div class="wsr-check-grid">';
        $this->check_field( 'strategy[manual_first]', $s['manual_first'], 'پیشنهاد دستی اولویت اول', 'محصولاتی که در صفحه ویرایش محصول دستی انتخاب کرده‌ای، قبل از خروجی الگوریتم می‌آیند.' );
        $this->check_field( 'strategy[same_brand]', $s['same_brand'], 'همان برند مجاز باشد', 'اگر خاموش شود محصول پیشنهادی از برند خود محصول فعلی انتخاب نمی‌شود.' );
        $this->check_field( 'strategy[fallback_all_store]', $s['fallback_all_store'], 'Fallback به کل فروشگاه', 'پیش‌فرض خاموش است. روشن کردن آن ممکن است وقتی مشابه کافی نیست از دسته‌های دیگر کاندید بگیرد؛ فقط در صورت نیاز فعال کن.' );
        echo '</div><div class="wsr-grid-2">';
        $this->number_field( 'strategy[price_tolerance]', $s['price_tolerance'], 'محدوده قیمت برای امتیاز کامل‌تر (%)', 'محصولاتی که اختلاف قیمتشان داخل این بازه است امتیاز قیمت می‌گیرند. مثلاً 40 یعنی تا حدود 40٪ اختلاف.', 1, 300 );
        $this->number_field( 'strategy[price_hard_limit]', $s['price_hard_limit'], 'حد اختلاف قیمت قطعی (%)', 'اگر اختلاف از این عدد بیشتر باشد محصول اصلاً پیشنهاد نمی‌شود. این گزینه جلوی پیشنهاد عطر چندمیلیونی برای بادی‌اسپلش ارزان را می‌گیرد. صفر = غیرفعال.', 0, 1000 );
        echo '</div><h4>وزن‌دهی شباهت</h4><p class="wsr-subhelp">عدد بیشتر یعنی آن معیار در Score نهایی تأثیر بیشتری دارد.</p><div class="wsr-weight-grid">';
        foreach ( array( 'category' => array( 'دسته‌بندی', 'محصول هم‌دسته چقدر مهم باشد.' ), 'attribute' => array( 'ویژگی‌ها', 'Attributeهای مشترک مثل نوع پوست یا مو.' ), 'price' => array( 'قیمت نزدیک', 'نزدیکی قیمت چقدر مهم باشد.' ), 'sales' => array( 'فروش', 'پرفروش بودن محصول پیشنهادی.' ), 'history' => array( 'سابقه کاربر', 'محصول مرتبطی که همین کاربر قبلاً دیده.' ), 'crowd' => array( 'رفتار جمعی', 'محصولاتی که کاربران دیگر همراه این محصول دیده‌اند.' ) ) as $k => $meta ) {
            echo '<label class="wsr-weight"><span><strong>' . esc_html( $meta[0] ) . '</strong><small>' . esc_html( $meta[1] ) . '</small></span><div><input class="wsr-range" type="range" min="0" max="100" name="strategy[weight_' . esc_attr( $k ) . ']" value="' . absint( $s[ 'weight_' . $k ] ) . '"><output>' . absint( $s[ 'weight_' . $k ] ) . '</output></div></label>';
        }
        echo '</div></div></section>';

        echo '<section class="wsr-panel"><div class="wsr-panel-title"><span>4</span><div><h3>ظاهر کارت و چیدمان</h3><p>استایل مینیمال v2 برای کارت‌های جمع‌وجور شبیه فروشگاه‌های مدرن اضافه شده است.</p></div></div>';
        echo '<div class="wsr-preset-bar"><div><strong>Preset مینیمال v2</strong><span>برای نزدیک شدن سریع به استایل نمونه فروشگاهی، تنظیمات پایه کارت را یکجا اعمال کن.</span></div><button type="button" class="button wsr-apply-minimal">اعمال استایل مینیمال پیشنهادی</button></div>';
        echo '<div class="wsr-grid-3 wsr-context-product">';
        $this->select_field( 'display[placement]', $d['placement'], 'محل نمایش در صفحه محصول', 'مشخص می‌کند بلوک پیشنهاد نسبت به توضیحات و محصولات مرتبط ووکامرس کجا قرار بگیرد.', array( 'before_related' => 'قبل از محصولات مرتبط', 'after_summary' => 'بعد از خلاصه محصول', 'after_tabs' => 'بعد از تب‌های محصول', 'replace_related' => 'جایگزین محصولات مرتبط ووکامرس' ) );
        echo '</div>';
        echo '<div class="wsr-grid-3">';
        $this->select_field( 'display[layout]', $d['layout'], 'چیدمان', 'Grid همه کارت‌ها را کنار هم و در ردیف‌های بعدی می‌چیند. Carousel تعداد تعیین‌شده را کنار هم نشان می‌دهد و بقیه با فلش/اسکرول در دسترس‌اند.', array( 'carousel' => 'Carousel', 'grid' => 'Grid' ) );
        $this->text_field( 'display[title]', $d['title'], 'عنوان بلوک', 'تیتر بالای محصولات پیشنهادی که کاربر سایت می‌بیند.' );
        $this->text_field( 'display[message]', $d['message'], 'متن کوتاه زیر عنوان', 'اختیاری؛ برای توضیحی مثل «این گزینه‌ها از نظر کاربرد و قیمت نزدیک‌ترند».' );
        $this->number_field( 'display[desktop]', $d['desktop'], 'کارت در دسکتاپ', 'چند کارت هم‌زمان در یک ردیف دیده شود. v2 تا 10 کارت را پشتیبانی می‌کند.', 1, 10 );
        $this->number_field( 'display[tablet]', $d['tablet'], 'کارت در تبلت', 'تعداد کارت قابل مشاهده در عرض تبلت.', 1, 6 );
        $this->number_field( 'display[mobile]', $d['mobile'], 'کارت در موبایل', 'تعداد کارت در عرض موبایل. معمولاً 1 یا 2 مناسب است.', 1, 3 );
        echo '</div><div class="wsr-check-grid">';
        $this->check_field( 'display[autoplay]', $d['autoplay'], 'حرکت خودکار Carousel', 'اگر روشن باشد کاروسل با فاصله زمانی مشخص خودش حرکت می‌کند.' );
        $this->check_field( 'display[loop]', $d['loop'], 'Loop', 'برای سازگاری سبک نگه داشته شده؛ در نسخه فعلی حرکت پیوسته است و کاربر می‌تواند برگردد.' );
        echo '</div>';
        $this->number_field( 'display[autoplay_speed]', $d['autoplay_speed'], 'فاصله حرکت خودکار (میلی‌ثانیه)', '4000 یعنی هر 4 ثانیه یک کارت حرکت کند.', 1000, 20000, 500 );

        echo '<h4>اجزای کارت</h4><div class="wsr-check-grid">';
        foreach ( array(
            'show_brand' => array( 'نمایش برند', 'نام برند بالای عنوان محصول دیده شود.' ),
            'show_rating' => array( 'نمایش امتیاز', 'ستاره‌های امتیاز ووکامرس نمایش داده شوند.' ),
            'show_discount' => array( 'Badge تخفیف', 'درصد تخفیف به صورت Badge روی تصویر نمایش داده شود.' ),
            'show_stock' => array( 'Badge موجودی', 'وضعیت موجودی روی تصویر کارت نشان داده شود.' ),
            'show_button' => array( 'دکمه خرید', 'دکمه افزودن به سبد یا مشاهده محصول پایین کارت دیده شود.' ),
        ) as $k => $meta ) { $this->check_field( 'display[' . $k . ']', $d[ $k ], $meta[0], $meta[1] ); }
        echo '</div><div class="wsr-grid-3">';
        $this->select_field( 'display[card_style]', $d['card_style'], 'استایل کارت', 'Minimal جمع‌وجور و نزدیک به نمونه‌ای است که فرستادی؛ Clean تصویر بزرگ‌تر دارد؛ Soft پس‌زمینه نرم‌تر.', array( 'minimal' => 'Minimal فروشگاهی', 'clean' => 'Clean', 'soft' => 'Soft' ) );
        $this->select_field( 'display[image_ratio]', $d['image_ratio'], 'نسبت تصویر', 'فضای تصویر کارت را تعیین می‌کند. 1:1 برای بیشتر فروشگاه‌ها مناسب است.', array( '1/1' => '1:1 مربع', '4/5' => '4:5 عمودی', '3/4' => '3:4 عمودی', '16/9' => '16:9 افقی' ) );
        $this->select_field( 'display[image_fit]', $d['image_fit'], 'نحوه قرارگیری عکس', 'Contain کل تصویر محصول را بدون برش نشان می‌دهد؛ Cover قاب را پر می‌کند و ممکن است بخشی از عکس بریده شود.', array( 'contain' => 'Contain - بدون برش', 'cover' => 'Cover - پر کردن قاب' ) );
        $this->text_field( 'display[button_text]', $d['button_text'], 'متن دکمه', 'متنی که روی دکمه خرید کارت‌های Simple نمایش داده می‌شود.' );
        $this->select_field( 'display[badge_position]', $d['badge_position'], 'سمت Badge تخفیف', 'جای Badge درصد تخفیف روی تصویر؛ Badge موجودی در سمت مقابل قرار می‌گیرد.', array( 'right' => 'راست', 'left' => 'چپ' ) );
        $this->number_field( 'display[card_radius]', $d['card_radius'], 'گردی کارت', 'عدد بزرگ‌تر گوشه‌های کارت را گردتر می‌کند.', 0, 50 );
        $this->number_field( 'display[button_radius]', $d['button_radius'], 'گردی دکمه', 'شعاع گوشه‌های دکمه خرید.', 0, 50 );
        $this->number_field( 'display[gap]', $d['gap'], 'فاصله کارت‌ها', 'فاصله افقی و عمودی بین کارت‌ها بر حسب پیکسل.', 0, 60 );
        echo '</div>';

        echo '<h4>رنگ‌ها</h4><p class="wsr-subhelp">رنگ Badge تخفیف و سایر بخش‌ها مستقل هستند و می‌توانی با رنگ برند فروشگاه هماهنگشان کنی.</p><div class="wsr-color-grid">';
        $this->color_field( 'display[accent]', $d['accent'], 'رنگ دکمه', 'رنگ اصلی دکمه خرید.' );
        $this->color_field( 'display[background]', $d['background'], 'پس‌زمینه کارت', 'رنگ زمینه هر کارت محصول.' );
        $this->color_field( 'display[border_color]', $d['border_color'], 'رنگ حاشیه کارت', 'برای استایل مینیمال بهتر است خاکستری خیلی روشن باشد.' );
        $this->color_field( 'display[price_color]', $d['price_color'], 'رنگ قیمت', 'رنگ قیمت نهایی محصول.' );
        $this->color_field( 'display[badge_bg]', $d['badge_bg'], 'رنگ Badge تخفیف', 'پس‌زمینه Badge درصد تخفیف؛ همان رنگی که خواستی قابل تنظیم باشد.' );
        $this->color_field( 'display[badge_text]', $d['badge_text'], 'متن Badge تخفیف', 'رنگ عدد درصد داخل Badge تخفیف.' );
        $this->color_field( 'display[stock_badge_bg]', $d['stock_badge_bg'], 'پس‌زمینه Badge موجودی', 'رنگ زمینه برچسب موجودی/موجودی محدود.' );
        $this->color_field( 'display[stock_badge_text]', $d['stock_badge_text'], 'متن Badge موجودی', 'رنگ نوشته Badge موجودی.' );
        echo '</div>';
        $this->field_open( 'CSS سفارشی بلوک', 'اختیاری و برای کاربران حرفه‌ای. فقط Declarationهای CSS برای خود Wrapper وارد کن، مثل font-family: inherit;' );
        echo '<textarea name="display[custom_css]" rows="4" placeholder="font-family: inherit;">' . esc_textarea( $d['custom_css'] ) . '</textarea>';
        $this->field_close();

        echo '<div class="wsr-preview-wrap"><div><strong>پیش‌نمایش تقریبی کارت مینیمال</strong><span>رنگ‌ها و گردی کارت در لحظه تغییر می‌کنند.</span></div><div class="wsr-preview-card"><div class="wsr-preview-img"><span class="wsr-preview-badge">-20%</span><i></i></div><div class="wsr-preview-body"><small>BRAND</small><b>نام نمونه محصول پیشنهادی</b><em><del>1,200,000</del> 960,000 تومان</em><button type="button">افزودن به سبد</button></div></div></div>';
        echo '</section>';

        echo '<div class="wsr-savebar"><a class="button" href="' . esc_url( $this->url( array( 'tab' => 'rules' ) ) ) . '">انصراف</a><button class="button button-primary wsr-primary">ذخیره قانون</button></div></form>';
    }

    private function product_search( $name, $ids, $label, $help ) {
        $this->field_open( $label, $help );
        echo '<select class="wc-product-search" multiple="multiple" style="width:100%" name="' . esc_attr( $name ) . '" data-placeholder="جستجوی محصول..." data-action="woocommerce_json_search_products_and_variations" data-security="' . esc_attr( wp_create_nonce( 'search-products' ) ) . '">';
        foreach ( WSR_Helper::array_ints( $ids ) as $id ) { $p = wc_get_product( $id ); if ( $p ) { echo '<option value="' . absint( $id ) . '" selected>' . esc_html( $p->get_formatted_name() ) . '</option>'; } }
        echo '</select>';
        $this->field_close();
    }

    private function brand_select( $name, $selected, $label, $help ) {
        $this->field_open( $label, $help );
        $selected_refs = WSR_Helper::sanitize_brand_refs( $selected );
        echo '<select class="wsr-select2" multiple name="' . esc_attr( $name ) . '">';
        foreach ( WSR_Helper::brand_taxonomies() as $tax ) {
            $terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'number' => 1000 ) );
            if ( is_wp_error( $terms ) || ! $terms ) { continue; }
            echo '<optgroup label="' . esc_attr( WSR_Helper::taxonomy_label( $tax ) . ' — ' . $tax ) . '">';
            foreach ( $terms as $t ) {
                $ref = $tax . ':' . absint( $t->term_id );
                echo '<option value="' . esc_attr( $ref ) . '" ' . selected( in_array( $ref, $selected_refs, true ), true, false ) . '>' . esc_html( $t->name ) . '</option>';
            }
            echo '</optgroup>';
        }
        echo '</select>';
        echo '<span class="wsr-tax-source">هر گزینه همراه با منبع Taxonomy خودش ذخیره می‌شود؛ بنابراین تداخل product_brand / pa_brand باعث از کار افتادن قانون نمی‌شود.</span>';
        $this->field_close();
    }

    private function term_select( $name, $tax, $selected, $label, $help ) {
        $this->field_open( $label, $help );
        $terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'number' => 1000 ) );
        echo '<select class="wsr-select2" multiple name="' . esc_attr( $name ) . '">';
        if ( ! is_wp_error( $terms ) ) {
            $selected_ids = WSR_Helper::array_ints( $selected );
            foreach ( $terms as $t ) { echo '<option value="' . absint( $t->term_id ) . '" ' . selected( in_array( (int) $t->term_id, $selected_ids, true ), true, false ) . '>' . esc_html( $t->name ) . '</option>'; }
        }
        echo '</select>';
        $this->field_close();
    }

    public function save_rule() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Access denied' ); }
        check_admin_referer( 'wsr_save_rule' );
        $p = wp_unslash( $_POST );
        $data = array(
            'name' => sanitize_text_field( $p['name'] ?? '' ),
            'enabled' => ! empty( $p['enabled'] ),
            'priority' => absint( $p['priority'] ?? 10 ),
            'conditions' => array(
                'context' => in_array( $p['context'] ?? 'product', array( 'product', 'post' ), true ) ? $p['context'] : 'product',
                'stock_status' => sanitize_key( $p['stock_status'] ?? 'any' ),
                'product_ids' => WSR_Helper::array_ints( $p['product_ids'] ?? array() ),
                'categories' => WSR_Helper::array_ints( $p['categories'] ?? array() ),
                'brand_refs' => WSR_Helper::sanitize_brand_refs( $p['brand_refs'] ?? array() ),
                'brands' => WSR_Helper::brand_ref_term_ids( $p['brand_refs'] ?? array() ),
                'attributes' => array(),
                'post_categories' => WSR_Helper::array_ints( $p['post_categories'] ?? array() ),
            ),
            'strategy' => WSR_Installer::default_strategy(),
            'display' => WSR_Installer::default_display(),
        );
        foreach ( ( $p['attributes'] ?? array() ) as $tax => $ids ) { $data['conditions']['attributes'][ sanitize_key( $tax ) ] = WSR_Helper::array_ints( $ids ); }

        $s = $p['strategy'] ?? array();
        $data['strategy']['mode'] = sanitize_key( $s['mode'] ?? 'hybrid' );
        $data['strategy']['post_rank_mode'] = sanitize_key( $s['post_rank_mode'] ?? 'smart' );
        foreach ( array( 'limit', 'candidate_limit', 'weight_category', 'weight_attribute', 'weight_price', 'weight_sales', 'weight_history', 'weight_crowd', 'price_tolerance', 'price_hard_limit' ) as $k ) { $data['strategy'][ $k ] = absint( $s[ $k ] ?? $data['strategy'][ $k ] ); }
        foreach ( array( 'target_product_ids', 'target_categories', 'exclude_product_ids' ) as $k ) { $data['strategy'][ $k ] = WSR_Helper::array_ints( $s[ $k ] ?? array() ); }
        $data['strategy']['target_brand_refs'] = WSR_Helper::sanitize_brand_refs( $s['target_brand_refs'] ?? array() );
        $data['strategy']['target_brands'] = WSR_Helper::brand_ref_term_ids( $s['target_brand_refs'] ?? array() );
        foreach ( array( 'manual_first', 'same_brand', 'fallback_all_store' ) as $k ) { $data['strategy'][ $k ] = ! empty( $s[ $k ] ); }

        $d = $p['display'] ?? array();
        foreach ( array( 'placement', 'layout', 'title', 'message', 'button_text', 'card_style', 'image_ratio', 'image_fit', 'badge_position' ) as $k ) { $data['display'][ $k ] = sanitize_text_field( $d[ $k ] ?? $data['display'][ $k ] ); }
        foreach ( array( 'desktop', 'tablet', 'mobile', 'autoplay_speed', 'card_radius', 'button_radius', 'gap' ) as $k ) { $data['display'][ $k ] = absint( $d[ $k ] ?? $data['display'][ $k ] ); }
        foreach ( array( 'autoplay', 'loop', 'show_brand', 'show_rating', 'show_discount', 'show_stock', 'show_button' ) as $k ) { $data['display'][ $k ] = ! empty( $d[ $k ] ); }
        foreach ( array( 'accent' => '#111111', 'background' => '#ffffff', 'badge_bg' => '#f38bb3', 'badge_text' => '#ffffff', 'stock_badge_bg' => '#ffffff', 'stock_badge_text' => '#1f2937', 'price_color' => '#ff5f8f', 'border_color' => '#ececec' ) as $k => $fallback ) { $data['display'][ $k ] = WSR_Helper::sanitize_css_color( $d[ $k ] ?? '', $fallback ); }
        $data['display']['custom_css'] = sanitize_textarea_field( $d['custom_css'] ?? '' );

        $id = WSR_DB::save_rule( $data, absint( $p['id'] ?? 0 ) );
        WSR_Helper::bump_cache();
        wp_safe_redirect( $this->url( array( 'tab' => 'rules', 'edit' => $id, 'saved' => 1 ) ) );
        exit;
    }

    public function delete_rule() {
        $id = absint( $_GET['id'] ?? 0 );
        if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Access denied' ); }
        check_admin_referer( 'wsr_delete_' . $id );
        WSR_DB::delete_rule( $id ); WSR_Helper::bump_cache();
        wp_safe_redirect( $this->url( array( 'tab' => 'rules' ) ) ); exit;
    }

    public function toggle_rule() {
        $id = absint( $_GET['id'] ?? 0 );
        if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Access denied' ); }
        check_admin_referer( 'wsr_toggle_' . $id );
        $r = WSR_DB::get_rule( $id );
        if ( $r ) { $r['enabled'] = ! $r['enabled']; WSR_DB::save_rule( $r, $id ); WSR_Helper::bump_cache(); }
        wp_safe_redirect( $this->url( array( 'tab' => 'rules' ) ) ); exit;
    }

    private function settings_tab() {
        $s = WSR_Helper::settings();
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wsr-panel wsr-settings">';
        wp_nonce_field( 'wsr_settings' );
        echo '<input type="hidden" name="action" value="wsr_save_settings"><div class="wsr-panel-title"><span class="dashicons dashicons-performance"></span><div><h2>تنظیمات و Performance</h2><p>امکانات رفتاری کاملاً اختیاری‌اند؛ اگر خاموش باشند هیچ Tracking اضافه‌ای انجام نمی‌شود.</p></div></div><div class="wsr-check-grid">';
        $this->check_field( 'history_enabled', $s['history_enabled'], 'سابقه بازدید همین کاربر', 'آخرین محصولات دیده‌شده داخل Cookie سبک ذخیره می‌شوند و دیتابیس را درگیر نمی‌کنند.' );
        $this->check_field( 'crowd_enabled', $s['crowd_enabled'], 'رفتار جمعی کاربران', 'Pairهای تجمیع‌شده «این را دیدند، آن را هم دیدند» ذخیره می‌شوند؛ لاگ خام بازدید نگه‌داری نمی‌شود.' );
        $this->check_field( 'lazy_load', $s['lazy_load'], 'Lazy Load تصاویر', 'تصاویر کارت‌ها فقط نزدیک زمان دیده‌شدن توسط مرورگر بارگذاری می‌شوند.' );
        echo '</div><div class="wsr-grid-3">';
        $this->number_field( 'history_limit', $s['history_limit'], 'تعداد بازدید ذخیره‌شده', 'حداکثر چند شناسه محصول در Cookie کاربر نگه‌داری شود. 8 تا 15 معمولاً کافی است.', 1, 30 );
        $this->number_field( 'crowd_window', $s['crowd_window'], 'پنجره رفتار جمعی', 'هر بازدید جدید با چند بازدید قبلی همان کاربر Pair شود. عدد پایین‌تر سبک‌تر است.', 1, 10 );
        $this->number_field( 'cache_hours', $s['cache_hours'], 'مدت Cache پیشنهادها', 'نتیجه Score برای این تعداد ساعت Cache می‌شود. با ذخیره محصول یا قانون، نسخه Cache خودکار عوض می‌شود.', 1, 168 );
        echo '</div><div class="wsr-performance"><strong>طراحی سبک v2:</strong><span>بدون fallback سراسری پیش‌فرض</span><span>Candidate محدود</span><span>Cache نسخه‌دار</span><span>Cookie برای History</span><span>Vanilla JS Carousel</span></div><button class="button button-primary wsr-primary">ذخیره تنظیمات</button></form>';
    }

    public function save_settings() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Access denied' ); }
        check_admin_referer( 'wsr_settings' );
        $new = array(
            'history_enabled' => ! empty( $_POST['history_enabled'] ),
            'history_limit' => max( 1, min( 30, absint( $_POST['history_limit'] ?? 12 ) ) ),
            'crowd_enabled' => ! empty( $_POST['crowd_enabled'] ),
            'crowd_window' => max( 1, min( 10, absint( $_POST['crowd_window'] ?? 3 ) ) ),
            'cache_hours' => max( 1, min( 168, absint( $_POST['cache_hours'] ?? 6 ) ) ),
            'lazy_load' => ! empty( $_POST['lazy_load'] ),
            'debug' => 0,
            'cache_version' => time(),
        );
        update_option( 'wsr_settings', $new );
        wp_safe_redirect( $this->url( array( 'tab' => 'settings', 'saved' => 1 ) ) ); exit;
    }

    private function test_tab() {
        echo '<div class="wsr-grid-2"><section class="wsr-panel"><div class="wsr-panel-title"><span>1</span><div><h2>تست صفحه محصول</h2><p>بدون تغییر Front، ببین کدام قانون Match می‌شود و چه محصولاتی Score می‌گیرند.</p></div></div><form method="get"><input type="hidden" name="page" value="woo-smart-recommendation"><input type="hidden" name="tab" value="test">';
        $this->product_search( 'product_id[]', isset( $_GET['product_id'] ) ? (array) $_GET['product_id'] : array(), 'محصول تست', 'یک محصول انتخاب کن و نتیجه الگوریتم را ببین.' );
        echo '<button class="button button-primary wsr-primary">محاسبه</button></form>';
        $ids = WSR_Helper::array_ints( $_GET['product_id'] ?? array() );
        if ( $ids ) { $this->render_product_test( $ids[0] ); }
        echo '</section><section class="wsr-panel"><div class="wsr-panel-title"><span>2</span><div><h2>تست مقاله</h2><p>بررسی کن قانون دسته‌بندی مقاله چه محصولات خریدی پیشنهاد می‌دهد.</p></div></div><form method="get"><input type="hidden" name="page" value="woo-smart-recommendation"><input type="hidden" name="tab" value="test">';
        $posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
        $this->field_open( 'مقاله تست', 'از بین 100 مقاله اخیر یکی را انتخاب کن.' );
        echo '<select name="post_id"><option value="">انتخاب مقاله...</option>'; foreach ( $posts as $post ) { echo '<option value="' . absint( $post->ID ) . '" ' . selected( absint( $_GET['post_id'] ?? 0 ), $post->ID, false ) . '>' . esc_html( $post->post_title ) . '</option>'; } echo '</select>';
        $this->field_close();
        echo '<button class="button button-primary wsr-primary">محاسبه</button></form>';
        if ( ! empty( $_GET['post_id'] ) ) { $this->render_post_test( absint( $_GET['post_id'] ) ); }
        echo '</section></div>';
    }

    private function render_product_test( $id ) {
        $p = wc_get_product( $id ); if ( ! $p ) { return; }
        $res = ( new WSR_Recommendation_Engine() )->recommend( $p, true );
        echo '<div class="wsr-test-result"><h3>نتیجه: ' . esc_html( $p->get_name() ) . '</h3>';
        $this->test_items( $res ); echo '</div>';
    }

    private function render_post_test( $id ) {
        $post = get_post( $id ); if ( ! $post ) { return; }
        $res = ( new WSR_Recommendation_Engine() )->recommend_for_post( $post, true );
        echo '<div class="wsr-test-result"><h3>نتیجه: ' . esc_html( $post->post_title ) . '</h3>';
        $this->test_items( $res ); echo '</div>';
    }

    private function test_items( $res ) {
        if ( empty( $res['rule'] ) ) { echo '<p>هیچ قانون فعالی با این مورد Match نشد.</p>'; return; }
        echo '<p>قانون Match شده: <strong>' . esc_html( $res['rule']['name'] ) . '</strong></p><div class="wsr-test-grid">';
        foreach ( $res['items'] as $it ) { $rp = wc_get_product( $it['id'] ); if ( ! $rp ) { continue; } echo '<div class="wsr-test-card">' . wp_kses_post( $rp->get_image( 'thumbnail' ) ) . '<div><strong>' . esc_html( $rp->get_name() ) . '</strong><small>Score: ' . esc_html( $it['score'] ) . '</small></div></div>'; }
        echo '</div>';
    }

    public function metabox() { add_meta_box( 'wsr_manual', 'پیشنهادهای دستی Woo Smart Recommendation', array( $this, 'metabox_html' ), 'product', 'side', 'default' ); }
    public function metabox_html( $post ) {
        wp_nonce_field( 'wsr_manual_save', 'wsr_manual_nonce' );
        $ids = WSR_Helper::manual_recommendations( $post->ID );
        echo '<p>اگر در قانون «پیشنهاد دستی اولویت اول» روشن باشد، این محصولات قبل از خروجی الگوریتم نمایش داده می‌شوند.</p>';
        $this->product_search( 'wsr_manual_recommendations[]', $ids, 'محصولات پیشنهادی', 'ترتیب انتخاب برای اولویت دستی استفاده می‌شود.' );
    }
    public function save_metabox( $post_id, $post ) {
        if ( empty( $_POST['wsr_manual_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wsr_manual_nonce'] ) ), 'wsr_manual_save' ) ) { return; }
        if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
        update_post_meta( $post_id, '_wsr_manual_recommendations', WSR_Helper::array_ints( $_POST['wsr_manual_recommendations'] ?? array() ) );
        WSR_Helper::bump_cache();
    }
}
