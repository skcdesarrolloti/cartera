<?php
declare(strict_types=1);
namespace App\Services;

final class Withdrawal14
{
    public static function load(array $events,array $details,array $deals,int $year,string $end):array
    {
        $source=AdvisorReview::readSeries(['stock'=>['route'=>'reportes/oferta/cobertura','desde'=>"$year-01-01",'fecha_corte'=>$end,'incluir_inmuebles'=>1]]);
        if(empty($source['stock']['inmuebles']))return [];
        $stock=[];
        foreach($source['stock']['inmuebles'] as $unit)if(!empty($unit['ref']))$stock[$unit['ref']]=$unit;
        return self::build($events,$details,$deals,$stock,$year,$end);
    }
    public static function build(array $events,array $details,array $deals,array $stock,int $year,string $end):array
    {
        $groups=[];
        foreach($events as $ref=>$list){
            $void=[];$withdraw=[];$lastBack=$lastDeal='';
            foreach($list as [$day,$kind,$op,$cycle])if($kind==='anulada')$void[$cycle]=true;
            foreach($list as [$day,$kind,$op,$cycle]){
                if(isset($void[$cycle])||$day<"$year-01-01"||$day>$end)continue;
                if($kind==='retirada')$withdraw[$day]=$op;
                if(in_array($kind,['reactivada','publicada'],true))$lastBack=max($lastBack,$day);
                if($kind==='colocada')$lastDeal=max($lastDeal,$day);
            }
            if(!$withdraw)continue;
            $day=max(array_keys($withdraw));
            $op=$withdraw[$day];
            $unit=$stock[$ref]??[];
            $info=$details[$ref][$day]??[];
            $now=$info['actual']??[];
            $reason=$info['reason']??'';
            foreach($unit['intervalos']??[] as $span){
                if(!empty($span['fin_desconocido']))continue;
                $fin=substr($span['fin']??'',0,10);
                if($fin===$day&&!$reason)$reason=trim($span['motivo_fin']??'');
                if(in_array($span['motivo_fin']??'',['Arrendado','Vendido'],true)&&$fin<=$end)$lastDeal=max($lastDeal,$fin);
            }
            foreach($deals[$ref]??[] as $dates)foreach($dates as $d)$lastDeal=max($lastDeal,$d);
            $zone=trim($unit['barrio']??$now['barrio']??'')?:'Sin barrio';
            $status=$unit['situacion_al_corte']??'Sin cruce';
            $reason=in_array($reason,['Arrendado','Vendido','Ocupado','Vetado','Desistido'],true)?$reason:'Sin motivo verificable';
            $key=DistrictCoverage::key($reason);
            $state=match(true){
                $key==='vetado'||DistrictCoverage::key($unit['estado_actual']??'')==='vetado'=>'Veto · excluir',
                $lastDeal>=$day||in_array($key,['arrendado','vendido'],true)=>'Arrendado o vendido',
                $lastBack>$day||$status==='disponible'=>'Regresó o está en oferta',
                !empty($unit['contrato_al_corte'])=>'Contrato al corte',
                $key==='ocupado'=>'Ocupado · esperar disponibilidad',
                $status!=='no'||$lastBack===$day||$key!=='desistido'=>'Validar estado',
                default=>'Desistido · revisar'
            };
            $lines=$op==='mixta'?['arriendo','venta']:[$op];
            foreach(array_merge(['total'],$lines) as $line){
                $g=&$groups[$line];
                foreach(['motivos'=>$reason,'estados'=>$state,'cobertura'=>$status,'barrios'=>$zone] as $k=>$v)$g[$k][$v]=($g[$k][$v]??0)+1;
                $g['n']=($g['n']??0)+1;
                if($state!=='Desistido · revisar')continue;
                $tasks=$unit['consultas']['tareas']??null;
                $priority=!is_numeric($tasks)?'Sin dato':($tasks>0?'Con tareas':'Sin tareas');
                $g['activity'][$priority]=($g['activity'][$priority]??0)+1;
                if($line==='total')continue;
                $priceKey=$line==='arriendo'?'canon':'precio_venta';
                $v=$unit[$priceKey]??$now[$priceKey]??null;
                $z=&$g['revisar'][$zone];
                $z??=[0,0,0,0];$z[0]++;
                if(is_numeric($v)&&$v>0){$z[1]++;$z[2]+=$v;}
                if($priority==='Con tareas')$z[3]++;
                $code=$unit['codigo_inmueble']??$unit['promocion']['codigo']??null;
                $g['list'][$zone][]=[$code&&ctype_digit((string)$code)?$code:'Sin código',$unit['tipo']??'Sin tipo',$op,$day,is_numeric($v)&&$v>0?$v:null,$tasks];
            }
        }
        foreach($groups as &$group){
            foreach(['motivos','estados','barrios','cobertura'] as $k)arsort($group[$k]);
            if(isset($group['revisar']))arsort($group['revisar']);
        }
        return $groups;
    }
}
