<?php

namespace Payzito\Installation\Setup;

use PAAutoloader;
use PAGeneral;
use PALicenseManager;
use Payzito\Installation\InstallationHelper;
use Payzito\Installation\InstallationLanguage;
use Payzito\Libraries\Outcome\Outcome;
use Payzito\Libraries\Server\Server;

class SetupBase extends setupCollection
{
    static $ajaxResponded = false;

    function init()
    {
        self::noCacheHeaders();

        self::generalHook();

        if(self::mustHandleRequests())
        {
            parent::handleRequests();
        }
        elseif(parent::isInPayzito())
        {
            $readyFile = self::getCorePath().DS.'installation'.DS.'ready.payzito';
            $isUpdateProcess = isset($_REQUEST['pa-process']) && $_REQUEST['pa-process'] === 'update';
            // Demo/preview on already-installed sites (test server only — do not use in production merge without review)
            $isInstallPreview = !empty($_REQUEST['pa-install-preview']);

            if(file_exists($readyFile) && self::isInInstallation() && empty($_REQUEST['PASetup']) && !$isUpdateProcess && !$isInstallPreview)
            {
                parent::redirectToPanel();
            }
            elseif(self::isInInstallation())
            {
                self::displaySetupView(self::getInstallationContent());
            }
            else
            {
                self::redirectToInstallation();
            }
        }
        else
        {
            parent::preloadingPayzito();
        }
    }

    static function getInstallationContent()
    {
        $package = $_REQUEST['pa-package'] ?? '';
        $isInstallPreview = !empty($_REQUEST['pa-install-preview']);

        if($isInstallPreview)
        {
            $process = 'install';
        }
        elseif(strpos($package,'payzito') !== false)
        {
            $process = parent::tableExist('#___setting') && parent::existAtLeastRow('#___setting',"`name`='addon_version'") ? 'update' : 'install';
        }
        else
        {
            $process = $_REQUEST['pa-process'] ?? null;
        }

        $process = in_array($process,['update','install'],true) ? $process : 'update';

        $isIframe = !empty($_REQUEST['pa-iframe']);

        $error = false;
        $payzitoData = self::getPayzitoData();
        $packageData = self::getPackageData($package,$process);

        if(empty($payzitoData))
        {
            $error = 'اطلاعات لازم جهت نصب یا بروزرسانی موجود نمی باشد.';
        }
        elseif(empty($package))
        {
            $error = 'بسته ارسال شده جهت نصب یا بروزرسانی نامعتبر است.';
        }
        elseif(empty($packageData))
        {
            $error = 'اطلاعات بسته ارسال شده جهت نصب یا بروزرسانی در دسترس نیست.';
        }

        $options = [
            'domain' => self::getDomain(),
            'language' => 'fa-IR',
            'process' => $process,
            'type' => $payzitoData['type'],
            'requestUrl' => parent::getRequestAjaxUrl($package,$process),
            'panelUrl' => parent::getAdminUri().parent::getBackendUrl('panel'),
            'sampleAction' => json_encode(self::getSampleAction(),JSON_UNESCAPED_UNICODE),
        ];

        $time = time();

        $cmsSupportedVersions = self::getCmsSupportedVersions();
        $phpSupportedVersions = self::getPhpSupportedVersions();

        $panelUrl = self::getBackendUrl('panel');
        $cms = self::getCmsText();
        $type = self::getTypeText($payzitoData['type']);

        $assetsUri = parent::getMediaUri();
        $assetsStylesUri = $assetsUri.'styles/';
        $assetsScriptsUri = $assetsUri.'scripts/';

        $styles = [
            $assetsStylesUri.'global/global.min.css',
            $assetsStylesUri.'core/backend.min.css',
            $assetsStylesUri.'installation/installation.min.css',
        ];

        $installationCss = parent::getInstallationCssUrl();
        if($installationCss)
        {
            $styles[] = parent::getCmsAssetsUri().'styles/'.$installationCss;
        }

        $scripts = [
            $assetsScriptsUri.'jq/jq.min.js',
            $assetsScriptsUri.'installation/global.min.js',
            $assetsScriptsUri.'installation/installation.min.js',
        ];
        $installationJs = parent::getInstallationJsUrl();
        if($installationJs)
        {
            $scripts[] = parent::getCmsAssetsUri().'scripts/'.$installationJs;
        }

        $time = time();

        ob_start();
        require_once PAYZITO_INSTALLATION_ROOT.DS.'views'.DS.'template.php';
        $html = ob_get_contents();
        ob_end_clean();

        return $html;
    }

