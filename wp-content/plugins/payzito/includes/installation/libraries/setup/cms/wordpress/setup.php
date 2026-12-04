<?php

namespace Payzito\Installation\Setup;

use Payzito\Installation\InstallationHelper;
use Payzito\Installation\InstallationLanguage;

defined('ABSPATH') OR die('Payzito Restricted Access');

class InstallationSetupWordpress implements SetupInterface
{
    /* Assets */
    static function addScript($dir)
    {
        if(strpos($dir,'.min.js') !== false)
        {
            $file = self::getCorePath().DS.'assets'.DS.'scripts'.DS.str_replace('/',DS,substr($dir,0,strpos($dir,'?')));
            if(!file_exists($file))
            {
                $dir = str_replace('.min.js','.js',$dir);
            }
        }

        $url = self::getCoreUri().'assets/scripts/'.$dir;

        wp_enqueue_script(self::getAssetsHash($url),$url,['jquery']);
    }

    static function addScriptDeclaration($content)
    {
        $action = (self::isBackend() ? 'admin' : 'wp') . '_head';
        add_action($action,function() use ($content){
            echo '<script type="text/javascript">'.$content.'</script>';
        });
    }

    static function addStyle($dir)
    {
        if(strpos($dir,'.min.css') !== false)
        {
            $file = self::getCorePath().DS.'assets'.DS.'styles'.DS.str_replace('/',DS,substr($dir,0,strpos($dir,'?')));
            if(!file_exists($file))
            {
                $dir = str_replace('.min.css','.css',$dir);
            }
        }

        $url = self::getCoreUri().'assets/styles/'.$dir;

        wp_enqueue_style(self::getAssetsHash($url),$url);
    }

    /* Path */
    static function getPluginPath($data)
    {
        return self::getWpPluginsPath().DS.$data['plg_name'];
    }

    static function getBasePath()
    {
        return self::isBackend() ? self::getAdminPath() : self::getRootPath();
    }

    static function getRootPath()
    {
        return rtrim(ABSPATH,'/\\');
    }

    static function getCorePath()
    {
        return self::getWpPluginsPath().DS.'payzito'.DS.'includes';
    }

    static function getPackagesPath()
    {
        return false;
    }

    static function getMediaPath()
    {
        return self::getCorePath().DS.'assets';
    }

    /* Uri */
    static function getAdminUri($pathOnly=false)
    {
        $siteUrl = get_admin_url();

        if($pathOnly)
        {
            $domain = self::getDomain();
            $siteUrl = substr($siteUrl,0,strlen($domain)) == $domain ? substr($siteUrl,strlen($domain)) : $siteUrl;
        }

        return rtrim($siteUrl,'/').'/';
    }

    static function getRootUri($pathOnly=false)
    {
        return self::getWpHomeUri($pathOnly);
    }

    static function getMediaUri($pathOnly=false)
    {
        return self::getCoreUri($pathOnly).'assets/';
    }

    static function getCoreUri($pathOnly=false)
    {
        return self::getWpPluginsUri($pathOnly).'payzito/includes/';
    }

    static function getBackendUrl($src)
    {
        return 'admin.php?page=payzito-'.$src;
    }

    /* Session */
    static function setSession($name,$value)
    {
        $path = defined('COOKIEPATH') ? COOKIEPATH : '/';
        $domain = defined('COOKIE_DOMAIN') && !is_null(COOKIE_DOMAIN) ? COOKIE_DOMAIN : '';
        $secure = function_exists('is_ssl') && is_ssl();
        $httpOnly = false;

        setcookie($name,$value,time()+30*60,$path,$domain,$secure,$httpOnly);
    }

    static function getSession($name)
    {
        return $_COOKIE[$name] ?? null;
    }

    static function clearSession($name)
    {
        unset($_COOKIE[$name]);
    }

    /* Db */
    static function dbQuery($query)
    {
        global $wpdb;
        return $wpdb->query(self::modifyQuery($query));
    }

