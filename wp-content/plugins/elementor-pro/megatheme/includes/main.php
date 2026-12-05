<?php
function register_new_widgets($widgets_manager)
{

    require_once(__DIR__ . '/base/video-widget.php');
    require_once(__DIR__ . '/base/neshan-map-widget.php');

    $widgets_manager->register(new \Custom_Video_Widget());
    $widgets_manager->register(new \Neshan_Map\Widgets\Neshan_Map_Widget());

}
add_action('elementor/widgets/register', 'register_new_widgets');


add_action('elementor/element/countdown/section_countdown/before_section_end', function ($element, $args) {
    $checkbox_value = get_option('my_custom_elementor_checkbox');
    if (!$checkbox_value) {
        // Add custom control before 'due_date'
        $element->add_control(
            'shamsi_due_date',
            [
                'label' => "تاریخ تحویل شمسی",
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => gmdate('Y-m-d H:i', strtotime('+1 month') + (get_option('gmt_offset') * HOUR_IN_SECONDS)),
                'description' => "برای استفاده از تاریخ شمسی کلیک کنید",
                'classes' => "shamsi_due_date",
                'ai' => false,
            ]
        );
    }

}, 10, 2);



function register_and_enqueue_widget_styles()
{
    // Register styles and scripts
    wp_register_style('pDate-style', plugins_url('elementor-pro') . '/megatheme/includes/assets/css/persian-datepicker.min.css');
    wp_register_script('pDate', plugins_url('elementor-pro') . '/megatheme/includes/assets/js/persian-date.min.js', array('jquery'), null, true);
    wp_register_script('pDatepicker', plugins_url('elementor-pro') . '/megatheme/includes/assets/js/persian-datepicker.min.js', array('pDate'), null, true);
    wp_register_script('pDatepickerLoader', plugins_url('elementor-pro') . '/megatheme/includes/assets/js/persian-datepicker-loader.js', array('pDatepicker'), null, true);

    // Neshan Leaflet (Local)
    wp_register_style('neshan-leaflet-css', plugins_url('elementor-pro') . '/megatheme/includes/assets/neshan/index.css');
    wp_register_script('neshan-leaflet-js', plugins_url('elementor-pro') . '/megatheme/includes/assets/neshan/index.js', array(), '1.0.8', true);

    // Neshan Map Styles & Scripts
    wp_register_style('neshan-map-css', plugins_url('elementor-pro') . '/megatheme/includes/assets/css/neshan-map.css');
    wp_register_script('neshan-map-js', plugins_url('elementor-pro') . '/megatheme/includes/assets/js/neshan-map.js', array('jquery', 'neshan-leaflet-js'), null, true);

    // Enqueue the registered styles and scripts
    wp_enqueue_style('pDate-style');
    wp_enqueue_script('pDate');
    wp_enqueue_script('pDatepicker');
    wp_enqueue_script('pDatepickerLoader');
}

add_action('wp_enqueue_scripts', 'register_and_enqueue_widget_styles', 20);

