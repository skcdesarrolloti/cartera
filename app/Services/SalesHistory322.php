<?php
declare(strict_types=1);
namespace App\Services;

final class SalesHistory322
{
    private static function sales(int $year,int $last):array
    {
        return ['route'=>'reportes/negocios/cerrados','linea'=>'venta','year'=>$year,'month_from'=>1,'month_to'=>$last,'incluir_negocios'=>1];
    }

    private static function coverage(int $year,int $last):array
    {
        return ['route'=>'reportes/oferta/cobertura','desde'=>"$year-01-01",'fecha_corte'=>(new \DateTimeImmutable("$year-$last-01"))->format('Y-m-t'),'incluir_inmuebles'=>1];
    }

    public static function load(array $options):array
    {
        $last=StrategicObjectivesService::closedMonth(2026);
        if(!$last)return [];
        $queries=['base'=>self::coverage(2026,$last)];
        foreach(range(2026,2023) as $year)$queries[$year]=self::sales($year,$year===2026?$last:12);
        $data=AdvisorReview::readSeries($queries);
        $base=$data['base']??[];
        $meta=$base['cobertura_historica']??$base['corte']['cobertura_historica']??[];
        $first=2022;
        foreach(['historial_del_inmueble_desde','despublicaciones_desde','sin_datos_antes_de'] as $field){
            $y=(int)substr((string)($meta[$field]??''),0,4);
            if($y>=2000&&$y<$first)$first=$y;
        }
        foreach(array_chunk(range(2022,$first),4) as $chunk){
            $q=[];
            foreach($chunk as $y)$q[$y]=self::sales($y,12);
            $data+=AdvisorReview::readSeries($q);
        }
        $years=[];$seen=[];$coverage=[];
        foreach(range(2026,$first) as $year){
            $record=self::extract($data[$year]??[],$year,$year===2026?$last:12,$seen);
            $years[$year]=$record;

        }
        // If prior closings exist, include exposure for intervening years with no sales too.
        if(array_sum(array_column($years,'confirmed'))>0){
            foreach(range(2025,$first) as $year)$coverage[$year]=self::coverage($year,12);
        }
        $sources=[2026=>$base];
        foreach(array_chunk($coverage,2,true) as $pair)$sources+=AdvisorReview::readSeries($pair);
        $samples=[];
        foreach($sources as $year=>$source){
            $q=self::coverage($year,$year===2026?$last:12);
            if(substr($source['corte']['fecha']??'',0,10)!==$q['fecha_corte']||substr($source['corte']['ventana_desde']??'',0,10)!==$q['desde'])continue;
            $inv=MarketInventory::inventory($source,$options);
            if(!$inv)continue;
            $samples[$year]=self::sample($inv['segments'],$years[$year]['deals']??[]);
        }
        $result=self::compare($years,$samples,$last,$options);
        foreach($years as &$record)unset($record['deals']);
        return compact('years','result','last');
    }

