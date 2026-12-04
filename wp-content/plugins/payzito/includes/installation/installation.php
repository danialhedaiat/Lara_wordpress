<?php

namespace Payzito\Installation;

defined('DS') || define('DS',DIRECTORY_SEPARATOR);
defined('PAYZITO_INSTALLATION_ROOT') || define('PAYZITO_INSTALLATION_ROOT',dirname(__FILE__));

require_once PAYZITO_INSTALLATION_ROOT.DS.'libraries'.DS.'installationHelper.php';
require_once PAYZITO_INSTALLATION_ROOT.DS.'libraries'.DS.'installationLanguage.php';

require_once PAYZITO_INSTALLATION_ROOT.DS.'libraries'.DS.'setup'.DS.'setupInterface.php';
require_once PAYZITO_INSTALLATION_ROOT.DS.'libraries'.DS.'setup'.DS.'setupCollection.php';
require_once PAYZITO_INSTALLATION_ROOT.DS.'libraries'.DS.'setup'.DS.'setupBase.php';

InstallationLanguage::load();

require_once PAYZITO_INSTALLATION_ROOT.DS.'libraries'.DS.'installationWizard.php';