    static function tableExist($table)
    {
        $table = self::modifyQuery($table);
        $allTables = self::getAllTables();
        return in_array($table,$allTables);
    }

    static function existAtLeastRow($table,$where='')
    {
        return self::getCountOfTable($table,$where) > 0;
    }

    static function getCountOfTable($table,$where='')
    {
        global $wpdb;
        $query = self::modifyQuery("SELECT COUNT(*) AS `count` FROM `".$table."` ".(!empty($where) ? 'WHERE '.$where : ''));
        $result = $wpdb->get_row($query,ARRAY_A);
        return !empty($result['count']) ? $result['count'] : 0;
    }

    /* Others */
    static function getSampleAction()
    {
        return [
            'data' => [
                [
                    'PAAction' => 'download',
                    'PAElement' => '{NAME}',
                    'PAFileName' => '{PLUGIN_NAME}.zip',
                ],
                [
                    'PAAction' => 'install',
                    'PAFileName' => '{PLUGIN_NAME}.zip',
                    'PAIsAddon' => 1,
                ],
            ],
            'label' => '{LABEL}',
            'skipIfFail' => true,
        ];
    }

    static function getDomain()
    {
        return parse_url(self::getWpHomeUri(),PHP_URL_HOST);
    }

    static function isLocalHost()
    {
        $host = self::getDomain();
        return strpos($host,'localhost') !== false || strpos($host,'127.0.0.1') !== false ? true : false;
    }

    static function isValidCmsVersion()
    {
        include self::getWpIncludesPath().DS.'version.php';

        if(isset($wp_version))
        {
            $status = (bool)version_compare($wp_version,'4.0.0','>=');
            $msg = !$status ? 'امکان نصب پِی زیتو بر روی نسخه وردپرس کمتر از نسخه 4.0 وجود ندارد.' : '';

            return [$status,$msg];
        }
        else
        {
            return [true,''];
        }
    }

    static function getLicenseFilename($type)
    {
        return 'payzito-license-wp'.($type == 'pro' ? 'p' : ($type == 'biz' ? 'b' : 'f')).'.txt';
    }

    static function getUnzipDirectory()
    {
        return self::getWpPluginsPath();
    }

    static function getTempDirectory()
    {
        return self::getWpContentPath().DS.'payzitotmp';
    }

    static function getCmsText()
    {
        return 'وردپرس';
    }

    static function getCmsSupportedVersions()
    {
        return [4];
    }

    static function getPhpSupportedVersions()
    {
        return [7.4];
    }

    static function isValidPhpVersion()
    {
        $status = version_compare(phpversion(),'7.4.0','>=') && version_compare(phpversion(),'8.6.0','<');
        $msg = !$status ? 'امکان نصب پِی زیتو بر روی این نسخه php وجود ندارد. نسخه php سرور باید حداقل 7.4 و حداکثر 8.5 باشد.' : '';
        return [$status,$msg];
    }

    static function getOldTempDirectory()
    {
        return self::getTempDirectory();
    }

    static function checkReadyToUpdate()
    {
        /* Not Action */
    }


    static function isInPayzito()
    {
        return isset($_REQUEST['page']) && strncmp($_REQUEST['page'],'payzito',7) === 0;
    }

    static function preloadingPayzito()
    {
        return false;
    }

    static function getInstallationCssUrl()
    {
        return false;
    }

    static function getInstallationJsUrl()
    {
        return false;
    }

    static function handleRequests()
    {
        add_action('wp_ajax_payzito',function (){
            SetupBase::doAction($_REQUEST['PAAction'] ?? '');
        });
    }

    static function getUpdatesFile()
    {
        return WP_CONTENT_DIR.DS.'payzito_config'.DS.'general'.DS.'updates.php';
    }

    static function getRequestAjaxUrl($package,$process)
    {
        return self::getAdminUri().'admin-ajax.php?page=payzito-panel&pa-installation=1&pa-package='.$package.'&pa-process='.$process.'&action=payzito&_wpnonce='.wp_create_nonce('payzito');
    }

