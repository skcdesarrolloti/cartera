<?php
declare(strict_types=1);
namespace App\Services;

final class MarketPotential
{
    public static function stock(array $directory,array $stock,bool $sales):array
    {
        $zones=$seen=$units=[];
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
            if($state==='no'||(!$sales&&!empty($u['contrato_al_corte'])))continue;
            if(!isset($zones[$key])){$outside++;continue;}
            $zones[$key][$state==='disponible'?'available':'uncertain']++;
            $amount=$u[$sales?'precio_venta':'canon']??null;
            $area=$u['area_m2']??null;
            $rate=is_numeric($amount)&&$amount>0&&is_numeric($area)&&$area>0?$amount/$area:null;
            $stratum=trim((string)($u['estrato']??''));
            $units[]=['code'=>preg_match('/^[0-9]+$/D',(string)($u['codigo_inmueble']??$u['promocion']['codigo']??''))?($u['codigo_inmueble']??$u['promocion']['codigo']):null,'privateArea'=>$u['area_privada_m2']??null,'admin'=>$u['administracion']??null,'rooms'=>$u['habitaciones']??null,'amount'=>$amount,'area'=>$area,'zone'=>$key,'type'=>trim($u['tipo']??'')?:'Sin dato',
                'stratum'=>in_array($stratum,['1','2','3','4','5','6'],true)?$stratum:'Sin dato',
                'furniture'=>InventoryStrategy::furnishing($u['amoblado']??null),
                'available'=>$state==='disponible','rate'=>$rate,
                'area_m2'=>is_numeric($area)&&$area>0?match(true){
                    $area<50=>'< 50',$area<80=>'50 a < 80',$area<120=>'80 a < 120',$area<200=>'120 a < 200',default=>'200 o más'
                }:'Sin dato',
                'habitaciones'=>(string)($u['habitaciones']??'Sin dato'),'banos'=>(string)($u['banos']??'Sin dato'),
                'parqueaderos'=>(string)($u['parqueaderos']??'Sin dato'),'destinacion'=>trim($u['destinacion']??'')?:'Sin dato'];
        }
        if(!$seen)return [];
        return compact('zones','outside','units')+['date'=>substr($stock['corte']['fecha']??'',0,10),'partial'=>empty($stock['cobertura_historica']['completa'])];
    }

    public static function join(array $map,array $search):array
    {
        $linked=0;$signals=[];
        foreach($map['zones'] as $key=>$zone)$map['zones'][$key]['key']=$key;
        foreach($search['crosses'] as $row){
            $keys=array_values(array_unique(array_filter($row['districts'],static fn($d)=>isset($map['zones'][$d]))));
            if(!$keys)continue;
            $linked+=$row['count'];
            $signals[]=['zones'=>$keys,'single'=>count($row['districts'])===1,'n'=>$row['count'],
                'source'=>$row['area'][1],'month'=>$row['month'][0],
                'type'=>explode(' o ',$row['type'][0]),'stratum'=>explode(' / ',$row['estratos_aceptados'][0]),
                'furniture'=>$row['amoblado'][0]]+array_map(
                    static fn($v)=>explode(' / ',$v[0]==='—'?'Sin dato':$v[0]),
                    array_intersect_key($row,array_flip(['area_m2','habitaciones','banos','parqueaderos','destinacion']))
                );
        }
        foreach($search['districts'] as $d){
            $key=DistrictCoverage::key($d['name']);
            if(!isset($map['zones'][$key]))continue;
            $map['zones'][$key]+=array_intersect_key($d,array_flip(['direct','note','ad','count']));
            $map['zones'][$key]['type']=$d['types'][0]['name']??'Sin dato';
        }
        $map['linked']=$linked;
        $map['signals']=$signals;
        $map['zones']=array_values($map['zones']);
        return $map;
    }
}
