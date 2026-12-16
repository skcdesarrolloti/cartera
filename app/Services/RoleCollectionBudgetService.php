<?php
declare(strict_types=1);
namespace App\Services;

/** Cash targets only. Never writes payroll, compensation, actuals or accounting income. */
final class RoleCollectionBudgetService
{
    public static function defaults():array
    {
        return ['mode'=>'manual','history'=>CollectionHistoryStatisticsService::settings([],2100),'foundation'=>'','portfolio'=>self::portfolioDefaults(),'months'=>array_fill(1,12,['current_pct'=>null,'recovery'=>null,'first_pct'=>null,'observations'=>''])];
    }
    private static function portfolioDefaults():array
    {
        return ['opening'=>null,'opening_source'=>'','opening_mode'=>'manual','opening_baseline'=>'','scope_confirmed'=>false,'months'=>array_fill(1,12,['excluded_receipts'=>null,'adjustments'=>null,'observations'=>''])];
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
        $portfolio=$raw['portfolio']??[];
        if(!is_array($portfolio))throw new \InvalidArgumentException('Bases de cartera inválidas.');
        $out['portfolio']['opening']=self::amount($portfolio['opening']??null,false);
        $out['portfolio']['opening_source']=self::note($portfolio['opening_source']??'');
        $out['portfolio']['opening_mode']=$portfolio['opening_mode']??'manual';
        if(!in_array($out['portfolio']['opening_mode'],['manual','auto'],true))throw new \InvalidArgumentException('Modo de saldo inicial inválido.');
        $out['portfolio']['opening_baseline']=$portfolio['opening_baseline']??'';
        if(!is_string($out['portfolio']['opening_baseline'])||!preg_match('/^(?:[a-f0-9]{64})?$/',$out['portfolio']['opening_baseline']))throw new \InvalidArgumentException('Referencia de cierre inválida.');
        $out['portfolio']['scope_confirmed']=($portfolio['scope_confirmed']??false)===true;
        if($out['portfolio']['opening']!==null&&$out['portfolio']['opening_source']==='')throw new \InvalidArgumentException('Documenta la fuente del saldo inicial de cartera, incluso si es cero o estimado.');
        for($m=1;$m<=12;$m++){
            $r=$portfolio['months'][$m]??[];
            if(!is_array($r))throw new \InvalidArgumentException('Mes de cartera inválido.');
            $v=['excluded_receipts'=>self::amount($r['excluded_receipts']??null,false),'adjustments'=>self::amount($r['adjustments']??null,true),'observations'=>self::note($r['observations']??'')];
            if((($v['excluded_receipts']??0)!=0||($v['adjustments']??0)!=0)&&$v['observations']==='')throw new \InvalidArgumentException('Documenta las exclusiones o ajustes de cartera del mes '.$m.'.');
            $out['portfolio']['months'][$m]=$v;
        }
        return $out;
    }
    private static function amount(mixed $v,bool $signed):?float
    {
        if($v===null||$v==='')return null;
        if(!is_numeric($v)||!is_finite((float)$v)||abs((float)$v)>1e12||(!$signed&&(float)$v<0))throw new \InvalidArgumentException('Importe de cartera inválido.');
        return round((float)$v,2);
    }
    /** A missing opening balance or movement propagates; no implicit zeros or fabricated debt. */
    public static function portfolio(array $settings,array $rows):array
    {
        $out=[];$opening=$settings['opening'];$scope=$settings['scope_confirmed'];
        for($m=1;$m<=12;$m++){
            $v=$settings['months'][$m];$b=$rows[$m]['billing'];$r=$rows[$m]['total'];$excluded=$v['excluded_receipts'];$adjustment=$v['adjustments'];$warning='';
            $difference=$b===null||$r===null?null:round($b-$r,2);
            if($r!==null&&$excluded!==null&&$excluded>$r)$warning='Las exclusiones superan el recaudo total.';
            $applied=!$scope||$r===null||$excluded===null||$warning!==''?null:round($r-$excluded,2);
            $movement=$b===null||$applied===null||$adjustment===null?null:round($b-$applied+$adjustment,2);
            $closing=$opening===null||$movement===null?null:round($opening+$movement,2);
            if($closing!==null&&$closing<0){$warning='Saldo negativo: revisar anticipos, aplicaciones y ajustes; no se arrastra como cartera.';$closing=null;}
            $out[$m]=['opening'=>$opening,'billing'=>$b,'total'=>$r,'difference'=>$difference,'excluded_receipts'=>$excluded,'applied'=>$applied,'adjustments'=>$adjustment,'movement'=>$movement,'closing'=>$closing,'warning'=>$warning];
            $opening=$closing;
        }
        $closings=array_column($out,'closing');$movements=array_column($out,'movement');
        return ['months'=>$out,'closing'=>$out[12]['closing'],'variation'=>in_array(null,$movements,true)?null:round(array_sum($movements),2),'average'=>in_array(null,$closings,true)?null:round(array_sum($closings)/12,2)];
    }
    private static function note(mixed $v):string
    {
        if(!is_string($v)||strlen($v)>6000)throw new \InvalidArgumentException('Observación inválida (máximo 6000 bytes).');return trim($v);
    }
    public static function calculate(array $plan,array $billing,array $reference=[],array $openingProposal=[]):array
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
        $settings=$plan['portfolio']??self::portfolioDefaults();$opening=PortfolioOpeningService::resolve($settings,$openingProposal);$settings['opening']=$opening['value'];
        $portfolio=self::portfolio($settings,$rows);$portfolio['opening_link']=$opening;
        foreach($rows as$m=>&$row){$row['portfolio']=$portfolio['months'][$m]['closing'];$row['portfolio_ratio']=$row['portfolio']===null||$row['billing']===null||$row['billing']==0?null:100*$row['portfolio']/$row['billing'];}unset($row);
        $annual['portfolio']=$portfolio['closing'];
        return ['months'=>$rows,'annual'=>$annual,'portfolio'=>$portfolio];
    }
}
