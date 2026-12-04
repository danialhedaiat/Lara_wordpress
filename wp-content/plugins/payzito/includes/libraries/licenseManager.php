<?php

use Payzito\Installation\Setup\SetupBase;

if(!class_exists('PALicenseManager'))
{
    abstract class PALicenseManager
    {
        public static function create()
        {
            $cms = self::detectCms();

            if($cms === 'joomla')
            {
                return new PALicenseManagerJoomla();
            }

            if($cms === 'wordpress')
            {
                return new PALicenseManagerWordpress();
            }

            return null;
        }

        function isValid()
        {
            $status = $this->getStatus();
            if(!$status[0])
            {
                $this->displayMessage();
                return false;
            }

            return true;
        }

        function getStatus()
        {
            static $status = null;

            if(!is_null($status))
            {
                return $status;
            }

            if($this->isExpiredLicense())
            {
                $status = [0,''];
            }
            else
            {
                ob_start();
                include dirname(__FILE__).DS.'licenseChecker.php';
                $output = ob_get_contents();
                ob_end_clean();

                if(!empty($output) && preg_match('/#\|#(.*)#\|#/',$output,$match))
                {
                    $result = json_decode($match[1],true);
                    if(!empty($result) && count($result) == 2)
                    {
                        $status = $result;
                    }
                }
            }

            if(is_null($status))
            {
                $status = [0,''];
            }

            return $status;
        }

        function getCms()
        {
            return self::detectCms();
        }

        function isExpiredLicense()
        {
            require_once dirname(__FILE__).'/../'.DS.'installation'.DS.'installation.php';

            $data = SetupBase::getSetupFileData();
            return SetupBase::isExpiredLicense($data['type']);
        }

        function getReinstallLink()
        {
            require_once dirname(__FILE__).'/../'.DS.'installation'.DS.'installation.php';

            return SetupBase::reinstallLink('payzito','update');
        }

        abstract function displayMessage();

        abstract function isGuest();

        abstract function isBackend();

        abstract function getFullUrl();

        protected static function detectCms()
        {
            static $cms;
            if($cms)
            {
                return $cms;
            }

            if(defined('JPATH_ROOT'))
            {
                $cms = 'joomla';
            }
            elseif(defined('ABSPATH'))
            {
                $cms = 'wordpress';
            }

            return $cms;
        }

        protected function getFrontendErrorMessage()
        {
            return 'مشکلی در فراخوانی افزونه دستیار پرداخت پِی زیتو رخ داده است، لطفا با پشتیبان سایت تماس حاصل نمایید، اگر مدیر سایت هستید برای رفع مشکل لطفا به بخش مدیریت افزونه دستیار پرداخت پِی زیتو مراجعه نمایید.';
        }

        protected function getBackendErrorMessagePrefix()
        {
            return ' مشکلی درفراخوانی لایسنس پِی زیتو رخ داده است، برای عیب یابی و رفع مشکل بر روی دکمه مقابل کلیک کنید.';
        }

        protected function buildErrorMessage()
        {
            if($this->isBackend())
            {
                if(!$this->isGuest())
                {
                    return $this->getBackendErrorMessage($this->getReinstallLink());
                }

                return null;
            }

            if(isset($_REQUEST['papage']))
            {
                return $this->getFrontendErrorMessage();
            }

            return null;
        }

        abstract protected function getBackendErrorMessage($url);
    }

    class PALicenseManagerJoomla extends PALicenseManager
    {
        function displayMessage()
        {
            $msg = $this->buildErrorMessage();
            if(empty($msg))
            {
                return;
            }

            $this->factoryApplication()->enqueueMessage($msg,'warning');
        }

        function isGuest()
        {
            $user = $this->factoryUser();
            return $user->guest ? true : false;
        }

        function isBackend()
        {
            $app = $this->factoryApplication();

            if(version_compare(JVERSION,'4.0.0','>='))
            {
                return $app->isClient('administrator');
            }

            return $app->isAdmin();
        }

        function getFullUrl()
        {
            $uri = class_exists('\Joomla\CMS\Uri\Uri') ? '\Joomla\CMS\Uri\Uri' : 'JUri';
            return $uri::getInstance()->toString();
        }

        protected function getBackendErrorMessage($url)
        {
            return $this->getBackendErrorMessagePrefix().'<a href="'.$url.'"><button class="btn btn-primary">بررسی و بازسازی لایسنس</button></a>';
        }

        private function factoryApplication($id=null,$config=[],$prefix='J')
        {
            if(class_exists('PAJoomla'))
            {
                return PAJoomla::factoryApplication($id,$config,$prefix);
            }

            if(class_exists('Payzito\\Installation\\Setup\\InstallationSetupJoomla',false))
            {
                return \Payzito\Installation\Setup\InstallationSetupJoomla::factoryApplication($id,$config,$prefix);
            }

            $factory = class_exists('\Joomla\CMS\Factory') ? '\Joomla\CMS\Factory' : 'JFactory';
            return $factory::getApplication($id,$config,$prefix);
        }

        private function factoryUser($id=null)
        {
            if(class_exists('PAJoomla'))
            {
                return PAJoomla::factoryUser($id);
            }

            $factory = class_exists('\Joomla\CMS\Factory') ? '\Joomla\CMS\Factory' : 'JFactory';
            if(method_exists($factory,'getUser'))
            {
                return $factory::getUser($id);
            }

            if($id !== null)
            {
                return $factory::getContainer()
                    ->get(\Joomla\CMS\User\UserFactoryInterface::class)
                    ->loadUserById((int)$id);
            }

            $app = $this->factoryApplication();
            if(method_exists($app,'getIdentity'))
            {
                $user = $app->getIdentity();
                if($user)
                {
                    return $user;
                }
            }

            return $factory::getContainer()
                ->get(\Joomla\CMS\User\UserFactoryInterface::class)
                ->loadUserById(0);
        }
    }

    class PALicenseManagerWordpress extends PALicenseManager
    {
        function displayMessage()
        {
            $msg = $this->buildErrorMessage();
            if(empty($msg))
            {
                return;
            }

            $html = $this->buildLicenseWpAdminNoticeHtml($msg);

            add_action('admin_enqueue_scripts',[$this,'enqueueLicenseWpNotifyStyles']);
            add_action('admin_notices',function() use ($html){
                echo $html;
            },1);
        }

        function enqueueLicenseWpNotifyStyles()
        {
            static $done = false;
            if($done)
            {
                return;
            }
            $done = true;

            $pluginFile = dirname(__FILE__).DS.'..'.DS.'..'.DS.'payzito.php';
            $cssFile = dirname(__FILE__).DS.'..'.DS.'cms'.DS.'wordpress'.DS.'assets'.DS.'styles'.DS.'core'.DS.'backend-all.min.css';
            $version = is_file($cssFile) ? (string)filemtime($cssFile) : '1';

            wp_enqueue_style(
                'payzito-wp-notify-license',
                plugins_url('includes/cms/wordpress/assets/styles/core/backend-all.min.css',$pluginFile),
                [],
                $version
            );
        }

        protected function buildLicenseWpAdminNoticeHtml($message)
        {
            $tag = esc_html($this->getLicenseWpNotifyTag());

            return '
                <div class="notice notice-error wp-payzito-notify wp-payzito-notify-no-dismiss">
                    <div class="wp-payzito-notify-tag">'.$tag.'</div>
                    <p>'.$message.'</p>
                </div>
            ';
        }

        protected function getLicenseWpNotifyTag()
        {
            $locale = function_exists('get_user_locale') ? get_user_locale() : 'fa-IR';
            $iniFile = dirname(__FILE__).DS.'..'.DS.'cms'.DS.'wordpress'.DS.'languages'.DS.'wordpress_backend_'.$locale.'.ini';

            if(!is_file($iniFile) && strpos($locale,'_') !== false)
            {
                $iniFile = dirname(__FILE__).DS.'..'.DS.'cms'.DS.'wordpress'.DS.'languages'.DS.'wordpress_backend_'.str_replace('_','-',$locale).'.ini';
            }

            if(is_file($iniFile))
            {
                $content = file_get_contents($iniFile);
                if(preg_match('/^PA_BACKEND_MENU_MAIN="((?:[^"\\\\]|\\\\.)*)"/m',$content,$match))
                {
                    return stripcslashes($match[1]);
                }
            }

            return 'پِی زیتو';
        }

        function isGuest()
        {
            require_once(ABSPATH.WPINC.'/pluggable.php');
            return !is_user_logged_in() ? true : false;
        }

        function isBackend()
        {
            return is_admin();
        }

        function getFullUrl()
        {
            return '';
        }

        protected function getBackendErrorMessage($url)
        {
            return $this->getBackendErrorMessagePrefix().'<a href="'.$url.'"><button class="button button-primary">بررسی و بازسازی لایسنس</button></a>';
        }
    }
}