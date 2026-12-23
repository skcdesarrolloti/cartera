<?php
declare(strict_types=1);
namespace App\Services;

final class MarketDemandTrend
{
    public static function deals(int $year,bool $sales):array
    {
        $queries=[];
        foreach([$year-1,$year] as $y){
            $queries[$y]=['route'=>'ejecucion/mensual','year'=>$y,'tipo'=>'Numero de negocios','tipo_valor'=>'cantidad',
                'area'=>$sales?'Ventas':'Arrendamientos','categoria'=>$sales?'Venta':'Arriendo','incluir_detalle'=>1];
            if($sales)$queries['value'.$y]=['tipo'=>'Valores de negocios','tipo_valor'=>'valor']+$queries[$y];
        }
        $deals=[];
        foreach(AdvisorReview::readSeries($queries) as $y=>$data){
            if(!is_int($y)){
                $ids=[];
                $period=(int)substr($y,5);
                if((int)($data['year']??$period)!==$period)continue;
                foreach($data['items']??[] as $eventMonth){
                    $month=(int)$eventMonth['month'];
                    $amount=$eventMonth['ejecutado']??null;
                    $sum=0;
                    $count=0;
                    if(!is_numeric($amount))continue;
                    foreach($eventMonth['detalle']??[] as $event){
                        $id=$event['_ID']??null;
                        if(!$id||isset($ids[$id])||($event['precio_venta']??0)<=0){
                            if(isset($ids[$id]))unset($deals['values'][$period][$ids[$id]]);
                            continue 2;
                        }
                        $ids[$id]=$month;
                        $sum+=$event['precio_venta'];
                        $count++;
                    }
                    if(abs($amount-$sum)<0.01)$deals['values'][$period][$month]=$count;
                }
                continue;
            }
            $deals[$y]=self::monthlyDeals($data,$y);
        }
        return $deals;
    }

    public static function monthlyDeals(array $data,int $year):array
    {
        if((int)($data['year']??$year)!==$year)return [];
        $values=$seen=[];
        foreach($data['items']??[] as $item){
            $m=(int)($item['month']??0);
            if($m<1||$m>12||array_key_exists($m,$values))return [];
            $v=$item['ejecutado']??null;
            $values[$m]=is_numeric($v)&&$v>=0&&(int)$v==$v?(int)$v:null;
            if(!isset($item['detalle']))continue;
            if(count($item['detalle'])!==$values[$m])$values[$m]=null;
            foreach($item['detalle'] as $event){
                $id=$event['_ID']??null;
                if(!$id){$values[$m]=null;continue;}
                if(isset($seen[$id]))$values[$seen[$id]]=$values[$m]=null;
                $seen[$id]=$m;
            }
        }
        return $values;
    }

    public static function outcome(array $chain,array $latest,bool $sales):string
    {
        foreach($chain as $task){
            $state=$task['estado']['comercial']??'';
            if($sales ? ($state==='Vendido'||($task['estado']['grupo']??'')==='vendida')
                : ($state==='Entregado'||($task['estado']['grupo']??'')==='entregada'||!empty($task['controles']['entrega_vinculada'])))return 'won';
        }
        if(!in_array($latest['estado']['grupo']??'',['perdida','postergada'],true))return 'other';
        $closure=$latest['cierre']??[];
        $inferred=$closure['causa_inferida']??[];
        $cause=str_replace('_',' ',implode(' ',array_filter([$closure['motivo']??null,$closure['causa']??null,
            $inferred['motivo']??null,$inferred['causa']??null],'is_string')));
        return match(true){
            (bool)preg_match('/sin oferta|sin disponibilidad|no disponible|no hay inmuebles|falta de oferta|sin inventario|no cumple.*requisit.*inmueble/iu',$cause)=>'stock',
            (bool)preg_match('/precio|presupuesto|canon alto/iu',$cause)=>'price',
            (bool)preg_match('/demora|mal servicio|sin seguimiento|falta de seguimiento|mala atenci/iu',$cause)=>'service',
            (bool)preg_match('/no respond|sin respuesta|no contesta|no se logr. contacto|dej. de responder/iu',$cause)=>'silent',
            default=>'unknown'
        };
    }
    /** Cada prioridad se calcula con la misma ventana de meses cerrados. */
    public static function patterns(array $comparison,array $deals,int $year):array
    {
        $groups=['high'=>[],'new'=>[],'low'=>[],'fall'=>[],'review'=>[]];
        foreach($comparison as $month=>$pair){
            $key=match($pair['signal']){
                'Alta en ambos años'=>'high','Alta solo en el año elegido'=>'new','Baja en ambos años'=>'low',default=>null
            };
            if($key)$groups[$key][]=$month;
            if($pair['delta']<0)$groups['fall'][]=$month;
            if($pair['delta']>0 && isset($deals[$year][$month],$deals[$year-1][$month])
                && $deals[$year][$month]<$deals[$year-1][$month])$groups['review'][]=$month;
        }
        return $groups;
    }

