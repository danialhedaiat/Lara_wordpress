<?php

namespace Payzito\Cms\WordPress\Updates;

use Payzito\Cms\Core\Updates\Update_0008;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_1_18
{
    static function init()
    {
        return Update_0008::init();
    }
}