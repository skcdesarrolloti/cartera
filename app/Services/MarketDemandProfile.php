<?php
declare(strict_types=1);
namespace App\Services;

final class MarketDemandProfile
{
    public static function load(int $year,int $from,int $to,bool $sales):array
    {
        $topic=$sales?'Venta':'Arriendo';
        $filter=['year'=>$year,'month_from'=>$from,'month_to'=>$to,'tema'=>$topic];
        $detail=['route'=>'reportes/tickets/conversion/detalle','rol'=>'gerencia','compradores'=>1,'limit'=>500]+$filter;
        $queries=['summary'=>['route'=>'reportes/tickets']+$filter,'detail'=>$detail];
        $result=$rows=[];
        $total=$unique=null;
        do{
            $batch=ReportesApi::many($queries,5,25);
            if(isset($queries['summary'])){
                $summary=self::decode($batch['summary']??[]);
                if((int)($summary['year']??0)===$year && ($summary['filters']['tema']??'')===$topic){
                    $result=self::activity($summary,$from,$to);
                }
            }
            $page=self::decode($batch['detail']??[]);
            $count=(int)($page['paginacion']['total']??-1);
            $total??=$count;
            $unique??=$page['resumen']['busquedas_unicas']??null;
            if(($page['tema']??'')!==$topic || $count<0 || $count!==$total || !is_array($page['filas']??null))return $result;
            foreach($page['filas'] as $row){
                $id=(int)($row['id']??0);
                $date=substr((string)($row['creada']??''),0,7);
                if(!$id || isset($rows[$id]) || ($row['tema']??'')!==$topic ||
                    $date<sprintf('%04d-%02d',$year,$from) || $date>sprintf('%04d-%02d',$year,$to))return $result;
                $rows[$id]=array_intersect_key($row,array_flip(['creada','id_busqueda','demanda','estado']));
            }
            if(count($rows)===$total)break;
            $cursor=(int)($page['paginacion']['siguiente_cursor']??0);
            if(!$page['filas'] || count($rows)>$total || $cursor<=($queries['detail']['cursor']??0))return $result;
            $queries=['detail'=>['cursor'=>$cursor]+$detail];
        }while(true);
        $profile=self::profile($rows,$sales);
        if($profile && ($unique===null || $profile['count']===(int)$unique))$result['search']=$profile;
        return $result;
    }

    private static function decode(array $pair):array
    {
        $data=json_decode((string)($pair[0]??''),true);
        return ($pair[1]??0)===200 && ReportesApi::valid($data)?$data:[];
    }

    public static function activity(array $data,int $from,int $to):array
    {
        $total=(int)($data['total_year']??-1);
        $sum=0;
        foreach($data['serie_mensual']??[] as $month){
            if($month['month']<$from || $month['month']>$to)return [];
            $sum+=(int)$month['total'];
        }
        if($sum!==$total)return [];
        $groups=[];
        foreach(['tipo_inmueble'=>'Tipo registrado','destinacion'=>'Destinación','uso'=>'Uso','medio'=>'Medio de la tarea'] as $field=>$label){
            $counts=[];
            foreach($data['por_'.$field]??[] as $row){
                $key=trim((string)$row['categoria'])?:'Sin dato';
                $counts[$key]=($counts[$key]??0)+(int)$row['total'];
            }
            if(array_sum($counts)!==$total)continue;
            arsort($counts);
            $groups[$label]=$counts;
        }
        return ['tasks'=>$total,'groups'=>$groups];
    }

    public static function profile(array $rows,bool $sales):array
    {
        $latest=[];
        foreach($rows as $row){
            if(($row['estado']['grupo']??'')==='excluida')continue;
            $key=trim((string)($row['id_busqueda']??''));
            if(!$key)return [];
            if(!isset($latest[$key]) || $row['creada']>=$latest[$key]['creada'])$latest[$key]=$row;
        }
        $segments=$zones=[];
        $typed=$located=$open=$priced=$complete=0;
        foreach($latest as $row){
            $d=$row['demanda']??[];
            $type=trim((string)($d['tipo_inmueble']??''));
            $areas=[];
            $accepted=($d['barrios_aceptados']??[])?:($d['barrios_pedidos']??[]);
            foreach($accepted as $area){
                $name=trim((string)(is_array($area)?($area['barrio']??''):$area));
                if($name!=='')$areas[mb_strtolower($name)]=$name;
            }
            ksort($areas);
            $free=!$areas && ($d['preferencia_barrio']??'')==='sin_preferencia';
            $price=$d[$sales?'precio_compra_maximo':'canon_tope']??null;
            $discarded=!$sales && ($d['canon_tope_descartado']??false)===true;
            if(!is_numeric($price)||$price<=0||strtoupper($d['moneda']??'COP')!=='COP'||$discarded)$price=null;
            $typed+=(int)($type!=='');
            $located+=(int)(bool)$areas;
            $open+=(int)$free;
            $priced+=(int)($price!==null);
            $complete+=(int)($type!=='' && ($areas||$free) && $price!==null);
            foreach($areas as $key=>$name){
                $zones[$key]??=['name'=>$name,'count'=>0];
                $zones[$key]['count']++;
            }
            $key=serialize([mb_strtolower($type),array_keys($areas),$free]);
            $segments[$key]??=['type'=>$type?:'Sin dato','area'=>$areas?implode(' o ',$areas):($free?'Sin preferencia':'Por confirmar'),'count'=>0,'prices'=>[]];
            $segments[$key]['count']++;
            if($price!==null)$segments[$key]['prices'][]=(float)$price;
        }
        foreach($segments as &$s){
            sort($s['prices']);
            $n=count($s['prices']);
            $s['priced']=$n;
            $s['median']=$n?($s['prices'][intdiv($n-1,2)]+$s['prices'][intdiv($n,2)])/2:null;
            unset($s['prices']);
        }
        unset($s);
        $order=static fn($a,$b)=>$b['count']<=>$a['count'];
        usort($segments,$order);
        usort($zones,$order);
        return ['count'=>count($latest)]+compact('typed','located','open','priced','complete','segments','zones');
    }
}
