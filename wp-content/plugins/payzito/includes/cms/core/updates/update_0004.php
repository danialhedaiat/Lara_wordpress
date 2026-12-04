<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0004
{
    static function init()
    {
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'controllers'.DS.'user'.DS.'myTransactions.php');

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'fields'.DS.'configs'.DS.'global'.DS.'invoice.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'fields'.DS.'configs'.DS.'global'.DS.'transaction.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'fields'.DS.'configs'.DS.'global'.DS.'advance.php');

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'assets'.DS.'scripts'.DS.'jq'.DS.'bnoconflict.jq.min.js');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'assets'.DS.'scripts'.DS.'jq'.DS.'fnoconflict.jq.min.js');

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'managewallet'.DS.'includes'.DS.'language'.DS.'managewallet_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'managewallet'.DS.'includes'.DS.'language'.DS.'managewallet_common_fa-IR.ini');

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'payment'.DS.'includes'.DS.'language'.DS.'payment_backend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'payment'.DS.'includes'.DS.'language'.DS.'payment_backend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'payment'.DS.'includes'.DS.'language'.DS.'payment_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'payment'.DS.'includes'.DS.'language'.DS.'payment_common_fa-IR.ini');

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'sales'.DS.'includes'.DS.'language'.DS.'sales_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'sales'.DS.'includes'.DS.'language'.DS.'sales_common_fa-IR.ini');

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'tracking'.DS.'includes'.DS.'language'.DS.'tracking_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'extensions'.DS.'tracking'.DS.'includes'.DS.'language'.DS.'tracking_common_fa-IR.ini');

        $discountColumns = PAGeneral::getColumnsOfTable('#___discounts');
        if(in_array('specific_titles',$discountColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___discounts` CHANGE `specific_titles` `specific_titles` TEXT DEFAULT NULL");
        }

        $extensionsColumns = PAGeneral::getColumnsOfTable('#___extensions');
        if(in_array('params',$extensionsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___extensions` CHANGE `params` `params` TEXT DEFAULT NULL");
        }

        $gatewaysColumns = PAGeneral::getColumnsOfTable('#___gateways');
        if(in_array('params',$gatewaysColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___gateways` CHANGE `params` `params` TEXT DEFAULT NULL");
        }

        $keywordsColumns = PAGeneral::getColumnsOfTable('#___keywords');
        if(in_array('translate_fa_ir',$keywordsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___keywords` CHANGE `translate_fa_ir` `translate_fa_ir` TEXT DEFAULT NULL");
        }
        if(in_array('translate_fa_ir_default',$keywordsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___keywords` CHANGE `translate_fa_ir_default` `translate_fa_ir_default` TEXT DEFAULT NULL");
        }
        if(in_array('translate_en_gb',$keywordsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___keywords` CHANGE `translate_en_gb` `translate_en_gb` TEXT DEFAULT NULL");
        }
        if(in_array('translate_en_gb_default',$keywordsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___keywords` CHANGE `translate_en_gb_default` `translate_en_gb_default` TEXT DEFAULT NULL");
        }

        $messagesColumns = PAGeneral::getColumnsOfTable('#___messages');
        if(in_array('content',$messagesColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___messages` CHANGE `content` `content` TEXT DEFAULT NULL");
        }

        $notifyColumns = PAGeneral::getColumnsOfTable('#___notify');
        if(in_array('data',$notifyColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___notify` CHANGE `data` `data` TEXT DEFAULT NULL");
        }

        $settingColumns = PAGeneral::getColumnsOfTable('#___setting');
        if(in_array('value',$settingColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___setting` CHANGE `value` `value` MEDIUMTEXT DEFAULT NULL");
        }

        $transactionsColumns = PAGeneral::getColumnsOfTable('#___transactions');
        if(in_array('description',$transactionsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` CHANGE `description` `description` TEXT DEFAULT NULL");
        }
        if(in_array('log',$transactionsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` CHANGE `log` `log` TEXT DEFAULT NULL");
        }
        if(in_array('factor',$transactionsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` CHANGE `factor` `factor` TEXT DEFAULT NULL");
        }
        if(in_array('others',$transactionsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` CHANGE `others` `others` TEXT DEFAULT NULL");
        }
        if(in_array('gateway_logs',$transactionsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` CHANGE `gateway_logs` `gateway_logs` TEXT DEFAULT NULL");
        }

        $usersColumns = PAGeneral::getColumnsOfTable('#___users');
        if(in_array('log',$usersColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___users` CHANGE `log` `log` TEXT DEFAULT NULL");
        }

        return [1,''];
    }
}