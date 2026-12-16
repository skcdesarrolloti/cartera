<?php
declare(strict_types=1);
namespace App\Services;

/** Cash targets only. Never writes payroll, compensation, actuals or accounting income. */
final class RoleCollectionBudgetService
{
    public static function defaults():array
    {
        return ['mode'=>'manual','history'=>CollectionHistoryStatisticsService::settings([],2100),'foundation'=>'','months'=>array_fill(1,12,['current_pct'=>null,'recovery'=>null,'first_pct'=>null,'observations'=>''])];
    }
    public static function validate(array $raw):array
    {
        $out=self::defaults();$out['foundation']=self::note($raw['foundation']??'');
        $out['mode']=$raw['mode']??'manual';if(!in_array($out['mode'],['manual','historical'],true))throw new \InvalidArgumentException('Modo de recaudo inválido.');
        $out['history']=CollectionHistoryStatisticsService::settings($raw['history']??[],2100);
        for($m=1;$m<=12;$m++){
            $r=$raw['months'][$m]??[];if(!is_array($r))throw new \InvalidArgumentException('Mes inválido.');
            foreach(['current_pct'=>100.,'recovery'=>1e12,'first_pct'=>100.] as$k=>$max){
                $v=$r[$k]??null;
                if($v===''||$v===null){$out['months'][$m][$k]=null;continue;}
                if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>$max)throw new \InvalidArgumentException('Valor inválido en mes '.$m.': '.$k);
                $out['months'][$m][$k]=round((float)$v,$k==='recovery'?2:4);
            }
            if($out['months'][$m]['first_pct']!==null&&$out['months'][$m]['current_pct']!==null&&$out['months'][$m]['first_pct']>$out['months'][$m]['current_pct'])throw new \InvalidArgumentException('Primera fecha no puede superar el cobro corriente en mes '.$m.'.');
            $out['months'][$m]['observations']=self::note($r['observations']??'');
        }
        return $out;
    }
    private static function note(mixed $v):string
    {
        if(!is_string($v)||strlen($v)>6000)throw new \InvalidArgumentException('Observación inválida (máximo 6000 bytes).');return trim($v);
    }
    public static function calculate(array $plan,array $billing,array $reference=[]):array
    {
        $rows=[];
        for($m=1;$m<=12;$m++){
            $p=$plan['months'][$m];$v=$billing[$m]??null;
            $b=is_numeric($v)&&is_finite((float)$v)&&(float)$v>=0?round((float)$v,2):null;
            $current=$b===null||$p['current_pct']===null?null:round($b*$p['current_pct']/100,2);
            $first=$b===null||$p['first_pct']===null?null:round($b*$p['first_pct']/100,2);
            $total=$current===null||$p['recovery']===null?null:round($current+$p['recovery'],2);
            $dates=array_fill(0,4,null);$recovery=$p['recovery'];
            if(($plan['mode']??'manual')==='historical'){
                $ref=$reference['months'][$m]??['ratio'=>null,'shares'=>null];$estimate=CollectionHistoryStatisticsService::project($b,$ref);$total=$estimate['total'];$dates=$estimate['dates'];$first=$dates[0];$current=null;$recovery=null;
            }
            $rows[$m]=['billing'=>$b,'current'=>$current,'recovery'=>$recovery,'total'=>$total,'first'=>$first,'dates'=>$dates,'effectiveness'=>$b===null||$b==0.||$total===null?null:100*$total/$b,'portfolio'=>null,'portfolio_ratio'=>null];
        }
        $annual=[];foreach(['billing','current','recovery','total','first']as$k){$v=array_column($rows,$k);$annual[$k]=in_array(null,$v,true)?null:round(array_sum($v),2);}
        $annual['effectiveness']=$annual['billing']===null||$annual['billing']==0.||$annual['total']===null?null:100*$annual['total']/$annual['billing'];
        return ['months'=>$rows,'annual'=>$annual];
    }
}