    static function displaySetupView($html)
    {
        if(self::inInstallationArea())
        {
            add_action('admin_init',function() use ($html){
                echo $html;
                exit();
            });
        }
    }

    static function generalHook()
    {
        require_once(ABSPATH.'wp-includes/pluggable.php');

        $wpContentUrl = self::getWpContentUri();
        $installationOutput = function(){
            echo $GLOBALS['PayzitoInstallContent'] ?? '';
        };

        add_action('admin_menu',function() use ($wpContentUrl,$installationOutput){

            $mainSlug = 'payzito-panel';
            add_menu_page(('PA_SHORT_NAME'),InstallationLanguage::_('PA_BACKEND_MENU_MAIN'),'manage_options',$mainSlug,$installationOutput,$wpContentUrl.'plugins/payzito/includes/assets/images/menus/payzito.png',4);

            add_submenu_page($mainSlug,InstallationLanguage::_('PA_SHORT_NAME'),str_replace(["\'",'\"'],'"',InstallationLanguage::_('PA_BACKEND_MENU_PANEL')),'manage_options',$mainSlug);
            add_submenu_page($mainSlug,InstallationLanguage::_('PA_SHORT_NAME'),str_replace(["\'",'\"'],'"',InstallationLanguage::_('PA_BACKEND_MENU_TRANSACTIONS')),'manage_options','payzito-transactions',$installationOutput);
            add_submenu_page($mainSlug,InstallationLanguage::_('PA_SHORT_NAME'),str_replace(["\'",'\"'],'"',InstallationLanguage::_('PA_BACKEND_MENU_PLUGINS')),'manage_options','payzito-plugins',$installationOutput);
            add_submenu_page($mainSlug,InstallationLanguage::_('PA_SHORT_NAME'),str_replace(["\'",'\"'],'"',InstallationLanguage::_('PA_BACKEND_MENU_FORMS')),'manage_options','payzito-forms',$installationOutput);
            add_submenu_page($mainSlug,InstallationLanguage::_('PA_SHORT_NAME'),str_replace(["\'",'\"'],'"',InstallationLanguage::_('PA_BACKEND_MENU_REPORTS')),'manage_options','payzito-reports',$installationOutput);
            add_submenu_page($mainSlug,InstallationLanguage::_('PA_SHORT_NAME'),str_replace(["\'",'\"'],'"',InstallationLanguage::_('PA_BACKEND_MENU_MEMBERS')),'manage_options','payzito-members',$installationOutput);
            add_submenu_page($mainSlug,InstallationLanguage::_('PA_SHORT_NAME'),str_replace(["\'",'\"'],'"',InstallationLanguage::_('PA_BACKEND_MENU_OFFERS')),'manage_options','payzito-offers',$installationOutput);
            add_submenu_page($mainSlug,InstallationLanguage::_('PA_SHORT_NAME'),str_replace(["\'",'\"'],'"',InstallationLanguage::_('PA_BACKEND_MENU_CONFIGURATION')),'manage_options','payzito-configuration',$installationOutput);
            add_submenu_page($mainSlug,InstallationLanguage::_('PA_SHORT_NAME'),str_replace(["\'",'\"'],'"',InstallationLanguage::_('PA_BACKEND_MENU_MESSAGES')),'manage_options','payzito-messages',$installationOutput);
        });

        add_action('in_admin_header',function(){
            if(is_admin() && isset($_REQUEST['page']) && substr($_REQUEST['page'],0,7) == 'payzito')
            {
                remove_all_actions('admin_notices');
                remove_all_actions('all_admin_notices');
            }
        },9999);
    }

    static function redirectToInstallation()
    {
        wp_safe_redirect(self::reinstallLink('payzito',null));
        exit;
    }

