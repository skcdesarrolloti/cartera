<?php
declare(strict_types=1);
namespace App\Services;

/** Pronósticos mensuales sin estacionalidad. Distingue facturación mensual de saldos contables de referencia. */
final class BillingForecastService
{
    public const CODE='13802001';
    public const METHODS=['naive'=>'Último valor real/disponible','mean'=>'Promedio histórico continuo','moving3'=>'Promedio de los últimos 3 meses','drift'=>'Deriva entre primer y último mes','trend'=>'Tendencia lineal','ses'=>'Suavizamiento exponencial simple','analyst'=>'% de crecimiento del analista'];

    public static function defaults(int $year): array
    {
        $records=[];for($y=$year-4;$y<=$year;$y++)for($m=1;$m<=12;$m++)$records[sprintf('%04d-%02d',$y,$m)]=['value'=>null,'kind'=>'real','notes'=>''];
        return ['schema'=>1,'close_mode'=>'december_only','allocation_mode'=>'model','inflation'=>BillingInflationService::defaults($year),'basis'=>'billing','base_year'=>$year,'records'=>$records,'growth_pct'=>0.,'alpha'=>.3,'close_method'=>'naive','selected'=>'naive','foundation'=>'','observations'=>''];
    }

    public static function validate(array $raw,int $year): array
    {
        if($year<2023||$year>2198)throw new \InvalidArgumentException('Año base fuera del rango permitido.');
        $out=self::defaults($year);
        if(isset($raw['account_code'])){if(!is_string($raw['account_code'])||!preg_match('/^4[0-9]{1,19}$/',$raw['account_code']))throw new \InvalidArgumentException('Cuenta de ingresos inválida.');$out['account_code']=$raw['account_code'];$out['account_name']=is_string($raw['account_name']??null)?mb_substr($raw['account_name'],0,250):'';}
        $out['no_budget']=($raw['no_budget']??false)===true;$out['no_budget_reason']=is_string($raw['no_budget_reason']??null)?trim($raw['no_budget_reason']):'';
        if($out['no_budget']&&(!isset($out['account_code'])||mb_strlen($out['no_budget_reason'])<8||mb_strlen($out['no_budget_reason'])>2000))throw new \InvalidArgumentException('Documenta la decisión de no presupuestar esta cuenta de ingresos.');
        if(isset($raw['commercial_budget'])){if(!IncomeOpportunityBudgetService::supports($out['account_code']??'')||!is_array($raw['commercial_budget']))throw new \InvalidArgumentException('El presupuesto por operaciones corresponde a corretajes o avalúos.');$out['commercial_budget']=IncomeOpportunityBudgetService::validate($raw['commercial_budget']);}
        $out['seasonality_basis']=$raw['seasonality_basis']??'real_only';if(!in_array($out['seasonality_basis'],['real_only','recent_four_provisional'],true))throw new \InvalidArgumentException('Base de estacionalidad inválida.');
        $out['close_mode']=$raw['close_mode']??'december_only';if(!in_array($out['close_mode'],['manual','december_only','last_two'],true))throw new \InvalidArgumentException('Alcance del cierre inválido.');
        $out['allocation_mode']=$raw['allocation_mode']??'model';if(!in_array($out['allocation_mode'],['model','seasonal'],true))throw new \InvalidArgumentException('Distribución mensual inválida.');
        $out['basis']=$raw['basis']??'billing';if(!in_array($out['basis'],['billing','balance'],true))throw new \InvalidArgumentException('Naturaleza de la serie inválida.');
        $text=static function($s,int $max,string $label):string{if(!is_string($s)||mb_strlen($s)>$max)throw new \InvalidArgumentException($label.' inválido.');return trim($s);};
        $number=static function($n,float $min,float $max,string $label):float{if(!is_scalar($n)||!is_numeric($n)||!is_finite((float)$n)||(float)$n<$min||(float)$n>$max)throw new \InvalidArgumentException($label.' fuera de rango.');return (float)$n;};
        if(filter_var($raw['base_year']??null,FILTER_VALIDATE_INT)!==$year)throw new \InvalidArgumentException('La propuesta corresponde a otro año base.');
        $rows=$raw['records']??null;if(!is_array($rows)||count($rows)>60)throw new \InvalidArgumentException('Históricos inválidos: máximo 60 meses.');
        foreach($rows as$date=>$row){
            if(!isset($out['records'][$date])||!is_array($row))throw new \InvalidArgumentException('Mes histórico fuera del período de cinco años.');
            $kind=$row['kind']??'real';if(!in_array($kind,['real','estimate'],true))throw new \InvalidArgumentException('Tipo de dato inválido.');
            $value=$row['value']??null;
            $notes=$text($row['notes']??'',1500,'Observaciones de '.$date);
            if($value!==null){$value=round($number($value,-1e12,1e12,'Valor de '.$date),2);if($value<0&&mb_strlen($notes)<8)throw new \InvalidArgumentException('Explica el ajuste negativo de '.$date.' en sus observaciones.');}
            $out['records'][$date]=compact('value','kind','notes');
        }
        $out['budget_adjustments']=BillingBudgetAdjustmentService::validate($raw['budget_adjustments']??[],$out['records']);
        $out['inflation']=BillingInflationService::validate($raw['inflation']??BillingInflationService::defaults($year),$year);
        $out['growth_pct']=$number($raw['growth_pct']??0,-100,1000000,'Crecimiento del analista');
        $out['alpha']=$number($raw['alpha']??.3,.01,1,'Alfa');
        foreach(['selected','close_method']as$key){$v=$raw[$key]??'naive';if(!is_string($v)||!isset(self::METHODS[$v])||($key==='close_method'&&$v==='analyst'))throw new \InvalidArgumentException('Método inválido.');$out[$key]=$v;}
        $out['foundation']=$text($raw['foundation']??'',10000,'Fundamento');$out['observations']=$text($raw['observations']??'',10000,'Observaciones');
        return $out;
    }

