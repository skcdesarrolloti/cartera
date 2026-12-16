<?php
declare(strict_types=1);
namespace App\Services;
/** Historical cash ratios are not same-month invoice collection rates. */
final class CollectionHistoryStatisticsService
{
    public const METHODS=['weighted'=>'Cociente de sumas (ponderado por volumen)','mean'=>'Promedio aritmético de porcentajes','median'=>'Mediana de porcentajes'];
    public static function settings(mixed $raw,int $baseYear):array
    {
        if(!is_array($raw))$raw=[];
        $years=$raw['years']??[];if(!is_array($years)||count($years)>100)throw new \InvalidArgumentException('Años históricos inválidos.');
        $years=array_values(array_unique(array_map('intval',$years)));sort($years);foreach($years as$y)if($y<2000||$y>$baseYear)throw new \InvalidArgumentException('Año fuera del histórico.');
        $method=$raw['method']??'weighted';if(!isset(self::METHODS[$method]))throw new \InvalidArgumentException('Método estadístico inválido.');
        $scope=$raw['scope']??'seasonal';if(!in_array($scope,['seasonal','pooled'],true))throw new \InvalidArgumentException('Ámbito estadístico inválido.');
        $cut=$raw['cut']??11;if(!is_numeric($cut)||(int)$cut!=(float)$cut||$cut<1||$cut>12)throw new \InvalidArgumentException('Corte inválido.');
        $excluded=$raw['excluded']??[];if(!is_array($excluded)||count($excluded)>1200)throw new \InvalidArgumentException('Exclusiones inválidas.');foreach($excluded as$v)if(!is_string($v)||!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/',$v))throw new \InvalidArgumentException('Mes excluido inválido.');
        return ['years'=>$years,'method'=>$method,'scope'=>$scope,'cut'=>(int)$cut,'excluded'=>array_values(array_unique($excluded))];
    }
    public static function calculate(array $raw,array $settings,int $baseYear):array
    {
        $names=['FACTURACION ARRENDATARIOS'=>'billing','RECAUDOS TOTALES'=>'total','RECAUDOS PRIMERA FECHA'=>'d1','RECAUDOS SEGUNDA FECHA'=>'d2','RECAUDOS TERCERA FECHA'=>'d3','RECAUDOS CUARTA FECHA'=>'d4'];$grid=[];$allYears=[];
        foreach($raw as$r){$y=(int)$r['periodo_anio'];$m=(int)$r['periodo_mes'];$k=$names[strtoupper(trim($r['indicador']))]??null;if(!$k||$y>$baseYear||$m<1||$m>12)continue;$allYears[$y]=$y;$id=sprintf('%04d-%02d',$y,$m);$grid[$id]??=['id'=>$id,'year'=>$y,'month'=>$m,'billing'=>null,'total'=>null,'d1'=>null,'d2'=>null,'d3'=>null,'d4'=>null];$grid[$id][$k]=is_numeric($r['resultado'])?(float)$r['resultado']:null;}
        ksort($grid);sort($allYears);$observations=[];$ratios=[];$distributions=[];$annual=[];
        foreach($grid as$id=>$r){$selected=in_array($r['year'],$settings['years'],true);$closed=$r['year']<$baseYear||$r['month']<=$settings['cut'];$excluded=in_array($id,$settings['excluded'],true);
            $r['ratio_valid']=$selected&&$closed&&!$excluded&&$r['billing']!==null&&$r['billing']>0&&$r['total']!==null&&$r['total']>=0;
            $dates=[$r['d1'],$r['d2'],$r['d3'],$r['d4']];$present=!in_array(null,$dates,true)&&min($dates)>=0;$r['dates_sum']=$present?array_sum($dates):null;$r['difference']=$present&&$r['total']!==null?round($r['total']-$r['dates_sum'],2):null;
            $r['distribution_valid']=$r['ratio_valid']&&$present&&$r['total']>0&&$r['dates_sum']>0&&abs($r['difference'])<=1.;
            $r['reason']=!$selected?'Año no seleccionado':(!$closed?'Mes abierto / posterior al corte':($excluded?'Excluido por el analista':(!$r['ratio_valid']?'Falta base comparable o facturación positiva':(!$present?'Faltan fechas o hay importes negativos':(!$r['distribution_valid']?'Fechas sin conciliar o total cero':'Comparable')))));
            if($r['ratio_valid']){$r['ratio']=100*$r['total']/$r['billing'];$ratios[]=$r;$y=$r['year'];$annual[$y]??=['year'=>$y,'n'=>0,'billing'=>0.,'total'=>0.,'date_n'=>0,'date_total'=>0.,'dates'=>[0.,0.,0.,0.]];$annual[$y]['n']++;$annual[$y]['billing']+=$r['billing'];$annual[$y]['total']+=$r['total'];}
            if($r['distribution_valid']){$r['shares']=array_map(fn($v)=>100*$v/$r['dates_sum'],$dates);$distributions[]=$r;$annual[$r['year']]['date_n']++;$annual[$r['year']]['date_total']+=$r['dates_sum'];foreach($dates as$i=>$v)$annual[$r['year']]['dates'][$i]+=$v;}
            $observations[]=$r;
        }
        foreach($annual as&$a){$a['ratio']=100*$a['total']/$a['billing'];$a['shares']=$a['date_total']>0?array_map(fn($v)=>100*$v/$a['date_total'],$a['dates']):null;}unset($a);
        $variants=[];foreach(self::METHODS as$method=>$label)foreach(['seasonal','pooled']as$scope){$key=$method.'_'.$scope;$months=[];for($m=1;$m<=12;$m++){$rr=array_values(array_filter($ratios,fn($r)=>$scope==='pooled'||$r['month']===$m));$dd=array_values(array_filter($distributions,fn($r)=>$scope==='pooled'||$r['month']===$m));$months[$m]=self::reference($rr,$dd,$method);}$variants[$key]=['method'=>$method,'scope'=>$scope,'months'=>$months];}
        // Expanding-year tests. Every candidate uses exactly the same holdout months.
        $tests=[];foreach($variants as$key=>$v)$tests[$key]=['n'=>0,'absolute_error'=>0.,'squared_error'=>0.,'signed_error'=>0.,'actual'=>0.];
        foreach($ratios as$test){$prior=array_values(array_filter($ratios,fn($r)=>$r['year']<$test['year']));$same=array_values(array_filter($prior,fn($r)=>$r['month']===$test['month']));if(count($same)<2||count($prior)<12)continue;
            foreach($variants as$key=>$v){$train=$v['scope']==='pooled'?$prior:$same;$ref=self::reference($train,[],$v['method']);$forecast=$test['billing']*$ref['ratio']/100;$error=$test['total']-$forecast;$tests[$key]['n']++;$tests[$key]['absolute_error']+=abs($error);$tests[$key]['squared_error']+=$error*$error;$tests[$key]['signed_error']+=$error;$tests[$key]['actual']+=$test['total'];}}
        $best=null;$score=INF;foreach($tests as$key=>&$t){$t['mae']=$t['n']>=6?$t['absolute_error']/$t['n']:null;$t['rmse']=$t['n']>=6?sqrt($t['squared_error']/$t['n']):null;$t['bias']=$t['n']>=6?$t['signed_error']/$t['n']:null;$t['wape']=$t['mae']!==null&&$t['actual']>0?100*$t['absolute_error']/$t['actual']:null;if($t['mae']!==null&&$t['mae']<$score){$score=$t['mae'];$best=$key;}}unset($t);
        $key=$settings['method'].'_'.$settings['scope'];
        return ['years'=>$allYears,'annual'=>array_values($annual),'observations'=>$observations,'ratio_n'=>count($ratios),'distribution_n'=>count($distributions),'variants'=>$variants,'reference'=>$variants[$key],'tests'=>$tests,'recommended'=>$best,'fingerprint'=>hash('sha256',json_encode($raw,JSON_THROW_ON_ERROR))];
    }
    private static function reference(array $ratios,array $dates,string $method):array
    {
        $ratio=null;$shares=null;
        if(count($ratios)>=2){$ratio=$method==='weighted'?100*array_sum(array_column($ratios,'total'))/array_sum(array_column($ratios,'billing')):self::center(array_column($ratios,'ratio'),$method);}
        if(count($dates)>=2){$shares=[];for($i=0;$i<4;$i++)$shares[$i]=$method==='weighted'?100*array_sum(array_column($dates,'d'.($i+1)))/array_sum(array_column($dates,'dates_sum')):self::center(array_map(fn($r)=>$r['shares'][$i],$dates),$method);$sum=array_sum($shares);$shares=$sum>0?array_map(fn($v)=>100*$v/$sum,$shares):null;}
        return ['ratio'=>$ratio,'shares'=>$shares,'ratio_n'=>count($ratios),'distribution_n'=>count($dates)];
    }
    private static function center(array $v,string $method):float
    {
        if($method==='mean')return array_sum($v)/count($v);sort($v);$n=count($v);return $n%2?$v[intdiv($n,2)]:($v[$n/2-1]+$v[$n/2])/2;
    }
    public static function project(?float $billing,array $reference):array
    {
        $total=$billing===null||$reference['ratio']===null?null:round($billing*$reference['ratio']/100,2);$dates=array_fill(0,4,null);
        if($total!==null&&$reference['shares']!==null){$cents=(int)round($total*100);$remaining=$cents;for($i=0;$i<3;$i++){$v=min($remaining,max(0,(int)round($cents*$reference['shares'][$i]/100)));$dates[$i]=$v/100.0;$remaining-=$v;}$dates[3]=$remaining/100.0;}
        return ['total'=>$total,'dates'=>$dates];
    }
}
