<?php
declare(strict_types=1);
namespace App\Services;

/** Descriptive diagnostics only; never adjusts or deletes historical observations. */
final class BillingDiagnosticService
{
    private static function median(array $values):?float
    {
        if(!$values)return null;sort($values,SORT_NUMERIC);$n=count($values);return $n%2?(float)$values[intdiv($n,2)]:($values[$n/2-1]+$values[$n/2])/2;
    }
    public static function build(array $records,int $baseYear):array
    {
        $series=[];$years=[];$pairs=[];$skipped=[];$rolling=[];
        for($year=$baseYear-4;$year<=$baseYear;$year++){
            $values=[];$kinds=[];$real=0;$estimated=0;
            for($month=1;$month<=12;$month++){
                $date=sprintf('%04d-%02d',$year,$month);$row=$records[$date]??['value'=>null,'kind'=>'real'];$value=$row['value'];$kind=$row['kind'];
                $values[$month]=$value;$kinds[$month]=$kind;if($value!==null){$kind==='real'?$real++:$estimated++;}
                $rolling[]=$value!==null&&$kind==='real'?(float)$value:null;$window=array_slice($rolling,-12);$average=count($window)===12&&!in_array(null,$window,true)?array_sum($window)/12:null;
                $series[]=['date'=>$date,'value'=>$value,'kind'=>$kind,'moving_average_12'=>$average];
                $previous=sprintf('%04d-%02d',$year-1,$month);$prior=$records[$previous]??null;
                if($year>$baseYear-4){
                    if($value!==null&&$kind==='real'&&$prior&&$prior['kind']==='real'&&$prior['value']!==null&&$value>0&&$prior['value']>0)$pairs[]=['date'=>$date,'previous_date'=>$previous,'value'=>$value,'previous'=>$prior['value'],'log_growth'=>log($value/$prior['value']),'growth_pct'=>($value/$prior['value']-1)*100];
                    else $skipped[]=$date;
                }
            }
            $complete=$real+$estimated===12;$total=$complete?round(array_sum($values),2):null;$shares=[];foreach($values as$m=>$v)$shares[$m]=$total!==null&&$total>0&&$v!==null?$v/$total*100:null;
            $years[$year]=['values'=>$values,'kinds'=>$kinds,'total'=>$total,'known_total'=>round(array_sum($values),2),'real_months'=>$real,'estimated_months'=>$estimated,'shares_pct'=>$shares];
        }
        $median=self::median(array_column($pairs,'log_growth'));$mad=$median===null?null:self::median(array_map(static fn($p)=>abs($p['log_growth']-$median),$pairs));$usable=count($pairs)>=24&&$mad!==null&&$mad>1e-12;$candidates=[];
        foreach($pairs as&$pair){$pair['modified_z']=$usable?.6745*($pair['log_growth']-$median)/$mad:null;$pair['candidate']=$pair['modified_z']!==null&&abs($pair['modified_z'])>3.5;if($pair['candidate'])$candidates[]=$pair;}unset($pair);
        return ['series'=>$series,'years'=>$years,'outliers'=>['method'=>'Variación interanual logarítmica y puntuación Z modificada','pairs'=>$pairs,'pair_count'=>count($pairs),'median_log_growth'=>$median,'mad'=>$mad,'threshold'=>3.5,'status'=>$usable?'available':(count($pairs)<24?'insufficient_pairs':'insufficient_dispersion'),'candidates'=>$candidates,'skipped'=>$skipped,'excluded_count'=>0]];
    }
}
