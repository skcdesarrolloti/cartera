<?php
declare(strict_types=1);
namespace App\Services;

final class CaptureAgents331
{
    public const MODES=['rent'=>'Arriendo','sale'=>'Venta','mixed'=>'Arriendo/Venta'];

    public static function read(int $year,int $month,int $cut):array
    {
        $queries=$extra=$result=[];
        $end=date('Y-m-t',strtotime(sprintf('%04d-%02d-01',$year,$month?:$cut)));
        foreach([$year-1,$year] as $y){
            foreach(MarketOrigins::queries($y,$month,$cut) as $k=>$q){
                if(!str_starts_with($k,'prior_'))$queries[$y.$k]=$q+['procedencia'=>'Captadores'];
            }
            $queries[$y.'list']=['route'=>'ejecucion/mensual','year'=>$y,'tipo'=>'Captaciones','area'=>'Arrendamientos','tipo_valor'=>'cantidad','incluir_detalle'=>1];
            $queries[$y.'closed']=['route'=>'reportes/negocios/cerrados','year'=>$y,'month_from'=>1,'month_to'=>$y==$year?($month?:$cut):12,'incluir_negocios'=>1];
        }
        $queries['stock']=['route'=>'reportes/oferta/cobertura','desde'=>($year-1).'-01-01','fecha_corte'=>$end,'incluir_inmuebles'=>1];
        $raw=AdvisorReview::readSeries($queries);
        $codes=$refs=$deals=$seen=[];
        foreach($raw['stock']['inmuebles']??[] as $i){
            $code=(string)($i['codigo_inmueble']??$i['promocion']['codigo']??'');
            if(ctype_digit($code)&&!empty($i['ref'])){
                $codes[$i['ref']]=$code;
                $refs[$code][$i['ref']]=true;
            }
        }
        foreach([$year-1,$year] as $y){
            $closed=$raw[$y.'closed']??[];
            $list=$closed['negocios']??[];
            if(!isset($closed['negocios']))foreach($closed['lineas']??[] as $line){
                foreach($line['negocios']??[] as $deal)$list[]=$deal+['linea'=>$line['linea']];
            }
            foreach($list as $d){
                $key=strtolower($d['linea']??'');
                $id=$d['id_negocio']??'';
                $day=substr($d['fecha_ejecucion']??'',0,10);
                if(!$id||!in_array($key,['arriendo','venta'],true)||$day>$end||substr($day,0,4)!==(string)$y)continue;
                if($key==='venta'&&(($d['intermediacion']??'')!=='propia'||!in_array($d['confirmada']??null,[true,1,'1'],true)))continue;
                $ref=$d['inmueble_ref']??$d['ref_inmueble']??$d['inmueble']['ref']??'';
                $code=(string)($d['codigo_inmueble']??$d['inmueble']['codigo']??'');
                if(!$ref&&count($refs[$code]??[])===1)$ref=array_key_first($refs[$code]);
                if($code!==''&&isset($codes[$ref])&&$codes[$ref]!==$code)$ref='';
                $seen[$key.$id][$ref]=[$key,$day];
            }
        }
        foreach($seen as $links)if(count($links)===1&&($ref=array_key_first($links)))$deals[$ref][]=reset($links);
        foreach([$year-1,$year] as $y){
            $all=[];
            foreach($raw[$y.'list']['items']??[] as $item){
                $m=(int)$item['month'];
                if(count($item['detalle']??[])!==(int)$item['ejecutado'])continue;
                foreach($item['detalle']??[] as $i){
                    if(($i['tipo_captacion']??'')!=='Nueva'||empty($i['ref']))continue;
                    $all[$i['categoria']][$i['id_empleado']][$m][$i['barrio']][]=$i;
                }
            }
            foreach(self::MODES as $mode=>$label){
                $base=$y.'new_'.$mode;
                $people=self::people($raw[$base]??[]);
                if($people===null)continue;
                $rent=$mode==='sale'?[]:self::people($raw[$y.'state_'.$mode]??[]);
                $sale=$mode==='rent'?[]:self::people($raw[$y.($mode==='mixed'?'sold_mixed':'state_sale')]??[]);
                $result[$y][$mode]=['people'=>$people,'rent'=>$rent,'sale'=>$sale,'pool'=>$all[$label]??[],'types'=>$raw[$base]['por_tipo']??[]];
                foreach($people as $id=>$p)if($id>0)$extra[$base.'_'.$id]=$queries[$base]+['id_empleado'=>$id];
            }
        }
        $details=$extra?AdvisorReview::readSeries($extra):[];
        foreach($result as $y=>$groups)foreach($groups as $mode=>$g){
            foreach($g['people'] as $id=>$p){
                $report=$details[$y.'new_'.$mode.'_'.$id]??[];
                if(self::people($report)!==[$id=>$p])continue;
                $result[$y][$mode]['rows'][$id]=self::match($report,$g['pool'][$id]??[],$codes,$deals,$mode);
            }
            unset($result[$y][$mode]['pool']);
        }
        return $result;
    }

    public static function people(array $r):?array
    {
        $n=$r['total_year']??null;
        if(!is_numeric($n)||$n<0)return null;
        $people=[];
        foreach($r['por_procedencia']??[] as $p)if($p['categoria']!=='Captadores')return null;
        if(array_sum(array_column($r['por_procedencia']??[],'total'))!=(int)$n)return null;
        foreach($r['por_funcionario']??[] as $p){
            $id=(int)$p['func_id'];
            if(isset($people[$id]))return null;
            $people[$id]=[trim($p['funcionario']??'')?:'Sin identificar',(int)$p['total']];
        }
        return array_sum(array_column($people,1))==(int)$n?$people:null;
    }

    public static function match(array $r,array $pool,array $codes,array $deals,string $mode):array
    {
        $rows=$types=[];
        foreach($r['por_tipo_por_mes']??[] as $t)$types[(int)$t['month']][$t['categoria']]=(int)$t['total'];
        foreach($r['por_barrio_por_mes']??[] as $b){
            $m=(int)$b['month'];
            $zone=$b['categoria'];
            $n=(int)$b['total'];
            $options=array_filter($pool[$m][$zone]??[],static fn($i)=>isset($types[$m][$i['tipo_inmueble']]));
            if(count($options)!==$n||count(array_unique(array_column($options,'ref')))!==$n){
                $rows[]=[$m,$zone,count($types[$m]??[])===1?array_key_first($types[$m]):'Por verificar',$n,'','Pendiente de identificar'];
                continue;
            }
            foreach($options as $i){
                $ref=$i['ref'];
                $day=substr($i['fecha_publicacion']??'',0,10);
                $status='Sin cruce confirmado';
                foreach($deals[$ref]??[] as [$line,$date]){
                    if($day&&$date>=$day&&($mode==='mixed'||$line===strtolower(self::MODES[$mode]))){
                        $status=ucfirst($line).' · '.$date;
                        break;
                    }
                }
                $rows[]=[$m,$zone,$i['tipo_inmueble'],1,$codes[$ref]??'',$status];
            }
        }
        return $rows;
    }
}