    static function redirectToPanel()
    {
        self::noCacheHeaders();
        wp_safe_redirect(get_admin_url().'admin.php?page=payzito-panel&pa-install-done=1&t='.time());
        exit;
    }

    static function reinstallLink($package,$process)
    {
        return get_admin_url().'admin.php?page=payzito-panel&pa-installation=1&pa-package='.$package.(!empty($process) ? '&pa-process='.$process : '');
    }

    /* Self */
    static function inInstallationArea()
    {
        return isset($_REQUEST['page']) && $_REQUEST['page'] == 'payzito-panel' && !empty($_REQUEST['pa-installation']);
    }

    static function modifyQuery($query)
    {
        global $wpdb;
        return str_replace(['#___','#__'],[$wpdb->prefix.'payzito_',$wpdb->prefix],$query);
    }

    static function getAllTables()
    {
        global $wpdb;
        $sql = "SHOW TABLES";
        $results = $wpdb->get_results($sql);
        $tables = [];

        foreach($results as $value)
        {
            foreach($value as $tableName)
            {
                $tables[] = $tableName;
            }
        }

        return $tables;
    }

    static function getTablePrefix()
    {
        global $wpdb;
        return $wpdb->prefix;
    }

    private static function getAssetsHash($src)
    {
        return 'pa-'.substr(md5($src),0,6);
    }

    static function isBackend()
    {
        if(self::isAjaxRequest())
        {
            return isset($_REQUEST['area']) && $_REQUEST['area'] == 'admin' ? true : false;
        }
        else
        {
            return is_admin();
        }
    }

    static function isAjaxRequest()
    {
        return (defined('DOING_AJAX') && DOING_AJAX) || !empty($_REQUEST['action']);
    }

    static function getAdminPath()
    {
        return self::getRootPath().DS.'wp-admin';
    }

    static function getWpContentPath()
    {
        return rtrim(WP_CONTENT_DIR,'/\\');
    }

    static function getWpContentUri($relative=false)
    {
        return self::modifyWpUri(WP_CONTENT_URL,$relative);
    }

    static function getWpPluginsPath()
    {
        return rtrim(WP_PLUGIN_DIR,'/\\');
    }

    static function getWpPluginsUri($relative=false)
    {
        return self::modifyWpUri(WP_PLUGIN_URL,$relative);
    }

    static function getWpIncludesPath()
    {
        return rtrim(ABSPATH.WPINC,'/\\');
    }

    static function getWpHomeUri($relative=false)
    {
        return self::modifyWpUri(get_home_url(),$relative);
    }

    static function noCacheHeaders()
    {
        if(headers_sent())
        {
            return;
        }

        defined('DONOTCACHEPAGE') OR define('DONOTCACHEPAGE', true);
        defined('DONOTCACHEOBJECT') OR define('DONOTCACHEOBJECT', true);

        if(function_exists('nocache_headers'))
        {
            nocache_headers();
        }

        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');

        add_filter('wp_cache_enabled','__return_false');

        if(has_action('litespeed_control_set_nocache'))
        {
            do_action('litespeed_control_set_nocache','payzito installation');
        }
        if(defined('W3TC'))
        {
            add_filter('w3tc_can_cache','__return_false');
        }
        if(defined('WP_ROCKET_VERSION'))
        {
            add_filter('rocket_cache_reject_uri',function($uris) {
                $uris[] = '/wp-admin/admin.php(.*)page=payzito-panel(.*)';
                return $uris;
            });
        }
    }

    private static function modifyWpUri($url,$relative=false,$isLink=false)
    {
        if($isLink)
        {
            $siteUrl = rtrim(get_site_url(),'/');
            $homeUrl = rtrim(get_home_url(),'/');

            if($siteUrl !== $homeUrl)
            {
                $url = str_replace($siteUrl,$homeUrl,$url);
            }
        }

        if($relative)
        {
            $url = wp_make_link_relative($url);
        }
        else
        {
            $url = set_url_scheme($url);
        }

        return rtrim($url,'/').'/';
    }
}