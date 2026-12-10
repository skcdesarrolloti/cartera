<?php
declare(strict_types=1);
namespace App\Services;

final class BusinessMirrorBridgeService
{
    /** Solo comprueba la presencia del conector; no envía sesión ni consulta contratos. */
    public static function available(?callable $probe=null): bool
    {
        if($probe!==null)return $probe()===405;
        if(!function_exists('curl_init'))return false;
        $curl=curl_init('https://sucasainmobiliaria.com.co/control-servicios-inmobiliarios/public/financial-mirror.php');
        curl_setopt_array($curl,[CURLOPT_NOBODY=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>4]);
        $ok=curl_exec($curl)!==false;$code=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);
        return $ok&&$code===405;
    }
}
