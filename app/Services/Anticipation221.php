<?php
declare(strict_types=1);
namespace App\Services;

final class Anticipation221
{
    public static function history(bool $sales):array
    {
        $history=[];
        foreach([2025,2026] as $year){
            $cut=StrategicObjectivesService::closedMonth($year);
            if(!$cut)continue;
            try{
                $data=MarketDemandProfile::load($year,1,$cut,$sales,true);
                $trend=MarketDemandTrend::summarize($data['search']??[],$year,1,$cut);
                foreach($trend['series']??[] as $month=>$row)$history[$year][$month]=$row['n'];
            }catch(\Throwable){error_log("2.2.1 histórico pendiente $year");}
        }
        return $history;
    }

    public static function resources(bool $sales,array $team=[]):array
    {
        $line=$sales?'venta':'arriendo';
        $result=['plans'=>[],'inventory'=>null,'referred'=>null];
        try{
            $budget=AdvisorReview::readSeries(['plan'=>['route'=>'presupuestos/list','year'=>2027,'sin_cache'=>1]])['plan']['presupuestos']??[];
            $months=CompanyResults14::load(2027,0,0,['budgets'=>$budget])[2027]['months'];
            $references=[];
            $rent=$sales?[]:MarketDemandPlan::rental2027($team);
            if($sales)try{$references=MarketSalesTargets::load(2027,[],$budget);}catch(\Throwable){}
            foreach($months as $m=>$row){
                $ref=$sales?MarketSalesTargets::totals($references,$m):[];
                $capture=$row[$sales?21:5]['plan']??null;
                $deal=$row[$sales?25:9]['plan']??null;
                $buyers=array_map(static fn($p)=>$p['rows'][$m]['buyers']??null,$references);
                $need=$sales?($buyers&&!in_array(null,$buyers,true)?array_sum($buyers):null):($rent[$m][3]??null);
                $result['plans'][$m]=['need'=>$need,'capture'=>$capture??$ref['captureReference']??null,'deal'=>$deal??$ref['sales']??null,
                    'captureRef'=>$capture===null&&isset($ref['captureReference']),'dealRef'=>$deal===null&&isset($ref['sales'])];
            }
        }catch(\Throwable){error_log('2.2.1 presupuesto pendiente');}
        try{
            $today=new \DateTimeImmutable('today',new \DateTimeZone('America/Bogota'));
            $day=$today->format('Y-m-d');
            $query=MarketRefresh::queries('origenes',2026,0,min('2026-12-31',$day),false);
            $raw=AdvisorReview::readSeries(['current'=>['route'=>'reportes/oferta/cobertura','desde'=>$today->format('Y-m-01'),
                'fecha_corte'=>$day,'incluir_inmuebles'=>1],'links'=>$query['Captacion']]);
            $source=$raw['current']??[];
            $stock=MarketInventory::inventory($source);
            if(($stock['date']??null)===$day&&!empty($stock['units'])){
                $units=MarketBalance47::units($stock,$source,false);
                $result['zones']=[];
                foreach($units as $unit){
                    [$state,$operation,,$zone,$type]=$unit;
                    if($operation!==ucfirst($line))continue;
                    $key=DistrictCoverage::key((string)$zone).'|'.DistrictCoverage::key((string)$type);
                    $result['zones'][$key][$state]=($result['zones'][$key][$state]??0)+1;
                }
                $result['inventory']=self::counts($units,ucfirst($line))+['date'=>$day];
            }
            $links=MarketRefresh::project('origenes','Captacion',$raw['links']??[],0,2026)['links59']??null;
            if($links!==null&&$result['inventory']!==null){
                $match=Territory14::group($source['inmuebles'],$links);
                $result['referred']=array_sum(array_column($match['counts'][$line],1));
            }
        }catch(\Throwable){error_log('2.2.1 cobertura pendiente');}
        return $result;
    }

    public static function counts(array $units,string $topic):array
    {
        $counts=['ready'=>0,'renew'=>0,'check'=>0];
        foreach($units as $u)if($u[1]===$topic)$counts[$u[0]]++;
        return $counts;
    }
}
