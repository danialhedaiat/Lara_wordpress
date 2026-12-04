<?php

defined('ABSPATH') OR die('Payzito Wordpress Restricted Access');

if(is_admin())
{
    class PAWordpressCmsInstaller
    {
        static $payzitoPlugin = 'payzito/payzito.php';

        static function init()
        {
            register_uninstall_hook(self::getFilePath(),'PAWordpressCmsInstaller::uninstall');
            add_filter('upgrader_post_install','PAWordpressCmsInstaller::afterInstall',10,3);
            add_filter( 'plugin_row_meta','PAWordpressCmsInstaller::addRowMeta',10,2);
            add_filter( 'plugin_action_links_'.self::$payzitoPlugin,'PAWordpressCmsInstaller::actionLinks');
        }

        static function addRowMeta($links,$file)
        {
            if($file !== self::$payzitoPlugin)
            {
                return $links;
            }

            $links['meta1'] = '<a href="https://payzito.net/docs/">آموزش و مستندات</a>';
            $links['meta2'] = '<a href="https://payzito.net/features/">امکانات و ویژگی‌ها</a>';
            $links['meta3'] = '<a href="https://my.payzito.net/suggest/">پیشنهادات</a>';

            return $links;
        }

        static function actionLinks($links)
        {
            if(!file_exists(dirname(__FILE__).str_replace('/',DS,'/includes/installation/ready.payzito')))
            {
                $links['complete_installation'] = '<a href="'.admin_url( 'admin.php?page=payzito-panel').'" style="color: red">تکمیل فرآیند نصب</a>';
            }

            return $links;
        }

        static function getFilePath()
        {
            return dirname(__FILE__).DS.'payzito.php';
        }

        static function includeSetupFile()
        {
            defined('PA_EXEC') OR define('PA_EXEC',true);
            require_once dirname(__FILE__).str_replace('/',DS,'/includes/installation/installation.php');
        }

        static function uninstall()
        {
            self::includeSetupFile();

            $cmsInstaller = new \Payzito\Cms\WordPress\Installer\Installer();
            $cmsInstaller->uninstall();
        }

        static function afterInstall($response,$extra,$result)
        {
            if(isset($result['destination_name']) && strpos($result['destination_name'],'payzito') !== false)
            {
                $name = $result['destination_name'];

                if($name == 'payzito')
                {
                    $file = dirname(__FILE__).DS.'includes'.DS.'installation'.DS.'ready.payzito';
                    if(file_exists($file))
                    {
                        @unlink($file);
                    }
                }
            }
        }
    }

    PAWordpressCmsInstaller::init();
}