<?php

namespace Payzito\Cms\Core\Updates;

use Payzito\Libraries\Extension\Extension;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0018
{
    static function init()
    {
        if(!Extension::existName(Extension::PAY_API_NAME))
        {
            Extension::db()->insert([
                'name' => Extension::PAY_API_NAME,
                'plg_name' => 'payzito_api',
                'params' => '',
                'enabled' => 1,
                'website' => 'https://payzito.net',
                'extras' => '',
                'type' => 0,
                'plg_id' => '0',
                'factor_columns' => '',
                'reference_url' => '',
                'version' => '',
                'deleted' => 0,
            ]);
        }

        return [1,''];
    }
}