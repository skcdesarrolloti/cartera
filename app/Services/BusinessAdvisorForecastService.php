<?php
declare(strict_types=1);
namespace App\Services;

/** Comparación de metas individuales. Nunca cambia por sí sola la meta empresarial. */
final class BusinessAdvisorForecastService
{
    private static function distribution(?float $total,array $weights,bool $whole):array
    {
        if($total===null)return array_fill(1,12,null);
        if($total===0.)return array_fill(1,12,$whole?0:0.);
        $sum=array_sum($weights);if($sum<=0)return array_fill(1,12,null);
        $weights=array_map(static fn($w)=>$w/$sum,$weights);
        $v=BillingSeasonalityService::allocate($whole?round($total)/100:$total,$weights);
        return $whole?array_map(static fn($x)=>(int)round($x*100),$v):$v;
    }

    private static function errors(array $tests,array $active,float $factor):array
    {
        $errors=[];foreach($tests as$t){$e=0.;foreach($t['months']as$m)if(in_array((int)substr($m['date'],5),$active,true))$e+=$m['error']/$factor;$errors[]=$e;}
        return ['n'=>count($errors),'rmse'=>$errors?sqrt(array_sum(array_map(static fn($e)=>$e*$e,$errors))/count($errors)):null];
    }

    private static function engine(array $records,int $year,?float $base,float $factor,int $estimated):array
    {
        $p=BillingForecastService::defaults($year);$p['records']=$records;$p['defer_busy_forecast']=true;
        $c=['base_total'=>$base===null?null:$base*$factor,'base_estimated_months'=>$estimated,'target_inflation'=>['pct'=>null],'models'=>['analyst'=>['annual'=>$base===null?null:$base*$factor]],'scenarios'=>[]];
        return BillingAdvancedForecastService::calculate($p,$c);
    }

    /** Keep matched count/canon errors together, aligned to the forecast calendar month. */
    private static function paths(array $counts,array $canons,array $active):array
    {
        $paths=[];$values=array_column($canons['annual_tests']??[],null,'origin');
        foreach($counts['annual_tests']??[]as$test){$paired=$values[$test['origin']]??null;if(!$paired||$test['start']!==$paired['start']||$test['end']!==$paired['end']||count($test['months'])!==12||count($paired['months'])!==12)continue;
            $byDate=array_column($paired['months'],null,'date');$q=$v=0.;$seen=[];$valid=true;
            foreach($test['months']as$r){$m=(int)substr($r['date'],5);if(isset($seen[$m])||!isset($byDate[$r['date']])){$valid=false;break;}$seen[$m]=true;if(!in_array($m,$active,true))continue;
                $qc=$counts['months'][$m]??null;$vc=$canons['months'][$m]??null;if(!is_numeric($qc)||!is_numeric($vc)){$valid=false;break;}$monthCount=max(0.,$qc/1e6+$r['error']/1e6);$q+=$monthCount;$v+=$monthCount<=0?0.:max(0.,$vc+$byDate[$r['date']]['error']);
            }
            if($valid&&count($seen)===12)$paths[]=['origin'=>$test['origin'],'start'=>$test['start'],'end'=>$test['end'],'count'=>(int)round($q),'canon'=>round($v,2)];
        }return $paths;
    }

