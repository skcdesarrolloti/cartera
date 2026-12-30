<?php
declare(strict_types=1);
namespace App\Services;

final class Withdrawal14
{
    public static function load(array $events,array $details,array $deals,int $year,string $end):array
    {
        $prior=$year-1;
        $prevEnd=$prior.substr($end,4);
        if(!checkdate((int)substr($end,5,2),(int)substr($end,8),$prior))$prevEnd="$prior-02-28";
        $result=[];
        foreach([$year=>$end,$prior=>$prevEnd] as $y=>$until){
            $source=AdvisorReview::readSeries(['stock'=>['route'=>'reportes/oferta/cobertura','desde'=>"$y-01-01",'fecha_corte'=>$until,'incluir_inmuebles'=>1]]);
            if(empty($source['stock']['inmuebles']))break;
            $stock=[];
            foreach($source['stock']['inmuebles'] as $unit)if(!empty($unit['ref']))$stock[$unit['ref']]=$unit;
            $result[$y]=self::build($events,$details,$deals,$stock,$y,$until);
        }
        return self::compare($result[$year]??[],$result[$prior]??[],$prevEnd);
    }
    public static function compare(array $current,array $previous,string $priorEnd):array
    {
        foreach($current as $line=>&$g){
            if(empty($previous[$line]['barrios']))continue;
            $old=$previous[$line];
            $g['priorEnd']=$priorEnd;
            $zones=[];
            foreach([$old,$g] as $group)foreach(['barrios','stock','entradas'] as $key)
                foreach($group[$key]??[] as $name=>$v)$zones[DistrictCoverage::key($name)]=$name;
            foreach([$old,$g] as $i=>$group){
                foreach($zones as $id=>$name)$g['comparison'][$id][$i]=[0,0,0];
                foreach(['barrios','entradas','stock'] as $j=>$key)
                    foreach($group[$key]??[] as $name=>$count)$g['comparison'][DistrictCoverage::key($name)][$i][$j]+=$count;
            }
            $g['comparison']=array_map(static fn($k,$name)=>[$name,...$g['comparison'][$k][0],...$g['comparison'][$k][1]],array_keys($zones),array_values($zones));
            usort($g['comparison'],static fn($a,$b)=>[$a[6]-$a[3],-$a[4],$a[0]]<=>[$b[6]-$b[3],-$b[4],$b[0]]);
        }
        return $current;
    }
    public static function build(array $events,array $details,array $deals,array $stock,int $year,string $end):array
    {
        $groups=$exits=[];
        foreach($events as $ref=>$list){
            $void=[];$withdraw=[];$lastBack=$lastDeal='';$entry=null;
            foreach($list as [$day,$kind,$op,$cycle])if($day<=$end&&$kind==='anulada')$void[$cycle]=true;
            foreach($list as [$day,$kind,$op,$cycle]){
                if(isset($void[$cycle])||$day<"$year-01-01"||$day>$end)continue;
                if($kind==='retirada')$withdraw[$day]=$op;
                if($kind==='captada')$entry=$op;
                if(in_array($kind,['reactivada','publicada'],true))$lastBack=max($lastBack,$day);
                if($kind==='colocada')$lastDeal=max($lastDeal,$day);
            }
            if($entry!==null){
                $name=trim($stock[$ref]['barrio']??$details[$ref]['zone']??'')?:'Sin barrio';
                foreach($entry==='mixta'?['total','arriendo','venta']:['total',$entry] as $line)
                    $groups[$line]['entradas'][$name]=($groups[$line]['entradas'][$name]??0)+1;
            }
            if(!$withdraw)continue;
            $day=max(array_keys($withdraw));
            $op=$withdraw[$day];
            foreach(in_array($op,['mixta','mixto','arriendo/venta','arriendo o venta'],true)?['arriendo','venta']:[$op] as $line){
                if(in_array($line,['arriendo','venta'],true))$exits[$line][$ref]=[$day,'retiro',$details[$ref][$day]['actual']['barrio']??''];
            }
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
            foreach($deals[$ref]??[] as $dates)foreach($dates as $d)if($d<=$end)$lastDeal=max($lastDeal,$d);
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
        foreach($stock as $ref=>$unit){
            // Última salida comercial del 3.2.4. Una referencia solo exige una reposición por línea.
            $last='';
            foreach($unit['intervalos']??[] as $span){
                $date=substr($span['fin']??'',0,10);
                $kind=$span['motivo_fin']??'';
                if(!in_array($kind,['Arrendado','Vendido'],true)||!empty($span['fin_desconocido'])||$date<"$year-01-01"||$date>$end||$date<=$last)continue;
                $last=$date;
                $operation=$kind==='Arrendado'?'arriendo':'venta';
            }
            if($last!==''){
                $old=$exits[$operation][$ref]??null;
                $exits[$operation][$ref]=[max($last,$old[0]??''),$old?'ambas':'comercial',$old[2]??''];
            }
            if(($unit['situacion_al_corte']??'')!=='disponible')continue;
            $name=trim($unit['barrio']??'')?:'Sin barrio';
            $mode=$unit['modalidad']??'';
            $lines=[];
            if(in_array($mode,['arriendo','mixta'],true)&&empty($unit['contrato_al_corte']))$lines[]='arriendo';
            if(in_array($mode,['venta','mixta'],true))$lines[]='venta';
            if($lines)foreach([...$lines,'total'] as $line)$groups[$line]['stock'][$name]=($groups[$line]['stock'][$name]??0)+1;
        }
        foreach($exits as $line=>$items)foreach($items as $ref=>[$date,$kind,$zone]){
            $name=trim($stock[$ref]['barrio']??$zone)?:'Sin barrio';
            $month=(int)substr($date,5,2)-1;
            if($month<0||$month>11)continue;
            $groups[$line]['replacement'][$name]??=['months'=>array_fill(0,12,0),'retiro'=>0,'comercial'=>0,'ambas'=>0];
            $groups[$line]['replacement'][$name]['months'][$month]++;
            $groups[$line]['replacement'][$name][$kind]++;
        }
        foreach($groups as &$group){
            foreach(['motivos','estados','barrios','cobertura'] as $k)if(isset($group[$k]))arsort($group[$k]);
            if(isset($group['revisar']))arsort($group['revisar']);
        }
        return $groups;
    }
}
