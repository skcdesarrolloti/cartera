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
            $reason=preg_match('/^[\pL _\/-]{1,55}$/u',$reason)?$reason:'Sin motivo verificable';
            $key=DistrictCoverage::key($reason);
            $state=match(true){
                $lastDeal>=$day||preg_match('/arrendad|vendid|alquilad/',$key)===1=>'Cierre registrado',
                $lastBack>$day||$status==='disponible'=>'Regresó o está en oferta',
                !empty($unit['contrato_al_corte'])=>'Contrato al corte',
                !$unit||$status==='incierto'||$lastBack===$day=>'Validar estado',
                default=>'Verificar retiro'
            };
            $lines=$op==='mixta'?['arriendo','venta']:[$op];
            foreach(array_merge(['total'],$lines) as $line){
                $g=&$groups[$line];
                foreach(['motivos'=>$reason,'estados'=>$state,'cobertura'=>$status,'barrios'=>$zone] as $k=>$v)$g[$k][$v]=($g[$k][$v]??0)+1;
                $g['n']=($g['n']??0)+1;
                if($state!=='Verificar retiro'||$line==='total')continue;
                $priceKey=$line==='arriendo'?'canon':'precio_venta';
                $v=$unit[$priceKey]??$now[$priceKey]??null;
                $z=&$g['revisar'][$zone];
                $z??=[0,0,0];$z[0]++;
                if(is_numeric($v)&&$v>0){$z[1]++;$z[2]+=$v;}
            }
        }
        foreach($groups as &$group){
            foreach(['motivos','estados','barrios','cobertura'] as $k)arsort($group[$k]);
            if(isset($group['revisar']))arsort($group['revisar']);
        }
        return $groups;
    }
}
