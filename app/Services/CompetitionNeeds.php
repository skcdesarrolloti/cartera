<?php
declare(strict_types=1);
namespace App\Services;

final class CompetitionNeeds
{
    public const WEIGHTS=['demand'=>25,'gap'=>20,'loss'=>15,'competition'=>15,'value'=>10,'speed'=>10,'strategy'=>5];

    public static function settings(array $data,string $line):array
    {
        if(!in_array($line,['arriendo','venta'],true))throw new \InvalidArgumentException();
        $saved=$data['priority47'][$line]??[];
        return array_intersect_key($saved,array_flip(['weights','capacity','version']))+
            ['weights'=>self::WEIGHTS,'capacity'=>$line==='venta'?3:5,'version'=>0];
    }

    public static function revise(array $data,string $line,array $inputs,int $actor):array
    {
        $old=self::settings($data,$line);
        if($actor<=0||(string)$old['version']!==($inputs['version']??null))throw new \RuntimeException('Versión desactualizada');
        $weights=[];
        foreach(self::WEIGHTS as $key=>$_){
            $v=$inputs[$key]??null;
            if(!is_string($v)||!preg_match('/^\d{1,3}(?:[.,]\d{1,2})?$/D',$v))throw new \InvalidArgumentException();
            $weights[$key]=(float)str_replace(',','.',$v);
        }
        $capacity=filter_var($inputs['capacity']??null,FILTER_VALIDATE_INT);
        if($capacity===false||$capacity<0||abs(array_sum($weights)-100)>0.00001)throw new \InvalidArgumentException();
        $data['priority47'][$line]=compact('weights','capacity','actor')+['version'=>$old['version']+1,'updated'=>date('c')];
        return $data;
    }

    private static function valueMedian(array $listings):?float
    {
        $values=[];
        foreach($listings as $item){
            if(($item['price']??0)>0&&($item['area']??0)>0)$values[]=$item['price']/$item['area'];
        }
        sort($values,SORT_NUMERIC);
        $n=count($values);
        return $n<3?null:($values[intdiv($n-1,2)]+$values[intdiv($n,2)])/2;
    }

    public static function priorities(array $market): array
    {
        $ranks=[];
        foreach($market['weekly']['lines']??[] as $op=>$line){
            foreach($line['rows'] as $item){
                if($item['qty']>0)$ranks[$op][self::key($item)]=$item['rank'];
            }
        }
        return $ranks;
    }

    public static function key(array $r): string
    {
        return implode('|',[DistrictCoverage::key($r['zone']),$r['type'],$r['stratum'],$r['low']]);
    }

    public static function report(array $market,int $year,int $month): array
    {
        $ranks=self::priorities($market);
        $rows=[];
        foreach($market['targets']??[] as $t){
            if(!isset($t['goal']))continue;
            // Mismo orden del 3.2.7: cobertura, renovación, captación y validación.
            $remaining=$t['goal']-min($t['goal'],(int)($t['ready']??0));
            $remaining-=min($remaining,count($t['renew']??[]));
            if(!$remaining)continue;
            $first=isset($t['ready'],$ranks[$t['op']][self::key($t)])?min($remaining,$t['gap']):0;
            $rows[]=array_intersect_key($t,array_flip(['zone','type','op','stratum','low','high']))+
                ['first'=>$first,'check'=>$remaining-$first,
                 'goal'=>$t['goal'],'hits'=>$t['hits']??null,'ready'=>$t['ready']??null,'renewCount'=>count($t['renew']??[]),
                 'days'=>($t['source']??'')==='Segmento'?($t['median']??null):null,
                 'valueM2'=>self::valueMedian($t['listings']??[]),
                 'lost'=>$t['confirmedInventoryLosses']??null,
                 'areas'=>array_values(array_filter(array_column($t['listings']??[],'area'),
                     static fn($a)=>is_numeric($a)&&$a>0)), 'ads'=>$t['ads']??0];
        }
        return ['year'=>$year,'month'=>$month,'base'=>$market['baseYear']??null,
            'end'=>$market['reference']??null,'stock'=>$market['current']['date']??null,
            'available'=>!empty($market['targets']),'rows'=>$rows];
    }
}
