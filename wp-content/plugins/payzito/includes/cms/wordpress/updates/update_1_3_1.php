<?php

namespace Payzito\Cms\WordPress\Updates;

use Payzito\Cms\Core\Updates\Update_0013;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_3_1
{
    static function init()
    {
        return Update_0013::init();
    }
}