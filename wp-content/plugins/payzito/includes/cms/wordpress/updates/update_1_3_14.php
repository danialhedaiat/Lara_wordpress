<?php

namespace Payzito\Cms\WordPress\Updates;

use PAGeneral;
use Payzito\Libraries\Extension\Extension;
use Payzito\Libraries\Gateway\Gateway;
use Payzito\Libraries\Invoice\InvoiceHelper;
use Payzito\Libraries\Transaction\Transaction;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_1_3_14
{
    static function init()
    {
        $duplicateHashes = PAGeneral::selectAll("
            SELECT MD5(`others`) AS `hash`,COUNT(*) AS `count` 
            FROM `#___transactions` 
            WHERE `others` IS NOT NULL AND `others` != '' AND `others` != '{}'
            GROUP BY `hash` HAVING `count` > 5 
            ORDER BY `count` DESC
        ");

        if(!empty($duplicateHashes))
        {
            $extensions = Extension::db()->getRows([
                'columns' => '`id`,`name`',
            ]);
            $extensions = !empty($extensions) ? array_column($extensions,'name','id') : [];

            $gateways = Gateway::db()->getRows([
                'columns' => '`id`,`name`',
            ]);
            $gateways = !empty($gateways) ? array_column($gateways,'name','id') : [];

            $extensionInternalIds = Extension::getInternalIds();

            foreach($duplicateHashes as $duplicateHash)
            {
                $transactions = PAGeneral::selectAll("
                    SELECT `id`,`status`,`extension_id`,`gateway_id`,`others`,`gateway_logs`,`gateway_amount`
                    FROM `#___transactions` 
                    WHERE MD5(`others`) = '".PAGeneral::escape($duplicateHash['hash'])."'
                ");

                foreach($transactions as $transaction)
                {
                    $token = InvoiceHelper::getToken($transaction['id']);
                    $dbOthers = PAGeneral::jsonDecode($transaction['others']);
                    $extensionIsInternal = in_array($transaction['extension_id'],$extensionInternalIds) ? 1 : 0;

                    if(empty($dbOthers['token']) || $dbOthers['token'] != $token)
                    {
                        $others = [
                            'token' => $token,
                            'extension_name' => $extensions[$transaction['extension_id']] ?? '',
                            'extension_is_internal' => $extensionIsInternal,
                            'paeid' => $transaction['id'],
                        ];

                        if(!$extensionIsInternal)
                        {
                            $others['can_pay'] = 0;
                        }

                        if($transaction['status'] == Transaction::STATUS_PAID)
                        {
                            $others['verify_end'] = 1;
                            $others['paid_done'] = 1;

                            if(isset($gateways[$transaction['gateway_id']]) && $gateways[$transaction['gateway_id']] === 'snapppay')
                            {
                                if(preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i',$transaction['gateway_logs'],$m))
                                {
                                    $others['snapppay_payment_token'] = $m[0];
                                    $others['snapppay_payment_amount'] = $transaction['gateway_amount'];
                                }
                            }
                        }

                        PAGeneral::updateByArray('#___transactions',['others' => PAGeneral::jsonEncode($others)],"`id`='".PAGeneral::escape($transaction['id'])."'");
                    }
                }
            }
        }

        return [1,''];
    }
}