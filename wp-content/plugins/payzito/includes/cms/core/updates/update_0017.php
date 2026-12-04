<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;
use Payzito\Libraries\Setting\Setting;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0017
{
    static function init()
    {
        $display = Setting::getOne('admin_transactions_display_columns',[]);
        $export = Setting::getOne('admin_transactions_export_columns',[]);
        $detail = Setting::getOne('admin_transactions_detail_columns',[]);

        if(empty($detail) && self::isOldFormat($display))
        {
            self::saveColumns('admin_transactions_detail_columns',$display[1] ?? []);
        }
        else
        {
            self::saveColumns('admin_transactions_detail_columns',self::flatColumns($detail));
        }

        self::saveColumns('admin_transactions_display_columns',self::flatColumns($display));
        self::saveColumns('admin_transactions_export_columns',self::flatColumns($export));

        return [1,''];
    }

    private static function isOldFormat($columns)
    {
        return is_array($columns) && isset($columns[0]) && is_array($columns[0]);
    }

    private static function flatColumns($columns)
    {
        if(!is_array($columns) || empty($columns))
        {
            return [];
        }

        if(self::isOldFormat($columns))
        {
            return array_values($columns[0]);
        }

        return array_values($columns);
    }

    private static function saveColumns($name,$columns)
    {
        Setting::setOne($name,PAGeneral::jsonEncode(array_values(is_array($columns) ? $columns : [])),'json');
    }
}