function register_and_enqueue_editor_styles()
{
    $checkbox_value = get_option('my_custom_elementor_checkbox');
    if (!$checkbox_value) {
        // Add custom control before 'due_date'
        // Register styles and scripts for Elementor editor
        wp_register_style('pDate-style', plugins_url('elementor-pro') . '/megatheme/includes/assets/css/persian-datepicker.min.css');
        wp_register_script('pDate', plugins_url('elementor-pro') . '/megatheme/includes/assets/js/persian-date.min.js', array('jquery'), null, true);
        wp_register_script('pDatepicker', plugins_url('elementor-pro') . '/megatheme/includes/assets/js/persian-datepicker.min.js', array('pDate'), null, true);
        wp_register_script('pDatepickerLoader', plugins_url('elementor-pro') . '/megatheme/includes/assets/js/persian-datepicker-loader.js', array('pDatepicker'), null, true);

        // Neshan Leaflet (CDN)
        wp_register_style('neshan-leaflet-css', 'https://static.neshan.org/sdk/leaflet/v1.9.4/neshan-sdk/v1.0.8/index.css');
        wp_register_script('neshan-leaflet-js', 'https://static.neshan.org/sdk/leaflet/v1.9.4/neshan-sdk/v1.0.8/index.js', array(), '1.0.8', true);

        // Neshan Map Styles & Scripts
        wp_register_style('neshan-map-css', plugins_url('elementor-pro') . '/megatheme/includes/assets/css/neshan-map.css');
        wp_register_script('neshan-map-js', plugins_url('elementor-pro') . '/megatheme/includes/assets/js/neshan-map.js', array('jquery', 'neshan-leaflet-js'), null, true);

        // Enqueue the registered styles and scripts for Elementor editor
        wp_enqueue_style('pDate-style');
        wp_enqueue_script('pDate');
        wp_enqueue_script('pDatepicker');
        wp_enqueue_script('pDatepickerLoader');

        // Ensure map styles and scripts are loaded in editor
        wp_enqueue_style('neshan-leaflet-css');
        wp_enqueue_style('neshan-map-css');
        wp_enqueue_script('neshan-leaflet-js');
        wp_enqueue_script('neshan-map-js');
    }
}

add_action('elementor/editor/after_enqueue_scripts', 'register_and_enqueue_editor_styles');

// Add a section to the Elementor settings page
function my_custom_elementor_settings_section()
{
    add_settings_section('my_custom_elementor_section', 'My Custom Elementor Settings', 'my_custom_elementor_section_callback', 'elementor');
}

// Section callback function
function my_custom_elementor_section_callback()
{
    echo '<p>Customize your Elementor settings here.</p>';
}

// Add a checkbox field to the section
function my_custom_elementor_checkbox_field()
{
    add_settings_field('my_custom_elementor_checkbox', 'غیر فعال سازی تاریخ شمسی', 'my_custom_elementor_checkbox_callback', 'elementor', 'elementor_general_section');
    add_settings_field('mc_enable_ai', 'فعال سازی هوش مصنوعی', 'mc_enable_ai_callback', 'elementor', 'elementor_general_section');
    register_setting('elementor', 'my_custom_elementor_checkbox');
    register_setting('elementor', 'mc_enable_ai');
}

// Checkbox callback function
function my_custom_elementor_checkbox_callback()
{
    $value = get_option('my_custom_elementor_checkbox');
    echo '<input type="checkbox" name="my_custom_elementor_checkbox" value="1" ' . checked(1, $value, false) . ' />';
}
// Checkbox callback function
function mc_enable_ai_callback()
{
    $value = get_option('mc_enable_ai');
    echo '<input type="checkbox" name="mc_enable_ai" value="1" ' . checked(1, $value, false) . ' /><span>با فعال شدن این گزینه ممکنه به خاطر مشکلات زیرساختی اینترنت، سرعت افزونه کم یا سایت شما با کندی مواجه شود.</span>';
}

// Hook into the Elementor settings page
add_action('admin_init', 'my_custom_elementor_checkbox_field');
add_action('admin_init', 'my_custom_elementor_settings_section');

// Add Neshan Map API Key to Elementor Integrations Tab
add_action('elementor/admin/after_create_settings/elementor', function (\Elementor\Settings $settings) {
    $settings->add_section(\Elementor\Settings::TAB_INTEGRATIONS, 'neshan_map_integration', [
        'callback' => function () {
            echo '<hr><h2>' . esc_html__('Neshan Map', 'elementor-pro') . '</h2>';
        },
        'fields' => [
            'neshan_map_api_key' => [
                'label' => esc_html__('Web API Key', 'elementor-pro'),
                'field_args' => [
                    'type' => 'text',
                    'desc' => sprintf(
                        __('Enter your Neshan Web API Key to enable the Neshan Map widget. <a href="%s" target="_blank">Get your API key here.</a>', 'elementor-pro'),
                        esc_url('https://platform.neshan.org/panel/api-key')
                    ),
                ],
            ],
        ],
    ]);
});

