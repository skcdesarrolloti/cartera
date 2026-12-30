<?php
declare(strict_types=1);
namespace App\Services;

final class SocialGoals454
{
    public const FIELDS=['contacts'=>'Contactos únicos','listings'=>'Captaciones exclusivas','conversion'=>'Conversión (%)','quality'=>'Primer medio identificado (%)'];
    private const PILOT=[
        'arriendo'=>['Instagram'=>[12,2,10,95],'Facebook'=>[12,2,10,95],'YouTube'=>[6,1,5,95],'TikTok'=>[4,0,5,95]],
        'venta'=>['Instagram'=>[8,2,5,95],'Facebook'=>[4,1,5,95],'YouTube'=>[4,1,3,95],'TikTok'=>[2,0,3,95]],
    ];

    public static function values(int $year,string $line,?array $input=null):array
    {
        if($year<2027||!isset(self::PILOT[$line]))throw new \InvalidArgumentException();
        $rows=[];
        foreach(self::PILOT[$line] as $network=>$pilot){
            foreach(array_keys(self::FIELDS) as $i=>$field){
                if($input===null){
                    $rows[$network][$field]=$year===2027?$pilot[$i]:null;
                    continue;
                }
                $v=$input[$network][$field]??null;
                if(!is_scalar($v)||!preg_match($i<2?'/^\d{1,6}$/D':'/^\d{1,3}(\.\d{1,2})?$/D',(string)$v)||($i>=2&&(float)$v>100))
                    throw new \InvalidArgumentException();
                $rows[$network][$field]=$i<2?(int)$v:(float)$v;
            }
        }
        return $rows;
    }
}