    /** Valor directo al horizonte h, usando únicamente la muestra entregada. */
    public static function predict(array $values,string $method,int $h,float $alpha=.3,float $growth=0.): ?float
    {
        $n=count($values);if(!$n)return null;
        $last=(float)$values[$n-1];
        if(($method==='moving3'&&$n<3)||(in_array($method,['drift','trend'],true)&&$n<2)||($method==='analyst'&&$n<12))return null;
        $v=null;
        switch($method){
            case 'naive':$v=$last;break;
            case 'mean':$v=array_sum($values)/$n;break;
            case 'moving3':$v=array_sum(array_slice($values,-3))/3;break;
            case 'drift':$v=$last+$h*($last-$values[0])/($n-1);break;
            case 'trend':
                $xbar=($n+1)/2;$ybar=array_sum($values)/$n;$xy=0.;$xx=0.;
                foreach($values as$i=>$value){$dx=$i+1-$xbar;$xy+=$dx*($value-$ybar);$xx+=$dx*$dx;}
                $v=$ybar+($xy/$xx)*($n+$h-$xbar);break;
            case 'ses':$v=(float)$values[0];foreach(array_slice($values,1)as$y)$v=$alpha*$y+(1-$alpha)*$v;break;
            case 'analyst':$v=array_sum(array_slice($values,-12))/12*(1+$growth/100);break;
            default:throw new \InvalidArgumentException('Método de pronóstico desconocido.');
        }
        if(!is_finite($v)||abs($v)>1e14)throw new \InvalidArgumentException('La proyección supera el límite. Revisa datos y supuestos.');
        return round(max(0.,$v),2);
    }

    /** Una ausencia o estimación interrumpe la muestra real; jamás se comprimen meses. */
    private static function suffix(array $records,bool $realOnly): array
    {
        $values=[];foreach(array_reverse($records,true)as$r){if($r['value']===null||($realOnly&&$r['kind']!=='real'))break;array_unshift($values,(float)$r['value']);}return $values;
    }

