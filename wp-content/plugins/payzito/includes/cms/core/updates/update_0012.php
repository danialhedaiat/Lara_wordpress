<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0012
{
    static function init()
    {
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'curl'.DS.'driver.php');

        $discountColumns = PAGeneral::getColumnsOfTable('#___discounts');
        if(in_array('deal',$discountColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___discounts` CHANGE `deal` `deal` DECIMAL(16,3) DEFAULT 0");
        }
        if(in_array('ceiling_amount',$discountColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___discounts` CHANGE `ceiling_amount` `ceiling_amount` DECIMAL(16,3) DEFAULT 0");
        }

        $transactionColumns = PAGeneral::getColumnsOfTable('#___transactions');
        if(in_array('validate',$transactionColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` DROP `validate`");
        }

        if(PAGeneral::tableExist('#___setting'))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___setting` CHANGE `name` `name` VARCHAR(50) DEFAULT '', CHANGE `convert` `convert` VARCHAR(15) DEFAULT ''");
        }

        return [1,''];
    }
}