<?php
declare(strict_types=1);
namespace App\Support;

/**
 * Valores privados del servidor: primero la variable de entorno, luego una línea «clave = valor»
 * del db.md (el mismo archivo de la base de datos, fuera del repositorio y bloqueado por .htaccess).
 */
final class PrivateSetting
{
    public static function get(string $dbMdKey,string $env,?string $file=null):string
    {
        $value=getenv($env);
        if(is_string($value)&&trim($value)!=='')return trim($value);
        $file??=dirname(__DIR__,2).'/db.md';
        if(!is_file($file))return '';
        foreach(preg_split('/\R/',(string)file_get_contents($file)) as $line){
            if(preg_match('/^\s*'.preg_quote($dbMdKey,'/').'\s*=\s*(.*?)\s*$/i',$line,$m))return $m[1];
        }
        return '';
    }
}