    public static function extract(array $data,int $year,int $last,array &$seen):array
    {
        foreach($data['lineas']??[] as $line){
            if(strtolower($line['linea']??'')!=='venta')continue;
            $c=$line['conciliacion']??$data['conciliacion']??[];
            $row=[];
            foreach(['confirmed'=>'propias_confirmadas','unsigned'=>'propias_por_confirmar','outside'=>'externas','pending'=>'pendientes','void'=>'anuladas','other'=>'no_vendidas'] as $key=>$field){
                $row[$key]=is_numeric($c[$field]??null)?(int)$c[$field]:null;
            }
            $deals=[];
            foreach($data['negocios']??$line['negocios']??[] as $d){
                $date=substr((string)($d['fecha_ejecucion']??''),0,10);
                $id=trim((string)($d['id_negocio']??''));
                if(!$id||isset($seen[$id])||strtolower($d['linea']??'venta')!=='venta'||($d['intermediacion']??'')!=='propia'
                    ||!in_array($d['confirmada']??null,[true,1,'1'],true)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$date,$parts)
                    ||(int)$parts[1]!==$year||(int)$parts[2]>$last||!checkdate((int)$parts[2],(int)$parts[3],$year))continue;
                $seen[$id]=true;
                $deals[]=$d;
            }
            return $row+compact('deals');
        }
        return [];
    }

    public static function territory(array $data,int $year,int $from,int $to,array &$seen,bool $manager):array
    {
        $stats=self::extract($data,$year,$to,$seen);
        if(!$stats)return [];
        $deals=array_filter($stats['deals'],static fn($d)=>(int)substr($d['fecha_ejecucion'],5,2)>=$from);
        unset($stats['deals']);
        $project=MarketClosedDeals::project(['linea'=>'venta','negocios'=>$deals],true,0,$year);
        $rows=$project['rows'];
        $complete=$stats['confirmed']===count($rows);
        $codes=[];
        foreach($data['lineas']??[] as $line){
            if(!$manager||strtolower($line['linea']??'')!=='venta')continue;
            foreach($data['ventas_por_conciliar']??$line['ventas_por_conciliar']??[] as $case){
                if(($case['clase']??'')!=='pendiente')continue;
                $date=substr((string)($case['fecha']??''),0,10);
                $code=(string)($case['codigo_inmueble']??'');
                if(ctype_digit($code)&&substr($date,0,4)===(string)$year&&(int)substr($date,5,2)>=$from&&(int)substr($date,5,2)<=$to)$codes[$code]=$code;
            }
        }
        return compact('rows','complete','from','stats')+['through'=>$to,'codes'=>array_values($codes)];
    }

    public static function sample(array $segments,array $deals):array
    {
        $index=[];$rows=[];
        foreach($segments as $key=>$row){
            if($row['op']!=='venta')continue;
            foreach($row['listings'] as $ref=>$unused)$index[$ref][$key]=true;
            $rows[$key]=['hits'=>$row['hits'],'type'=>DistrictCoverage::key($row['type']),'closed'=>0,'durations'=>[],
                'valid'=>$row['low']!==null&&$row['stratum']!==null&&DistrictCoverage::key($row['zone'])!=='sin barrio'&&DistrictCoverage::key($row['type'])!=='sin tipo'];
        }
        $linked=0;
        foreach($deals as $d){
            $keys=$index[$d['ref']??$d['inmueble_ref']??'']??[];
            if(count($keys)!==1)continue;
            $k=array_key_first($keys);
            $rows[$k]['closed']++;$linked++;
            $days=$d['dias_desde_publicacion']??null;
            if(is_numeric($days)&&$days>=0)$rows[$k]['durations'][]=max(1,(int)$days);
        }
        return compact('rows','linked');
    }

    public static function compare(array $years,array $samples,int $months,array $options):array
    {
        $base=$samples[2026]['rows']??[];
        $all=$pools=$out=[];
        if(!$base)return [];
        foreach($years as $year=>$record){
            if(!isset($record['confirmed'])||count($record['deals'])!==$record['confirmed']||
                ($record['confirmed']&&!isset($samples[$year])))break;
            if(!isset($samples[$year])&&array_sum(array_column($years,'confirmed'))>0){
                // Missing exposure prevents a combined rate when any valid sale contributes.
                break;
            }
            foreach($samples[$year]['rows']??[] as $key=>$s){
                $type=$s['type'];
                $all[$key]??=['hits'=>0,'closed'=>0,'durations'=>[]];
                $pools[$type]??=['hits'=>0,'closed'=>0,'durations'=>[]];
                foreach(['hits','closed'] as $n){$all[$key][$n]+=$s[$n];$pools[$type][$n]+=$s[$n];}
                array_push($all[$key]['durations'],...$s['durations']);
                array_push($pools[$type]['durations'],...$s['durations']);
            }
            $goal=$own=$shared=$fallback=$profiles=0;
            foreach($base as $key=>$s){
                if(!$s['valid']||$s['hits']<$options['min'])continue;
                $profiles++;
                $projection=OfferProjection::estimate($all[$key],$pools[$s['type']],$months,$options,$s['hits']/$months);
                $goal+=$projection['goal'];
                if($projection['source']==='Segmento')$own++;
                elseif($projection['source']==='Regla provisional')$fallback++;
                else $shared++;
            }
            $out[$year]=compact('profiles','goal','own','shared','fallback')+['linked'=>array_sum(array_column($pools,'closed'))];
        }
        return $out;
    }
}
