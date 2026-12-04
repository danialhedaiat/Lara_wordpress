<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0008
{
    static function init()
    {
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'controllers'.DS.'user'.DS.'smartGateway.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'controllers'.DS.'user'.DS.'testGateway.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'controllers'.DS.'user'.DS.'indirectGateway.php');

        PAGeneral::deleteFolderIfExist(PAGeneral::getCorePath().DS.'views'.DS.'gateways');

        return [1,''];
    }
}