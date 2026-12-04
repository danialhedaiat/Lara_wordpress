<?php

namespace Payzito\Installation\Setup;

interface SetupInterface
{
    /* Assets */
    static function addScript($dir);
    static function addScriptDeclaration($content);
    static function addStyle($dir);

    /* Path */
    static function getPluginPath($data);
    static function getBasePath();
    static function getRootPath();
    static function getCorePath();
    static function getPackagesPath();
    static function getMediaPath();

    /* Uri */
    static function getAdminUri($pathOnly=false);
    static function getRootUri($pathOnly=false);
    static function getMediaUri($pathOnly=false);
    static function getCoreUri($pathOnly=false);
    static function getBackendUrl($src);

    /* Session */
    static function setSession($name,$value);
    static function getSession($name);
    static function clearSession($name);

    /* Db */
    static function dbQuery($query);
    static function tableExist($table);
    static function existAtLeastRow($table,$where='');
    static function getCountOfTable($table,$where='');

    /* Others */
    static function getSampleAction();
    static function getDomain();
    static function isLocalHost();
    static function isValidCmsVersion();
    static function getLicenseFilename($type);
    static function getUnzipDirectory();
    static function getTempDirectory();
    static function getCmsText();
    static function getCmsSupportedVersions();
    static function getPhpSupportedVersions();
    static function isValidPhpVersion();
    static function getOldTempDirectory();
    static function checkReadyToUpdate();
    static function isInPayzito();
    static function preloadingPayzito();
    static function generalHook();
    static function handleRequests();
    static function getUpdatesFile();
    static function getRequestAjaxUrl($package,$process);
    static function displaySetupView($html);
    static function redirectToInstallation();
    static function reinstallLink($package,$process);
    static function getInstallationCssUrl();
    static function getInstallationJsUrl();
    static function noCacheHeaders();
}