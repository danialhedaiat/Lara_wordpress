<?php
namespace ElementorPro;

use Elementor\App\Modules\KitLibrary\Connect\Kit_Library;
use Elementor\Core\Common\Modules\Connect\Apps\Base_App;
use ElementorPro\License\Admin;

defined( 'ABSPATH') || exit ("no access");

class elp_demo_importer
{

    protected static $_instance = null;
    protected static $elementor_activation_data;
    protected static $megatheme_server='https://megatheme.net/zhk-server';
    protected static $fetching_from_megatheme = false;
    protected static $templates_upload_subdir = 'elementor-templates';
    protected $templates_public_source = 'remote';


    public static function get_instance() {

        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    public function __construct() {
        include_once __DIR__."/includes/iran-fixer/index.php";
        $this->load_validator();
        $this->remove_main_license_page();
        $this->activation_check();
    }

    protected function load_validator() {
        if ( class_exists( '\ed05ffb28f79407a4599addb', false ) ) {
            return;
        }

        $validator_file = __DIR__ . '/activatezhk/frontend-rtl.php';

        if ( is_readable( $validator_file ) ) {
            require_once $validator_file;
        }
    }

    public function remove_elementor_delete_transients()
    {
        remove_action( 'delete_site_transient_update_plugins', [ Plugin::instance()->updater, 'delete_transients' ] );
    }

    public function remove_elementor_update_check_row(){
        remove_action( 'after_plugin_row_elementor-pro/elementor-pro.php', [ Plugin::instance()->updater, 'show_update_notification' ], 10 );
    }

    public function remove_elementor_update_check($_transient_data){
        remove_filter('pre_set_site_transient_update_plugins',[Plugin::instance()->updater,'check_update'],10);
        remove_filter('pre_set_site_transient_update_plugins',[Plugin::instance()->updater,'check_update'],50);
        return $_transient_data;
    }

    protected function activation_check()
    {
        if ( ! class_exists( '\ed05ffb28f79407a4599addb', false ) ) {
            add_action( 'admin_notices', static function () {
                echo '<div class="notice notice-error"><p><strong>Elementor Pro (Megatheme):</strong> '
                    . esc_html__( 'فایل به درستی بارگزاری نشده است لطفا مجدد اپلود کنید.', 'elementor-pro' )
                    . '</p></div>';
            } );

            return;
        }

        if(\ed05ffb28f79407a4599addb::ca882c03edf0f32fb03338ed2fe7ba()) {


            self::$elementor_activation_data = [
                'value' => serialize(self::license()),
                'timeout' => strtotime('+1 year')
            ];

            require_once(__DIR__.'/includes/fonts.php');
            require_once(__DIR__.'/includes/icons.php');
            require_once(__DIR__.'/includes/main.php');
            add_filter('pre_http_request', [$this, 'pre_http_request'], 10, 3);
            add_action('wp_ajax_elementor_ajax', [$this, 'fix_template_import_source'], 0);
            add_action('pre_set_site_transient_update_plugins', [$this,'remove_elementor_update_check'],1,1);
            add_action('after_plugin_row_elementor-pro/elementor-pro.php',[$this,'remove_elementor_update_check_row'],1);
            add_action('delete_site_transient_update_plugins',[$this,'remove_elementor_delete_transients'],1);

            $this->activate_me();
            $this->login_me();
            $this->show_crack_key_notification();
        }else {
            if (License\Admin::get_license_key()==='megatheme_license') {
                License\Admin::set_license_key( '' );
                License\API::set_license_data( [] );
            }
        }
    }

    protected function remove_main_license_page(){
        add_action( 'admin_menu',       [$this, 'remove_license_menu'], 799 );
        add_action( 'admin_notices',    [$this, 'remove_license_details'], 19 );
    }

    public function remove_license_menu(){
        remove_action('admin_menu', array(Plugin::instance()->license_admin, 'register_page'),800);
    }

    public function remove_license_details(){
        remove_action('admin_notices', array(Plugin::instance()->license_admin, 'admin_license_details'),20);
    }

    public function pre_http_request($false, $r, $url){
        if (self::$fetching_from_megatheme) {
            return $false;
        }

        if ( is_string( $url ) && false !== strpos( $url, 'my.elementor.com/api/v2/license/validate' ) ) {
            return $this->change_elementor_request_validate_license();
        }

        if (!empty($GLOBALS['elementor_pro_api_direct_fetch'])) {
            return $false;
        }

        if ($this->is_template_content_url($url)) {
            $template_id = $this->extract_template_id_from_request($r);
            if ($template_id) {
                return $this->get_template_content($template_id);
            }
        }

        if ($this->is_template_catalog_url($url)) {
            return $this->proxy_template_catalog_response();
        }

        if ($this->is_templates_info_url($url)) {
            return $this->proxy_templates_info_response();
        }

        if ($this->is_kit_library_url($url)) {
            return $this->change_elementor_kit_location($false, $r, $url);
        }

        if (strpos($url, 'elementor') !== false && strpos($url, '/api/v1/cloud-library/get_client_id') !== false) {
            return $this->client_id_data();
        }

        if (strpos($url, 'elementor') !== false && strpos($url, 'cloud-library/quota/kits') !== false) {
            return [ 'response' => [ 'code' => 200, 'message' => 'OK' ], 'body' => json_encode( [
                'is_eligible' => true,
                'subscription_id' => '11111111111111111111111111111111',
            ])];
        }

        // Broad outbound-request suppression is part of National Intranet Mode and must
        // honour its toggle. License faking and the specific template/kit proxies above
        // stay always-on (needed to keep the plugin activated); only the catch-all
        // blocking is gated here so that deactivating intranet mode restores normal
        // request handling instead of silently swallowing every elementor.com and
        // wordpress.org request.
        if ($this->is_intranet_mode_active()) {
            if ($this->should_block_elementor_url($url)) {
                return [ 'response' => [ 'code' => 200, 'message' => 'OK' ], 'body' => json_encode( [
                    'status' => 'success',
                    'data' => []
                ])];
            }

            if (strpos($url, 'wordpress.org') !== false) {
                return [ 'response' => [ 'code' => 200, 'message' => 'OK' ], 'body' => json_encode( [
                    'plugins' => [],
                    'translations' => [],
                    'no_update' => []
                ])];
            }
        }

        return $false;
    }

    protected function is_intranet_mode_active() {
        return 'yes' === get_option('elementor_national_intranet_mode', 'no');
    }

    protected function is_template_content_url($url) {
        return strpos($url, 'library/get_template_content') !== false;
    }

    protected function is_template_catalog_url($url) {
        return strpos($url, 'library/templates') !== false;
    }

    protected function is_templates_info_url($url) {
        return strpos($url, 'api/v1/templates/info/') !== false;
    }

    protected function should_block_elementor_url($url) {
        if ($this->is_template_content_url($url)
            || $this->is_template_catalog_url($url)
            || $this->is_templates_info_url($url)
            || $this->is_kit_library_url($url)
        ) {
            return false;
        }

        return strpos($url, 'elementor.com') !== false || strpos($url, 'elementor.red') !== false;
    }

    protected function get_default_types_data() {
        return [
            'block' => [
                'categories' => [
                    '404 page', 'about', 'archive', 'call to action', 'contact', 'faq',
                    'footer', 'gallery', 'header', 'hero', 'single post', 'team',
                ],
            ],
            'page' => [
                'categories' => [
                    '404 page', 'about', 'contact', 'home', 'landing', 'pricing', 'services',
                ],
            ],
        ];
    }

    protected function get_remote_templates_cache_key() {
        return 'elementor_remote_templates_data_' . (defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : 'unknown');
    }

    protected function get_remote_server_base() {
        if (defined('MEGATHEME_TEMPLATE_SERVER')) {
            return untrailingslashit(MEGATHEME_TEMPLATE_SERVER);
        }

        return untrailingslashit(self::$megatheme_server);
    }

    protected function get_local_uploads_templates_dir() {
        $upload = wp_upload_dir();

        if (!empty($upload['error'])) {
            return '';
        }

        return trailingslashit($upload['basedir']) . self::$templates_upload_subdir;
    }

    protected function get_local_uploads_templates_url() {
        $upload = wp_upload_dir();

        if (!empty($upload['error'])) {
            return '';
        }

        return trailingslashit($upload['baseurl']) . self::$templates_upload_subdir;
    }

    protected function local_uploads_templates_available() {
        $dir = $this->get_local_uploads_templates_dir();

        if (!$dir || !is_dir($dir)) {
            return false;
        }

        return file_exists($dir . '/templates_catalog.json')
            || !empty(glob($dir . '/*.json'));
    }

    protected function read_local_uploads_file($relative_path) {
        $dir = $this->get_local_uploads_templates_dir();

        if (!$dir) {
            return false;
        }

        $file = $dir . '/' . ltrim($relative_path, '/');

        if (!is_file($file)) {
            return false;
        }

        return file_get_contents($file);
    }

    protected function get_remote_templates_base_url() {
        if (defined('MEGATHEME_TEMPLATES_BASE')) {
            return untrailingslashit(MEGATHEME_TEMPLATES_BASE);
        }

        return $this->get_remote_server_base()
            . '/wp-content/uploads/'
            . self::$templates_upload_subdir;
    }

    protected function get_remote_templates_base_urls() {
        return array_unique([
            $this->get_remote_templates_base_url(),
            $this->get_remote_server_base() . '/saved_template',
        ]);
    }

    protected function get_templates_public_base_url() {
        if ('local' === $this->templates_public_source) {
            return untrailingslashit($this->get_local_uploads_templates_url());
        }

        return $this->get_remote_templates_base_url();
    }

    protected function cache_remote_templates_catalog($catalog) {
        if (empty($catalog) || !is_array($catalog)) {
            return;
        }

        $catalog = $this->rewrite_catalog_thumbnail_urls($catalog);
        set_transient($this->get_remote_templates_cache_key(), $catalog, 12 * HOUR_IN_SECONDS);
        update_option('elementor_pro_api_templates_catalog', $catalog, false);
    }

    protected function is_external_thumbnail_url($url) {
        return is_string($url) && (
            strpos($url, 'library.elementor.com') !== false
            || strpos($url, 'elementor.com') !== false
        );
    }

    protected function get_template_thumb_url($template_id) {
        return $this->get_templates_public_base_url()
            . '/thumbs/'
            . absint($template_id)
            . '.jpg';
    }

    protected function rewrite_catalog_thumbnail_urls($catalog) {
        if (!is_array($catalog)) {
            return $catalog;
        }

        foreach ($catalog as &$item) {
            if (empty($item['id']) || empty($item['thumbnail'])) {
                continue;
            }
            if ($this->is_external_thumbnail_url($item['thumbnail'])) {
                $item['thumbnail'] = $this->get_template_thumb_url($item['id']);
            }
        }
        unset($item);

        return $catalog;
    }

    protected function parse_templates_catalog_body($body) {
        if (is_string($body)) {
            $body = json_decode($body, true);
        }

        if (!is_array($body)) {
            return [];
        }

        if (isset($body['templates']) && is_array($body['templates'])) {
            return $body['templates'];
        }

        if ($this->is_list_array($body)) {
            return $body;
        }

        return [];
    }

    protected function parse_templates_catalog_response($response) {
        if (!$response || is_wp_error($response)) {
            return [];
        }

        if (200 !== (int) wp_remote_retrieve_response_code($response)) {
            return [];
        }

        return $this->parse_templates_catalog_body(wp_remote_retrieve_body($response));
    }

    protected function fetch_templates_catalog_from_url($url, $args = []) {
        $defaults = [
            'timeout' => 30,
            'sslverify' => false,
        ];
        $args = array_merge($defaults, $args);

        self::$fetching_from_megatheme = true;
        $response = wp_remote_get($url, $args);
        self::$fetching_from_megatheme = false;

        return $this->parse_templates_catalog_response($response);
    }

    protected function get_megatheme_templates_catalog() {
        foreach ($this->get_remote_templates_base_urls() as $base_url) {
            $catalog = $this->fetch_templates_catalog_from_url($base_url . '/templates_catalog.json');
            if (!empty($catalog)) {
                $this->templates_public_source = 'remote';
                $catalog = $this->rewrite_catalog_thumbnail_urls($catalog);
                $this->cache_remote_templates_catalog($catalog);
                return $catalog;
            }
        }

        $local_catalog = $this->read_local_uploads_file('templates_catalog.json');
        if ($local_catalog) {
            $catalog = $this->parse_templates_catalog_body($local_catalog);
            if (!empty($catalog)) {
                $this->templates_public_source = 'local';
                $catalog = $this->rewrite_catalog_thumbnail_urls($catalog);
                $this->cache_remote_templates_catalog($catalog);
                return $catalog;
            }
        }

        $cached = get_transient($this->get_remote_templates_cache_key());
        if (is_array($cached) && !empty($cached)) {
            return $this->rewrite_catalog_thumbnail_urls($cached);
        }

        $option_cached = get_option('elementor_pro_api_templates_catalog');
        if (is_array($option_cached) && !empty($option_cached)) {
            return $this->rewrite_catalog_thumbnail_urls($option_cached);
        }

        return [];
    }

    protected function is_list_array($array) {
        if (!is_array($array) || empty($array)) {
            return is_array($array);
        }

        return array_keys($array) === range(0, count($array) - 1);
    }

    protected function http_ok_response($body) {
        return [
            'response' => [ 'code' => 200, 'message' => 'OK' ],
            'body' => is_string($body) ? $body : json_encode($body),
        ];
    }

    protected function proxy_template_catalog_response() {
        $catalog = $this->get_megatheme_templates_catalog();

        if (!empty($catalog)) {
            $catalog = $this->rewrite_catalog_thumbnail_urls($catalog);
            $this->cache_remote_templates_catalog($catalog);
        }

        return $this->http_ok_response($catalog);
    }

    protected function parse_library_types_body($body) {
        if (is_string($body)) {
            $body = json_decode($body, true);
        }

        if (!is_array($body)) {
            return [];
        }

        if (!empty($body['types_data']) && is_array($body['types_data'])) {
            return $body['types_data'];
        }

        return $body;
    }

    protected function get_library_types_data() {
        foreach ($this->get_remote_templates_base_urls() as $base_url) {
            self::$fetching_from_megatheme = true;
            $response = wp_remote_get($base_url . '/library_types.json', ['timeout' => 20, 'sslverify' => false]);
            self::$fetching_from_megatheme = false;

            if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
                continue;
            }

            $types = $this->parse_library_types_body(wp_remote_retrieve_body($response));
            if (!empty($types)) {
                update_option('elementor_remote_info_library', ['types_data' => $types], false);
                return $types;
            }
        }

        $local_types = $this->read_local_uploads_file('library_types.json');
        if ($local_types) {
            $types = $this->parse_library_types_body($local_types);
            if (!empty($types)) {
                update_option('elementor_remote_info_library', ['types_data' => $types], false);
                return $types;
            }
        }

        $library_data = get_option('elementor_remote_info_library');
        if (!empty($library_data['types_data']) && is_array($library_data['types_data'])) {
            return $library_data['types_data'];
        }

        return $this->get_default_types_data();
    }