    public static function compare(array $current,array $previous):array
    {
        if(!$previous || !$current || array_keys($current['series'])!==array_keys($previous['series']))return [];
        $rows=[];
        foreach($current['series'] as $i=>$r){
            $before=$previous['series'][$i]['n'];
            $now=$r['n'];
            $signal=match(true){
                count($current['series'])<2=>'Mes individual',
                $before>$previous['mean'] && $now>$current['mean']=>'Alta en ambos años',
                $before<$previous['mean'] && $now<$current['mean']=>'Baja en ambos años',
                $now>$current['mean']=>'Alta solo en el año elegido',
                default=>'Sin patrón común'
            };
            $rows[$i]=['before'=>$before,'now'=>$now,'delta'=>$now-$before,'signal'=>$signal];
        }
        return $rows;
    }
    public static function summarize(array $search,int $year,int $from,int $to):array
    {
        if(empty($search['count']) || $from<1 || $to>12 || $from>$to)return [];
        $series=[];
        for($i=$from;$i<=$to;$i++){
            $series[$i]=['n'=>0,'priced'=>0,'confirmed'=>0,'type'=>[],'area'=>[],'budget'=>[]];
        }
        foreach($search['crosses'] as $profile){
            $date=$profile['month'][0];
            $i=(int)substr($date,5);
            if(!isset($series[$i]) || $date!==sprintf('%04d-%02d',$year,$i))return [];
            $row=&$series[$i];
            $n=$profile['count'];
            $row['n']+=$n;
            if($profile['budget'][1]!=='missing')$row['priced']+=$n;
            if($profile['budget'][1]==='direct')$row['confirmed']+=$n;
            foreach(['type','area','budget'] as $key){
                [$value,$source]=$profile[$key];
                if($source==='missing'||$value==='Sin preferencia')continue;
                $row[$key][$value]=($row[$key][$value]??0)+$n;
            }
            unset($row);
        }
        $counts=array_column($series,'n');
        if(array_sum($counts)!==$search['count'])return [];
        $mean=$search['count']/count($series);
        $previous=null;
        foreach($series as &$row){
            $row['change']=$previous?100*($row['n']-$previous)/$previous:null;
            $previous=$row['n'];
            foreach(['type','area','budget'] as $key){
                $values=$row[$key];
                $top=$values?max($values):0;
                $names=array_keys($values,$top,true);
                $row[$key]=$top?implode(' / ',array_slice($names,0,2)).(count($names)>2?' …':'').' ('.$top.')':'—';
            }
        }
        unset($row);
        foreach($series as $i=>$r)$series[$i]['outcomes']=$search['outcomes'][$i]??[];
        return ['series'=>$series,'mean'=>$mean,'max'=>max($counts),'min'=>min($counts)];
    }
}
