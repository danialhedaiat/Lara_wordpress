<?php

namespace Payzito\Installation;

class InstallationLanguage
{
    private static $translates = [];

    static function load($lang=null)
    {
        InstallationHelper::importLibrary(['installationFile']);

        $lang = !is_null($lang) ? $lang : self::getLanguage();
        $files = [
            'payzito_installation_'.$lang.'.ini'
        ];

        foreach($files as $filename)
        {
            $file = InstallationHelper::installationRoot().DS.'languages'.DS.$filename;
            if(InstallationFile::exist($file))
            {
                $content = InstallationFile::read($file);
                $translates = !empty($content) ? parse_ini_string($content) : '';

                if(!empty($translates))
                {
                    self::$translates = array_merge(self::$translates,$translates);
                }
            }
        }
    }

    static function _($keyword,$params=[])
    {
        $translate = self::$translates[$keyword] ?? '';
        $translate = str_replace(array_keys($params),array_values($params),$translate);
        return $translate;
    }

    static function getLanguage()
    {
        return 'fa-IR';
    }
}