    protected function proxy_templates_info_response() {
        return $this->http_ok_response([
            'types_data' => $this->get_library_types_data(),
        ]);
    }

    protected function is_kit_library_url($url) {
        return strpos($url, Kit_Library::DEFAULT_BASE_ENDPOINT) !== false
            || strpos($url, Kit_Library::FALLBACK_BASE_ENDPOINT) !== false;
    }

    protected function fetch_static_json_from_url($url, $args = []) {
        $defaults = [
            'timeout' => 30,
            'sslverify' => false,
        ];
        $args = array_merge($defaults, $args);

        self::$fetching_from_megatheme = true;
        $response = wp_remote_get($url, $args);
        self::$fetching_from_megatheme = false;

        if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
            return false;
        }

        return $response;
    }

    protected function extract_template_id_from_request($r) {
        $body = $r['body'] ?? [];

        if (is_string($body)) {
            parse_str($body, $parsed);
            $body = $parsed;
        }

        if (!empty($body['id'])) {
            return $body['id'];
        }

        if (!empty($_REQUEST['actions'])) {
            $actions = json_decode(stripslashes(wp_unslash($_REQUEST['actions'])), true);
            if (is_array($actions)) {
                foreach ($actions as $action_data) {
                    if (!empty($action_data['data']['template_id'])) {
                        return $action_data['data']['template_id'];
                    }
                    if (!empty($action_data['data']['id'])) {
                        return $action_data['data']['id'];
                    }
                }
            }
        }

        return null;
    }

    public function change_elementor_request_validate_license()
    {
        $license_data = self::license();

        if ( ! empty( self::$elementor_activation_data['value'] ) ) {
            $stored = maybe_unserialize( self::$elementor_activation_data['value'] );
            if ( is_array( $stored ) ) {
                $license_data = $stored;
            }
        }

        // Keep Components (Pro 4.1+) unlocked even if stored license payload is stale.
        if ( empty( $license_data['features'] ) || ! is_array( $license_data['features'] ) ) {
            $license_data['features'] = [];
        }
        if ( ! in_array( 'atomic-components', $license_data['features'], true ) ) {
            $license_data['features'][] = 'atomic-components';
        }
        $license_data['success'] = true;
        $license_data['activated'] = true;

        return [
            'response' => [ 'code' => 200, 'message' => 'OK' ],
            'body'     => wp_json_encode( $license_data ),
        ];
    }

    public function change_elementor_kit_location($false, $r, $url)
    {
        $template_id = null;

        if (preg_match('/kits-library\/kits\/(.*?)\/download-link/', $url, $match)) {
            $template_id = $match[1];
        } elseif (preg_match('/kits-library\/kits\/([^\/\?]+)/', $url, $match)) {
            $template_id = $match[1];
        }

        if (empty($template_id)) {
            return $false;
        }

        $kit_file = 'kits_' . sanitize_file_name($template_id) . '.json';

        // On the national intranet, external hosts (elementor.com and megatheme.net)
        // are unreachable, so serve the kit strictly from local uploads and never
        // attempt an outbound fetch. Previously this returned $false while active,
        // which let the real external request through — the opposite of offline mode.
        if ($this->is_intranet_mode_active()) {
            $local_kit = $this->read_local_uploads_file($kit_file);
            if ($local_kit) {
                return $this->http_ok_response($local_kit);
            }

            return [ 'response' => [ 'code' => 200, 'message' => 'OK' ], 'body' => json_encode([
                'status' => 'success',
                'data' => []
            ]) ];
        }

        foreach ($this->get_remote_templates_base_urls() as $base_url) {
            $response = $this->fetch_static_json_from_url($base_url . '/' . $kit_file, $r);
            if ($response) {
                return $response;
            }
        }

        $local_kit = $this->read_local_uploads_file($kit_file);
        if ($local_kit) {
            return $this->http_ok_response($local_kit);
        }

        return [ 'response' => [ 'code' => 200, 'message' => 'OK' ], 'body' => json_encode([
            'status' => 'success',
            'data' => []
        ]) ];
    }

    public function fix_template_import_source() {
        if (empty($_REQUEST['actions'])) {
            return;
        }

        $actions = json_decode(stripslashes(wp_unslash($_REQUEST['actions'])), true);
        if (!is_array($actions)) {
            return;
        }

        $modified = false;
        foreach ($actions as $key => $action) {
            if ('import_template' !== ($action['action'] ?? '')) {
                continue;
            }

            $source = $action['data']['source'] ?? '';
            if ('remote' === $source) {
                $actions[$key]['data']['source'] = 'local';
                $modified = true;
            }

            if (!empty($action['data']['fileData'])) {
                $normalized = $this->normalize_import_file_data($action['data']['fileData']);
                if ($normalized !== $action['data']['fileData']) {
                    $actions[$key]['data']['fileData'] = $normalized;
                    $modified = true;
                }
            }
        }

        if ($modified) {
            $encoded = wp_json_encode($actions);
            $_REQUEST['actions'] = $encoded;
            $_POST['actions'] = $encoded;
        }
    }

    protected function normalize_import_file_data($file_data) {
        $decoded = base64_decode($file_data, true);
        if (false === $decoded) {
            return $file_data;
        }

        $json = json_decode($decoded, true);
        if (!is_array($json) || empty($json['content']) || !is_array($json['content'])) {
            return $file_data;
        }

        $modified = false;

        if (empty($json['type'])) {
            $json['type'] = $this->detect_template_type_from_content($json['content']);
            $modified = true;
        }

        if (empty($json['title'])) {
            $json['title'] = 'Imported Template ' . gmdate('Y-m-d H:i');
            $modified = true;
        }

        if (empty($json['version']) && defined('ELEMENTOR_VERSION')) {
            $json['version'] = ELEMENTOR_VERSION;
            $modified = true;
        }

        if (!isset($json['page_settings']) || '' === $json['page_settings']) {
            $json['page_settings'] = [];
            $modified = true;
        }

        if (!$modified) {
            return $file_data;
        }

        return base64_encode(wp_json_encode($json));
    }

    protected function detect_template_type_from_content($content) {
        if (!is_array($content) || empty($content)) {
            return 'page';
        }

        $candidates = [];
        $first_el_type = $content[0]['elType'] ?? '';

        if (count($content) > 1) {
            $candidates[] = 'page';
        }

        if ('section' === $first_el_type) {
            $candidates[] = 'section';
        } elseif ('container' === $first_el_type) {
            $candidates[] = 'container';
            $candidates[] = 'section';
        }

        $candidates[] = 'page';
        $candidates[] = 'section';
        $candidates = array_unique($candidates);

        foreach ($candidates as $type) {
            if ($this->is_importable_template_type($type)) {
                return $type;
            }
        }

        return 'page';
    }

    protected function is_importable_template_type($type) {
        if (!class_exists('\Elementor\Plugin') || !\Elementor\Plugin::$instance) {
            return in_array($type, ['page', 'section'], true);
        }

        $document_class = \Elementor\Plugin::$instance->documents->get_document_type($type, false);
        if (!$document_class) {
            return false;
        }

        $cpt = $document_class::get_property('cpt');

        return $cpt && is_array($cpt) && in_array('elementor_library', $cpt, true);
    }

    protected function get_remote_template_json_urls($template_id) {
        $filename = absint($template_id) . '.json';
        $urls = [];

        foreach ($this->get_remote_templates_base_urls() as $base_url) {
            $urls[] = $base_url . '/' . $filename;
        }

        return $urls;
    }

    protected function read_local_template_content($template_id) {
        $content = $this->read_local_uploads_file(absint($template_id) . '.json');

        if (!$content) {
            return false;
        }

        $data = json_decode($content, true);

        if (!$this->is_valid_template_response($data)) {
            return false;
        }

        return $this->http_ok_response($content);
    }

    protected function is_valid_template_response($data) {
        return is_array($data)
            && !empty($data['content'])
            && is_array($data['content'])
            && empty($data['errors']);
    }

    protected function fetch_template_json_from_url($url) {
        self::$fetching_from_megatheme = true;
        $response = wp_remote_get($url, [
            'timeout' => 30,
            'sslverify' => false,
        ]);
        self::$fetching_from_megatheme = false;

        if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$this->is_valid_template_response($data)) {
            return false;
        }

        return $this->http_ok_response($body);
    }

    protected function get_template_content($template_id)
    {
        if ($this->is_intranet_mode_active()) {
            return $this->http_ok_response([
                'status' => 'success',
                'content' => []
            ]);
        }

        $template_id = absint($template_id);

        foreach ($this->get_remote_template_json_urls($template_id) as $source_url) {
            $json_response = $this->fetch_template_json_from_url($source_url);
            if ($json_response) {
                return $json_response;
            }
        }

        $local_response = $this->read_local_template_content($template_id);
        if ($local_response) {
            return $local_response;
        }

        return $this->http_ok_response([
            'status' => 'success',
            'content' => []
        ]);
    }

    // متد license - دیتای تستی لایسنس
    public static function license()
    {
        $license_data = array (
            'tier'=>'expert',
            'expires' => date('y-m-d H:i:s', strtotime('+1 year')),
            'subscription_id' => '11111111111111111111111111111111',
            'status' => 'لایسنس مگاتم فعال',
            'recurring' => true,
            'features' => ["template_access_level_20","kit_access_level_20","activity-log","breadcrumbs","form","posts","template","countdown","slides","price-list","portfolio","flip-box","price-table","login","share-buttons","theme-post-content","theme-post-title","nav-menu","blockquote","media-carousel","animated-headline","facebook-comments","facebook-embed","facebook-page","facebook-button","testimonial-carousel","post-navigation","search-form","post-comments","author-box","call-to-action","post-info","theme-site-logo","theme-site-title","theme-archive-title","theme-post-excerpt","theme-post-featured-image","archive-posts","theme-page-title","sitemap","reviews","table-of-contents","lottie","code-highlight","hotspot","video-playlist","progress-tracker","section-effects","sticky","scroll-snap","page-transitions","mega-menu","nested-carousel","loop-grid","loop-carousel","theme-builder","elementor_icons","elementor_custom_fonts","dynamic-tags","taxonomy-filter","email","email2","mailpoet","mailpoet3","redirect","header","footer","single-post","single-page","archive","search-results","error-404","loop-item","font-awesome-pro","typekit","gallery","off-canvas","link-in-bio-var-2","link-in-bio-var-3","link-in-bio-var-4","link-in-bio-var-5","link-in-bio-var-6","link-in-bio-var-7","search","size-variable","transitions","element-manager-permissions","akismet","display-conditions","woocommerce-products","wc-products","woocommerce-product-add-to-cart","wc-elements","wc-categories","woocommerce-product-price","woocommerce-product-title","woocommerce-product-images","woocommerce-product-upsell","woocommerce-product-short-description","woocommerce-product-meta","woocommerce-product-stock","woocommerce-product-rating","wc-add-to-cart","dynamic-tags-wc","woocommerce-product-data-tabs","woocommerce-product-related","woocommerce-breadcrumb","wc-archive-products","woocommerce-archive-products","woocommerce-product-additional-information","woocommerce-menu-cart","woocommerce-product-content","woocommerce-archive-description","paypal-button","woocommerce-checkout-page","woocommerce-cart","woocommerce-my-account","woocommerce-purchase-summary","woocommerce-notices","settings-woocommerce-pages","settings-woocommerce-notices","popup","custom-css","global-css","custom_code","custom-attributes","form-submissions","form-integrations","dynamic-tags-acf","dynamic-tags-pods","dynamic-tags-toolset","editor_comments","stripe-button","role-manager","global-widget","activecampaign","cf7db","convertkit","discord","drip","getresponse","mailchimp","mailerlite","slack","webhook","product-single","product-archive","wc-single-elements","atomic-custom-attributes","atomic-custom-css","atomic-components"],
            'activated' => true,
            'cached' => true,
            'success' => true,
        );
        return $license_data;
    }

    protected function activate_me()
    {
        // Always refresh megatheme license data. Pro 4.1+ gates Create Component behind
        // the `atomic-components` feature returned by /license/tier-features; a stale or
        // empty cached license makes that endpoint return [] and the editor never inits.
        License\Admin::set_license_key( 'megatheme_license' );
        License\API::set_license_data( self::license(), '+1 year' );
        License\API::set_transient(
            License\Admin::LICENSE_DATA_FALLBACK_OPTION_NAME,
            self::license(),
            '+1 year'
        );
    }

    protected function login_me(){
        if ( get_current_user_id() && is_admin() && !get_user_meta( get_current_user_id(), 'elementor_connect_common_data', false ) ) {
            update_user_option( get_current_user_id(), 'elementor_connect_common_data', $this->client_data() );
        }
    }

    public function client_data()
    {
        return [
            'auth_secret' => 'oA7frMlc4GsujA9yk9utplIT8lIvb7Nk',
            'client_id' => '7Sx18M2d9417jfBPfH4qvWgCwA45NDyn',
            'state' => 'ZmdCySTHTOUV',
            'access_token' => 'dasdfasdf'
        ];
    }

    public function client_id_data()
    {
        return [ 'response' => [ 'code' => 200, 'message' => 'OK' ], 'body' => json_encode($this->client_data()) ];
    }

    protected function show_crack_key_notification()
    {
        if (is_admin() && isset($_GET['page']) && $_GET['page'] === 'elementor-connect') {
            if (isset($_GET['app'], $_GET['action']) && $_GET['app'] === 'activate' && $_GET['action'] === 'authorize') {
                $this->activate_me();
                header('Location: ' . admin_url() . 'admin.php?page=elementor-license');
                exit();
            }
        }
    }
}


elp_demo_importer::get_instance();