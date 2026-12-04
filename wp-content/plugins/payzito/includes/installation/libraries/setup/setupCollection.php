<?php

namespace Payzito\Installation\Setup;

if(defined('JPATH_ROOT'))
{
    require_once dirname(__FILE__).DS.'cms'.DS.'joomla'.DS.'setup.php';
    class SetupParent extends InstallationSetupJoomla{}
}
elseif(defined('ABSPATH'))
{
    require_once dirname(__FILE__).DS.'cms'.DS.'wordpress'.DS.'setup.php';
    class SetupParent extends InstallationSetupWordpress{}
}

class setupCollection extends SetupParent
{
    public static function indexArray($arr,$index='id',$val='')
    {
        if(empty($arr))
        {
            return [];
        }

        $return = [];
        foreach ($arr as $value)
        {
            if(!key_exists($value[$index],$return))
            {
                if(!empty($val) && $val != $value[$index])
                {
                    continue;
                }
                $return[$value[$index]] = $value;
            }

        }

        return $return;
    }

    public static function writeFile($file,$content,$force=true)
    {
        if(!$force && file_exists($file))
        {
            return false;
        }

        if(function_exists('file_put_contents'))
        {
            return file_put_contents($file,$content);
        }

        $handle = fopen($file,"w");
        if(!$handle)
        {
            return false;
        }

        $result = fwrite($handle,$content);
        fclose($handle);
        return $result;
    }

    static function modifyPath($path)
    {
        return rtrim(str_replace('/',DS,$path),DS);
    }

    static function existFolder($folder)
    {
        return is_dir(realpath($folder));
    }

    public static function createFolderIfNotExist($folder)
    {
        return !self::existFolder($folder) ? self::createFolder($folder) : true;
    }

    static function createFolder($path)
    {
        return !self::existFolder($path) ? mkdir($path,0777,true) : true;
    }

    static function folderFiles($path,$filter='.')
    {
        return self::folderFileOrFolders('files',$path,$filter);
    }

    static function folderFolders($path,$filter='.')
    {
        return self::folderFileOrFolders('folders',$path,$filter);
    }

    private static function folderFileOrFolders($type,$path,$filter)
    {
        $path = self::modifyPath($path);

        if(!self::existFolder($path))
        {
            return [];
        }

        $files = [];
        $entries = @scandir($path);
        if($entries === false)
        {
            return [];
        }
        foreach ($entries as $entry)
        {
            if($entry === '.' || $entry === '..')
            {
                continue;
            }
            $file = $path.DS.$entry;
            if((($type == 'folders' && is_dir($file)) || ($type == 'files' && is_file($file))) && preg_match("/$filter/",$file))
            {
                $files[] = self::fileName($file);
            }
        }

        return $files;
    }

    static function fileName($path)
    {
        return basename($path);
    }

    static function copyFolder($src,$dst,$force=true)
    {
        $src = self::modifyPath($src);
        $dst = self::modifyPath($dst);

        if(!self::existFolder($src) || (!$force && self::existFolder($dst)))
        {
            return false;
        }

        self::createFolderIfNotExist($dst);

        $files = self::folderFiles($src);
        foreach (!empty($files) ? $files : [] as $file)
        {
            @copy($src.DS.$file,$dst.DS.$file);
        }

        $folders = self::folderFolders($src);
        foreach (!empty($folders) ? $folders : [] as $folder)
        {
            self::copyFolder($src.DS.$folder,$dst.DS.$folder);
        }

        return true;
    }

    public static function readFile($file)
    {
        if(!self::existFile($file))
        {
            return null;
        }

        if(function_exists('file_get_contents'))
        {
            return file_get_contents($file);
        }

        $handle = fopen($file,"r");
        if(!$handle)
        {
            return false;
        }

        $filesize = filesize($file);
        if($filesize <= 0)
        {
            return false;
        }

        $contents = fread($handle,$filesize);
        fclose($handle);
        return $contents;
    }

    static function existFile($file)
    {
        return file_exists($file) && is_readable($file);
    }

    static function deleteFolder($path)
    {
        $path = self::modifyPath($path);

        if(!self::existFolder($path))
        {
            return true;
        }

        $files = self::folderFiles($path);
        foreach (!empty($files) ? $files : [] as $file)
        {
            self::deleteFile($path.DS.$file);
        }

        $folders = self::folderFolders($path);
        foreach (!empty($folders) ? $folders : [] as $folder)
        {
            self::deleteFolder($path.DS.$folder);
        }

        if(is_dir($path))
        {
            @rmdir($path);
        }

        return true;
    }

    public static function deleteFile($file)
    {
        return unlink($file);
    }

    public static function deleteFileIfExist($file)
    {
        return self::existFile($file) ? self::deleteFile($file) : true;
    }

    static function copyFile($src,$dst,$force=true)
    {
        if(!self::existFile($src))
        {
            return false;
        }
        if(!$force && self::existFile($dst))
        {
            return false;
        }

        self::createFolderIfNotExist(self::fileDirectory($dst));

        return @copy($src,$dst);
    }

    static function fileDirectory($path)
    {
        return dirname($path);
    }

    static function getCms()
    {
        $cms = null;
        if(defined('JPATH_ROOT'))
        {
            $cms = 'joomla';
        }
        elseif(defined('ABSPATH'))
        {
            $cms = 'wordpress';
        }

        return $cms;
    }

    static function getCmsAssetsUri($pathOnly=false)
    {
        return parent::getCoreUri($pathOnly).'cms/'.self::getCms().'/assets/';
    }

    static function getCmsAssetsPath()
    {
        return parent::getCorePath().DS.'cms'.DS.self::getCms().DS.'assets';
    }

    static function addCmsScript($dir)
    {
        if(strpos($dir,'.min.js') !== false)
        {
            $file = self::getCmsAssetsPath().DS.'scripts'.DS.str_replace('/',DS,substr($dir,0,strpos($dir,'?')));
            if(!file_exists($file))
            {
                $dir = str_replace('.min.js','.js',$dir);
            }
        }

        parent::addScript(self::getCmsAssetsUri().'scripts/'.$dir);
    }

    static function addCmsStyle($dir)
    {
        if(strpos($dir,'.min.css') !== false)
        {
            $file = self::getCmsAssetsPath().DS.'styles'.DS.str_replace('/',DS,substr($dir,0,strpos($dir,'?')));
            if(!file_exists($file))
            {
                $dir = str_replace('.min.css','.css',$dir);
            }
        }

        parent::addStyle(self::getCmsAssetsUri().'styles/'.$dir);
    }
}