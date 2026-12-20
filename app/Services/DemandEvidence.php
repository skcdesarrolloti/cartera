<?php
declare(strict_types=1);
namespace App\Services;

/** Una fila por búsqueda original. El historial se usa como evidencia, nunca como otra solicitud. */
final class DemandEvidence
{
    private static function clean(mixed $value):string
    {
        return is_scalar($value)?trim(preg_replace('/\s+/u',' ',str_replace('_',' ',(string)$value))):'';
    }

    private static function price(mixed $value):?int
    {
        return is_numeric($value)&&$value>0?(int)round((float)$value):null;
    }

    private static function median(array $values):?float
    {
        if(!$values)return null;
        sort($values,SORT_NUMERIC);
        $n=count($values);
        return ($values[intdiv($n-1,2)]+$values[intdiv($n,2)])/2;
    }

    public static function summarize(array $rows):array
    {
        $searches=[];
        foreach($rows as $id=>$r){
            $s=$r['estado'];
            if($s['grupo']==='excluida'||in_array($s['comercial']??'',['Captado','Recaptado','Duplicado','Vendido'],true))continue;
            $key=($r['id_busqueda']??null)?:$id;
            $searches[$key][$id]=$r;
        }
        $mentions=['all'=>[],'lost'=>[]];
        $profiles=$lostZones=$team=$reasons=$zones=$findings=$quotes=$limits=$sources=[];
        $stats=['total'=>0,'zones'=>0,'limit'=>0,'lost'=>0,'declarada'=>0,'inferida'=>0,'desconocida'=>0,'linked'=>0,'text'=>0,'areaNotes'=>0,'priceNotes'=>0,'bothNotes'=>0,'singlePrice'=>0];
        foreach($searches as $chain){
            ksort($chain,SORT_NUMERIC);
            $last=end($chain);
            $name=$last['responsable']['nombre']??'Sin asignar';
            $who=(int)($last['responsable']['id_empleado']??0);
            $team[$who]??=['name'=>$name]+array_fill_keys(array_keys($stats),0);
            $agent=&$team[$who];
            $areas=$notes=$textAreas=$textPrices=[];
            $rangeMin=$rangeMax=null;
            $limit=$quote=null;
            $delivered=false;
            $origin='';
            foreach($chain as $row){
                $d=$row['demanda']??[];
                $delivered=$delivered||($row['estado']['comercial']??'')==='Entregado'||!empty($row['controles']['entrega_vinculada']);
                foreach($d['barrios_pedidos']??$d['barrios']??[] as $z){
                    $label=self::clean(is_array($z)?($z['nombre']??$z['barrio']??''):$z);
                    if($label!=='')$areas[mb_strtolower($label)]=mb_convert_case($label,MB_CASE_TITLE,'UTF-8');
                }
                $minBudget=self::price($d['canon_minimo']??null);
                $maxBudget=self::price($d['canon_maximo']??null);
                if($minBudget&&$maxBudget&&$minBudget<=$maxBudget){
                    $rangeMin=$minBudget;
                    $rangeMax=$maxBudget;
                }
                $price=self::price($d['canon_tope']??null)??$rangeMax;
                if($price){
                    $limit=$price;
                    $origin=self::clean($d['canon_tope_fuente']??'')?:'Sin fuente específica';
                }
                $min=self::price($d['canon_cotizado']['minimo']??null);
                if($min)$quote=min($min,$quote??$min);
                foreach($d['extraidos_de_texto']??[] as $e){
                    $field=self::clean($e['campo']??'');
                    $value=self::clean($e['valor']??'');
                    if(!preg_match('/barrio|zona|canon|presupuesto|motivo|causa/i',$field)||$value==='')continue;
                    if($field==='barrio pedido')$textAreas[mb_convert_case($value,MB_CASE_TITLE,'UTF-8')]=true;
                    if($field==='canon tope'&&self::price($value))$textPrices[self::price($value)]=true;
                    $notes[]=implode(' · ',array_filter([$field.' '.$value,self::clean($e['fuente']??''),self::clean($e['confianza']??''),substr((string)($e['fecha']??''),0,10),self::clean($e['evento']??'')]));
                }
            }
            $lost=$last['estado']['grupo']==='perdida'&&!$delivered;
            $closure=$last['cierre']??[];
            $type=$closure['tipo_causa']??'desconocida';
            if(!in_array($type,['declarada','inferida'],true))$type='desconocida';
            $why=$type==='inferida'?($closure['causa_inferida']['motivo']??$closure['causa_inferida']['causa']??null):null;
            $why=self::clean($why??$closure['motivo']??$closure['causa']??'');
            if(!$why||$type==='desconocida'||mb_strtolower($why)==='sin determinar'){
                $why='Sin determinar';
                $type='desconocida';
            }
            $profiles[]=['date'=>reset($chain)['creada']??null,'asked'=>array_values($areas),'notes'=>array_keys($textAreas),'lost'=>$lost,
                'type'=>self::clean($last['demanda']['tipo_inmueble']??''),'limit'=>$limit,'rangeMin'=>$rangeMin,'rangeMax'=>$rangeMax];
            $flags=['total'=>true,'zones'=>(bool)$areas,'limit'=>(bool)$limit,'lost'=>$lost,
                'linked'=>$delivered&&$last['estado']['grupo']==='perdida','text'=>(bool)$notes];
            if($lost){
                $flags[$type]=true;
                $flags['areaNotes']=(bool)$textAreas;
                $flags['priceNotes']=(bool)$textPrices;
                $flags['bothNotes']=$textAreas&&$textPrices;
                $flags['singlePrice']=count($textPrices)===1;
                if($flags['singlePrice'])$agent['amounts'][]=array_key_first($textPrices);
            }
            foreach($lost?['all','lost']:['all'] as $set){
                foreach($textAreas as $district=>$_){
                    $mentions[$set]['districts'][$district]=($mentions[$set]['districts'][$district]??0)+1;
                }
                if($textAreas)$mentions[$set]['areas']=($mentions[$set]['areas']??0)+1;
                if($textPrices)$mentions[$set]['prices']=($mentions[$set]['prices']??0)+1;
                if(count($textPrices)===1)$mentions[$set]['amounts'][]=array_key_first($textPrices);
            }
            foreach($flags as $k=>$flag)if($flag){$agent[$k]++;$stats[$k]++;}
            if($limit){
                $limits[]=$limit;
                $sources[$origin]=($sources[$origin]??0)+1;
                if($quote)$quotes[]=[$limit,$quote];
            }
            foreach($areas as $label){
                $zones[$label]=($zones[$label]??0)+1;
                if($lost)$lostZones[$label]=($lostZones[$label]??0)+1;
            }
            if($lost)$reasons[$type][$why]=($reasons[$type][$why]??0)+1;
            if($notes||$areas||$limit||$lost){
                $findings[]=['id'=>(int)$last['id'],'name'=>$name,'areas'=>implode(', ',$areas),'limit'=>$limit,
                    'origin'=>$origin,'why'=>$lost?$why:'','type'=>$lost?$type:'','notes'=>array_unique($notes),
                    'stage'=>self::clean($last['motivo_embudo']['categoria']??''),'state'=>self::clean($last['estado']['comercial']??'')];
            }
            unset($agent);
        }
        foreach($reasons as $type=>$list)arsort($reasons[$type]);
        arsort($zones);
        arsort($lostZones);
        uasort($team,static fn($a,$b)=>$b['total']<=>$a['total']);
        foreach($mentions as $set=>$summary){
            if(!empty($summary['districts']))arsort($mentions[$set]['districts']);
            $mentions[$set]['median']=self::median($summary['amounts']??[]);
        }
        foreach($team as $who=>$person){
            $team[$who]['median']=self::median($person['amounts']??[]);
            unset($team[$who]['amounts']);
        }
        $median=self::median($limits);
        $above=count(array_filter($quotes,static fn($p)=>$p[1]>$p[0]));
        return compact('profiles','lostZones','mentions','stats','team','zones','sources','findings','median','above','reasons')+['paired'=>count($quotes)];
    }
}