    static function getPackageData($packageIndex,$process)
    {
        $file = parent::getUpdatesFile();

        if(file_exists($file))
        {
            $content = self::readFile($file);

            if(!empty($content))
            {
                $content = str_replace('{type}',InstallationLanguage::_('PA_'.strtoupper($process)),$content);

                $lines = explode("\n",$content);

                unset($lines[0],$lines[1],$lines[2]);

                $data = json_decode(trim(implode("\n",$lines)),true);
                $updates = !empty($data['packages']) ? InstallationHelper::indexArray($data['packages'],'index') : [];
            }

            if(isset($updates[$packageIndex]))
            {
                return $updates[$packageIndex];
            }
        }

        if(strpos($packageIndex,'payzito') !== false)
        {
            return self::getPayzitoData();
        }

        return [];
    }

    static function getPayzitoData()
    {
        $file = PAYZITO_INSTALLATION_ROOT.DS.'libraries'.DS.'setup'.DS.'cms'.DS.self::getCms().DS.'setup.json';
        $fileData = self::readFile($file);
        $fileData = !empty($fileData) ? json_decode($fileData,true) : [];

        if(!empty($fileData))
        {
            $fileData['name'] = 'payzito';
            $fileData['full_translate'] = 'پِی زیتو';
        }

        return $fileData;
    }

    static function importDatabase()
    {
        $dbFile = self::getCorePath() .DS.'databases' .DS. 'install.mysql.sql';

        if(self::existFile($dbFile))
        {
            $dbContent = self::readFile($dbFile);
            $dbRows = !empty($dbContent) ? explode(';',$dbContent) : [];
            foreach ($dbRows as $row)
            {
                $row = trim($row);
                if(!empty($row))
                {
                    self::dbQuery($row);
                }
            }
        }
    }

    static function includeBaseLibrary()
    {
        $GLOBALS['notCheckPayzitoReady'] = 1;
        include self::getCorePath().DS.'libraries'.DS.'base.php';
    }

    static function getInstallLicenseFilePath()
    {
        return dirname(__FILE__).DS.'license.payzito';
    }

    static function licenseFileStatus()
    {
        require_once self::getCorePath().DS.'libraries'.DS.'licenseManager.php';
        $license = PALicenseManager::create();
        return $license ? $license->getStatus() : [0,''];
    }

    static function isExpiredLicense($type)
    {
        $licenceFile = self::getRootPath().DS.parent::getLicenseFilename($type);
        $licenseContent = self::readFile($licenceFile);
        return !empty($licenseContent) && strpos($licenseContent,'Payzito temporary licence') !== false;
    }

    static function getSetupFileData()
    {
        $fileData = self::readFile(dirname(__FILE__).DS.'cms'.DS.self::getCms().DS.'setup.json');
        $fileData = !empty($fileData) ? json_decode($fileData,true) : [];

        return array_merge([
            'version' => '',
            'type' => '',
            'changelogs' => '',
            'actions' => '',
        ],$fileData);
    }

    static function renewLicenseFile($type)
    {
        if($type == 'free' || self::isLocalHost())
        {
            return [true,''];
        }

        if(!self::tableExist('#___setting') || self::getCountOfTable('#___setting',"`name` IN ('auth_username','auth_password') AND `value` != ''") != 2)
        {
            return  [false,''];
        }

        $_updater = PAAutoloader::updaterFactory();
        return $_updater->generateLicenseFile(false);
    }

