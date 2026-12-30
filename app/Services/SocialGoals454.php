<?php
declare(strict_types=1);
namespace App\Services;

final class SocialGoals454
{
    public const FIELDS=['contacts'=>'Contactos únicos','listings'=>'Captaciones exclusivas','conversion'=>'Conversión (%)','quality'=>'Primer medio identificado (%)'];
    public const BUSINESS=['posts'=>'Publicaciones por mes','talks'=>'Conversaciones calificadas del trimestre','meetings'=>'Reuniones realizadas del trimestre'];
    public static function business(int $year,?array $input=null):array
    {
        $values=[];
        foreach(['posts'=>2,'talks'=>2,'meetings'=>1] as $key=>$default){
            if($input===null){$values[$key]=$year===2027?$default:null;continue;}
            $n=$input[$key]??'';
            if(!is_scalar($n)||!preg_match('/^[0-9]{1,6}$/D',(string)$n))throw new \InvalidArgumentException();
            $values[$key]=(int)$n;
        }
        return $values;
    }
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
