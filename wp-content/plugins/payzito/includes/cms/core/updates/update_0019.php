<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;
use Payzito\Libraries\Gateway\Gateway;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0019
{
    static function init()
    {
        PAGeneral::deleteFolderIfExist(PAGeneral::getCorePath().DS.'addons'.DS.'gateways'.DS.'smart');

        $smartId = Gateway::smartId();
        if(empty($smartId))
        {
            return [1,''];
        }

        $addonGatewayFile = PAGeneral::getCacheAddonsPath().DS.'gateways'.DS.'smart'.DS.'includes'.DS.'gateway'.DS.'smart.php';
        if(!PAGeneral::existFile($addonGatewayFile))
        {
            Gateway::db()->updateById([
                'deleted' => 1,
                'enabled' => 0,
            ],$smartId);

            Gateway::refreshDefault();
        }
        elseif(Gateway::db()->getColumnById($smartId,'version') == '')
        {
            Gateway::db()->updateById([
                'version' => '1.0.0',
            ],$smartId);
        }

        $params = Gateway::db()->getParamsById($smartId);
        if(!empty($params['logo']) && strpos($params['logo'],'/payzito/includes/addons/gateways/smart') !== false)
        {
            unset($params['logo']);
            Gateway::db()->setParamsById($smartId,$params);
        }

        $usersColumns = PAGeneral::getColumnsOfTable('#___users');
        if(in_array('nationalcode',$usersColumns,true))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___users` MODIFY `nationalcode` varchar(20) NOT NULL DEFAULT ''");
        }

        $transactionsColumns = PAGeneral::getColumnsOfTable('#___transactions');
        if(in_array('user_nationalcode',$transactionsColumns,true))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` MODIFY `user_nationalcode` varchar(20) NOT NULL DEFAULT ''");
        }

        return [1,''];
    }
}