    static function doAction($action)
    {
        self::initAjaxDiagnostics($action);

        /* Can Not Use Core Files ; License File Not Exist */

        $payzitoData = self::getPayzitoData();
        if(empty($payzitoData))
        {
            self::displayMsg(0,'اطلاعات نسخه پِی زیتو یافت نشد.');
        }

        $process = $_REQUEST['pa-process'] ?? '';
        $type = $payzitoData['type'] ?? '';

        if($action == 'prepareInstallation')
        {
            self::checkIonCubeIsLoaded();
            self::checkCmsIsValid();
            self::checkPhpVersion();
            self::createExpiredLicense($type);
            self::checkReadyToUpdate();

            self::importDatabase();

            self::displayMsg(1,'');
        }
        elseif($action == 'checkLicense')
        {
            self::checkLicense($type);
        }
        elseif($action == 'getInstallTrace')
        {
            self::displayMsg(1,'',['trace' => self::readAjaxTraceTail(40)]);
        }

        /* Can Use Core Files */

        self::includeBaseLibrary();

        PAGeneral::loadLanguage();

        if($action == 'getBasicData')
        {
            $result = [];

            if($process == 'install')
            {
                $response = Server::getNewAddons();

                if(Outcome::isSuccess($response))
                {
                    $gateways = $response->getDataValue('gateways',[]);
                    $extensions = $response->getDataValue('extensions',[]);
                }
                else
                {
                    $gateways = $extensions = [];
                }

                $result['gateways'] = self::indexArray($gateways,'name');
                $result['extensions'] = self::indexArray($extensions,'name');

                $result['needInstallExtensions'] = [];

                if(!empty($result['extensions']))
                {
                    foreach($result['extensions'] as $extension)
                    {
                        if(!empty($extension['parent_component_path']) && is_dir(PAGeneral::replaceStringParams($extension['parent_component_path'])))
                        {
                            $result['needInstallExtensions'][] = $extension['name'];
                        }
                    }
                }
            }

            list($renewStatus) = self::renewLicenseFile($type);
            $result['needToGetAuthAccount'] = !$renewStatus;

            self::displayMsg(1,'',$result);
        }
        elseif($action == 'checkAuth')
        {
            $_updater = PAAutoloader::updaterFactory();

            $result = [];
            $username = $_POST['PAUsername'] ?? '';
            $password = $_POST['PAPassword'] ?? '';

            if(empty($username) || empty($password))
            {
                self::displayMsg(0,'لطفا اطلاعات حساب را به صورت صحیح وارد نمایید.');
            }

            $response = Server::checkAuth($username,$password);
            if(Outcome::isError($response))
            {
                self::displayMsg(0,PAGeneral::_($response->getMessage()));
            }

            $_updater->saveAccountInfo($username,$password);

            list($renewStatus) = self::renewLicenseFile($type);

            $result['needToGenerateLicense'] = !$renewStatus;

            self::displayMsg(1,'success',$result);
        }
        elseif($action == 'generateLicense')
        {
            $licenceType = !empty($_POST['PALicenceType']) ? $_POST['PALicenceType'] : null;
            $licenceType = in_array($licenceType,[1,2]) ? $licenceType : 1;

            if($licenceType == 1)
            {
                $_updater = PAAutoloader::updaterFactory();
                $generateResult = $_updater->generateLicenseFile(true);

                self::displayMsg($generateResult[0],$generateResult[1]);
            }
            else
            {
                $licenceFile = self::getRootPath() .DS. parent::getLicenseFilename($type);

                if(!self::existFile($licenceFile) || self::isExpiredLicense($type))
                {
                    self::displayMsg(0,'فایل لایسنس بدرستی در پوشه اصلی سایت قرار نگرفته است.'.self::getLicenseLearnMessage($type));
                }

                self::displayMsg(1,'');
            }
        }
        elseif($action == 'download')
        {
            $_updater = PAAutoloader::updaterFactory();

            $element = $_POST['PAElement'] ?? '';
            $version = $_POST['PAVersion'] ?? '';
            $filename = $_POST['PAFileName'] ?? '';

            if($element == 'pkg_payzito')
            {
                $element = 'payzito';
            }

            list($status,$msg,$packageData) = $_updater->getUpdateData($element,$version,false,true);
            if($status != true)
            {
                self::displayMsg(0,PAGeneral::_($msg));
            }

            $downloadResult = PAGeneral::downloadFileFromUrls($packageData['downloadUrls']);
            if($downloadResult[0] != 1)
            {
                $detail = !empty($downloadResult[1]) ? PAGeneral::_($downloadResult[1]) : '';
                self::displayMsg(0,PAGeneral::_('PA_NOT_DOWNLOAD_PACKAGE').$detail);
            }

            $root = self::getTempPath();
            $dstFile = !empty($filename) ? $filename : $element;
            $dstFile .= strpos($dstFile,'.zip') === false ? '.zip' : '';

            PAGeneral::createFolderIfNotExist($root);
            PAGeneral::moveFile($downloadResult[2]['file'],$root.DS.$dstFile,true);

            self::displayMsg(1,'success');
        }
        elseif($action == 'extract')
        {
            $filename = $_POST['PAFileName'] ?? '';

            $root = self::getTempPath();
            $unzipTo = self::getUnzipDirectory();
            if(is_null($unzipTo))
            {
                $unzipTo = $root;
            }

            $unzip = PAGeneral::unpackZipFile($root.DS.$filename,$unzipTo);
            if(!$unzip)
            {
                self::displayMsg(0,'مشکلی در اکسترکت کردن فایل ها رخ داد. این خطا در بسیاری از مواقع به دلیل پر شدن حجم سرور و هاست شما رخ می‌دهد. لطفا حجم و فضای سرور یا هاست خود را بررسی کنید.');
            }

            self::displayMsg(1,'success');
        }
        elseif($action == 'install')
        {
            self::ajaxTrace('install_start', json_encode([
                'fileName' => $_POST['PAFileName'] ?? '',
                'isAddon' => $_POST['PAIsAddon'] ?? 0,
            ], JSON_UNESCAPED_UNICODE));

            try
            {
                $fileName = $_POST['PAFileName'] ?? '';
                $folderName = $_POST['PAFolderName'] ?? '';
                $isAddon = $_POST['PAIsAddon'] ?? 0;

                $tempRoot = self::getTempPath();
                $oldTempRoot = self::getOldTempPath();
                $packagesRoot = self::getPackagesPath();
                $root = null;

                if(empty($fileName) && empty($folderName))
                {
                    self::displayMsg(0,'ّفایل نصبی موجود نیست.');
                }

                if(!empty($folderName))
                {
                    if(PAGeneral::existFolder($tempRoot .DS. $folderName))
                    {
                        $root = $tempRoot;
                    }
                    elseif(PAGeneral::existFolder($packagesRoot .DS. $folderName))
                    {
                        $root = $packagesRoot;
                    }
                    elseif(PAGeneral::existFolder($oldTempRoot .DS. $folderName))
                    {
                        $root = $oldTempRoot;
                    }
                }
                if(!empty($fileName))
                {
                    if(PAGeneral::existFile($tempRoot .DS. $fileName))
                    {
                        $root = $tempRoot;
                    }
                    elseif(PAGeneral::existFile($packagesRoot .DS. $fileName))
                    {
                        $root = $packagesRoot;
                    }
                    elseif(PAGeneral::existFile($oldTempRoot .DS. $fileName))
                    {
                        $root = $oldTempRoot;
                    }
                }

                if(empty($root))
                {
                    self::displayMsg(0,'بسته نصبی موجود نیست. بسته : '.' '.(!empty($folderName) ? $folderName : $fileName));
                }

                self::ajaxTrace('install_root', $root);

                if($isAddon)
                {
                    self::ajaxTrace('installer_factory');
                    $_installer = PAAutoloader::installerFactory();

                    if(!empty($fileName))
                    {
                        self::ajaxTrace('extract_addon', $root.DS.$fileName);
                        $extract = $_installer->extractAddon($root .DS. $fileName);
                        if(empty($extract[0]))
                        {
                            self::displayMsg(0,'مشکلی در اکسترکت کردن فایل ها رخ داد. دوباره تلاش کنید.'.self::formatAjaxTraceForUi());
                        }

                        $addonFolder = $extract[2]['directory'];
                    }
                    else
                    {
                        $addonFolder = $root.DS.$folderName;
                    }

                    self::ajaxTrace('addon_folder', $addonFolder);
                    $directories = $_installer->getAddonInstallDirectories($addonFolder);
                    if(empty($directories[0]))
                    {
                        self::displayMsg(0,'فایل نصبی پیدا نشد.'.self::formatAjaxTraceForUi());
                    }

                    foreach ($directories[2]['directories'] as $directory)
                    {
                        self::ajaxTrace('install_addon', $directory);
                        $install = $_installer->installAddon($directory);
                        if(empty($install[0]))
                        {
                            self::displayMsg(0,PAGeneral::_($install[1]).self::formatAjaxTraceForUi());
                        }
                        self::ajaxTrace('install_addon_ok', $directory);
                    }

                    self::ajaxTrace('delete_temp_start');
                    $_installer->deleteTempPath();
                    self::ajaxTrace('delete_temp_done');

                    self::displayMsg(1,'success');
                }
                else
                {
                    if(!empty($fileName))
                    {
                        $installData = [
                            'package' => substr($fileName,0,-4),
                            'packageFile' => $root .DS. $fileName,
                        ];
                    }
                    else
                    {
                        $installData = [
                            'package' => $folderName,
                            'packageFolder' => $root .DS. $folderName,
                        ];
                    }

                    if($installData['package'] == 'pkg_payzito')
                    {
                        $installData['package'] = 'payzito';
                    }

                    self::ajaxTrace('install_update_plugin', $installData['package']);
                    list($installStatus,$installMsg) = PAGeneral::installUpdatePlugin($installData);

                    if(!$installStatus)
                    {
                        self::displayMsg(0,$installMsg.self::formatAjaxTraceForUi());
                    }

                    self::displayMsg(1,'success');
                }
            }
            catch(\Throwable $e)
            {
                $at = self::formatTraceFileLocation($e->getFile(), $e->getLine());
                self::ajaxTrace('exception', $e->getMessage().' @ '.$at);
                self::displayMsg(0,'Exception: '.$e->getMessage().' ('.$at.')'.self::formatAjaxTraceForUi());
            }
        }
        elseif ($action == 'callMethod')
        {
            $file = $_POST['PAFile'] ?? '';
            $class = $_POST['PAClass'] ?? '';
            $method = $_POST['PAMethod'] ?? '';
            $type = $_POST['PAType'] ?? null;

            $class = stripslashes($class);
            $class = str_replace('.','\\',$class);

            $filePath = self::modifyFilePath($file);

            if(empty($filePath) || !file_exists($filePath))
            {
                self::displayMsg(0,'فایل درخواستی برای اجرا موجود نمی باشد.');
            }

            include_once $filePath;

            if(empty($class) || !class_exists($class))
            {
                self::displayMsg(0,'کلاس درخواستی برای اجرا موجود نمی باشد.');
            }

            $obj = new $class;

            if(empty($method) || !method_exists($class,$method))
            {
                self::displayMsg(0,'متد درخواستی برای اجرا موجود نمی باشد.');
            }

            $result = $obj->$method($type);
            if(!$result[0])
            {
                self::displayMsg(0,$result[1]);
            }

            self::displayMsg(1,'Call Done.');
        }
        elseif ($action == 'execute')
        {
            $file = $_POST['PAFile'] ?? '';

            $filePath = self::modifyFilePath($file);

            if(empty($filePath) || !file_exists($filePath))
            {
                self::displayMsg(0,'فایل درخواستی برای اجرا موجود نمی باشد.');
            }

            include $filePath;

            self::displayMsg(1,'Execute Done.');
        }
        elseif($action == 'finalTasks')
        {
            self::deleteOtherFolder();
            self::deleteTempPath();

            $element = $_POST['PAElement'] ?? '';
            $process = $_REQUEST['pa-process'] ?? null;

            self::deleteFileIfExist(self::getInstallLicenseFilePath());

            $_installer = PAAutoloader::installerFactory();
            $_installer->doFinalTasks($element,$process);

            self::writeFile(self::getCorePath().DS.'installation'.DS.'ready.payzito','Payzito Is Ready!');

            self::displayMsg(1,'Success Final Tasks.');
        }
    }

