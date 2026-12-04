<?php

use Payzito\Installation\InstallationWizard;

defined('DS') OR define('DS',DIRECTORY_SEPARATOR);

if(!empty($GLOBALS['payzitoLibrariesIncluded']))
{
    return;
}

if(!isset($GLOBALS['notCheckPayzitoReady']))
{
    $installationRoot = realpath(dirname(__FILE__).DS.'/../'.DS.'installation');
    $readyFile = $installationRoot.DS.'ready.payzito';

    if(!file_exists($readyFile))
    {
        require_once $installationRoot.DS.'installation.php';
        InstallationWizard::run();
        return;
    }
}

$GLOBALS['payzitoLibrariesIncluded'] = true;

require_once dirname(__FILE__).DS.'licenseManager.php';

$license = PALicenseManager::create();
if(!$license || !$license->isValid())
{
    return;
}

require_once dirname(__FILE__).DS.'init.php';