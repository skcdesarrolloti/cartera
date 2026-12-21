<?php
declare(strict_types=1);
namespace App\Services;

final class MarketWeekly
{
    private static function price(int $v):string
    {
        return '$'.number_format($v,0,',','.');
    }

    private static function comparable(array $history,string $key,string $type):array
    {
        $routes=$history['routes'][$key][$type]??[];
        if(count($routes)!==1)return ['—','Confirmar','Sin comparable único'];
        [$route,$stratum]=explode('|',array_key_first($routes));
        $prices=[];
        foreach($history['segments'] as $s){
            $zone=DistrictCoverage::key($s['zone']);
            if($s['op']==='arriendo'&&$s['type']===$type&&$s['stratum']===$stratum&&$zone!==$key&&$zone!=='turbaco')
                array_push($prices,...($s['prices'][$route]??[]));
        }
        $n=count($prices);
        if($n<5)return [$stratum,'Confirmar','Muestra insuficiente'];
        sort($prices,SORT_NUMERIC);
        $q=static function(float $p)use($prices,$n){
            $x=($n-1)*$p;$i=(int)$x;
            return self::price((int)round($prices[$i]+($x-$i)*($prices[$i+1]-$prices[$i]),-4));
        };
        return [$stratum,$q(.25).' – '.$q(.75),"Ruta $route · $n fichas"];
    }

    public static function build(array $directory,array $live,array $history,?array $prior,array $targets,
        ?array $evidence,int $month,int $reference,int $year):array
    {
        if(!$live||!$directory||!$history)return [];
        $today=new \DateTimeImmutable($live['date'],new \DateTimeZone('America/Bogota'));
        $start=$today->modify('monday this week');
        $week=$start->format('d/m/Y').' – '.$start->modify('+6 days')->format('d/m/Y');
        $base=$month?AdvisorReview::MONTHS[$month]:'Enero a '.mb_strtolower(AdvisorReview::MONTHS[$reference]);
        $zones=$lines=$stock=$byType=$counts=[];
        foreach($directory as $d)if(($d['ciudad']??'')==='Cartagena')$zones[DistrictCoverage::key($d['clave'])]=$d['barrio'];
        if(!$zones)return [];
        foreach($live['units'] as $u){
            $k=$u['zoneKey']??DistrictCoverage::key($u['zone']);
            foreach(['arriendo'=>'rent','venta'=>'sale'] as $op=>$flag)if($u[$flag]){
                $stock[$op][$k]=($stock[$op][$k]??0)+1;
                $byType[$op][$k][$u['type']]=true;
            }
        }
        foreach(['base'=>$history,'prior'=>$prior] as $y=>$data)
            foreach($data['interest']??[] as [$op,$zone,,$hits]){
                $k=DistrictCoverage::key($zone);
                $counts[$op][$y][$k]=($counts[$op][$y][$k]??0)+$hits;
            }
        foreach(['arriendo','venta'] as $op){
            $rows=$missing=$used=[];$uncertain=0;
            foreach($zones as $k=>$zone){
                if(isset($stock[$op][$k]))continue;
                if(isset($live['unclear'][$op][$k])){$uncertain++;continue;}
                $missing[$k]=['zone'=>$zone,'hits'=>$counts[$op]['base'][$k]??0,'prior'=>$prior?($counts[$op]['prior'][$k]??0):null];
            }
            foreach($targets as $t){
                if($t['op']!==$op||(!$t['gap']&&!$t['verify']))continue;
                $k=DistrictCoverage::key($t['zone']);
                if(!isset($zones[$k]))continue;
                $used[$k][$t['type']]=true;
                $safe=!isset($live['unclear'][$op][$k]);
                $qty=$safe?$t['gap']:0;
                $rank=$qty?(isset($missing[$k])?1:2):3;
                $price=($t['low']?self::price($t['low']):'').($t['high']?($t['low']?' a < ':'< ').self::price($t['high']):' o más');
                $reason=$t['hits'].' consultas · '.$t['ads'].' anuncio(s)'.(!$safe?' · disponibilidad incierta':'');
                $rows[]=['low'=>$t['low'],'high'=>$t['high'],'zone'=>$zones[$k],'type'=>$t['type'],'stratum'=>$t['stratum'],'hits'=>$t['hits'],
                    'available'=>$t['available'],'check'=>$t['verify']+($safe?0:$t['gap'])]+compact('rank','price','qty','reason');
            }
            if($op==='arriendo')foreach($evidence??[] as $entry)foreach($entry['pairs'] as $pair){
                $k=DistrictCoverage::key($entry['name']);$type=$pair['type'];
                if(!isset($zones[$k])||isset($used[$k][$type])||isset($byType[$op][$k][$type])||$pair['n']<3)continue;
                [$stratum,$price,$source]=self::comparable($history,$k,$type);
                $rows[]=['zone'=>$zones[$k],'rank'=>3,'hits'=>$pair['n'],'available'=>0,'qty'=>0,'check'=>null,
                    'reason'=>$pair['asked'].' pedidos · '.$pair['notes'].' notas · '.$source]+compact('type','stratum','price');
            }
            usort($rows,static fn($a,$b)=>$a['rank']<=>$b['rank']?:$b['hits']<=>$a['hits']?:strcmp($a['zone'],$b['zone']));
            usort($missing,static fn($a,$b)=>$b['hits']<=>$a['hits']?:$b['prior']<=>$a['prior']?:strcmp($a['zone'],$b['zone']));
            $lines[$op]=compact('rows','missing','uncertain')+['qty'=>array_sum(array_column($rows,'qty')),
                'silent'=>count(array_filter($missing,static fn($r)=>!$r['hits']))];
        }
        return compact('week','base','lines','year')+['date'=>$today->format('d/m/Y'),'evidence'=>$evidence!==null,'catalog'=>count($zones)];
    }
}