    public static function calculate(array $plan,array $target):array
    {
        $year=(int)($target['year']??0)-1;if($year<2023)return [];
        $years=$plan['statistics']['years']??[];$out=[];
        foreach($plan['advisors']as$a){
            $active=$a['start']!==null&&$a['end']!==null?range($a['start'],$a['end']):[];
            $id=$a['source_id'];$first=null;
            foreach($years as$y=>$annual)foreach($annual['complete_months']??[]as$m)if(($annual['advisors'][$id]['months'][$m]['count']??0)>0){$date=sprintf('%04d-%02d',$y,$m);if($first===null||$date<$first)$first=$date;}
            $recordsCount=$recordsCanon=BillingForecastService::defaults($year)['records'];$history=[];
            foreach($years as$y=>$annual){$months=[];foreach($annual['complete_months']??[]as$m){$row=$annual['advisors'][$id]['months'][$m]??null;
                    // Un informe completo sin negocios del responsable documenta cero captaciones;
                    // no afirma que estuviera contratado ni mide productividad por mes trabajado.
                    if($row===null&&!isset($annual['advisors'][$id]))$row=['count'=>0,'canon'=>0.];
                    if(!is_array($row)||!isset($row['count'],$row['canon']))continue;
                    $months[$m]=['count'=>(float)$row['count'],'canon'=>(float)$row['canon']];$date=sprintf('%04d-%02d',$y,$m);
                    if($first!==null&&$date>=$first&&isset($recordsCount[$date])){$recordsCount[$date]=['value'=>$row['count']*1e6,'kind'=>'real','notes'=>'API · mes completo'];$recordsCanon[$date]=['value'=>(float)$row['canon'],'kind'=>'real','notes'=>'API · mes completo'];}
                }$history[(int)$y]=['months'=>$months,'count'=>array_sum(array_column($months,'count')),'canon'=>array_sum(array_column($months,'canon')),'real_months'=>count($months)];}
            $base=$history[$year]['months']??[];$estimated=[];
            if(!$a['new']&&$first!==null)for($m=1;$m<=12;$m++)if(!isset($base[$m])){
                $prior=$history[$year-1]['months'][$m]??null;$real=$history[$year]['months']??[];
                if($prior!==null)$base[$m]=$prior;elseif($real)$base[$m]=['count'=>array_sum(array_column($real,'count'))/count($real),'canon'=>array_sum(array_column($real,'canon'))/count($real)];
                if(isset($base[$m]))$estimated[]=$m;
            }
            $hasBase=$a['new']?false:count($base)===12&&$first!==null;
            $baseCount=$baseCanon=null;
            if($hasBase){$baseCount=$baseCanon=0.;foreach($active as$m){$baseCount+=$base[$m]['count'];$baseCanon+=$base[$m]['canon'];}}
            elseif($a['new']&&$a['reference_count']!==null&&$a['reference_canon']!==null){$baseCount=$a['reference_count']*count($active);$baseCanon=$baseCount*$a['reference_canon'];}
            $models=[];$recommended=null;$best=INF;$meta=['history_n'=>0,'last_real'=>null,'train_start'=>null,'train_n'=>0];
            if(!$a['new']&&$first!==null){
                $annualCount=$hasBase?array_sum(array_column($base,'count')):null;$annualCanon=$hasBase?array_sum(array_column($base,'canon')):null;
                $counts=self::engine($recordsCount,$year,$annualCount,1e6,count($estimated));$canons=self::engine($recordsCanon,$year,$annualCanon,1.,count($estimated));
                $meta=array_intersect_key($counts,array_flip(['history_n','last_real','train_start','train_n']));
                foreach(BillingAdvancedModelService::LABELS as$key=>$label){$c=$counts['models'][$key];$v=$canons['models'][$key];$available=$c['available']&&$v['available'];$q=$value=null;
                    if($available){$q=$value=0.;foreach($active as$m){$q+=$c['months'][$m]/1e6;$value+=$v['months'][$m];}$value=round($value,2);}
                    $err=self::errors($c['annual_tests'],$active,1e6);$errValue=self::errors($v['annual_tests'],$active,1.);
                    $trace=$c['trace'];if($trace){$trace['formula']=str_replace(' × 1.000.000','',$trace['formula']);$trace['scale']=1.;$trace['unit']='Negocios';unset($trace['calibration']);}
                    $models[$key]=['label'=>$label,'available'=>$available,'count'=>$q===null?null:(int)round($q),'count_unrounded'=>$q,'canon'=>$value,'rmse_count'=>$err['rmse'],'rmse_canon'=>$errValue['rmse'],'tests'=>$err['n'],'reason'=>implode(' ',array_unique(array_filter([$c['reason'],$v['reason']]))),'growth_pct'=>$baseCount>0&&$q!==null?100*(round($q)/$baseCount-1):null,'trace'=>$trace,'risk_paths'=>self::paths($c,$v,$active),'risk_nonoverlap'=>$counts['nonoverlapping_annual_windows']??0];
                    if($active&&$available&&$err['n']>=6&&$err['rmse']!==null&&$err['rmse']<$best){$best=$err['rmse'];$recommended=$key;}
                }
            }
            $selected=$a['forecast_model']??'auto';if($selected==='auto')$selected=$recommended;$reference=$selected!==null?($models[$selected]??null):null;
            $weightsCount=$weightsCanon=array_fill(1,12,0.);$profileYears=[];
            foreach(range($year-3,$year)as$y){$m=$y===$year&&$hasBase?$base:($history[$y]['months']??[]);if(count($m)!==12)continue;$tc=array_sum(array_column($m,'count'));$tv=array_sum(array_column($m,'canon'));if($tc<=0||$tv<=0)continue;$profileYears[]=$y;foreach($active as$i){$weightsCount[$i]+=$m[$i]['count']/$tc;$weightsCanon[$i]+=$m[$i]['canon']/$tv;}}
            $profileSource='Promedio de participaciones de '.implode(', ',$profileYears);
            if(!$profileYears){foreach($active as$m){$weightsCount[$m]=$target['months'][$m]['count']??0;$weightsCanon[$m]=$target['months'][$m]['canon']??0;}$profileSource='Estacionalidad de la meta empresarial: hipótesis sin años individuales completos';}
            $pct=$a['commercial_growth_pct']??null;$goalCount=$pct!==null&&$baseCount!==null?(int)round($baseCount*(1+$pct/100)):null;$goalCanon=$pct!==null&&$baseCanon!==null?round($baseCanon*(1+$pct/100),2):null;
            $reason=$a['new']?'Sin histórico personal: referencia de capacidad editable.':($recommended===null?'No hay seis pruebas históricas comparables para recomendar un modelo.':'Menor RMSE de cantidad en pruebas retrospectivas comunes para los meses disponibles.');
            $out[$a['id']]=['name'=>$a['name'],'base_year'=>$year,'year'=>$year+1,'active_months'=>$active,'base_count'=>$baseCount,'base_canon'=>$baseCanon,'base_estimated_months'=>$estimated,'history'=>$history,'models'=>$models,'recommended'=>$recommended,'selected'=>$selected,'reference'=>$reference,'reason'=>$reason,'sample'=>$meta,'profile_source'=>$profileSource,'profile_years'=>$profileYears,'growth_pct'=>$pct,'goal_count'=>$goalCount,'goal_canon'=>$goalCanon,'months_count'=>self::distribution($goalCount===null?null:(float)$goalCount,$weightsCount,true),'months_canon'=>self::distribution($goalCanon,$weightsCanon,false),'gap_count'=>$goalCount!==null&&($reference['count']??null)!==null?$goalCount-$reference['count']:null,'reference_months_count'=>self::distribution(isset($reference['count'])?(float)$reference['count']:null,$weightsCount,true),'reference_months_canon'=>self::distribution($reference['canon']??null,$weightsCanon,false),'analysis_version'=>1,'gap_canon'=>$goalCanon!==null&&($reference['canon']??null)!==null?round($goalCanon-$reference['canon'],2):null];
        }
        return $out;
    }
}
