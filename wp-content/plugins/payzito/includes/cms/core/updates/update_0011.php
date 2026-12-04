<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;
use Payzito\Libraries\Setting\Setting;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0011
{
    static function init()
    {
        $notifyColumns = PAGeneral::getColumnsOfTable('#___notify');
        if(!in_array('log',$notifyColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___notify` ADD `log` TEXT DEFAULT NULL");
        }

        $adminPhone = Setting::getOne('admin_phone','');
        $pswStatus = Setting::getOne('psw_status',0);
        $pswAlarmPhone = Setting::getOne('psw_alarm_phone','');

        if(!empty($pswStatus) && empty($pswAlarmPhone) && !empty($adminPhone))
        {
            Setting::setOne('psw_alarm_phone',$adminPhone);
        }

        return [1,''];
    }
}