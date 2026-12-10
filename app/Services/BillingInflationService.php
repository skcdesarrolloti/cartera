<?php
declare(strict_types=1);
namespace App\Services;

final class BillingInflationService
{
    public static function defaults(int $baseYear):array
    {
        $out=[];for($year=$baseYear-4;$year<=$baseYear+1;$year++)$out[$year]=['pct'=>null,'kind'=>'assumption','notes'=>''];return $out;
    }
    public static function validate($raw,int $baseYear):array
    {
        $out=self::defaults($baseYear);if(!is_array($raw)||count($raw)>6)throw new \InvalidArgumentException('Referencias de inflación inválidas.');
        foreach($raw as$year=>$row){
            if(!isset($out[$year])||!is_array($row))throw new \InvalidArgumentException('Año de inflación fuera del período.');
            $pct=$row['pct']??null;
            if($pct!==null){if(!is_scalar($pct)||!is_numeric($pct)||!is_finite((float)$pct)||(float)$pct<=-100||(float)$pct>1000)throw new \InvalidArgumentException('Inflación fuera de rango: debe ser mayor que −100 % y hasta 1.000 %.');$pct=(float)$pct;}
            $kind=$row['kind']??'assumption';if(!in_array($kind,['assumption','observed'],true))throw new \InvalidArgumentException('Tipo de referencia de inflación inválido.');
            $notes=$row['notes']??'';if(!is_string($notes)||mb_strlen($notes)>1500)throw new \InvalidArgumentException('Fuente de inflación demasiado extensa.');
            $out[$year]=['pct'=>$pct,'kind'=>$kind,'notes'=>trim($notes)];
        }
        return $out;
    }
    public static function realGrowth(?float $nominal,?float $inflation):?float
    {
        if($nominal===null||$inflation===null||$inflation<=-100)return null;
        return ((1+$nominal/100)/(1+$inflation/100)-1)*100;
    }
}
