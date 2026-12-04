<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0015
{
    static function init()
    {
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'fields'.DS.'configs'.DS.'global'.DS.'email.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'fields'.DS.'configs'.DS.'global'.DS.'sms.php');

        return [1,''];
    }
}