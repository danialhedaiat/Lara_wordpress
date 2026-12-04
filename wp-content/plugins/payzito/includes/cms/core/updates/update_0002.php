<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0002
{
    static function init()
    {
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'controllers'.DS.'user'.DS.'request.php');

        return [1,''];
    }
}