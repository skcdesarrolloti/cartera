<?php
declare(strict_types=1);
namespace App\Services;

final class BudgetPlanningService
{
    public const MODELS=['naive'=>'Último año completo','mean'=>'Promedio estacional','trend'=>'Tendencia y estacionalidad','growth'=>'Crecimiento y estacionalidad'];
    /** Missing months remain missing. A complete year may contain genuine zeros. */
    public static function predict(array $history,int $target,string $model): ?array
    {
        $train=[];foreach($history as$y=>$months){if($y>=$target)continue;$complete=true;for($m=1;$m<=12;$m++)if(!array_key_exists($m,$months)||$months[$m]===null)$complete=false;if($complete)$train[(int)$y]=$months;}
        ksort($train);$n=count($train);if(!$n||!isset(self::MODELS[$model]))return null;$last=(int)array_key_last($train);
        if($model==='naive')return $train[$last];
        $mean=[];for($m=1;$m<=12;$m++)$mean[$m]=array_sum(array_column($train,$m))/$n;
        if($model==='mean')return $mean;
        if($n<2)return null;$totals=array_map('array_sum',$train);$avg=array_sum($totals)/$n;
        if(abs($avg)<0.00001)return null;
        if($model==='trend'){
            $xs=array_keys($train);$xm=array_sum($xs)/$n;$num=0;$den=0;foreach($totals as$y=>$v){$num+=($y-$xm)*($v-$avg);$den+=($y-$xm)**2;}$annual=$avg+($num/$den)*($target-$xm);
        }else{
            $rates=[];$prev=null;foreach($totals as$y=>$v){if($prev!==null&&$y===$prev+1&&abs($totals[$prev])>0.00001)$rates[]=$v/$totals[$prev]-1;$prev=$y;}
            if(!$rates)return null;$g=array_sum($rates)/count($rates);if($g<=-1||$g>3)return null;$annual=$totals[$last]*((1+$g)**($target-$last));
        }
        $out=[];foreach($mean as$m=>$v)$out[$m]=$annual*$v/$avg;return $out;
    }
    public static function forecasts(array $history,int $base,int $cut,int $target): array
    {
        // December can be used for a future plan only when all twelve months exist.
        $train=array_filter($history,static fn($y)=>$y<$base,ARRAY_FILTER_USE_KEY);$out=[];
        $predictionHistory=$cut===12&&$target>$base?$history:$train;
        foreach(self::MODELS as$key=>$label){$pred=self::predict($predictionHistory,$target,$key);$validation=self::predict($train,$base,$key);$errors=[];
            for($m=1;$m<=$cut;$m++)if(isset($history[$base][$m],$validation[$m]))$errors[]=($history[$base][$m]-$validation[$m])**2;
            $out[$key]=['label'=>$label,'months'=>$pred,'rmse'=>$errors?sqrt(array_sum($errors)/count($errors)):null,'observations'=>count($errors)];}
        return $out;
    }
    public static function validate(array $payload,array $allowed): array
    {
        if(count($payload)>3000)throw new \InvalidArgumentException('Demasiadas cuentas.');$out=[];
        foreach($payload as$code=>$row){$code=(string)$code;if(!isset($allowed[$code]))throw new \InvalidArgumentException('Cuenta desconocida o totalizadora: '.$code);
            $months=[];foreach($row['months']??[]as$m=>$cell){if(!ctype_digit((string)$m)||(int)$m<1||(int)$m>12)throw new \InvalidArgumentException('Mes inválido.');
                $v=$cell['value']??null;if($v!==null&&(!is_numeric($v)||!is_finite((float)$v)||abs((float)$v)>1e15))throw new \InvalidArgumentException('Importe inválido en '.$code);
                $source=(string)($cell['source']??'manual');if(!in_array($source,['cargado','manual','modelo','mixto'],true))throw new \InvalidArgumentException('Origen inválido.');
                $months[(int)$m]=['value'=>$v===null?null:round((float)$v,2),'source'=>$source,'certain'=>(bool)($cell['certain']??true)];}
            $out[$code]=['name'=>$allowed[$code]['name'],'months'=>$months,'method'=>substr((string)($row['method']??''),0,100),'adjustment'=>substr((string)($row['adjustment']??''),0,40),'assumption'=>mb_substr((string)($row['assumption']??''),0,1000)];
        }return $out;
    }
    public static function gap(?float $actual,?float $budget,bool $expense): array
    {
        if($actual===null||$budget===null)return ['amount'=>null,'pct'=>null,'favorable'=>null];$d=$actual-$budget;
        return ['amount'=>$d,'pct'=>abs($budget)>0.00001?$d/abs($budget)*100:null,'favorable'=>$expense?$d<=0:$d>=0];
    }
}
