<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0001
{
    static function init()
    {
        $gatewayColumns = PAGeneral::getColumnsOfTable('#___gateways');
        if(!in_array('use_in_smart',$gatewayColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___gateways` ADD `use_in_smart` TINYINT(4) NOT NULL DEFAULT '1'");
        }

        PAGeneral::update("UPDATE `#___gateways` SET `use_in_smart`='0' WHERE `name` IN ('test','indirect','smart','wallet')");

        // checkup

        $gatewayColumns = PAGeneral::getColumnsOfTable('#___gateways');
        if(!in_array('use_in_smart',$gatewayColumns))
        {
            return [0,'مشکلی در ایجاد ستون use_in_smart در جدول gateways رخ داد.'];
        }

        return [1,''];
    }
}