    static function modifyFilePath($file)
    {
        if(preg_match('/(\{[a-z]{3}})/',$file))
        {
            return PAGeneral::replaceStringParams(str_replace('/',DS,$file));
        }
        else
        {
            return self::getRootPath().DS.str_replace('/',DS,$file);
        }
    }

    static function checkIonCubeIsLoaded()
    {
        if(!extension_loaded('ionCube Loader'))
        {
            self::displayMsg(0,'افزونه ionCube در سرور شما نصب نشده است. لازم است از مدیر هاست یا سرور خود درخواست کنید این افزونه را در سرور شما نصب نماید.');
        }
    }

    static function checkPhpVersion()
    {
        list($status,$msg) = self::isValidPhpVersion();

        if(!$status)
        {
            self::displayMsg(0,$msg);
        }
    }

    static function usesBundledLicenseCopy($type)
    {
        return $type == 'free' || self::isLocalhost();
    }

    static function copyBundledLicenseToRoot($type)
    {
        $licenseFilename = parent::getLicenseFilename($type);
        $licenceFile = self::getRootPath().DS.$licenseFilename;
        $setupLicense = dirname(__FILE__).DS.'cms'.DS.self::getCms().DS.'licenses'.DS.$licenseFilename;
        $rootWritable = is_writable(self::getRootPath());

        self::ajaxTrace('license_copy_start','src='.$setupLicense.' | dst='.$licenceFile);

        if(!self::existFile($setupLicense))
        {
            self::licenseCopyFail($type,'bundled_missing');
        }

        if(self::existFile($licenceFile) && !self::isExpiredLicense($type))
        {
            return;
        }

        self::ajaxTrace('license_copy_root_writable',$rootWritable ? 'yes' : 'no');

        if(self::copyFile($setupLicense,$licenceFile) && self::existFile($licenceFile))
        {
            self::ajaxTrace('license_copy_ok','copy');
            return;
        }

        $licenseContent = self::readFile($setupLicense);
        if(!empty($licenseContent) && self::writeFile($licenceFile,$licenseContent) && self::existFile($licenceFile))
        {
            self::ajaxTrace('license_copy_ok','read_write');
            return;
        }

        self::licenseCopyFail($type,$rootWritable ? 'copy_failed' : 'root_not_writable');
    }

