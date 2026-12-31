<?php
declare(strict_types=1);
namespace App\Services;

/** Ventanas de 2.4.3. Solo salen medidas territoriales, sin contactos ni referencias. */
final class Expansion243
{
    public static function ranges(string $end,int $length):array
    {
        $last=new \DateTimeImmutable($end.'-01');
        $ranges=[];
        for($i=$length-1;$i>=0;--$i){
            $date=$last->modify("-$i months");
            $y=(int)$date->format('Y');
            $m=(int)$date->format('n');
            $ranges[$y]=[$ranges[$y][0]??$m,$m];
        }
        return $ranges;
    }

    public static function demand(string $end,bool $sales,bool $prior=false):array
    {
        $signals=$zones=[];$count=0;
        foreach(self::ranges($end,3) as $year=>[$from,$to]){
            try{
                $data=MarketDemandProfile::load($year,$from,$to,$sales,throughToday:true,searchOnly:$prior);
            }catch(\Throwable $error){
                if(!$prior||$from===1)throw $error;
                $data=[];
            }
            if($prior&&empty($data['search'])&&$from>1){
                $data=MarketDemandProfile::load($year,1,$to,$sales,searchOnly:true,sliceFrom:$from);
            }
            $count+=$data['search']['count']??0;
            if($prior){
                // La oferta de hace un año no es un requisito para comparar búsquedas.
                $search=$data['search']??null;
                if(!$search)throw new \RuntimeException();
                $directory=[];
                foreach($search['districts'] as $d)$directory[DistrictCoverage::key($d['name'])]=['name'=>$d['name']];
                $p=MarketPotential::join(['zones'=>$directory],$search);
                $p['date']=sprintf('%04d-%02d',$year,$to);
            }else $p=$data['potential']??null;
            if(!$p||substr($p['date'],0,7)!==sprintf('%04d-%02d',$year,$to))throw new \RuntimeException();
            foreach($p['zones'] as $z)$zones[$z['key']]=['key'=>$z['key'],'name'=>$z['name']];
            foreach($p['signals'] as $s)$signals[]=array_intersect_key($s,array_flip(['zones','single','n','source','month','type']));
        }
        if($prior)return ['count'=>$count,'zones'=>array_values($zones),'signals'=>$signals,'date'=>$end];
        return ['count'=>$count,'zones'=>array_values($zones),'signals'=>$signals,'date'=>$p['date'],'partial'=>$p['partial'],
            'units'=>array_map(static fn($u)=>array_intersect_key($u,array_flip(['zone','type','available'])),$p['units'])];
    }

    public static function deals(string $end,string $line):array
    {
        $queries=[];
        foreach(self::ranges($end,12) as $y=>[$from,$to]){
            $queries['y'.$y]=['route'=>'reportes/negocios/cerrados','year'=>$y,'month_from'=>$from,'month_to'=>$to,'incluir_negocios'=>1];
            if($line==='venta')$queries['y'.$y]['linea']='venta';
        }
        $raw=AdvisorReview::readSeries($queries);
        $rows=[];$pending=false;
        foreach($queries as $key=>$q){
            $d=$raw[$key]??[];
            if((int)($d['year']??$q['year'])!==$q['year'])throw new \RuntimeException();
            $part=MarketRefresh::project('negocios','negocios',$d,0,$q['year'])[$line]['detail']??[];
            if(empty($part['complete']))throw new \RuntimeException();
            $pending=$pending||$part['unconfirmed']||!empty($part['reconciliation']['pendientes'])||!empty($part['reconciliation']['propias_por_confirmar']);
            foreach($part['rows'] as $r){
                if($r[6]<$q['month_from']||$r[6]>$q['month_to'])throw new \RuntimeException();
                $rows[]=$r;
            }
        }
        return compact('rows','pending');
    }
    public static function cuts(?\App\Repositories\CompetitionCuts $store):array
    {
        $files=[];
        foreach(glob(dirname(__DIR__).'/Data/competencia/????-??-??.json')?:[] as $file)
            $files[]=['date'=>basename($file,'.json'),'rows'=>json_decode((string)file_get_contents($file),true,512,JSON_THROW_ON_ERROR),'blocked'=>\App\Services\CompetitionClose::blocked(null)];
        return \App\Services\CompetitionClose::published($files,$store?$store->approved():[]);
    }
}
