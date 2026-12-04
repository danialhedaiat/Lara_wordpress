<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;
use Payzito\Libraries\Extension\Extension;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0016
{
    static function init()
    {
        if(!PAGeneral::tableExist('#___extension_items'))
        {
            PAGeneral::dbQuery("
                CREATE TABLE IF NOT EXISTS `#___extension_items` (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `extension_id` INT(11) NOT NULL DEFAULT 0,
                  `item_id` INT(11) NOT NULL DEFAULT 0,
                  `params` TEXT DEFAULT NULL,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
            ");
        }

        if(PAGeneral::tableExist('#___extension_items'))
        {
            $extensions = PAGeneral::selectAll("SELECT `id`,`params` FROM `#___extensions` WHERE `name` IN (".PAGeneral::escapeStringArray(Extension::getInternalNames()).")");
            foreach($extensions as $extension)
            {
                $params = !empty($extension['params']) ? PAGeneral::jsonDecode($extension['params']) : [];
                foreach($params as $index => $param)
                {
                    if(!is_array($param))
                    {
                        continue;
                    }

                    $extensionId = $extension['id'];
                    $itemId = $index;

                    if(!PAGeneral::existAtLeastRow('#___extension_items',"`extension_id`='".PAGeneral::escape($extensionId)."' AND `item_id`='".PAGeneral::escape($itemId)."'"))
                    {
                        PAGeneral::insertByArray('#___extension_items',[
                            'extension_id' => $extension['id'],
                            'item_id' => $index,
                            'params' => PAGeneral::jsonEncode($param),
                        ]);
                    }

                    if(PAGeneral::existAtLeastRow('#___extension_items',"`extension_id`='".PAGeneral::escape($extension['id'])."'"))
                    {
                        PAGeneral::updateByArray('#___extensions',['params' => ''],"`id`='".PAGeneral::escape($extension['id'])."'");
                    }
                }
            }
        }


        $transactions = PAGeneral::selectAll("SELECT `id`,`others` FROM `#___transactions` where status='10' AND `others` NOT LIKE '%paid_done%'");
        foreach($transactions as $transaction)
        {
            $others = $transaction['others'];
            $others = PAGeneral::jsonDecode($others);
            $others['paid_done'] = $others['paid_done'] ?? 1;
            PAGeneral::updateByArray('#___transactions',['others' => PAGeneral::jsonEncode($others)],"`id`='".PAGeneral::escape($transaction['id'])."'");
        }


        $transactionsColumns = PAGeneral::getColumnsOfTable('#___transactions');
        if(!in_array('user_birthdate',$transactionsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` ADD `user_birthdate` varchar(10) NOT NULL DEFAULT '' AFTER `user_nationalcode`");
        }


        $usersColumns = PAGeneral::getColumnsOfTable('#___users');
        if(!in_array('birthdate',$usersColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___users` ADD `birthdate` varchar(10) NOT NULL DEFAULT '' AFTER `nationalcode`");
        }

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'transaction.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'gateway.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'addon.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'extension.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'controller.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'route.php');

        // checkup

        if(!PAGeneral::tableExist('#___extension_items'))
        {
            return [0,'مشکلی در ایجاد جدول extension_items رخ داد. '];
        }

        $transactionsColumns = PAGeneral::getColumnsOfTable('#___transactions');
        if(!in_array('user_birthdate',$transactionsColumns))
        {
            return [0,'مشکلی در ایجاد ستون user_birthdate در جدول transactions رخ داد.'];
        }

        $usersColumns = PAGeneral::getColumnsOfTable('#___users');
        if(!in_array('birthdate',$usersColumns))
        {
            return [0,'مشکلی در ایجاد ستون birthdate در جدول users رخ داد.'];
        }

        return [1,''];
    }
}