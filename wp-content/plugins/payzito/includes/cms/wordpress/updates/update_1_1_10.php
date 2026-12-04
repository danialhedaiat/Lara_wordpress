<?php

namespace Payzito\Cms\WordPress\Updates;

use Payzito\Cms\Core\Updates\Update_0006;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_1_10
{
    static function init()
    {
        return Update_0006::init();
    }
}