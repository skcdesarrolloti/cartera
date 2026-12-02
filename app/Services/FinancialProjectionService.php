<?php
declare(strict_types=1);
namespace App\Services;

/** Pure planning calculations. Observations, estimates and proposals never share storage. */
final class FinancialProjectionService
{
    public const METHODS = ['rate'=>'Tasa del analista','naive'=>'Último cierre disponible','mean'=>'Promedio estacional','trend'=>'Tendencia y estacionalidad','growth'=>'Crecimiento histórico'];
    public const CASH_ROWS = [
        'opening'=>'Efectivo propio disponible al inicio de enero',
        'receipts'=>'Operación · cobros propios', 'payments'=>'Operación · pagos propios',
        'invest_in'=>'Inversión · entradas propias', 'invest_out'=>'Inversión · salidas propias',
        'finance_in'=>'Financiación · entradas propias', 'finance_out'=>'Financiación · salidas propias',
        'third_in'=>'Terceros · recaudos', 'third_out'=>'Terceros · pagos',
    ];

    public static function statistics(array $history,int $year,int $cut,bool $stock): array
    {
        $current=[];$previous=[];$pairedCurrent=[];$pairedPrevious=[];$annual=[];
        foreach($history as$y=>$values){$available=array_filter($values,static fn($v)=>$v!==null);$complete=true;for($m=1;$m<=12;$m++)if(!isset($values[$m]))$complete=false;
            $annual[$y]=['months'=>count($available),'complete'=>$complete,'value'=>$stock?($values[12]??null):($complete?array_sum($available):null)];}
        for($m=1;$m<=$cut;$m++){
            if(isset($history[$year][$m]))$current[$m]=(float)$history[$year][$m];
            if(isset($history[$year-1][$m]))$previous[$m]=(float)$history[$year-1][$m];
            if(isset($history[$year][$m],$history[$year-1][$m])){$pairedCurrent[$m]=$history[$year][$m];$pairedPrevious[$m]=$history[$year-1][$m];}
        }
        $mean=$current?array_sum($current)/count($current):null;$sd=$mean===null?null:sqrt(array_sum(array_map(static fn($v)=>($v-$mean)**2,$current))/count($current));
        $now=$stock?($current[$cut]??null):($current?array_sum($current):null);
        $prev=$stock?($previous[$cut]??null):($previous?array_sum($previous):null);
        $comparable=$stock?isset($current[$cut],$previous[$cut]):count($pairedCurrent)===$cut;
        return ['months'=>count($current),'value'=>$now,'previous'=>$prev,'mean'=>$mean,'min'=>$current?min($current):null,'max'=>$current?max($current):null,'sd'=>$sd,
            'cv'=>$mean!==null&&abs($mean)>0.000001?$sd/abs($mean)*100:null,'growth'=>$comparable&&$prev!==null&&abs($prev)>0.000001?($now-$prev)/abs($prev)*100:null,'annual'=>$annual];
    }

    /** Missing past observations stay missing; future months are explicitly estimated. */
    public static function closing(array $history,int $year,int $cut,bool $stock): array
    {
        $actual=[];for($m=1;$m<=$cut;$m++)if(isset($history[$year][$m]))$actual[$m]=(float)$history[$year][$m];
        $values=[];$origins=[];$notes=[];$last=$actual?end($actual):null;
        for($m=1;$m<=12;$m++){
            if($m<=$cut){$values[$m]=$actual[$m]??null;$origins[$m]=isset($actual[$m])?'real':'faltante';continue;}
            if($stock){$values[$m]=$last;$notes[$m]='Saldo del último corte: hipótesis de continuidad, sin movimientos inferidos.';}
            elseif(isset($history[$year-1][$m])){$values[$m]=(float)$history[$year-1][$m];$notes[$m]='Mismo mes del año anterior, sin incremento.';}
            else{$values[$m]=$actual?array_sum($actual)/count($actual):null;$notes[$m]='Promedio de meses reales disponibles; estacionalidad no confirmada.';}
            $origins[$m]=$values[$m]===null?'faltante':'estimado';
        }
        return ['months'=>$values,'origins'=>$origins,'notes'=>$notes,'complete'=>!in_array(null,$values,true),
            'value'=>$stock?($values[12]??null):(!in_array(null,$values,true)?array_sum($values):null)];
    }

