<?php

namespace Payzito\Cms\WordPress\Updates;

use Payzito\Cms\Core\Updates\Update_0005;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_1_6
{
    static function init()
    {
        return Update_0005::init();
    }
}