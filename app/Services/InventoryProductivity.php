<?php
declare(strict_types=1);
namespace App\Services;

final class InventoryProductivity
{
    private static function countOf(mixed $value):?int
    {
        return is_scalar($value)&&!is_bool($value)&&ctype_digit((string)$value)?(int)$value:null;
    }

    public static function build(array $stock,array $closed,string $from,string $end):array
    {
        if(substr($stock['corte']['fecha']??'',0,10)!==$end||substr($stock['corte']['ventana_desde']??'',0,10)!==$from)return [];
        $items=$codes=$conflict=[];
        foreach($stock['inmuebles']??[] as $r){
            $ref=$r['ref']??'';
            $mode=$r['modalidad']??'';
            if(!$ref||!in_array($mode,['arriendo','venta','mixta'],true))continue;
            $p=$r['promocion']??[];
            $code=trim((string)($r['codigo_inmueble']??$p['codigo']??''));
            if(!ctype_digit($code))$code='';
            if($code!=='')$codes[$code][$ref]=true;
            $active=($r['situacion_al_corte']??null)==='disponible';
            $days=empty($r['dias_publicado']['incierto'])?self::countOf($r['dias_publicado']['dias']??null):null;
            $published=$active||$days>0;
            if($mode==='arriendo'&&!empty($r['contrato_al_corte']))$active=false;
            $latest='';$duration=null;
            foreach($r['intervalos']??[] as $span){
                $lo=substr((string)($span['inicio']??''),0,10);
                $hi=empty($span['fin_desconocido'])?substr((string)($span['fin']??''),0,10):'';
                if(!$active&&$hi>=$from&&$hi<=$end&&$hi>=$latest){
                    $duration=$hi===$latest?null:InventoryStrategy::elapsed($lo,$hi);
                    $latest=$hi;
                }
                if(($lo>=$from&&$lo<=$end)||($hi>=$from&&$hi<=$end)||
                    ($lo&&$lo<$from&&($hi>$end||(!$hi&&!empty($span['vigente'])))))$published=true;
            }
            if(!$published)continue;
            $since=$p['desde']??'';
            $until=$p['hasta']??'';
            $valid=$since>=$from&&$until<=$end&&$since<=$until;
            $row=['code'=>$code,'mode'=>$mode,'type'=>$r['tipo']??'—','zone'=>$r['barrio']??'—','active'=>$active,'days'=>$days,
                'vitrine'=>$active?InventoryStrategy::age($r,$end):$duration,
                'queries'=>self::countOf($r['consultas']['tareas']??null),'quotes'=>$valid?self::countOf($p['cotizaciones']??null):null,
                'visits'=>$valid?self::countOf($p['visitas']??null):null,'contracts'=>$valid?self::countOf($p['contratos']??null):null,
                'period'=>$valid?$since.' / '.$until:null,'deals'=>[]];
            if(isset($items[$ref])&&$items[$ref]!==$row)$conflict[$ref]=true;
            $items[$ref]=$row;
        }
        $items=array_diff_key($items,$conflict);
        foreach($items as $ref=>$row)if($row['active'])$items[$ref]['stockRef']=$ref;
        $summary=[];
        foreach($closed['lineas']??[] as $line){
            $key=strtolower($line['linea']??'');
            if(!in_array($key,['venta','arriendo'],true))continue;
            if(isset($closed['negocios']))$line['negocios']=array_filter($closed['negocios'],static fn($d)=>strtolower($d['linea']??'')===$key);
            $month=substr($from,0,7)===substr($end,0,7)?(int)substr($from,5,2):0;
            $project=MarketClosedDeals::project($line,$key==='venta',$month,(int)$from);
            $links=[];
            foreach($line['negocios']??[] as $d){
                $id=trim((string)($d['id_negocio']??''));
                $date=substr($d['fecha_ejecucion']??'',0,10);
                if(!$id||$date<$from||$date>$end||strtolower($d['linea']??$key)!==$key)continue;
                if($key==='venta'&&(($d['intermediacion']??'')!=='propia'||!in_array($d['confirmada']??null,[true,1,'1'],true)))continue;
                $ref=$d['inmueble_ref']??$d['ref_inmueble']??$d['inmueble']['ref']??'';
                $code=(string)($d['codigo_inmueble']??$d['inmueble']['codigo']??'');
                if(!$ref&&count($codes[$code]??[])===1)$ref=array_key_first($codes[$code]);
                if($code!==''&&!isset($codes[$code][$ref]))$ref='';
                $links[$id][$ref]=true;
            }
            $n=0;
            foreach($links as $refs){
                $ref=array_key_first($refs);
                if(count($refs)!==1||!isset($items[$ref])||!in_array($items[$ref]['mode'],[$key,'mixta'],true))continue;
                $items[$ref]['deals'][$key]=($items[$ref]['deals'][$key]??0)+1;
                $n++;
            }
            $total=count($project['rows']);
            $summary[$key]=['total'=>$total,'matched'=>$n,'complete'=>$project['complete']&&!$project['unconfirmed']&&$n===$total&&count($links)===$total,
                'reconciled'=>$project['complete'],'excluded'=>$project['unconfirmed']];
        }
        return ['from'=>$from,'end'=>$end,'rows'=>array_values($items),'summary'=>$summary,'conflicts'=>count($conflict)];
    }
}
