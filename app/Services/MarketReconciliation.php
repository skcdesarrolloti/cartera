<?php
declare(strict_types=1);
namespace App\Services;

final class MarketReconciliation
{
    public static function pages(string $route,array $filter,string $list,string $id):\Generator
    {
        $total=$stamp=null;
        $seen=$cursors=[];
        do{
            [$raw,$http]=ReportesApi::send($route,$filter+['limit'=>500],false,6,40);
            $data=json_decode((string)$raw,true);
            unset($raw);
            if($http!==200||!ReportesApi::valid($data)||!is_array($data[$list]??null))
                throw new \RuntimeException("Consulta de $list pendiente (HTTP $http).");
            $page=$data['paginacion']??[];
            $total??=(int)($page['total']??-1);
            $stamp??=$data['control']['huella']??'';
            if($total<0||$total!==(int)($page['total']??-1)||$stamp!==($data['control']['huella']??''))
                throw new \RuntimeException('El corte cambió durante la consulta.');
            foreach($data[$list] as $row){
                $key=$row[$id]??'';
                if(!$key||isset($seen[$key]))throw new \RuntimeException('Identificador ausente o repetido. Actualiza el corte.');
                $seen[$key]=true;
                yield $row;
            }
            $cursor=$page['siguiente_cursor']??null;
            if(!$cursor||isset($cursors[$cursor])||!$data[$list])break;
            $cursors[$cursor]=true;
            $filter['cursor']=$cursor;
        }while(count($seen)<$total);
        if(count($seen)!==$total)throw new \RuntimeException('Consulta incompleta. No se suman páginas parciales.');
    }

    public static function load(array $plan):array
    {
        $end=$plan['end'];
        $year=(int)substr(PropertyNeeds::START,0,4);
        $queries=[
            'execution'=>['route'=>'ejecucion/mensual','year'=>$year,'tipo'=>'Captaciones','area'=>'Arrendamientos','tipo_valor'=>'cantidad','incluir_detalle'=>1],
            'offer'=>['route'=>'reportes/oferta/cobertura','desde'=>"$year-01-01",'fecha_corte'=>min("$year-12-31",$end),'incluir_inmuebles'=>1]
        ];
        $data=AdvisorReview::readSeries($queries);
        $refs=$execution=[];
        foreach($data['offer']['inmuebles']??[] as $r)if(!empty($r['ref']))$refs[$r['ref']]=true;
        foreach($data['execution']['items']??[] as $item)foreach($item['detalle']??[] as $r){
            if(empty($r['_ID']))continue;
            $execution[$r['_ID']]=$r['ref']??'';
        }
        $control=['year'=>$year,'matched'=>count(array_filter($execution,static fn($ref)=>isset($refs[$ref]))),
            'execution'=>count($execution),'unique'=>count(array_unique(array_filter($execution)))];
        $events=self::pages('reportes/captaciones/eventos',['desde'=>PropertyNeeds::START,'hasta'=>$end],'eventos','id_evento');
        return self::match($plan,$events)+$control;
    }

    public static function match(array $plan,iterable $events):array
    {
        $cycles=$refs=$results=$used=$byRef=[];
        $read=$inPeriod=$missing=0;
        foreach($events as $e){
            $read++;
            $day=substr($e['fecha']??'',0,10);
            if(!$day){$missing++;continue;}
            if($day<PropertyNeeds::START||$day>$plan['end'])continue;
            $inPeriod++;
            $ref=$e['ref']??'';
            $cycle=$e['id_ciclo']??$e['id_captacion']??'';
            if(!$ref||!$cycle){$missing++;continue;}
            $refs[$ref]=true;
            $cycles[$ref][$cycle][]=$e;
        }
        foreach($cycles as $ref=>$group)foreach($group as $eventsOfCycle){
            usort($eventsOfCycle,static fn($a,$b)=>strcmp($a['fecha'],$b['fecha']));
            $capture=$publish=$close=$withdraw=$candidate=null;
            foreach($eventsOfCycle as $e){
                $kind=$e['tipo'];
                $day=substr($e['fecha'],0,10);
                if($kind==='anulada')continue 2;
                if($kind==='captada'){
                    $u=$e['actual']??[];
                    if(!in_array(DistrictCoverage::key($u['modalidad']??''),['arriendo','mixta','arriendo/venta'],true))continue;
                    $capture=$day;
                    $candidate=$e;
                }elseif($kind==='publicada'||$kind==='reactivada'){
                    $publish??=$day;
                    $withdraw=null;
                }elseif($kind==='retirada')$withdraw=$day;
                elseif($kind==='colocada'&&DistrictCoverage::key($e['operacion']??'')==='arriendo')$close=$day;
            }
            if(!$candidate)continue;
            $u=$candidate['actual'];
            $price=$candidate['al_evento']['canon']??$u['canon']??0;
            $approx=empty($candidate['al_evento']['canon'])||!empty($candidate['al_evento']['ficha_modificada_despues']);
            foreach($plan['rows'] as $id=>$slot){
                if(DistrictCoverage::key($slot['zone'])!==DistrictCoverage::key($u['barrio']??'')
                    ||DistrictCoverage::key($slot['type'])!==DistrictCoverage::key($u['tipo']??'')
                    ||(string)$slot['stratum']!==(string)($u['estrato']??'')||!is_numeric($price)||$price<=0
                    ||$price<$slot['low']||$price>=$slot['high'])continue;
                $byRef[$ref][$id]=compact('ref','capture','publish','close','withdraw','approx','price');
            }
        }
        $totals=['capture'=>0,'publish'=>0,'close'=>0,'withdraw'=>0];
        foreach($plan['rows'] as $id=>$slot){
            $matches=[];
            foreach($byRef as $ref=>$options){
                if(count($options)!==1||!isset($options[$id])||isset($used[$ref]))continue;
                if(!empty($slot['property'])&&strcasecmp($slot['property'],(string)$ref)!==0)continue;
                $matches[]=$options[$id];
            }
            if(!$matches)continue;
            $score=static fn($x)=>[$x['close']!==null,!$x['withdraw'],(bool)$x['publish'],!$x['approx'],$x['capture'],$x['ref']];
            usort($matches,static fn($a,$b)=>$score($b)<=>$score($a));
            $best=$matches[0];
            $used[$best['ref']]=true;
            $results[$id]=$best+['alternatives'=>count($matches)-1];
            foreach($totals as $k=>$_)if($best[$k]&&($k!=='withdraw'||!$best['close']))$totals[$k]++;
        }
        return compact('results','totals','read','inPeriod','missing')+['references'=>count($refs)];
    }
}
