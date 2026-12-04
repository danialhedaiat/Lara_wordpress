<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;
use Payzito\Libraries\Gateway\Gateway;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0005
{
    static function init()
    {
        PAGeneral::dbQuery("ALTER TABLE `#___coupons_apply` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___coupons_usage` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___discounts` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___extensions` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___keywords` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___messages` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___notify` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___gateways` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___setting` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___transactions` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___users` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        PAGeneral::dbQuery("ALTER TABLE `#___users_coupon` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        PAGeneral::dbQuery("
            ALTER TABLE `#___coupons_apply` 
            MODIFY `min_amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `max_amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `amount_unit` BIGINT(20) NOT NULL DEFAULT 0
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___coupons_usage` 
            MODIFY `min_amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `max_amount` BIGINT(20) NOT NULL DEFAULT 0
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___discounts` 
            MODIFY `title` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `code` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `start_date` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `end_date` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `allow_extension_ids` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `allow_gateway_ids` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `access_level` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `specific_titles` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `deal` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `min_amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `max_amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `ceiling_amount` BIGINT(20) NOT NULL DEFAULT 0
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___extensions`
            MODIFY `name` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `plg_name` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `params` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `website` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `extras` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `plg_id` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `factor_columns` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `reference_url` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `version` VARCHAR(11) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___gateways`
            MODIFY `name` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `plg_name` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `params` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `website` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `extras` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `plg_id` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `version` VARCHAR(11) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___keywords`
            MODIFY `keyword` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `translate_fa_ir` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `translate_fa_ir_default` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `translate_en_gb` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `translate_en_gb_default` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___messages`
            MODIFY `title` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `content` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `created_date` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___notify`
            MODIFY `type` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `data` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `reserve_date` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___setting`
            MODIFY `name` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `convert` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___transactions`
            MODIFY `code` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `user_name` VARCHAR(400) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `user_username` VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `user_phone` VARCHAR(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `user_email` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `user_address` VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `modified_date` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `reserve_date` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `paid_date` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `ref_number` VARCHAR(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `trans_id` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `description` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `log` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `coupon_suspended_ids` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `discount_title` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `discount_code` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `sent_id` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `factor` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `others` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `gateway_logs` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `total_amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `coupon_amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `discount_deal` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `discount_amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `discount_ceiling` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `wallet_amount` BIGINT(20) NOT NULL DEFAULT 0,
            MODIFY `gateway_amount` BIGINT(20) NOT NULL DEFAULT 0
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___users`
            MODIFY `name` VARCHAR(400) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `email` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `phone` VARCHAR(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `address` VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `users_name` VARCHAR(400) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `users_username` VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `users_email` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `log` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `cost` BIGINT(20) NOT NULL DEFAULT 0
        ");

        PAGeneral::dbQuery("
            ALTER TABLE `#___users_coupon`
            MODIFY `add_date` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            MODIFY `expire_date` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        PAGeneral::update("UPDATE `#___gateways` SET `use_in_smart`='0' WHERE `name` IN (".PAGeneral::escapeStringArray(Gateway::getInternalNames()).")");

        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'assets'.DS.'styles'.DS.'solar-calendar'.DS.'bootstrap.min.css');
        PAGeneral::deleteFileIfExist(PAGeneral::getCorePath().DS.'views'.DS.'admin'.DS.'configuration'.DS.'log.php');

        return [1,''];
    }
}