// Register custom Neshan Map widget icon in Elementor editor
add_action('elementor/editor/after_enqueue_styles', function () {
    $icon_url = plugins_url('megatheme/includes/assets/images/neshan.svg', ELEMENTOR_PRO__FILE__);
    $icon_dark_url = plugins_url('megatheme/includes/assets/images/neshan-dark.svg', ELEMENTOR_PRO__FILE__);

    // Detect the user's Elementor UI theme preference (light/dark/auto)
    $ui_theme = \Elementor\Core\Settings\Manager::get_settings_managers('editorPreferences')
        ->get_model()->get_settings('ui_theme');

    echo '<style>
        .neshan-map-icon {
            background-image: url(' . esc_url($icon_url) . ');
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
            width: 28px;
            height: 28px;
            display: inline-block;
        }
        .elementor-element .icon .neshan-map-icon {
            font-size: 0;
        }
    </style>';

    // For "dark" mode: always use dark icon
    if ('dark' === $ui_theme) {
        echo '<style>
            .neshan-map-icon {
                background-image: url(' . esc_url($icon_dark_url) . ') !important;
            }
        </style>';
    }
    // For "auto" mode: use media query to detect system preference
    elseif ('auto' === $ui_theme || empty($ui_theme)) {
        echo '<style>
            @media (prefers-color-scheme: dark) {
                .neshan-map-icon {
                    background-image: url(' . esc_url($icon_dark_url) . ') !important;
                }
            }
        </style>';
    }
    // For "light" mode: no override needed, default is already light
});

add_action('init', function () {
    if (!get_option('mc_enable_ai')) {
        if (!defined('WP_ACCESSIBLE_HOSTS')) {
            define('WP_ACCESSIBLE_HOSTS', '*.akismet.com,*.shaparak.ir:8080,*.shaparak.ir,*.zarinpal.com,*.zibal.ir,*.idpay.ir,pay.ir,*.pay.ir,nextpay.org,*.enamad.ir,*.mydigipay.com,ippanel.com,*.payamak-panel.com,*.sms.ir,wordpress.org');
        }
    }
});



/**
 * Ultimate Font & Layout Fix for Elementor Admin Pages.
 * Ensures IRANYekanX is applied to React UI, Tables, Icons, and Form elements.
 */
add_action('admin_head', function () {
    $screen = get_current_screen();

    // Apply specifically to Elementor admin pages in RTL mode
    if (is_rtl() && $screen && strpos($screen->id, 'elementor') !== false) {
        ?>
        <style id="lowzi-elementor-global-typography-fix">
            /* 1. Global Reset: Force font on the entire admin area for Elementor pages */
            #wpwrap,
            #wpbody,
            #wpcontent .elementor-settings-form-page h2,
            .elementor-admin-app,
            #elementor-admin-app-root,
            #elementor-home-app {
                font-family: "IRANYekanX Variable", "IRANYekanX", "Tahoma", sans-serif !important;
            }

            /* 2. Tables & Lists: Target the Icons table and all list views */
            .wp-list-table,
            .wp-list-table *,
            .widefat,

            .widefat *,
            .column-primary,
            .column-title,
            #the-list td,
            .no-items td {
                font-family: "IRANYekanX Variable", "IRANYekanX", "Tahoma", sans-serif !important;
            }

            /* 3. Form Elements: Selects, Options, Inputs */
            select,
            option,
            input,
            textarea,
            label {
                font-family: "IRANYekanX Variable", "IRANYekanX", "Tahoma", sans-serif !important;
            }

            /* 4. Navigation & Headings: Tabs, Titles and Buttons */
            .wp-heading-inline,
            .nav-tab,
            .page-title-action,
            .button,
            .manage-column a span,
            #elementor-settings-tabs-wrapper .nav-tab {
                font-family: "IRANYekanX Variable", "IRANYekanX", "Tahoma", sans-serif !important;
                font-weight: 500 !important;
            }

            /* 5. Deep Inject into MUI/React Components (Elementor New UI) */
            [class^="Mui"],
            [class*="Mui"],
            .e-admin-dashboard *,
            .e-admin-settings * {
                font-family: "IRANYekanX Variable", "IRANYekanX", "Tahoma", sans-serif !important;
            }

            /* Improved line-height for Persian readability */
            #the-list td,
            .elementor-settings-form-page p {
                line-height: 1.8 !important;
            }
        </style>
        <?php
    }
}, 9999);



