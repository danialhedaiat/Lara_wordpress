<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0009
{
    static function init()
    {
        PAGeneral::deleteFolderIfExist(PAGeneral::getCorePath().DS.'setup');

        PAGeneral::deleteFileIfExist(PAGeneral::getCacheGeneralPath().DS.'cron.payzito');
        PAGeneral::deleteFileIfExist(PAGeneral::getCacheGeneralPath().DS.'cronlogs.payzito');
        PAGeneral::deleteFileIfExist(PAGeneral::getCacheGeneralPath().DS.'gateways.payzito');
        PAGeneral::deleteFileIfExist(PAGeneral::getCacheGeneralPath().DS.'errors.payzito');
        PAGeneral::deleteFileIfExist(PAGeneral::getCacheGeneralPath().DS.'trial.payzito');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'gateway'.DS.'changelog.php');

        return [1,''];
    }
}