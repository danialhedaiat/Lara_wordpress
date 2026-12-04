<?php

namespace Payzito\Cms\WordPress\Updates;

use Payzito\Cms\Core\Updates\Update_0015;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_3_10
{
    static function init()
    {
        return Update_0015::init();
    }
}