<?php
declare(strict_types=1);
namespace App\Services;

/** Reuses the indicator engine; does not introduce a second definition of profit. */
final class ProjectedStatementService
{
    public const ROWS=[
        ['codigo'=>'FP_INGRESOS','nombre'=>'Ingresos totales','formula'=>'C_INGRESOS_TOTALES','unidad'=>'COP'],
        ['codigo'=>'FP_BRUTA','nombre'=>'Utilidad bruta','formula'=>'C_UTILIDAD_BRUTA','unidad'=>'COP'],
        ['codigo'=>'FP_EBIT','nombre'=>'EBIT · utilidad operativa','formula'=>'C_EBIT','unidad'=>'COP'],
        ['codigo'=>'FP_DEP','nombre'=>'Depreciación y amortización','formula'=>'C_DEP_AMORTIZACION','unidad'=>'COP'],
        ['codigo'=>'FP_EBITDA','nombre'=>'EBITDA','formula'=>'EBITDA','unidad'=>'COP'],
        ['codigo'=>'FP_NETA','nombre'=>'Utilidad neta','formula'=>'C_UTILIDAD_NETA','unidad'=>'COP'],
    ];
    public static function calculate(array $config,array $sources,int $year,int $month,bool $trace=false): array
    {
        $values=(new IndicatorPeriodService())->build(self::ROWS,$config,$sources,$year,$month,$trace);
        return array_intersect_key($values,array_fill_keys(array_column(self::ROWS,'codigo'),true));
    }
    public static function recommendation(array $models): array
    {
        $available=array_filter($models,static fn($m,$code)=>$code!=='rate'&&$m['months']!==null&&!empty($m['errors']),ARRAY_FILTER_USE_BOTH);
        if(count($available)>=2){$common=null;foreach($available as$m)$common=$common===null?array_keys($m['errors']):array_values(array_intersect($common,array_keys($m['errors'])));$annual=($available[array_key_first($available)]['validation_basis']??'')==='cierres anuales';
            if(count($common)>=($annual?2:3)){$scores=[];foreach($available as$code=>$m){$sum=0.;foreach($common as$k)$sum+=$m['errors'][$k];$scores[$code]=sqrt($sum/count($common));}asort($scores);$key=(string)array_key_first($scores);return ['code'=>$key,'label'=>$models[$key]['label'],'rmse'=>$scores[$key],'observations'=>count($common),'basis'=>$annual?'cierres anuales':'meses','scores'=>$scores,'reason'=>'Menor error en las mismas observaciones reales de validación. No aplica ni adopta el modelo automáticamente.'];}
            return ['code'=>null,'label'=>'Sin comparación suficiente','reason'=>'No hay suficientes observaciones reales comunes para comparar las alternativas.'];
        }
        $candidates=[];$max=0;
        foreach($models as$code=>$m)if($code!=='rate'&&$m['months']!==null&&$m['rmse']!==null)$max=max($max,(int)$m['observations']);
        foreach($models as$code=>$m)if($code!=='rate'&&$m['months']!==null&&is_numeric($m['rmse'])&&$m['observations']===$max&&$max>=3)$candidates[$code]=$m;
        if(count($candidates)<2)return ['code'=>null,'label'=>'Sin comparación suficiente','reason'=>'Se requieren al menos dos alternativas y tres meses reales de validación con igual cobertura.'];
        uasort($candidates,static fn($a,$b)=>$a['rmse']<=>$b['rmse']);$key=(string)array_key_first($candidates);$best=$candidates[$key];
        return ['code'=>$key,'label'=>$best['label'],'rmse'=>$best['rmse'],'observations'=>$max,'reason'=>'Menor error histórico en meses comparables; propuesta para revisión, no adopción automática.'];
    }
    public static function balanceControl(array $accounts): array
    {
        $totals=['1'=>0.,'2'=>0.,'3'=>0.];$present=[];
        foreach($accounts as$code=>$account){$class=substr((string)$code,0,1);if(!isset($totals[$class]))continue;$value=is_array($account)?($account['value']??null):$account;if(!is_numeric($value))continue;$present[$class]=true;$totals[$class]+=(float)$value;}
        $complete=count($present)===3;$difference=$complete?round($totals['1']-$totals['2']-$totals['3'],2):null;
        return ['assets'=>isset($present['1'])?round($totals['1'],2):null,'liabilities'=>isset($present['2'])?round($totals['2'],2):null,'equity'=>isset($present['3'])?round($totals['3'],2):null,'difference'=>$difference,'balanced'=>$difference!==null&&abs($difference)<=.01,'complete'=>$complete];
    }
}
