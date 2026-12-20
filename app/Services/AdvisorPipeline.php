<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorPipeline
{
    /** Current stock and current states only. Never attribute this to the historical cutoff. */
    public static function read(int $id,int $year,int $minimum):array
    {
        $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
        if((int)$now->format('Y')!==$year)throw new \RuntimeException();
        $today=$now->format('Y-m-d');
        $tasks=['route'=>'reportes/tickets/conversion/detalle','year'=>$year,'month_from'=>1,'month_to'=>(int)$now->format('n'),
            'tema'=>'Arriendo','rol'=>'consultor','id_empleado'=>$id,'limit'=>500];
        $queries=['tasks'=>$tasks,'stock'=>['route'=>'reportes/oferta/cobertura','desde'=>$now->format('Y-m-01'),'fecha_corte'=>$today,'incluir_inmuebles'=>1]];
        $rows=[];
        do{
            $responses=ReportesApi::many($queries,6,45);
            foreach($queries as $key=>$_){
                [$raw,$http]=$responses[$key]??[null,0];
                $part=json_decode((string)$raw,true);
                if($http!==200||!is_array($part)||!ReportesApi::valid($part))throw new \RuntimeException();
                if($key==='stock'){$stock=$part;continue;}
                foreach($part['filas'] as $r){
                    $k=(int)$r['id'];
                    if(!$k||isset($rows[$k])||(int)$r['responsable']['id_empleado']!==$id||substr($r['creada'],0,4)!==(string)$year)throw new \RuntimeException();
                    $rows[$k]=$r;
                }
                $cursor=(int)($part['paginacion']['siguiente_cursor']??0);
                $total=(int)$part['paginacion']['total'];
            }
            $queries=['tasks'=>$tasks+['cursor'=>$cursor]];
        }while($cursor&&count($rows)<$total);
        if(count($rows)!==$total||substr($stock['corte']['fecha']??'',0,10)!==$today)throw new \RuntimeException();
        return self::match($rows,$stock['inmuebles'],$minimum)+['date'=>$today];
    }

    public static function match(array $rows,array $stock,int $minimum):array
    {
        $units=$groups=$types=$states=$cases=[];
        $eligible=$matched=$budget=$high=$asked=$priced=0;
        foreach($stock as $u){
            if(empty($u['ref'])||$u['situacion_al_corte']!=='disponible'||!empty($u['contrato_al_corte'])||!in_array($u['modalidad'],['arriendo','mixta'],true))continue;
            $units[$u['ref']]=$u;
        }
        foreach($units as $u)if($u['canon']>=$minimum)$eligible++;
        foreach($rows as $r){
            if($r['estado']['grupo']==='excluida')continue;
            $key=($r['id_busqueda']??null)?:$r['id'];
            if(!isset($groups[$key])||[$r['creada'],$r['id']]>[$groups[$key]['creada'],$groups[$key]['id']])$groups[$key]=$r;
        }
        foreach($groups as $r){
            if($r['estado']['grupo']!=='en_gestion'||in_array($r['estado']['comercial'],['Postergado','Entregado','Desistido','Captado','Recaptado','Vendido','Duplicado'],true)
                ||in_array($r['estado']['tarea']??'',['Cerrado','Postergado'],true)||!empty($r['controles']['entrega_vinculada']))continue;
            $state=$r['estado']['comercial']?:'Sin estado';
            $states[$state]=($states[$state]??0)+1;
            $d=$r['demanda']??[];
            $type=$d['tipo_inmueble']??'';
            $types[$type?:'Sin tipo']=($types[$type?:'Sin tipo']??0)+1;
            $zones=[];
            foreach($d['barrios_pedidos']??[] as $z){
                $name=is_array($z)?($z['nombre']??$z['barrio']??''):$z;
                if(trim($name)!=='')$zones[]=DistrictCoverage::key($name);
            }
            if($zones)$asked++;
            $limit=$d['canon_tope']??null;
            $hints=[];
            foreach($d['extraidos_de_texto']??[] as $e){
                if(in_array($e['campo']??'',['barrio pedido','canon tope'],true)&&is_scalar($e['valor']??null))
                    $hints[]=mb_substr((string)$e['valor'],0,45);
            }
            $cases[]=[(int)$r['id'],substr($r['creada'],0,10),$state,
                $type?:'—',implode(', ',$zones)?:'—',AdvisorAmounts::number($limit),
                AdvisorAmounts::number($d['canon_cotizado']['minimo']??null),implode(' · ',array_unique($hints))?:'—',
                substr($r['proxima_accion']['fecha_compromiso']??'',0,10)?:'—'];
            if(!is_numeric($limit)||$limit<=0)continue;
            $priced++;
            if($limit>=$minimum)$budget++;
            if(!$zones||!$type)continue;
            $ok=$above=false;
            foreach($units as $u){
                if($u['canon']<=0||$u['canon']>$limit||DistrictCoverage::key($u['tipo'])!==DistrictCoverage::key($type)
                    ||!in_array(DistrictCoverage::key($u['barrio']),$zones,true))continue;
                $ok=true;
                if($u['canon']>=$minimum)$above=true;
            }
            if($ok)$matched++;
            if($above)$high++;
        }
        return ['available'=>count($units),'active'=>array_sum($states)]+compact('cases','eligible','states','types','asked','priced','budget','matched','high','minimum');
    }
}
