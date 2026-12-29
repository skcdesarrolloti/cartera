<?php
declare(strict_types=1);
namespace App\Services;

final class CompetitionNeeds
{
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
                 'areas'=>array_values(array_filter(array_column($t['listings']??[],'area'),
                     static fn($a)=>is_numeric($a)&&$a>0)), 'ads'=>$t['ads']??0];
        }
        return ['year'=>$year,'month'=>$month,'base'=>$market['baseYear']??null,
            'end'=>$market['reference']??null,'stock'=>$market['current']['date']??null,
            'available'=>!empty($market['targets']),'rows'=>$rows];
    }
}
