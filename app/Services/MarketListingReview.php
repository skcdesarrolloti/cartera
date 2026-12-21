<?php
declare(strict_types=1);
namespace App\Services;

final class MarketListingReview
{
    public static function load(int $year,int $month):array
    {
        $today=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
        $from=sprintf('%04d-%02d-01',$year,$month?:1);
        $to=min($today->format('Y-m-d'),$month?(new \DateTimeImmutable($from))->format('Y-m-t'):"$year-12-31");
        if($from>$to)return ['future'=>true];
        $data=AdvisorReview::readSeries(['stock'=>['route'=>'reportes/oferta/cobertura','desde'=>$from,'fecha_corte'=>$to,'incluir_inmuebles'=>1]]);
        $stock=$data['stock']??[];
        if(substr($stock['corte']['fecha']??'',0,10)!==$to||substr($stock['corte']['ventana_desde']??'',0,10)!==$from)
            throw new \RuntimeException('Cobertura incompleta');
        return self::build(self::readMonths($from,$to),$stock['inmuebles'],$from,$to);
    }

    private static function readMonths(string $from,string $to):\Generator
    {
        $queries=[];
        foreach(range((int)substr($from,5,2),(int)substr($to,5,2)) as $m){
            $start=sprintf('%s-%02d-01',substr($from,0,4),$m);
            $queries[$m]=['route'=>'reportes/tickets/conversion/detalle','tema'=>'Arriendo','compradores'=>1,
                'rol'=>'gerencia','desde'=>$start,'hasta'=>min($to,(new \DateTimeImmutable($start))->format('Y-m-t')),'limit'=>500];
        }
        foreach(array_chunk($queries,4,true) as $batch){
            $responses=ReportesApi::many($batch,6,35);
            foreach($batch as $m=>$q){
                [$raw,$http]=$responses[$m]??[null,0];
                $d=json_decode((string)$raw,true);
                if($http!==200||!ReportesApi::valid($d)||!is_array($d['filas']??null)||count($d['filas'])!==(int)($d['paginacion']['total']??-1)){
                    unset($q['route']);
                    yield from MarketReconciliation::pages('reportes/tickets/conversion/detalle',$q,'filas','id');
                    continue;
                }
                foreach($d['filas'] as $t){
                    $date=substr($t['creada']??'',0,10);
                    if($date<$q['desde']||$date>$q['hasta'])throw new \RuntimeException('Período incorrecto.');
                    yield $t;
                }
            }
        }
    }

    private static function outcome(array $unit,string $first,string $to):array
    {
        $closed=$withdraw=$reason=$days=null;
        foreach($unit['intervalos']??[] as $span){
            $end=substr($span['fin']??'',0,10);
            if(!$end||$end<$first||$end>$to||!empty($span['fin_desconocido']))continue;
            $motive=trim((string)($span['motivo_fin']??''));
            if(DistrictCoverage::key($motive)==='arrendado'){
                if($closed&&$closed<=$end)continue;
                $closed=$end;
                $start=substr($span['inicio']??'',0,10);
                $days=$start&&$start<=$end?(new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days:null;
            }elseif(!$withdraw||$end>$withdraw){
                $withdraw=$end;
                $reason=$motive?:'Sin motivo registrado';
            }
        }
        $delivery=substr($unit['contrato_al_corte']['fecha_entrega']??'',0,10);
        $status='Sin cierre comprobado';
        if($closed)$status='Arrendado';
        elseif($delivery&&$delivery>=$first&&$delivery<=$to){$closed=$delivery;$status='Entregado';}
        elseif(!empty($unit['contrato_al_corte']))$status='Contrato sin vínculo temporal';
        elseif(($unit['situacion_al_corte']??'')==='disponible')$status='Disponible al corte';
        elseif($withdraw)$status='Retiro · '.$reason;
        return compact('closed','days','status');
    }

    public static function build(iterable $tickets,array $units,string $from,string $to):array
    {
        $refs=$searches=$counts=$rows=$lost=$first=$reasons=$ambiguous=[];
        foreach($units as $unit){
            $ref=$unit['ref']??'';
            if(!$ref||!in_array($unit['modalidad']??'',['arriendo','mixta'],true))continue;
            if(isset($refs[$ref])){
                foreach(['tipo','barrio','canon','estrato','intervalos','contrato_al_corte'] as $k)
                    if(($refs[$ref][$k]??null)!==($unit[$k]??null))$ambiguous[$ref]=true;
            }else $refs[$ref]=$unit;
        }
        $refs=array_diff_key($refs,$ambiguous);
        $missing=0;
        foreach($tickets as $t){
            $id=$t['id_busqueda']??null;
            $date=substr($t['creada']??'',0,10);
            if(($t['estado']['grupo']??'')==='excluida'||$date<$from||$date>$to)continue;
            if(!$id){$missing++;continue;}
            $searches[$id]??=['refs'=>[]];
            $search=&$searches[$id];
            foreach($t['demanda']['anuncios_relacionados']??[] as $ad){
                $ref=$ad['ref']??'';
                if(($ad['relacion']??'')!=='consultado'||!isset($refs[$ref]))continue;
                $search['refs'][$ref]=true;
                $first[$ref]=min($date,$first[$ref]??$date);
            }
            $order=[$t['creada'],$t['id']];
            if($order>($search['order']??[])){
                $search['order']=$order;
                $search['state']=$t['estado']['grupo']??'';
                $closure=$t['cierre']??[];
                $label=trim(str_replace('_',' ',(string)($closure['causa']??'')));
                $search['reason']=match($closure['tipo_causa']??''){
                    'declarada'=>$label?'Declarada · '.$label:'Sin causa',
                    'inferida'=>$label?'Inferida · '.$label:'Sin causa',
                    default=>'Sin causa'
                };
            }
            unset($search);
        }
        $linked=0;
        foreach($searches as $search){
            if(!$search['refs'])continue;
            $linked++;
            $failed=$search['state']==='perdida';
            if($failed)$lost[$search['reason']]=($lost[$search['reason']]??0)+1;
            foreach($search['refs'] as $ref=>$_){
                $counts[$ref]=($counts[$ref]??0)+1;
                $label=$failed?$search['reason']:match($search['state']){
                    'entregada'=>'Entrega registrada','postergada'=>'Postergada',default=>'En gestión o por aclarar'
                };
                $reasons[$ref][$label]=($reasons[$ref][$label]??0)+1;
            }
        }
        arsort($lost);
        arsort($counts);
        $leaders=[];
        foreach($counts as $ref=>$n){
            $u=$refs[$ref];
            $zone=$u['barrio']?:'Sin barrio';
            $key=DistrictCoverage::key($zone);
            $leaders[$key]??=$n;
            $lead=$n===$leaders[$key];
            $out=self::outcome($u,$first[$ref],$to);
            $dimensions=array_filter(['area'=>$u['area_privada_m2']??$u['area_m2']??null,'rooms'=>$u['habitaciones']??null],static fn($v)=>is_numeric($v)&&$v>0);
            $type=$u['tipo']??'Sin tipo';
            $price=$u['canon']??null;
            $stratum=$u['estrato']??null;
            $breakdown=$reasons[$ref];
            arsort($breakdown);
            $rows[]=compact('zone','type','stratum','price','dimensions','ref','n','lead','breakdown')+$out;
        }
        return compact('from','to','rows','lost','linked','missing')+['total'=>count($searches),'zones'=>count($leaders),'conflicts'=>count($ambiguous)];
    }
}
