<?php
declare(strict_types=1);
namespace App\Services;

/** Presupuesto comercial por operaciones; no reconoce ingresos ni aplica probabilidades inventadas. */
final class IncomeOpportunityBudgetService
{
    public static function defaults():array
    {
        return ['method'=>'opportunities','foundation'=>'','reference_amount'=>null,'months'=>range(1,12),'rows'=>[]];
    }
    public static function validate(array $raw):array
    {
        $text=static function($v,$max){if(!is_string($v)||mb_strlen($v)>$max)throw new \InvalidArgumentException('Texto de negocio inválido.');return trim($v);};
        $amount=static function($v){if($v===null||$v==='')return null;if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>1e12)throw new \InvalidArgumentException('Comisión o referencia anual inválida.');return round((float)$v,2);};
        $p=self::defaults();$p['method']=$raw['method']??'opportunities';if(!in_array($p['method'],['opportunities','conservative'],true))throw new \InvalidArgumentException('Método comercial inválido.');
        $p['foundation']=$text($raw['foundation']??'',10000);$p['reference_amount']=$amount($raw['reference_amount']??null);
        $months=$raw['months']??range(1,12);if(!is_array($months)||count($months)>12)throw new \InvalidArgumentException('Meses de distribución inválidos.');$selected=[];foreach($months as$m){if(!is_int($m)||$m<1||$m>12)throw new \InvalidArgumentException('Mes inválido.');$selected[$m]=$m;}sort($selected);$p['months']=array_values($selected);
        $rows=$raw['rows']??[];if(!is_array($rows)||count($rows)>100)throw new \InvalidArgumentException('Máximo 100 negocios por cuenta.');$ids=[];$references=[];
        foreach($rows as$r){
            if(!is_array($r))throw new \InvalidArgumentException('Negocio inválido.');$id=$text($r['id']??'',80);if($id===''||isset($ids[$id]))throw new \InvalidArgumentException('Identificador de negocio vacío o duplicado.');$ids[$id]=true;
            $reference=$text($r['reference']??'',100);$key=mb_strtolower($reference);if($key!==''&&isset($references[$key]))throw new \InvalidArgumentException('La referencia del negocio está repetida; actualiza el negocio existente para no duplicar ingresos.');$references[$key]=true;
            $month=$r['month']??null;if($month!==null&&(!is_int($month)||$month<1||$month>12))throw new \InvalidArgumentException('Mes previsto del negocio inválido.');
            $status=$r['status']??'planned';if(!in_array($status,['planned','closed','cancelled'],true))throw new \InvalidArgumentException('Estado del negocio inválido.');
            $p['rows'][]=['id'=>$id,'reference'=>$reference,'name'=>$text($r['name']??'',250),'fee'=>$amount($r['fee']??null),'month'=>$month,'status'=>$status,'foundation'=>$text($r['foundation']??'',2000),'observations'=>$text($r['observations']??'',2000)];
        }
        return $p;
    }
    public static function apply(array $result,array $plan):array
    {
        $excluded=$plan['no_budget']??false;$p=$plan['commercial_budget']??null;if(!$excluded&&$p===null)return $result;
        $months=array_fill(1,12,0.);$known=$months;$issues=[];$complete=true;
        if($excluded){$label='No se presupuesta esta cuenta';}
        elseif($p['method']==='conservative'){
            $label='Escenario anual conservador';$complete=$p['reference_amount']!==null&&count($p['months'])>0&&mb_strlen($p['foundation'])>=8;
            if(!$complete)$issues[]='Define la referencia anual, los meses y su fundamento.';
            if($p['reference_amount']!==null&&$p['months']){$cents=(int)round($p['reference_amount']*100);$count=count($p['months']);foreach($p['months']as$i=>$m)$known[$m]=($i===$count-1?$cents-intdiv($cents,$count)*($count-1):intdiv($cents,$count))/100;}$months=$known;
        }else{
            $label='Negocios de arrendamiento sin administración';$active=array_filter($p['rows'],static fn($r)=>$r['status']!=='cancelled');
            if(!$active){$complete=false;$issues[]='Agrega negocios o declara expresamente que no se presupuestará la cuenta.';}
            if(mb_strlen($p['foundation'])<8){$complete=false;$issues[]='Explica el fundamento general de los negocios previstos.';}
            foreach($active as$r){if($r['fee']===null||$r['month']===null||$r['name']===''||$r['reference']===''||mb_strlen($r['foundation'])<8){$complete=false;$issues[]='Completa referencia, nombre, comisión, mes y fundamento de cada negocio activo.';}
                if($r['fee']!==null&&$r['month']!==null)$known[$r['month']]=round($known[$r['month']]+$r['fee'],2);}$months=$known;
        }
        if(array_sum($known)>1e13)throw new \InvalidArgumentException('El presupuesto supera el límite de cálculo. Revisa las comisiones.');
        if(!$complete)$months=array_fill(1,12,null);$annual=$complete?round(array_sum($months),2):null;
        $base=$result['base_total'];$growth=!$excluded&&$annual!==null&&$base!==null&&$base>0?($annual/$base-1)*100:null;$real=BillingInflationService::realGrowth($growth,$result['target_inflation']['pct']);
        $result['commercial_budget']=['method'=>$excluded?'excluded':$p['method'],'complete'=>$complete,'issues'=>array_values(array_unique($issues)),'known_months'=>$known,'known_annual'=>round(array_sum($known),2),'annual'=>$annual];
        $result['selected']=['label'=>$label,'annual'=>$annual,'months'=>$months,'budget_months'=>$months,'growth_pct'=>$growth,'real_growth_pct'=>$real,'annual_delta'=>$annual!==null&&$base!==null?$annual-$base:null,'signal'=>BillingGrowthSignalService::classify($real),'metrics'=>['n'=>0,'rmse'=>null,'mae'=>null,'wape'=>null,'bias'=>null]];
        return $result;
    }
    public static function basis(array $plan):string
    {
        if($plan['no_budget']??false)return 'Decisión de no presupuestar esta cuenta en '.($plan['base_year']+1).'. '.$plan['no_budget_reason'];
        $p=$plan['commercial_budget'];return 'Presupuesto de corretajes de arrendamiento sin administración · '.($plan['base_year']+1).'. '.($p['method']==='opportunities'?'Suma de comisiones previstas y concretadas en sus meses; los negocios cancelados se excluyen. Cada negocio conserva una sola referencia.':'Referencia anual conservadora distribuida en los meses seleccionados, con ajuste de centavos. Es una programación provisional, no estacionalidad estimada.').' '.$p['foundation'].' El presupuesto no registra ingresos reales; no se suman el escenario anual y los negocios entre sí.';
    }
}
