<?php

namespace Payzito\Installation;

class InstallationFile
{
    static function exist($file)
    {
        return file_exists($file);
    }

    static function read($file)
    {
        if(self::exist($file))
        {
            if($handle = fopen($file,"r"))
            {
                $filesize = filesize($file);
                if($filesize <= 0)
                {
                    fclose($handle);
                    return '';
                }
                $content = fread($handle,$filesize);
                fclose($handle);
                return $content;
            }
        }

        return '';
    }

    static function basename($path)
    {
        return basename($path);
    }
}