    public static function calculate(array $plan): array
    {
        $balance=($plan['basis']??'billing')==='balance';$year=$plan['base_year'];$records=array_replace(self::defaults($year)['records'],BillingBudgetAdjustmentService::records($plan));$models=[];$origins=[];$past=[];
        foreach($records as$date=>$row){
            $train=self::suffix($past,true);
            if($row['value']!==null&&$row['kind']==='real'&&empty($row['budget_adjusted'])&&count($train)>=12){
                $pred=[];foreach(self::METHODS as$key=>$_)$pred[$key]=$balance&&$key==='analyst'?round(max(0.,end($train)*(1+$plan['growth_pct']/100)),2):self::predict($train,$key,1,$plan['alpha'],$plan['growth_pct']);
                $origins[]=['date'=>$date,'actual'=>$row['value'],'predictions'=>$pred];
            }
            $past[$date]=$row;
        }
        $origins=array_slice($origins,-12); // mismos meses de prueba para todos los candidatos.
        $closed=$records;$dec=sprintf('%04d-12',$year);$decEstimate=null;$closingEstimates=[];
        $lastTwo=($plan['close_mode']??'december_only')==='last_two';
        foreach((($plan['close_mode']??'december_only')==='manual'?[]:($lastTwo?[11,12]:[12]))as$month){
            $date=sprintf('%04d-%02d',$year,$month);if($records[$date]['value']!==null)continue;
            $before=array_filter($records,static fn($key)=>strcmp($key,$date)<0,ARRAY_FILTER_USE_KEY);$horizon=1;
            // Dos horizontes directos desde octubre: no vuelve a ajustar la recta con noviembre calculado.
            while($lastTwo&&$before&&end($before)['value']===null&&strcmp((string)array_key_last($before),sprintf('%04d-11',$year))>=0){array_pop($before);$horizon++;}
            $before=$lastTwo?array_filter($before,static fn($key)=>strcmp($key,sprintf('%04d-01',$year))>=0,ARRAY_FILTER_USE_KEY):$before;
            $closeTrain=self::suffix($before,false);$v=self::predict($closeTrain,$plan['close_method'],$horizon,$plan['alpha'],$plan['growth_pct']);
            if($v!==null){$estimate=['value'=>$v,'kind'=>'estimate','notes'=>'Estimación de cierre: '.self::METHODS[$plan['close_method']].'. Horizonte '.$horizon.' meses desde '.array_key_last($before).'; no es un dato real.'];$closed[$date]=$estimate;$closingEstimates[$date]=$estimate;if($month===12)$decEstimate=$estimate;}
        }
        $train=self::suffix($closed,false);$baseRows=array_filter($closed,static fn($r,$date)=>str_starts_with($date,(string)$year.'-'),ARRAY_FILTER_USE_BOTH);
        $rawBase=array_filter($plan['records'],static fn($r,$date)=>str_starts_with($date,(string)$year.'-'),ARRAY_FILTER_USE_BOTH);$rawValues=array_column($rawBase,'value');
        $baseValues=array_column($baseRows,'value');$baseComplete=!in_array(null,$baseValues,true);
        $baseTotal=$balance?$closed[$dec]['value']:($baseComplete?round(array_sum($baseValues),2):null);
        $best=null;$bestError=INF;
        foreach(self::METHODS as$key=>$label){
            $errors=[];$detail=[];$absActual=0.;
            foreach($origins as$o){$pred=$o['predictions'][$key];$e=$o['actual']-$pred;$errors[]=$e;$absActual+=abs($o['actual']);$detail[]=['date'=>$o['date'],'actual'=>$o['actual'],'prediction'=>$pred,'error'=>round($e,2)];}
            $n=count($errors);$mae=$n?array_sum(array_map('abs',$errors))/$n:null;
            $rmse=$n?sqrt(array_sum(array_map(static fn($e)=>$e*$e,$errors))/$n):null;
            $metrics=['n'=>$n,'rmse'=>$rmse,'mae'=>$mae,'wape'=>$n&&$absActual>0?array_sum(array_map('abs',$errors))/$absActual*100:null,'bias'=>$n?array_sum($errors)/$n:null];
            $months=[];
            if($key==='analyst'){
                $total=$baseTotal===null?null:round(max(0.,$baseTotal*(1+$plan['growth_pct']/100)),2);
                if ($total !== null && (!is_finite($total) || $total > 1e14)) throw new \InvalidArgumentException('La meta anual supera el máximo de 100 billones de COP. Revisa el valor base y el porcentaje.');
                $cents=$total===null?null:(int)round($total*100);
                for($m=1;$m<=12;$m++)$months[$m]=$cents===null?null:($m===12?$cents-intdiv($cents,12)*11:intdiv($cents,12))/100;
                if($balance)for($m=1;$m<=12;$m++)$months[$m]=$total;
            }else for($m=1;$m<=12;$m++)$months[$m]=self::predict($train,$key,$m,$plan['alpha'],$plan['growth_pct']);
            $total=$balance?$months[12]:(in_array(null,$months,true)?null:round(array_sum($months),2));
            $models[$key]=['label'=>$label,'months'=>$months,'annual'=>$total,'metrics'=>$metrics,'errors'=>$detail,'train_n'=>count($train),'trace'=>BillingForecastTraceService::build($train,$key,$plan['alpha'],$plan['growth_pct'],$baseTotal,$balance),'squared_error_sum'=>$n?array_sum(array_map(static fn($e)=>$e*$e,$errors)):null];
            if($key!=='analyst'&&$n>=6&&$rmse<$bestError){$best=$key;$bestError=$rmse;}
        }
        $coverage=[];for($y=$year-4;$y<=$year;$y++){
            $real=0;$est=0;$sum=0.;foreach($records as$date=>$row)if(str_starts_with($date,(string)$y.'-')&&$row['value']!==null){$row['kind']==='real'?$real++:$est++;$sum+=$row['value'];}
            $coverage[$y]=['real'=>$real,'estimate'=>$est,'known'=>round($sum,2),'annual'=>$balance?$records[sprintf('%04d-12',$y)]['value']:($real+$est===12?round($sum,2):null)];
        }
        $trainingRows=$train?array_slice($closed,-count($train)):[];
        $growth=static fn($current,$previous)=>$current!==null&&$previous!==null&&$previous>0?($current/$previous-1)*100:null;
        foreach($models as&$model){$model['growth_pct']=$balance?null:$growth($model['annual'],$baseTotal);$model['annual_delta']=!$balance&&$model['annual']!==null&&$baseTotal!==null?round($model['annual']-$baseTotal,2):null;}unset($model);
        $inflation=array_replace(BillingInflationService::defaults($year),$plan['inflation']??[]);$targetInflation=$inflation[$year+1]['pct'];
        foreach($models as&$model){$model['real_growth_pct']=$balance?null:BillingInflationService::realGrowth($model['growth_pct'],$targetInflation);$model['annual_constant_base']=!$balance&&$model['annual']!==null&&$targetInflation!==null?round($model['annual']/(1+$targetInflation/100),2):null;}unset($model);
        $seasonality=BillingSeasonalityService::profile($records,$year,$plan['seasonality_basis']??'real_only');
        foreach($models as&$model){$model['budget_months']=!$balance&&($plan['allocation_mode']??'model')==='seasonal'?BillingSeasonalityService::allocate($model['annual'],$seasonality['weights']):$model['months'];$model['signal']=BillingGrowthSignalService::classify($model['real_growth_pct']);}unset($model);
        $analystAnnual=$models['analyst']['annual'];foreach($models as&$model){$model['gap_to_analyst']=$analystAnnual!==null&&$model['annual']!==null?round($analystAnnual-$model['annual'],2):null;$model['gap_to_analyst_pp']=$model['growth_pct']!==null?$plan['growth_pct']-$model['growth_pct']:null;}unset($model);
        $yearly=[];for($y=$year-4;$y<=$year;$y++){
            $total=$y===$year?$baseTotal:$coverage[$y]['annual'];$previous=$coverage[$y-1]['annual']??null;
            $yearly[$y]=['total'=>$total,'growth_pct'=>$balance?null:$growth($total,$previous),'inflation_pct'=>$inflation[$y]['pct'],'inflation_kind'=>$inflation[$y]['kind'],'real_growth_pct'=>$balance?null:BillingInflationService::realGrowth($growth($total,$previous),$inflation[$y]['pct']),'signal'=>BillingGrowthSignalService::classify($balance?null:BillingInflationService::realGrowth($growth($total,$previous),$inflation[$y]['pct'])),'estimated_close'=>$y===$year&&count($closingEstimates)>0,'estimated_months'=>$coverage[$y]['estimate']+($y===$year?count($closingEstimates):0)];
        }
        $scenarios=[];if(!$balance)foreach(array_unique([25.,30.,(float)$plan['growth_pct']])as$pct){
            $total=$baseTotal===null?null:round(max(0.,$baseTotal*(1+$pct/100)),2);$trend=$models['trend']['annual'];
            $scenarios[]=['pct'=>$pct,'real_growth_pct'=>BillingInflationService::realGrowth($pct,$targetInflation),'signal'=>BillingGrowthSignalService::classify(BillingInflationService::realGrowth($pct,$targetInflation)),'annual'=>$total,'monthly_average'=>$total===null?null:round($total/12,2),'gap_to_trend'=>$total!==null&&$trend!==null?round($total-$trend,2):null,'gap_pct_points'=>$models['trend']['growth_pct']===null?null:$pct-$models['trend']['growth_pct']];
        }
        $result=['raw_base_known'=>round(array_sum($rawValues),2),'normalized_base_known'=>round(array_sum($baseValues),2),'raw_base_total'=>in_array(null,$rawValues,true)?null:round(array_sum($rawValues),2),'budget_adjustments'=>BillingBudgetAdjustmentService::summary($plan),'diagnostics'=>BillingDiagnosticService::build($plan['records'],$year),'seasonality'=>$seasonality,'allocation_mode'=>$plan['allocation_mode']??'model','analyst_signal'=>BillingGrowthSignalService::classify($balance?null:BillingInflationService::realGrowth((float)$plan['growth_pct'],$targetInflation)),'models'=>$models,'target_inflation'=>$inflation[$year+1],'analyst_real_growth_pct'=>$balance?null:BillingInflationService::realGrowth((float)$plan['growth_pct'],$targetInflation),'recommended'=>$best,'origins'=>array_column($origins,'date'),'coverage'=>$coverage,'yearly'=>$yearly,'scenarios'=>$scenarios,'closing_estimates'=>$closingEstimates,'december'=>$decEstimate,'base_total'=>$baseTotal,'base_complete'=>$baseComplete,'base_real_months'=>$coverage[$year]['real'],'base_estimated_months'=>$coverage[$year]['estimate']+(count($closingEstimates)),'training_months'=>count($train),'training_estimates'=>count(array_filter($trainingRows,static fn($r)=>$r['kind']==='estimate'&&$r['value']!==null)),'selected'=>$models[$plan['selected']]];
        return IncomeOpportunityBudgetService::apply($result,$plan);
    }

