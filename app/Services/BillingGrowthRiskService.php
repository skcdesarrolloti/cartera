<?php
declare(strict_types=1);
namespace App\Services;

/** A reproducible conditional experiment, never a calibrated commercial success rate. */
final class BillingGrowthRiskService
{
    public const TRIALS=20000;
    public const SEED=20261214;
    public static function compare(array $advanced):array
    {
        $base=$advanced['base_total']??null;$model=$advanced['models']['sarima']??[];
        $p=$model['conditional_probability']??[];$mean=$model['annual']??null;$sd=$p['annual_sd']??null;
        $available=$base!==null&&$base>0&&$mean!==null&&$sd!==null&&$sd>0;
        $draws=[];$state=self::SEED;
        // Local Park–Miller stream: no mutation of PHP's global random generator.
        $uniform=static function()use(&$state):float{$state=($state*16807)%2147483647;return $state/2147483647;};
        if($available)for($i=0;$i<self::TRIALS/2;$i++){$r=sqrt(-2*log($uniform()));$angle=2*M_PI*$uniform();$draws[]=max(0.,$mean+$sd*$r*cos($angle));$draws[]=max(0.,$mean+$sd*$r*sin($angle));}
        $bias=$model['annual_metrics']['bias']??null;$coverage=$p['coverage']??['n'=>0,'inside80'=>0,'inside95'=>0];
        $rows=[];foreach([12.,13.,14.,15.]as$pct){
            $target=$base===null?null:round($base*(1+$pct/100),2);$hits=0;
            if($available)foreach($draws as$value)if($value>=$target)$hits++;
            $cases=$model['scenarios']??[];$historicalHits=0;foreach($cases as$case)if($target!==null&&$case['annual']>=$target)$historicalHits++;
            $gap=$target!==null&&$mean!==null?round($target-$mean,2):null;
            $rows[]=['growth_pct'=>$pct,'target'=>$target,'gap'=>$gap,'additional_businesses_6_months'=>$gap===null?null:(int)ceil(max(0.,$gap)/(2000000*6)),
                'conditional_pct'=>$available?100*BillingSarimaUncertaintyService::normalCdf(($mean-$target)/$sd):null,
                'monte_carlo_pct'=>$available?100*$hits/self::TRIALS:null,'hits'=>$available?$hits:null,
                'bias_stress_pct'=>$available&&$bias!==null?100*BillingSarimaUncertaintyService::normalCdf(($mean+$bias-$target)/$sd):null,
                'historical_hits'=>$target!==null?$historicalHits:null,'historical_n'=>count($cases)];
        }
        return ['available'=>$available,'status'=>'conditional_not_validated','model'=>'SARIMA estacional','mean'=>$mean,'annual_sd'=>$sd,'bias'=>$bias,'base_total'=>$base,
            'estimated_base_months'=>$advanced['base_estimated_months']??0,'trials'=>self::TRIALS,'seed'=>self::SEED,'coverage'=>$coverage,
            'nonoverlapping_windows'=>$advanced['nonoverlapping_annual_windows']??0,'rows'=>$rows];
    }
}
