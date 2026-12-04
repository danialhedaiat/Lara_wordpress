<?php

namespace Payzito\Installation;

class InstallationHelper
{
    static function indexArray($arr,$index='id',$val='')
    {
        if(empty($arr))
        {
            return [];
        }

        $return = [];
        foreach ($arr as $value)
        {
            $key = $value[$index] ?? null;

            if(!key_exists($key,$return))
            {
                if(!empty($val) && $val != $value[$index])
                {
                    continue;
                }

                if(!is_null($key))
                {
                    $return[$key] = $value;
                }
                else
                {
                    $return[] = $value;
                }
            }

        }
        return $return;
    }

    static function importLibrary($libraries=[])
    {
        if(is_string($libraries))
        {
            $libraries = (array)$libraries;
        }

        foreach ($libraries as $library)
        {
            require_once PAYZITO_INSTALLATION_ROOT.DS.'libraries'.DS.str_replace('/',DS,$library).'.php';
        }
    }

    public static function jsonEncode($array)
    {
        if(!is_array($array))
        {
            return [];
        }

        return json_encode($array,JSON_UNESCAPED_UNICODE);
    }

    public static function jsonDecode($string,$assoc=true)
    {
        if(!is_string($string))
        {
            return [];
        }

        $array = json_decode($string,$assoc);
        return (is_array($array) && !empty($array)) ? $array : [];
    }

    public static function installationRoot()
    {
        return PAYZITO_INSTALLATION_ROOT;
    }
}