// =============================================================================
// 2. INTRANET MODE LOGIC
// =============================================================================

// Always Register Settings Menu
add_action('admin_menu', function () {
    add_submenu_page(
        'elementor',
        __('Intranet Settings', 'elementor-pro'),
        __('حالت نت ملی', 'elementor-pro'),
        'manage_options',
        'elementor_intranet_mode',
        'mkz_render_intranet_settings_page'
    );
}, 1001);

$is_intranet_active = ('yes' === get_option('elementor_national_intranet_mode', 'no'));

if ($is_intranet_active) {

    // A. REGISTER SAFE DASHBOARD
    add_action('admin_menu', function () {
        add_submenu_page(
            null,
            __('Elementor Dashboard', 'elementor-pro'),
            __('Dashboard', 'elementor-pro'),
            'manage_options',
            'elementor_intranet_home',
            'mkz_render_native_dashboard'
        );
    }, 1000);

    // B. EMERGENCY REDIRECT
    add_action('admin_init', function () {
        global $pagenow;
        if ('admin.php' === $pagenow && isset($_GET['page']) && 'elementor' === $_GET['page']) {
            wp_safe_redirect(admin_url('admin.php?page=elementor_intranet_home'));
            exit;
        }
    }, 1);

    // C. MOCK LICENSE
    add_filter('get_user_option_elementor_connect_common_data', function ($data) {
        return ['auth_secret' => 'secret', 'client_id' => 'client', 'access_token' => 'token', 'status' => 'active', 'is_connected' => true];
    });

    //    // D. BLOCK EXTERNAL REQUESTS
    //fixme this must check for all requests
//    add_filter( 'pre_http_request', function($preempt, $args, $url) {
//        if ( strpos($url, 'elementor.com') !== false || strpos($url, 'megatheme.net') !== false ) {
//            return [ 'response' => [ 'code' => 200, 'message' => 'OK' ], 'body' => json_encode([ 'status' => 'success' ]) ];
//        }
//        return $preempt;
//    }, 1, 3 );

    // E. LIBRARY FIX (UPDATED TO STOP LOADING LOOP)
    add_filter('rest_pre_dispatch', function ($result, $server, $request) {
        $route = $request->get_route();

        // 1. Kill Sync
        if (strpos($route, 'elementor/v1/template-library/sync') !== false) {
            return new \WP_REST_Response(['status' => 'success'], 200);
        }

        // 2. Handle Templates
        if (strpos($route, 'elementor/v1/template-library/templates') !== false) {

            // LOCAL TEMPLATES (Allow)
            if ($request->get_param('source') === 'local') {
                $raw = get_posts(['post_type' => 'elementor_library', 'posts_per_page' => -1, 'post_status' => 'any']);
                $list = [];
                foreach ($raw as $p) {
                    $type = get_post_meta($p->ID, '_elementor_template_type', true) ?: 'section';
                    $list[] = [
                        'template_id' => (string) $p->ID,
                        'id' => (int) $p->ID,
                        'title' => $p->post_title,
                        'type' => $type,
                        'subtype' => $type,
                        'source' => 'local',
                        'thumbnail' => '',
                        'date' => (string) strtotime($p->post_date),
                        'human_date' => $p->post_date,
                        'author' => 'Admin',
                        'status' => $p->post_status,
                        'url' => get_permalink($p->ID),
                        'export_link' => '#',
                        'preview_url' => '#',
                        'tags' => [],
                        'categories' => [],
                        'isPro' => false
                    ];
                }
                return new \WP_REST_Response(['templates' => $list, 'categories' => [], 'keywords' => [], 'status' => 'success'], 200);
            }

            // REMOTE TEMPLATES (Blocks/Pages) -> Stop infinite loading
            return new \WP_REST_Response([
                'templates' => [],
                'categories' => [],
                'keywords' => [],
                'status' => 'success'
            ], 200);
        }
        return $result;
    }, 10, 3);

    // F. DB FIX
    add_action('admin_init', function () {
        if (!is_admin())
            return;
        if (empty(get_option('elementor_remote_info_api_data')))
            update_option('elementor_remote_info_api_data', ['templates' => [], 'categories' => ['page'], 'status' => 'success']);
    }, 1);
}