    static function licenseCopyFail($type,$reason)
    {
        self::ajaxTrace('license_copy_fail',$reason);

        $licenseFilename = parent::getLicenseFilename($type);
        $msg = 'فایل '.$licenseFilename.' در ریشه سایت (کنار wp-config.php) قرار نگرفت.';

        if($reason == 'bundled_missing')
        {
            $msg .= ' فایل لایسنس داخل پکیج یافت نشد.';
        }
        elseif($reason == 'root_not_writable')
        {
            $msg .= ' سرور اجازه نوشتن در ریشه را نمی‌دهد؛ فایل را دستی در ریشه قرار دهید یا مجوز نوشتن را از هاست بگیرید.';
        }
        else
        {
            $msg .= ' کپی خودکار (copy و read/write) به ریشه انجام نشد.';
        }

        self::displayMsg(0,$msg.self::getLicenseLearnMessage($type).self::formatAjaxTraceForUi());
    }

    static function createExpiredLicense($type)
    {
        if(self::usesBundledLicenseCopy($type))
        {
            self::copyBundledLicenseToRoot($type);
            return;
        }

        $licenceFile = self::getRootPath() .DS. parent::getLicenseFilename($type);

        if(self::existFile($licenceFile))
        {
            $licenceStatus = self::licenseFileStatus();
            if(!$licenceStatus[0])
            {
                self::deleteFile($licenceFile);
            }
        }

        if(!self::existFile($licenceFile) || self::isExpiredLicense($type))
        {
            $url = 'https://my.payzito.net/payzito-api/license.php';

            $params = [
                'type' => $type,
                'cms' => self::getCms(),
                'domain' => self::getDomain(),
            ];

            $ch = curl_init();

            curl_setopt($ch,CURLOPT_URL,$url);
            curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($params));
            curl_setopt($ch,CURLOPT_SSL_VERIFYPEER,false);
            curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT,20);
            curl_setopt($ch, CURLOPT_TIMEOUT,20);

