<?php

namespace Payzito\Cms\WordPress\Updates;

use Payzito\Cms\Core\Updates\Update_0002;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_0_13
{
    static function init()
    {
        return Update_0002::init();
    }
}