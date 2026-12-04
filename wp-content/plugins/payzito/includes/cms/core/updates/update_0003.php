<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;
use Payzito\Libraries\Extension\Extension;
use Payzito\Libraries\Gateway\Gateway;
use Payzito\Libraries\Invoice\Invoice;
use Payzito\Libraries\Transaction\Transaction;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0003
{
    static function init()
    {
        $transactionColumns = PAGeneral::getColumnsOfTable('#___transactions');
        if(!in_array('gateway_logs',$transactionColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` ADD `gateway_logs` text NOT NULL DEFAULT ''");
        }
        if(in_array('details',$transactionColumns))
        {
            PAGeneral::dbQuery("ALTER TABLE `#___transactions` CHANGE `details` `factor` text NOT NULL DEFAULT ''");
        }

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'controllers'.DS.'user'.DS.'notify.php');

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'gateways'.DS.'indirect.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'gateways'.DS.'smart.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'gateways'.DS.'test.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'gateways'.DS.'wallet.php');

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'indirect_backend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'indirect_backend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'indirect_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'indirect_common_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'indirect_frontend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'indirect_frontend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'managewallet_backend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'managewallet_backend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'managewallet_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'managewallet_common_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'managewallet_frontend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'managewallet_frontend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'payment_backend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'payment_backend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'payment_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'payment_common_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'sales_backend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'sales_backend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'sales_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'sales_common_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'sales_frontend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'sales_frontend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'smart_backend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'smart_backend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'smart_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'smart_common_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'smart_frontend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'smart_frontend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'test_backend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'test_backend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'test_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'test_common_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'test_frontend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'test_frontend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'tracking_backend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'tracking_backend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'wallet_backend_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'wallet_backend_fa-IR.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'wallet_common_en-GB.ini');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'languages'.DS.'wallet_common_fa-IR.ini');

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'changelog.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'coupon_histories.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'factor.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'factor_print_button.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'factor_product_html.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'factor_products.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'factors.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'field.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'free_limit.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'gateway.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'info_box.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'invoice.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'logs.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'menu.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'message.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'mytransaction_wallet_actions.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'panel_menu.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'panel_view.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'popup_invoice.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'search_fields.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'server_fonts.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'subscribe.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'tag_button.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'tag_mp_select.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'transactions.php');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'update_msg.php');

        PAGeneral::deleteFolderIfExist(PAGeneral::coreBasePath().DS.'fields'.DS.'gateways');
        PAGeneral::deleteFolderIfExist(PAGeneral::coreBasePath().DS.'fields'.DS.'modules');
        PAGeneral::deleteFolderIfExist(PAGeneral::coreBasePath().DS.'gateways');


        $plugins = array_merge(Gateway::getExternalNames(),Extension::getExternalNames());

        foreach ($plugins as $plugin)
        {
            PAGeneral::deleteFolderIfExist(PAGeneral::getWpContentPath().DS.'plugins'.DS.'payzito_'.$plugin);
        }

        $transactionDb = Transaction::db();
        $transactions = $transactionDb->getRowIds([
            'where' => "`status`='".$transactionDb->escape(Transaction::STATUS_PAID)."' AND `coupon_amount`>0 AND `others` NOT LIKE '%coupon_done%'",
        ]);

        foreach($transactions as $transactionId)
        {
            $invoiceHandler = Invoice::handler($transactionId);
            $invoiceHandler->coupon()->modifySuspendedCoupons();
        }

        return [1,''];
    }
}