            $result = curl_exec($ch);

            curl_close($ch);

            if(empty($result) || strpos($result,'error') !== false)
            {
                self::displayMsg(0,'مشکلی در دریافت فایل لایسنس نصب رخ داد.'.self::getLicenseLearnMessage($type));
            }

            self::writeFile($licenceFile,$result);
        }
    }

    static function checkLicense($type)
    {
        $licenceFile = self::getRootPath().DS.parent::getLicenseFilename($type);

        if(!self::existFile($licenceFile))
        {
            $bundled = self::usesBundledLicenseCopy($type);
            $missingMsg = $bundled
                ? 'فایل '.parent::getLicenseFilename($type).' در ریشه سایت نیست (نسخه رایگان: کپی از پکیج به ریشه).'
                : 'فایل لایسنس برای ادامه فرآیند نصب موجود نیست.';
            self::displayMsg(0,$missingMsg.self::getLicenseLearnMessage($type).($bundled ? self::formatAjaxTraceForUi() : ''));
        }

        $fileContent = self::readFile($licenceFile);
        if(empty($fileContent))
        {
            self::displayMsg(0,'محتویات فایل لایسنس خالی است.'.self::getLicenseLearnMessage($type));
        }

        $licenceStatus = self::licenseFileStatus();
        if(!$licenceStatus[0])
        {
            self::displayMsg(0,'خطایی در فراخوانی فایل لایسنس وجود دارد. <br/> لطفا از مدیر هاست و یا سرور سایت درخواست کنید Ioncube Loader را به آخرین نسخه بروزرسانی کند. اگر از آپدیت بودن آن اطمینان پیدا کردید و مجددا این خطا را دریافت نمودید با پشتیبانی سایت <a href="https://payzito.net">payzito.net</a> تماس برقرار نمایید.');
        }

        self::displayMsg(1,'');
    }

    static function checkCmsIsValid()
    {
        list($status,$msg) = self::isValidCmsVersion();

        if(!$status)
        {
            self::displayMsg(0,$msg);
        }
    }

    static function displayMsg($type,$msg,$data=[])
    {
        self::$ajaxResponded = true;

        while(ob_get_level() > 0)
        {
            ob_end_clean();
        }

        $output = [$type,$msg];

        if(!empty($data))
        {
            $output[] = $data;
        }

        die('#|#'.json_encode($output,JSON_UNESCAPED_UNICODE).'#|#');
    }

    static function initAjaxDiagnostics($action)
    {
        static $registered = false;

        self::$ajaxResponded = false;
        self::ajaxTrace('request',(string)$action);

        if($registered)
        {
            return;
        }
        $registered = true;

        set_error_handler(function($severity,$message,$file,$line){
            if(!(error_reporting() & $severity))
            {
                return false;
            }

            $at = self::formatTraceFileLocation($file, $line);
            self::ajaxTrace('php_'.$severity, $message.' ('.$at.')');
            if(in_array($severity,[E_USER_ERROR,E_RECOVERABLE_ERROR],true))
            {
                self::displayMsg(0,'PHP: '.$message.' ('.$at.')'.self::formatAjaxTraceForUi());
            }

            return true;
        });

        register_shutdown_function(function(){
            if(self::$ajaxResponded)
            {
                return;
            }

            while(ob_get_level() > 0)
            {
                @ob_end_clean();
            }

            $error = error_get_last();
            $msg = 'اسکریپت بدون پاسخ تمام شد (Fatal، timeout یا memory)';

            if(!empty($error) && in_array($error['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR],true))
            {
                $msg = 'Fatal PHP: '.$error['message'].' ('.self::formatTraceFileLocation($error['file'], $error['line']).')';
            }
            $msg .= self::formatAjaxTraceForUi();
            echo '#|#'.json_encode([0,$msg],JSON_UNESCAPED_UNICODE).'#|#';
        });
    }

    static function formatTraceFileLocation($file, $line)
    {
        $file = (string)$file;
        $line = (int)$line;

        if($file === '')
        {
            return ':'.$line;
        }

        $path = str_replace(['/', '\\'], DS, $file);
        if(is_file($path))
        {
            $resolved = realpath($path);
            if($resolved !== false)
            {
                $path = $resolved;
            }
        }

        return $path.':'.$line;
    }

    static function getAjaxTraceLogPath()
    {
        $path = parent::getTempDirectory();
        self::createFolderIfNotExist($path);
        return rtrim($path,'/\\').DS.'install-ajax-trace.log';
    }

    static function ajaxTrace($step,$detail='')
    {
        $line = date('Y-m-d H:i:s').' | '.$step;
        if($detail !== '' && $detail !== null)
        {
            $line .= ' | '.$detail;
        }
        @file_put_contents(self::getAjaxTraceLogPath(),$line."\n",FILE_APPEND | LOCK_EX);
    }

    static function readAjaxTraceTail($lines=30)
    {
        $file = self::getAjaxTraceLogPath();
        if(!self::existFile($file)) { return ''; }
        $content = self::readFile($file);
        if(empty($content)) { return ''; }
        $rows = explode("\n",trim($content));
        return implode("\n",array_slice($rows,-1 * max(1,(int)$lines)));
    }

    static function formatAjaxTraceForUi()
    {
        $trace = self::readAjaxTraceTail(15);
        if(empty($trace))
        {
            return '';
        }
        return '<!--PA_INSTALL_TRACE-->'.htmlspecialchars($trace,ENT_QUOTES,'UTF-8').'<!--/PA_INSTALL_TRACE-->';
    }

    static function getTempPath()
    {
        $path = parent::getTempDirectory();

        self::createFolderIfNotExist($path);
        self::writeFile($path.DS.'index.html','',false);

        return $path;
    }

    static function getOldTempPath()
    {
        return parent::getOldTempDirectory();
    }

    static function deleteTempPath()
    {
        $tempPath = parent::getTempDirectory();
        if(!empty($tempPath))
        {
            self::deleteFolder($tempPath);
        }

        $oldTempPath = parent::getOldTempDirectory();
        if(!empty($oldTempPath))
        {
            self::deleteFolder($oldTempPath);
        }
    }

    static function deleteOtherFolder()
    {
        self::deleteFolder(self::getPluginPath(['plg_name' => 'payzito_loader']).DS.'other');
    }

    static function getLicenseLearnMessage($type = null)
    {
        if($type === null)
        {
            $payzitoData = self::getPayzitoData();
            $type = $payzitoData['type'] ?? '';
        }

        $label = self::usesBundledLicenseCopy($type)
            ? 'راهنمای قرار دادن فایل لایسنس در ریشه سایت'
            : 'آموزش تولید و استفاده از لایسنس';

        return '<br/><a href="https://payzito.net/docs/installing/create-license" target="_blank"><button class="pa-ins-btn">'.$label.'</button></a>';
    }

    static function mustHandleRequests()
    {
        return isset($_REQUEST['PASetup']);
    }

    static function isInInstallation()
    {
        return !empty($_REQUEST['pa-installation']) && !empty($_REQUEST['pa-package']);
    }

    private static function getTypeText($type)
    {
        if($type == 'pro')
        {
            return 'حرفه‌ای';
        }
        elseif($type == 'biz')
        {
            return 'تجاری';
        }
        elseif($type == 'free')
        {
            return 'رایگان';
        }

        return '###';
    }
}