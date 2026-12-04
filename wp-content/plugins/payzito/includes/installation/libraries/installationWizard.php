<?php

namespace Payzito\Installation;

use Payzito\Installation\Setup\SetupBase;

class InstallationWizard
{
    static $run;

    private function __construct()
    {
        $setup = new SetupBase();
        $setup->init();
    }

    static function run()
    {
        if(!self::$run)
        {
            self::$run = new self;
        }
    }
}