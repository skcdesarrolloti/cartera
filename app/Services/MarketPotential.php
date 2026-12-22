<?php
declare(strict_types=1);
namespace App\Services;

final class MarketPotential
{
    public static function stock(array $directory,array $stock,bool $sales):array
    {
        $zones=$seen=[];
        foreach($directory['items']??[] as $d){
            if(DistrictCoverage::key($d['ciudad']??'')!=='cartagena')continue;
            $key=DistrictCoverage::key($d['barrio']??'');
            if($key!=='')$zones[$key]=['name'=>$d['barrio'],'available'=>0,'uncertain'=>0];
        }
        if(!$zones||empty($stock['inmuebles']))return [];
        $outside=0;
        foreach($stock['inmuebles'] as $u){
            if(!in_array($u['modalidad']??'',[$sales?'venta':'arriendo','mixta'],true))continue;
            $id=$u['ref']??'';
            if(!$id)return [];
            $key=DistrictCoverage::key($u['barrio']??'');
            $state=$u['situacion_al_corte']??'';
            if(isset($seen[$id])){
                if($seen[$id]!==[$key,$state])return [];
                continue;
            }
            $seen[$id]=[$key,$state];
            if($state==='no')continue;
            if(!isset($zones[$key])){$outside++;continue;}
            $zones[$key][$state==='disponible'?'available':'uncertain']++;
        }
        if(!$seen)return [];
        return compact('zones','outside')+['date'=>$stock['corte']['fecha']??'','partial'=>empty($stock['cobertura_historica']['completa'])];
    }

    public static function join(array $map,array $search):array
    {
        $linked=0;
        foreach($search['crosses'] as $row){
            if(array_intersect($row['districts'],array_keys($map['zones'])))$linked+=$row['count'];
        }
        foreach($search['districts'] as $d){
            $key=DistrictCoverage::key($d['name']);
            if(!isset($map['zones'][$key]))continue;
            $map['zones'][$key]+=array_intersect_key($d,array_flip(['direct','note','ad','count']));
            $map['zones'][$key]['type']=$d['types'][0]['name']??'Sin dato';
        }
        $map['linked']=$linked;
        $map['zones']=array_values($map['zones']);
        return $map;
    }
}