    public static function alternatives(array $history,int $year,int $cut,int $target,bool $stock,float $rate): array
    {
        // Safety even if a caller supplied observations beyond its selected cut.
        foreach(array_keys($history[$year]??[])as$m)if($m>$cut)unset($history[$year][$m]);
        $history=array_filter($history,static fn($y)=>$y<=$year,ARRAY_FILTER_USE_KEY);
        $closing=self::closing($history,$year,$cut,$stock);$out=[];
        foreach(self::METHODS as$key=>$name){$values=null;$note='Solo años reales completos anteriores al año objetivo.';
            if(in_array($key,['rate','naive'],true)){
                if($target>$year&&$closing['complete']){
                    $values=$stock?array_fill(1,12,$closing['value']):$closing['months'];
                    $note=$cut<12?'Base provisional: cierre con meses estimados.':'Base: cierre real completo.';
                }elseif($target===$year){$values=$stock?self::stockPredict($history,$target,'naive'):BudgetPlanningService::predict($history,$target,'naive');}
                if($key==='rate'&&$values!==null){$values=array_map(static fn($v)=>round($v*(1+$rate/100),2),$values);$note.=' Tasa explícita del analista: '.$rate.' %; no es una tasa recomendada.';}
            }else{$values=$stock?self::stockPredict($history,$target,$key):BudgetPlanningService::predict($history,$target,$key);}
            // Validate only on real observations, using strictly earlier years.
            $validation=$stock?self::stockPredict($history,$year,$key==='rate'?'naive':$key):BudgetPlanningService::predict($history,$year,$key==='rate'?'naive':$key);
            if($key==='rate'&&$validation!==null)$validation=array_map(static fn($v)=>$v*(1+$rate/100),$validation);
            $errors=[];$validationBasis='meses';for($m=1;$m<=$cut;$m++)if(isset($validation[$m],$history[$year][$m]))$errors['mes-'.$m]=($validation[$m]-$history[$year][$m])**2;
            if($stock&&$errors===[]){$validationBasis='cierres anuales';foreach($history as$y=>$actual){if($y>=$year||!isset($actual[12]))continue;$test=self::stockPredict($history,(int)$y,$key==='rate'?'naive':$key);if(!isset($test[12]))continue;$estimated=$test[12]*($key==='rate'?1+$rate/100:1);$errors['cierre-'.$y]=($estimated-$actual[12])**2;}}
            $out[$key]=['label'=>$name,'months'=>$values,'value'=>$values===null?null:($stock?($values[12]??null):array_sum($values)),
                'rmse'=>$errors?sqrt(array_sum($errors)/count($errors)):null,'observations'=>count($errors),'errors'=>$errors,'validation_basis'=>$validationBasis,'note'=>$values===null?'Historia insuficiente: alternativa no calculable.':($stock&&isset($values[12])&&count(array_filter($values,static fn($v)=>$v!==null))===1?'Proyección de diciembre a partir de cierres anuales. Los otros meses quedan pendientes de movimientos; no se repite diciembre.':$note)];
        }
        return ['closing'=>$closing,'models'=>$out];
    }

    private static function stockPredict(array $history,int $target,string $model): ?array
    {
        $years=[];foreach($history as$y=>$v){if($y>=$target)continue;$ok=true;for($m=1;$m<=12;$m++)if(!isset($v[$m]))$ok=false;if($ok)$years[(int)$y]=$v;}
        ksort($years);if(!$years){
            $annual=[];foreach($history as$y=>$v)if($y<$target&&isset($v[12]))$annual[(int)$y]=(float)$v[12];ksort($annual);if(!$annual)return null;$last=(int)array_key_last($annual);$n=count($annual);$value=null;
            if($model==='naive')$value=$annual[$last];elseif($model==='mean')$value=array_sum($annual)/$n;
            elseif($n>=2&&$model==='trend'){$xm=array_sum(array_keys($annual))/$n;$ym=array_sum($annual)/$n;$num=0.;$den=0.;foreach($annual as$y=>$v){$num+=($y-$xm)*($v-$ym);$den+=($y-$xm)**2;}$value=$ym+$num/$den*($target-$xm);}
            elseif($n>=2&&$model==='growth'){$rates=[];$prev=null;foreach($annual as$y=>$v){if($prev!==null&&$y===$prev+1&&abs($annual[$prev])>.000001)$rates[]=$v/$annual[$prev]-1;$prev=$y;}if($rates){$g=array_sum($rates)/count($rates);if($g> -1&&$g<=3)$value=$annual[$last]*(1+$g)**($target-$last);}}
            if($value===null)return null;$out=array_fill(1,12,null);$out[12]=round($value,2);return $out;
        }$last=(int)array_key_last($years);
        if($model==='naive')return $years[$last];
        $out=[];for($m=1;$m<=12;$m++){
            $series=[];foreach($years as$y=>$v)$series[$y]=$v[$m];$n=count($series);$avg=array_sum($series)/$n;
            if($model==='mean'){$out[$m]=$avg;continue;}if($n<2)return null;
            if($model==='trend'){$xm=array_sum(array_keys($series))/$n;$num=0.;$den=0.;foreach($series as$y=>$v){$num+=($y-$xm)*($v-$avg);$den+=($y-$xm)**2;}$out[$m]=$avg+$num/$den*($target-$xm);}
            else{$rates=[];$previous=null;foreach($series as$y=>$v){if($previous!==null&&$y===$previous+1&&abs($series[$previous])>0.000001)$rates[]=$v/$series[$previous]-1;$previous=$y;}if(!$rates)return null;$g=array_sum($rates)/count($rates);if($g<=-1||$g>3)return null;$out[$m]=$series[$last]*(1+$g)**($target-$last);}
        }return array_map(static fn($v)=>round($v,2),$out);
    }

    public static function cashSummary(array $plan): array
    {
        $out=[];$closing=null;
        for($m=1;$m<=12;$m++){
            $value=static fn($code)=>isset($plan[$code]['months'][$m]['value'])&&!empty($plan[$code]['months'][$m]['certain'])?(float)$plan[$code]['months'][$m]['value']:null;
            $opening=$m===1?$value('opening'):$closing;
            $net=static function(array $codes)use($value): ?float{$sum=0.;foreach($codes as$c=>$sign){$v=$value($c);if($v===null)return null;$sum+=$sign*$v;}return $sum;};
            $op=$net(['receipts'=>1,'payments'=>-1]);$inv=$net(['invest_in'=>1,'invest_out'=>-1]);$fin=$net(['finance_in'=>1,'finance_out'=>-1]);$third=$net(['third_in'=>1,'third_out'=>-1]);
            $closing=$opening!==null&&$op!==null&&$inv!==null&&$fin!==null?round($opening+$op+$inv+$fin,2):null;
            $out[$m]=['opening'=>$opening,'operation'=>$op,'investment'=>$inv,'financing'=>$fin,'closing'=>$closing,'third_net'=>$third];
        }return $out;
    }
}
