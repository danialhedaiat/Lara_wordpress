<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0007
{
    static function init()
    {
        PAGeneral::dbQuery("
            CREATE TABLE IF NOT EXISTS `#___ideposit` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `user_id` int NOT NULL DEFAULT '0',
              `hash` varchar(10) NOT NULL DEFAULT '',
              `gateway` varchar(10) NOT NULL DEFAULT '',
              `data` TEXT DEFAULT NULL,
              `response` TEXT DEFAULT NULL,
              `status` TINYINT(4) NOT NULL DEFAULT 0,
              `created_at` VARCHAR(19) NOT NULL DEFAULT '',
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT 1000;
        ");

        return [1,''];
    }
}