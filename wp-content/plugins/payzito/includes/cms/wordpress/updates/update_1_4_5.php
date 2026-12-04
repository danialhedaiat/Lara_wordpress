<?php

namespace Payzito\Cms\WordPress\Updates;

use Payzito\Cms\Core\Updates\Update_0017;
use Payzito\Cms\Core\Updates\Update_0018;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_4_5
{
    static function init()
    {
        $update = Update_0017::init();
        if(!$update[0])
        {
            return $update;
        }

        $update = Update_0018::init();
        if(!$update[0])
        {
            return $update;
        }

        return [1,''];
    }
}