<?php

namespace Payzito\Cms\WordPress\Updates;

use Payzito\Cms\Core\Updates\Update_0019;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_4_7
{
    static function init()
    {
        $result = Update_0019::init();
        if(!$result[0])
        {
            return $result;
        }

        return [1,''];
    }
}