// =============================================================================
// 3. RENDER: UNIFIED DOM REPLICA + OFFLINE ASSETS + APARAT
// =============================================================================
function mkz_render_native_dashboard()
{
    $kit_id = get_option('elementor_active_kit');
    $is_rtl = is_rtl();

    // --- PATHS CONFIGURATION ---
    $font_url = plugins_url('../assets/IRANYekanX.woff2', __FILE__);
    $assets_url = content_url() . '/plugins/elementor-pro/megatheme/includes/assets/images/';
    ?>
    <style>
        /* 1. EMBED LOCAL FONT */
        @font-face {
            font-family: 'IRANYekanX';
            src: url('<?php echo $font_url; ?>') format('woff2');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }

        /* 2. CORE STYLES */
        :root {
            --e-font-family: 'IRANYekanX', 'IRANYekan', 'Vazirmatn', Roboto, Arial, sans-serif;
            --e-primary: #ff0055;
        }

        #e-home-screen {
            font-family: var(--e-font-family) !important;
            background: #f5f5f5;
            min-height: 100vh;
            margin: -20px;
            padding: 40px;
        }

        <?php if ($is_rtl)
            echo "#e-home-screen { direction: rtl; }"; ?>

        #e-home-screen .MuiTypography-root,
        #e-home-screen .MuiButtonBase-root,
        #e-home-screen .MuiLink-root {
            font-family: var(--e-font-family) !important;
        }

        /* Layout Utils */
        .MuiContainer-root {
            max-width: 1200px;
            margin: 0 auto;
        }

        .MuiBox-root {
            box-sizing: border-box;
        }

        /* Papers (Cards) */
        .MuiPaper-root {
            background: #fff;
            border-radius: 4px;
            border: 1px solid #e0e0e0;
            margin-bottom: 24px;
            overflow: hidden;
            padding: 0;
        }

        .MuiPaper-elevation0 {
            box-shadow: none;
        }

        /* Typography */
        .MuiTypography-h5 {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
        }

        .MuiTypography-h6 {
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0 0 8px;
        }

        .MuiTypography-body2 {
            font-size: 0.875rem;
            color: #555;
            margin: 0;
            line-height: 1.6;
        }

        .MuiTypography-subtitle1 {
            font-weight: 600;
            font-size: 1rem;
            margin: 0;
        }

        .MuiTypography-subtitle2 {
            font-weight: 600;
            font-size: 0.875rem;
            margin: 0;
        }

        /* Buttons */
        .MuiButtonBase-root {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 22px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.875rem;
            transition: 0.2s;
            border: 1px solid transparent;
            cursor: pointer;
            gap: 8px;
            font-family: inherit;
        }

        .MuiButton-containedPrimary {
            background: var(--e-primary);
            color: #fff;
        }

        .MuiButton-containedPrimary:hover {
            background: #cc0044;
            color: #fff;
        }

        .MuiButton-outlinedSecondary {
            background: #fff;
            border-color: #ccc;
            color: #333;
        }

        .MuiButton-outlinedSecondary:hover {
            border-color: var(--e-primary);
            color: var(--e-primary);
        }

        .MuiButton-outlinedPromotion {
            border-color: #e0e0e0;
            color: #555;
            padding: 4px 10px;
            font-size: 12px;
        }

        /* Hero */
        .eui-hero-inner {
            display: flex;
            align-items: center;
            gap: 40px;
            padding: 40px;
        }

        .eui-hero-text {
            flex: 1;
        }

        /* VIDEO CONTAINER */
        .eui-hero-video {
            flex: 0 0 450px;
            height: 250px;
            background: #000;
            border-radius: 8px;
            overflow: hidden;
            position: relative;
        }

        .eui-hero-video>div {
            width: 100% !important;
            height: 100% !important;
        }

        .eui-hero-video iframe {
            width: 100%;
            height: 100%;
        }

        /* Grids */
        .MuiList-root {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .MuiList-padding {
            padding: 30px !important;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .MuiListItem-root {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 24px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            transition: 0.2s;
            background: #fff;
            height: 100%;
            box-sizing: border-box;
        }

        .MuiListItem-root:hover {
            transform: translateY(-3px);
            border-color: var(--e-primary);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .MuiListItem-root img {
            width: 40px;
            height: 40px;
            margin-bottom: 15px;
        }

        /* Links */
        .MuiLink-root {
            color: #666;
            font-size: 12px;
            margin-top: 5px;
            text-decoration: none;
        }

        .MuiLink-root:hover {
            color: var(--e-primary);
        }

        /* Addons Grid */
        .eui-addons-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            padding: 0 30px 30px;
        }

        .MuiCard-root {
            display: flex;
            flex-direction: column;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background: #fff;
            height: 100%;
        }

        .MuiCardContent-root {
            padding: 16px;
            flex: 1;
            display: flex;
            gap: 15px;
            align-items: flex-start;
        }

        .MuiCardActions-root {
            padding: 10px 16px;
            border-top: 1px solid #f0f0f0;
            text-align: right;
            display: flex;
            justify-content: flex-end;
        }

        .MuiCardMedia-root {
            width: 40px;
            height: 40px;
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
            flex-shrink: 0;
        }

        /* Footer */
        .eui-footer {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 40px;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }

        .eui-footer a {
            color: #777;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            font-weight: 500;
        }

        .eui-footer a img {
            width: 18px;
            opacity: 0.6;
        }

        @media(max-width:900px) {
            .eui-hero-inner {
                flex-direction: column-reverse;
                text-align: center;
            }

            .eui-hero-video {
                width: 100%;
                flex: auto;
                height: auto;
                aspect-ratio: 16/9;
            }

            .MuiList-padding,
            .eui-addons-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media(max-width:600px) {

            .MuiList-padding,
            .eui-addons-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div id="e-home-screen">
        <div class="MuiBox-root">
            <div class="MuiContainer-root">

                <div class="MuiPaper-root MuiPaper-elevation0"
                    style="background:transparent; border:none; display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <h5 class="MuiTypography-root MuiTypography-h5"><?php _e('Quick Start', 'elementor-pro'); ?></h5>
                    <a class="MuiButtonBase-root MuiButton-root MuiButton-containedPrimary" href="<?php echo home_url(); ?>"
                        target="_blank">
                        <?php _e('Visit Site', 'elementor-pro'); ?>
                    </a>
                </div>

                <div class="MuiPaper-root">
                    <div class="eui-hero-inner">
                        <div class="eui-hero-text">
                            <h6 class="MuiTypography-root MuiTypography-h6" style="font-size:24px; margin-bottom:15px;">
                                <?php _e('Unleash your imagination with Elementor', 'elementor-pro'); ?>
                            </h6>
                            <p class="MuiTypography-root MuiTypography-body2" style="font-size:15px; margin-bottom:25px;">
                                <?php _e("Now you've got all the tools to start creating professional, high-performing websites - and that journey begins by creating your first page.", 'elementor-pro'); ?>
                            </p>
                            <div style="display:flex; gap:15px; <?php if ($is_rtl)
                                echo 'justify-content:flex-start;'; ?>">
                                <a class="MuiButtonBase-root MuiButton-containedPrimary"
                                    href="<?php echo admin_url('post-new.php?post_type=page'); ?>">
                                    <?php _e('Create a Page', 'elementor-pro'); ?>
                                </a>
                                <a class="MuiButtonBase-root MuiButton-outlinedSecondary"
                                    href="https://www.zhaket.com/blog/elementor-page-builder-tutorial/">
                                    <span class="dashicons dashicons-video-alt3" style="font-size:18px;"></span>
                                    <?php _e('Watch a guide', 'elementor-pro'); ?>
                                </a>
                            </div>
                        </div>
                        <div class="eui-hero-video">
                            <div id="96854626105">
                                <script type="text/JavaScript"
                                    src="https://www.aparat.com/embed/q50vhj2?data[rnddiv]=96854626105&data[responsive]=yes"></script>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="MuiPaper-root">
                    <div style="padding:24px; text-align:center;">
                        <h6 class="MuiTypography-root MuiTypography-h6">
                            <?php _e('Jumpstart your web-creation', 'elementor-pro'); ?>
                        </h6>
                        <p class="MuiTypography-root MuiTypography-body2">
                            <?php _e('These quick actions will get your site airborne with a customized design.', 'elementor-pro'); ?>
                        </p>
                    </div>

                    <ul class="MuiList-root MuiList-padding">
                        <a href="<?php echo admin_url("post.php?post={$kit_id}&action=elementor#e:run:panel/global/open"); ?>"
                            class="MuiListItem-root">
                            <img src="<?php echo $assets_url . 'site-settings.svg'; ?>"
                                onerror="this.style.display='none';">
                            <h6 class="MuiTypography-subtitle1"><?php _e('Site Settings', 'elementor-pro'); ?></h6>
                            <span class="MuiLink-root"><?php _e('Customize', 'elementor-pro'); ?></span>
                        </a>
                        <a href="<?php echo admin_url("post.php?post={$kit_id}&action=elementor&active-tab=settings-site-identity#e:run:panel/global/open"); ?>"
                            class="MuiListItem-root">
                            <img src="<?php echo $assets_url . 'site-logo.svg'; ?>" onerror="this.style.display='none';">
                            <h6 class="MuiTypography-subtitle1"><?php _e('Site Logo', 'elementor-pro'); ?></h6>
                            <span class="MuiLink-root"><?php _e('Customize', 'elementor-pro'); ?></span>
                        </a>
                        <a href="<?php echo admin_url("post.php?post={$kit_id}&action=elementor&active-tab=global-colors#e:run:panel/global/open"); ?>"
                            class="MuiListItem-root">
                            <img src="<?php echo $assets_url . 'global-colors.svg'; ?>"
                                onerror="this.style.display='none';">
                            <h6 class="MuiTypography-subtitle1"><?php _e('Global Colors', 'elementor-pro'); ?></h6>
                            <span class="MuiLink-root"><?php _e('Customize', 'elementor-pro'); ?></span>
                        </a>
                        <a href="<?php echo admin_url("post.php?post={$kit_id}&action=elementor&active-tab=global-typography#e:run:panel/global/open"); ?>"
                            class="MuiListItem-root">
                            <img src="<?php echo $assets_url . 'global-fonts.svg'; ?>" onerror="this.style.display='none';">
                            <h6 class="MuiTypography-subtitle1"><?php _e('Global Fonts', 'elementor-pro'); ?></h6>
                            <span class="MuiLink-root"><?php _e('Customize', 'elementor-pro'); ?></span>
                        </a>
                        <a href="<?php echo admin_url("admin.php?page=elementor-app"); ?>" class="MuiListItem-root">
                            <img src="<?php echo $assets_url . 'theme-builder.svg'; ?>"
                                onerror="this.style.display='none';">
                            <h6 class="MuiTypography-subtitle1"><?php _e('Theme Builder', 'elementor-pro'); ?></h6>
                            <span class="MuiLink-root"><?php _e('Customize', 'elementor-pro'); ?></span>
                        </a>
                        <a href="<?php echo admin_url("edit.php?post_type=elementor_library&tabs_group=popup&elementor_library_type=popup"); ?>"
                            class="MuiListItem-root">
                            <img src="<?php echo $assets_url . 'popups.svg'; ?>" onerror="this.style.display='none';">
                            <h6 class="MuiTypography-subtitle1"><?php _e('Popups', 'elementor-pro'); ?></h6>
                            <span class="MuiLink-root"><?php _e('Customize', 'elementor-pro'); ?></span>
                        </a>
                        <a href="<?php echo admin_url("admin.php?page=elementor_custom_icons"); ?>"
                            class="MuiListItem-root">
                            <img src="<?php echo $assets_url . 'custom-icons.svg'; ?>" onerror="this.style.display='none';">
                            <h6 class="MuiTypography-subtitle1"><?php _e('Custom Icons', 'elementor-pro'); ?></h6>
                            <span class="MuiLink-root"><?php _e('Customize', 'elementor-pro'); ?></span>
                        </a>
                        <a href="<?php echo admin_url("admin.php?page=elementor_custom_fonts"); ?>"
                            class="MuiListItem-root">
                            <img src="<?php echo $assets_url . 'custom-fonts.svg'; ?>" onerror="this.style.display='none';">
                            <h6 class="MuiTypography-subtitle1"><?php _e('Custom Fonts', 'elementor-pro'); ?></h6>
                            <span class="MuiLink-root"><?php _e('Customize', 'elementor-pro'); ?></span>
                        </a>
                    </ul>
                </div>

                <div style="text-align:center; margin-top:10px;">
                    <a href="https://www.zhaket.com/web/tag/elementor-addons"
                        class="MuiLink-root"><?php _e('Explore more add-ons', 'elementor-pro'); ?></a>
                </div>


                <div class="eui-footer">
                    <a href="https://www.zhaket.com/web/elementor-pro-pagebuilder-plugin/support"><img
                            src="<?php echo $assets_url . 'icon-question-mark.svg'; ?>">
                        <?php _e('Help Center', 'elementor-pro'); ?></a>
                    <a href="https://www.zhaket.com/blog/category/wordpress/plugin/elementor/"><img
                            src="<?php echo $assets_url . 'icon-academic-hat.svg'; ?>">
                        <?php _e('Elementor Blog', 'elementor-pro'); ?></a>
                    <a href="<?php echo admin_url('admin.php?page=elementor_intranet_mode'); ?>"
                        style="color:var(--e-primary);">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <?php _e('Intranet Settings', 'elementor-pro'); ?>
                    </a>
                </div>

            </div>
        </div>
    </div>
    <?php
}

// 4. SETTINGS UI
function mkz_render_intranet_settings_page()
{
    if (isset($_POST['mkz_save_intranet']) && check_admin_referer('mkz_intranet_action', 'mkz_intranet_nonce')) {
        update_option('elementor_national_intranet_mode', isset($_POST['elementor_national_intranet_mode']) ? 'yes' : 'no');
        echo '<div class="notice notice-success is-dismissible"><p>' . __('Settings Saved.', 'elementor-pro') . '</p></div>';
    }
    $is_active = ('yes' === get_option('elementor_national_intranet_mode', 'no'));
    ?>
    <div class="wrap">
        <h1><?php _e('Intranet Settings', 'elementor-pro'); ?></h1>
        <div class="card" style="max-width: 600px; padding: 20px;">
            <form method="post" action="">
                <?php wp_nonce_field('mkz_intranet_action', 'mkz_intranet_nonce'); ?>
                <label style="font-weight: bold;">
                    <input type="checkbox" name="elementor_national_intranet_mode" value="yes" <?php checked($is_active, true); ?>>
                    <?php _e('Enable National Intranet Mode', 'elementor-pro'); ?>
                </label>
                <p class="description">
                    <?php _e('Activates emergency redirect for Home Screen and Offline Library fix.', 'elementor-pro'); ?>
                </p>
                <p class="submit"><input type="submit" name="mkz_save_intranet" class="button button-primary"
                        value="<?php esc_attr_e('Save Changes', 'elementor-pro'); ?>"></p>
            </form>
        </div>
    </div>
    <?php
}