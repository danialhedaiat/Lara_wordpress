<?php

namespace Payzito\Cms\Core\Updates;

use PAGeneral;

defined('PA_EXEC') OR die('Payzito Restricted Access');

class Update_0013
{
    static function init()
    {
        $libraryBase = PAGeneral::getCorePath().DS.'libraries';
        $libraryFolders = ['config','curl','event','gateway','ideposit','message','notify','sms','soap','template'];
        $libraryFoldersList = PAGeneral::folderFolders($libraryBase);

        foreach($libraryFolders as $folder)
        {
            if(in_array($folder,$libraryFoldersList) && in_array(ucfirst($folder),$libraryFoldersList))
            {
                PAGeneral::deleteFolderIfExist($libraryBase.DS.$folder);
            }
        }

        PAGeneral::deleteFolderIfExist($libraryBase.DS.'response');
        PAGeneral::deleteFolderIfExist($libraryBase.DS.'sms'.DS.'entry');
        PAGeneral::deleteFolderIfExist($libraryBase.DS.'sms'.DS.'model');

        PAGeneral::deleteFileIfExist($libraryBase.DS.'config'.DS.'file.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'gateway'.DS.'collection.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'gateway'.DS.'error.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'gateway'.DS.'helper.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'gateway'.DS.'loader.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'gateway'.DS.'parent.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'gateway'.DS.'response.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'notify'.DS.'notifyChild.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'sms'.DS.'smsInvoice.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'template'.DS.'patterns'.DS.'adminNotify.php');

        PAGeneral::deleteFileIfExist($libraryBase.DS.'app.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'coupon.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'couponApply.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'couponUsage.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'cron.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'discount.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'email.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'error.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'factor.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'helper.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'invoice.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'jdate.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'language.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'log.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'setting.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'tag.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'user.php');
        PAGeneral::deleteFileIfExist($libraryBase.DS.'view.php');

        return [1,''];
    }
}