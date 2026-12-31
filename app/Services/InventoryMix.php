<?php
declare(strict_types=1);
namespace App\Services;

final class InventoryMix
{
    public const YEAR=2027;
    public const GROUPS=[
        'type'=>['Apartamento','Casa','Local','Oficina','Bodega','Apartaestudio','Lote','Otros'],
        'use'=>['Vivienda','Comercio','Mixto'],
        'stratum'=>['1','2','3','4','5','6','Otras clasificaciones']
    ];

    public static function proposal(string $line,int $month=12):array
    {
        // Estratos de vivienda al 27/12/26, redondeados con un residual en otras.
        $apt=$month>=1&&$month<=12?[40,43,45,47][intdiv($month-1,3)]:47;
        return match($line){
            'arriendo'=>['type'=>[$apt,12,18,59-$apt,4,4,1,2],'use'=>[55,40,5],'stratum'=>[0,1.1,14.7,19.8,35.6,26,2.8]],
            'venta'=>['type'=>[48,29,6,4,2,3,5,3],'use'=>[65,22,13],'stratum'=>[0.5,8.3,28.1,19,27.9,12.2,4]],
            default=>throw new \InvalidArgumentException()
        };
    }

    public static function rotation(array $input):array
    {
        $targets=[];
        foreach(['speed','reduce'] as $key){
            $v=$input[$key]??null;
            if(!is_scalar($v)||is_bool($v)||!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',(string)$v)||(float)$v>100)throw new \InvalidArgumentException();
            $targets[$key]=(float)$v;
        }
        return $targets;
    }

    public static function validate(array $input):array
    {
        $result=[];
        foreach(self::GROUPS as $key=>$labels){
            $items=$input[$key]??null;
            if(!is_array($items)||array_keys($items)!==array_keys($labels))throw new \InvalidArgumentException();
            $total=0;
            foreach($items as $v){
                if(!is_scalar($v)||!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',(string)$v)||(float)$v>100)throw new \InvalidArgumentException();
                $result[$key][]=(float)$v;
                $total+=(int)round((float)$v*100);
            }
            if($total!==10000)throw new \InvalidArgumentException();
        }
        return $result;
    }
}
