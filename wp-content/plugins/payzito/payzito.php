<?php
/*
Plugin Name: payzito | پِی زیتو
Description: افزونه جامع پرداخت و امور مالی وردپرس که تمام پلاگین‌ها را به همه درگاه‌های پرداخت متصل می‌کند و امکانات متنوعی در زمینه با پرداخت و افزایش فروش در اختیار شما قرار می‌دهد.
Author: پِی زیتو
Version: 1.4.8
Author URI: https://payzito.net
Requires at least: 4.0
Requires PHP: 7.4
*/

defined('ABSPATH') OR die('Payzito Wordpress Restricted Access');

defined('DS') OR define('DS',DIRECTORY_SEPARATOR);
defined('PA_WP_ROOT') OR define('PA_WP_ROOT',__DIR__);
defined('PAYZITO_DEBUG') OR define('PAYZITO_DEBUG',false);

if(!empty($_POST['PASetup']) && !empty($_POST['PAAction']) && $_POST['PAAction'] == 'install' && !isset($_REQUEST['pa-installation']))
{
    die('#|#[0,"مشکلی در نصب رخ داد."]#|#');
}
if(!empty($_REQUEST['page']) && $_REQUEST['page'] == 'payzito-panel' && !empty($_REQUEST['pa-installation']))
{
    require_once PA_WP_ROOT.DS.'includes'.DS.'installation'.DS.'installation.php';
    \Payzito\Installation\InstallationWizard::run();
}
else
{
    require_once PA_WP_ROOT.DS.'main.php';
    require_once PA_WP_ROOT.DS.'script.php';
}