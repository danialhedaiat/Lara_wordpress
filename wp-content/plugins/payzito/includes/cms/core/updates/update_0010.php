<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;
use Payzito\Libraries\Config\Config;
use Payzito\Libraries\Extension\Extension;
use Payzito\Libraries\Setting\Setting;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0010
{
    static function init()
    {
        if(PAGeneral::tableExist('#___messages'))
        {
            $messages = PAGeneral::selectAll("SELECT * FROM `#___messages`");

            if(!empty($messages))
            {
                $messages = PAGeneral::indexArray($messages);

                foreach($messages as $key => $message)
                {
                    $messages[$key]['content'] = base64_encode($message['content']);
                }

                Config::file('serverMessages')
                    ->json()
                    ->data($messages)
                    ->store()
                ;
            }

            PAGeneral::dbQuery("DROP TABLE IF EXISTS `#___messages`");
        }

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'message.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'sms.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'libraries'.DS.'notify.php');

        PAGeneral::updateByArray('#___setting',['value' => 'payzitosms'],"`name`='sms_panel' AND `value`='payzito_sms'");


        $transactionsColumns = PAGeneral::getColumnsOfTable('#___transactions');
        if(!in_array('user_nationalcode',$transactionsColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` ADD `user_nationalcode` varchar(10) DEFAULT '' AFTER `user_address`");
        }

        $usersColumns = PAGeneral::getColumnsOfTable('#___users');
        if(!in_array('nationalcode',$usersColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___users` ADD `nationalcode` varchar(10) DEFAULT '' AFTER `address`");
        }


        $extensions = Extension::db()->getRows([
            'columns' => '`id`,`name`,`params`',
            'where' => "`name` NOT IN (".PAGeneral::escapeStringArray(Extension::getInternalNames()).")",
            'render' => true,
        ]);

        if(!empty($extensions))
        {
            $settings = Setting::db()->getRows();

            $settingItems = array_column($settings,'value','name');

            foreach ($extensions as $extension)
            {
                $params = $extension['params'] ?? [];

                $dontChangeParams = [];

                $items = [
                    [
                        'childs' => ['transaction_info_items'],
                        'parent' => ['display_transaction_info','display_invoice_page'],
                    ],
                    [
                        'childs' => ['user_info_items','email_request','phone_request','phone_validation','name_request','address_request','nationalcode_request','nationalcode_validation'],
                        'parent' => ['display_user_info','display_invoice_page'],
                    ],
                    [
                        'childs' => ['rules_type'],
                        'parent' => ['rules_status','display_invoice_page'],
                    ],
                    [
                        'childs' => ['default_gateway'],
                        'parent' => ['display_gateways','display_invoice_page'],
                    ],
                    [
                        'childs' => ['after_paid_popup_html'],
                        'parent' => ['after_paid_page_has_popup'],
                    ],
                    [
                        'childs' => ['after_unpaid_popup_html'],
                        'parent' => ['after_unpaid_page_has_popup'],
                    ],
                    [
                        'childs' => ['invoice_item_positions','display_transaction_info','display_user_info','show_factor_button','rules_status','display_amount_details','display_gateways'],
                        'parent' => ['display_invoice_page'],
                    ],
                    [
                        'childs' => ['login_request','display_invoice_page','after_unpaid_page','after_paid_page_has_popup','after_unpaid_page_has_popup'],
                        'parent' => [],
                    ]
                ];

                foreach ($items as $item)
                {
                    foreach ($item['childs'] as $child)
                    {
                        if(in_array($child,$dontChangeParams))
                        {
                            continue;
                        }

                        if(isset($params[$child]))
                        {
                            if(isset($settingItems[$child]) && $settingItems[$child] == $params[$child])
                            {
                                unset($params[$child]);
                            }
                            else
                            {
                                if(!empty($item['parent']))
                                {
                                    $dontChangeParams = array_unique(array_merge($dontChangeParams,$item['parent']));
                                }
                            }
                        }
                    }
                }

                Extension::db()->updateById([
                    'params' => PAGeneral::jsonEncode($params),
                ],$extension['id']);
            }
        }

        return [1,''];
    }
}