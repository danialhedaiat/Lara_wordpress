<?php

namespace Payzito\Cms\WordPress\Updates;

use Payzito\Cms\Core\Updates\Update_0016;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_3_13
{
    static function init()
    {
        return Update_0016::init();
    }
}