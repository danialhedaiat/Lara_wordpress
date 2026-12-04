<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0006
{
    static function init()
    {
        PAGeneral::dbQuery("
            CREATE TABLE IF NOT EXISTS `#___psw_logs` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `api` varchar(16) DEFAULT NULL,
              `hash` varchar(16) DEFAULT NULL,
              `validate` varchar(7) NOT NULL,
              `amount` bigint(20) DEFAULT 0,
              `type` tinyint(4) NOT NULL DEFAULT 0,
              `params` varchar(255) DEFAULT NULL,
              `reported` tinyint(4) NOT NULL DEFAULT 0,
              `created_at` varchar(20) DEFAULT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
        ");

        return [1,''];
    }
}