    public static function csv(string $path,array $plan,bool $overwrite): array
    {
        $file=fopen($path,'rb');if(!$file)throw new \InvalidArgumentException('No fue posible leer el CSV.');
        try{
            $first=fgets($file);if($first===false)throw new \InvalidArgumentException('CSV vacío.');
            $sep=str_contains($first,';')?';':',';rewind($file);$header=fgetcsv($file,0,$sep,'"','');
            $header=array_map(static fn($v)=>strtolower(trim(ltrim((string)$v,"\xEF\xBB\xBF"))),$header);
            foreach(['anio','mes','valor']as$key)if(!in_array($key,$header,true))throw new \InvalidArgumentException('El CSV requiere columnas anio, mes, valor; tipo y observaciones son opcionales.');
            $changes=[];$seen=[];$line=1;
            while(($row=fgetcsv($file,0,$sep,'"',''))!==false){$line++;if($line>250)throw new \InvalidArgumentException('Archivo demasiado extenso. Máximo 60 meses.');if(count($row)===1&&trim((string)$row[0])==='')continue;
                if(count($row)!==count($header))throw new \InvalidArgumentException('Número de columnas incorrecto en fila '.$line.'.');
                $r=array_combine($header,$row);if(!preg_match('/^\d{4}$/',trim($r['anio']))||!preg_match('/^(?:[1-9]|0[1-9]|1[0-2])$/',trim($r['mes'])))throw new \InvalidArgumentException('Año/mes inválido en fila '.$line.'.');
                $date=sprintf('%04d-%02d',(int)$r['anio'],(int)$r['mes']);if(!isset($plan['records'][$date]))throw new \InvalidArgumentException('Mes fuera del período: '.$date);if(isset($seen[$date]))throw new \InvalidArgumentException('Mes duplicado: '.$date);$seen[$date]=true;
                $raw=trim($r['valor']);if($raw==='')continue;
                // CSV admite número plano con punto decimal o formato colombiano con miles y coma decimal.
                if(preg_match('/^-?\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$|^-?\d+(?:,\d{1,2})?$/',$raw))$value=(float)str_replace(',','.',str_replace('.','',$raw));
                elseif(preg_match('/^-?\d+\.\d{1,2}$/',$raw))$value=(float)$raw;
                else throw new \InvalidArgumentException('Valor monetario inválido en fila '.$line.'.');
                if(!$overwrite&&$plan['records'][$date]['value']!==null)throw new \InvalidArgumentException($date.' ya tiene un valor. Activa Reemplazar valores existentes para proponer el cambio.');
                $kind=strtolower(trim($r['tipo']??'real'));$kind=match($kind){'real'=>'real','estimate','estimado','estimada'=>'estimate',default=>throw new \InvalidArgumentException('Tipo inválido en fila '.$line)};
                $new=['value'=>$value,'kind'=>$kind,'notes'=>trim($r['observaciones']??'')];$changes[]=['date'=>$date,'before'=>$plan['records'][$date],'after'=>$new];$plan['records'][$date]=$new;
            }
            if(!$changes)throw new \InvalidArgumentException('El archivo no contiene valores para importar.');
            return ['plan'=>self::validate($plan,$plan['base_year']),'changes'=>$changes];
        }finally{fclose($file);}
    }
}
