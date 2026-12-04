<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;
use Payzito\Libraries\Extension\Extension;
use Payzito\Libraries\Invoice\InvoiceHelper;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0014
{
    static function init()
    {
        $transactionColumns = PAGeneral::getColumnsOfTable('#___transactions');
        if(!in_array('sign',$transactionColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` ADD `sign` varchar(12) DEFAULT '' AFTER `id`");
        }

        $transactions = PAGeneral::selectAll("SELECT `id`,`sign`,`reserve_date` FROM `#___transactions` WHERE `sign`='' ORDER BY `id` DESC");
        self::updateTransactionSign($transactions);

        $noUniqueData = PAGeneral::selectAll("
            SELECT `id`,`sign`,`reserve_date`
            FROM `#___transactions` 
            WHERE `sign` IN ( 
                SELECT `sign` 
                FROM #___transactions 
                GROUP BY `sign` HAVING COUNT(*) > 1 
            ) ORDER BY `sign`,`id`
        ");
        self::updateTransactionSign($noUniqueData);


        $uniqueData = PAGeneral::selectOne("SHOW INDEX FROM `#___transactions` WHERE Column_name='sign' AND Non_unique=0");
        if(empty($uniqueData))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` ADD UNIQUE KEY `uniq_sign` (`sign`)");
        }

        PAGeneral::update("UPDATE `#___transactions` SET `trans_id`=`code` WHERE `extension_id` IN(".PAGeneral::escapeIntArray(Extension::getInternalIds()).")");

        // checkup

        $transactionColumns = PAGeneral::getColumnsOfTable('#___transactions');
        if(!in_array('sign',$transactionColumns))
        {
            return [0,'مشکلی در ایجاد ستون sign در جدول transactions رخ داد.'];
        }

        return [1,''];
    }

    private static function updateTransactionSign($transactions)
    {
        if(!empty($transactions))
        {
            foreach($transactions as $transaction)
            {
                $date = substr($transaction['reserve_date'],5,2).substr($transaction['reserve_date'],8,2);
                $date = strlen($date) == 4 ? $date : '0000';

                $sign = InvoiceHelper::createSign($date);

                PAGeneral::update("UPDATE `#___transactions` SET `sign`='".PAGeneral::escape($sign)."' WHERE `id`='".PAGeneral::escape($transaction['id'])."'");
            }
        }
    }
}