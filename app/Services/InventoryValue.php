<?php
declare(strict_types=1);
namespace App\Services;

final class InventoryValue
{
    public const YEAR=2027;
    public const SEGMENTS=[
        'home'=>['Vivienda','Sin amoblar'],'homeF'=>['Vivienda','Amoblado'],
        'business'=>['Comercio','Sin amoblar'],'businessF'=>['Comercio','Amoblado']
    ];
    public const METRICS=['Promedio','Mediana','Mediana por m²','CV por m²'];
    // Corte fijo de cotizables del 27/12/2026. n, n con área comparable, media, mediana, mediana/m², CV.
    // El canon de 32302 se conserva. Sus 29 m² están en revisión, por eso no entran en las dos últimas métricas.
    public const BASE=[
        'arriendo'=>[
            'home'=>[103,102,3423843,2688000,34410,45.4],
            'homeF'=>[73,73,4384352,3500000,45887,40.0],
            'business'=>[208,207,9989424,5000000,55111,100.9],
            'businessF'=>[10,10,8600000,3650000,62500,34.6],
        ],
        'venta'=>[
            'home'=>[180,178,763953497,480000000,4694496,60.3],
            'homeF'=>[35,34,883571429,550000000,7282878,40.9],
            'business'=>[67,66,2161312239,839300000,6091451,126.3],
            'businessF'=>[5,5,3428000000,3000000000,5483549,64.2],
        ],
    ];

    // Una salida por referencia y operación en la ventana, incluso si se publicó de nuevo.
    public static function exits(array $units,string $from,string $to):array
    {
        $result=[];
        foreach($units as $r){
            if(empty($r['ref']))continue;
            foreach($r['intervalos']??[] as $span){
                $end=substr((string)($span['fin']??''),0,10);
                $line=match($span['motivo_fin']??''){'Arrendado'=>'arriendo','Vendido'=>'venta',default=>null};
                if(!$line||$end<$from||$end>$to||!empty($span['fin_desconocido']))continue;
                $id=$r['ref'].'|'.$line;
                if($end<=($result[$id]['end']??''))continue;
                $result[$id]=['line'=>$line,'end'=>$end,'duration'=>InventoryStrategy::elapsed($span['inicio']??null,$end),
                    'type'=>$r['tipo']??null,'zone'=>$r['barrio']??null,'stratum'=>$r['estrato']??null,
                    'use'=>trim((string)($r['destinacion']??'')),'furnished'=>InventoryStrategy::furnishing($r['amoblado']??null),
                    'area'=>$r['area_m2']??null,'areaReview'=>self::reviewArea($r)];
            }
        }
        return array_values($result);
    }

    public static function reviewArea(array $row):bool
    {
        return (string)($row['codigo_inmueble']??$row['promocion']['codigo']??'')==='32302'&&(float)($row['area_m2']??0)===29.0;
    }

    public static function proposal(string $line):array
    {
        $targets=[];
        foreach(self::BASE[$line] as $key=>[$n,$valid,$avg,$med,$rate,$cv]){
            if($valid<10)continue;
            $rent=$line==='arriendo';
            $growth=$rent?1.05:1.03;
            $targets[$key]=[
                (int)round($avg*($rent&&str_starts_with($key,'home')?1.05:1)),
                (int)round($med*($rent?1.05:1)),
                (int)round($rate*$growth),
                round($cv*0.9,1)
            ];
        }
        return $targets;
    }

    public static function validate(string $line,array $input):array
    {
        if(!isset(self::BASE[$line]))throw new \InvalidArgumentException();
        $values=self::proposal($line);
        if(array_diff_key($input,$values))throw new \InvalidArgumentException();
        foreach($values as $key=>$metrics){
            $row=$input[$key]??null;
            if(!is_array($row)||array_keys($row)!==[0,1,2,3])throw new \InvalidArgumentException();
            foreach($row as $i=>$v){
                if(!is_scalar($v)||($i===3?!preg_match('/^\d{1,3}(?:\.\d)?$/D',(string)$v):!preg_match('/^[1-9]\d{0,12}$/D',(string)$v)))throw new \InvalidArgumentException();
                $values[$key][$i]=$i===3?(float)$v:(int)$v;
            }
        }
        return $values;
    }
}
