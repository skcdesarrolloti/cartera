<?php
declare(strict_types=1);
namespace App\Services;

/** Presupuesto comercial por operaciones; no reconoce ingresos ni aplica probabilidades inventadas. */
final class IncomeOpportunityBudgetService
{
    public static function supports(string $code):bool{return in_array($code,['41559502','41559506'],true);}
    public static function profile(string $code):array
    {
        if($code==='41559506')return ['title'=>'Avalúos','slug'=>'avalúos','singular'=>'avalúo','plural'=>'avalúos','article'=>'del avalúo','fee'=>'Honorario','fees'=>'honorarios','prefix'=>'AVA','add'=>'+ Agregar avalúo','remove'=>'Quitar avalúo','closed'=>'Realizado','operation_label'=>'Avalúo / cliente o inmueble','result_label'=>'Servicios de avalúo por operación','description'=>'Honorarios propios por servicios de avalúo','scope'=>'Esta cuenta reúne honorarios propios por servicios de avalúo. Identifica cada servicio, cliente o inmueble, alcance, tarifa y mes previsto de entrega o reconocimiento. El valor comercial del inmueble no es el ingreso de la empresa.','control'=>'Sustenta el servicio en solicitud, propuesta u orden de trabajo. Distingue el honorario propio de recursos de terceros y de costos de peritos o subcontratación, que se presupuestan por separado.','example'=>'Tres avalúos con honorario de $500.000 cada uno producen $1.500.000 anuales. Es un ejemplo ilustrativo, no una tarifa adoptada ni datos cargados.'];
        return ['title'=>'Corretajes de arrendamiento','slug'=>'corretajes','singular'=>'negocio','plural'=>'negocios','article'=>'del negocio','fee'=>'Comisión','fees'=>'comisiones','prefix'=>'COR','add'=>'+ Agregar negocio','remove'=>'Quitar negocio','closed'=>'Concretado','operation_label'=>'Negocio / cliente o inmueble','result_label'=>'Negocios de arrendamiento sin administración','description'=>'Comisiones por negocios de arrendamiento sin administración posterior','scope'=>'Esta cuenta reúne comisiones propias por conseguir negocios de arrendamiento sin administración posterior. Presupuesta el honorario correspondiente a la operación; no el canon del propietario ni una comisión recurrente de administración.','control'=>'Cada importe debe sustentarse en una oportunidad identificada, experiencia de cierres, propuesta o contrato y criterio documentado.','example'=>'Cuatro operaciones con comisión de $3 millones cada una producen $12 millones anuales. Es un ejemplo ilustrativo, no una tarifa adoptada ni datos cargados.'];
    }
    public static function defaults():array
    {
        return ['method'=>'opportunities','foundation'=>'','reference_amount'=>null,'months'=>range(1,12),'rows'=>[]];
    }
    public static function validate(array $raw):array
    {
        $text=static function($v,$max){if(!is_string($v)||mb_strlen($v)>$max)throw new \InvalidArgumentException('Texto de operación inválido.');return trim($v);};
        $amount=static function($v){if($v===null||$v==='')return null;if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>1e12)throw new \InvalidArgumentException('Honorario, comisión o referencia anual inválida.');return round((float)$v,2);};
        $p=self::defaults();$p['method']=$raw['method']??'opportunities';if(!in_array($p['method'],['opportunities','conservative'],true))throw new \InvalidArgumentException('Método comercial inválido.');
        $p['foundation']=$text($raw['foundation']??'',10000);$p['reference_amount']=$amount($raw['reference_amount']??null);
        $months=$raw['months']??range(1,12);if(!is_array($months)||count($months)>12)throw new \InvalidArgumentException('Meses de distribución inválidos.');$selected=[];foreach($months as$m){if(!is_int($m)||$m<1||$m>12)throw new \InvalidArgumentException('Mes inválido.');$selected[$m]=$m;}sort($selected);$p['months']=array_values($selected);
        $rows=$raw['rows']??[];if(!is_array($rows)||count($rows)>100)throw new \InvalidArgumentException('Máximo 100 operaciones por cuenta.');$ids=[];$references=[];
        foreach($rows as$r){
            if(!is_array($r))throw new \InvalidArgumentException('Operación inválida.');$id=$text($r['id']??'',80);if($id===''||isset($ids[$id]))throw new \InvalidArgumentException('Identificador de operación vacío o duplicado.');$ids[$id]=true;
            $reference=$text($r['reference']??'',100);$key=mb_strtolower($reference);if($key!==''&&isset($references[$key]))throw new \InvalidArgumentException('La referencia de la operación está repetida; actualiza la operación existente para no duplicar ingresos.');$references[$key]=true;
            $month=$r['month']??null;if($month!==null&&(!is_int($month)||$month<1||$month>12))throw new \InvalidArgumentException('Mes previsto de la operación inválido.');
            $status=$r['status']??'planned';if(!in_array($status,['planned','closed','cancelled'],true))throw new \InvalidArgumentException('Estado de la operación inválido.');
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
            $label=self::profile($plan['account_code']??'41559502')['result_label'];$active=array_filter($p['rows'],static fn($r)=>$r['status']!=='cancelled');
            if(!$active){$complete=false;$issues[]='Agrega operaciones o declara expresamente que no se presupuestará la cuenta.';}
            if(mb_strlen($p['foundation'])<8){$complete=false;$issues[]='Explica el fundamento general de las operaciones previstas.';}
            foreach($active as$r){if($r['fee']===null||$r['month']===null||$r['name']===''||$r['reference']===''||mb_strlen($r['foundation'])<8){$complete=false;$issues[]='Completa referencia, nombre, honorario o comisión, mes y fundamento de cada operación activa.';}
                if($r['fee']!==null&&$r['month']!==null)$known[$r['month']]=round($known[$r['month']]+$r['fee'],2);}$months=$known;
        }
        if(array_sum($known)>1e13)throw new \InvalidArgumentException('El presupuesto supera el límite de cálculo. Revisa los importes por operación.');
        if(!$complete)$months=array_fill(1,12,null);$annual=$complete?round(array_sum($months),2):null;
        $base=$result['base_total'];$growth=!$excluded&&$annual!==null&&$base!==null&&$base>0?($annual/$base-1)*100:null;$real=BillingInflationService::realGrowth($growth,$result['target_inflation']['pct']);
        $result['commercial_budget']=['method'=>$excluded?'excluded':$p['method'],'complete'=>$complete,'issues'=>array_values(array_unique($issues)),'known_months'=>$known,'known_annual'=>round(array_sum($known),2),'annual'=>$annual];
        $result['selected']=['label'=>$label,'annual'=>$annual,'months'=>$months,'budget_months'=>$months,'growth_pct'=>$growth,'real_growth_pct'=>$real,'annual_delta'=>$annual!==null&&$base!==null?$annual-$base:null,'signal'=>BillingGrowthSignalService::classify($real),'metrics'=>['n'=>0,'rmse'=>null,'mae'=>null,'wape'=>null,'bias'=>null]];
        return $result;
    }
    public static function basis(array $plan):string
    {
        if($plan['no_budget']??false)return 'Decisión de no presupuestar esta cuenta en '.($plan['base_year']+1).'. '.$plan['no_budget_reason'];
        $p=$plan['commercial_budget'];$profile=self::profile($plan['account_code']);return 'Presupuesto de '.$profile['slug'].' · '.($plan['base_year']+1).'. '.($p['method']==='opportunities'?'Suma de '.$profile['fees'].' de operaciones previstas y realizadas en sus meses; las canceladas se excluyen. Cada operación conserva una sola referencia.':'Referencia anual conservadora distribuida en los meses seleccionados, con ajuste de centavos. Es una programación provisional, no estacionalidad estimada.').' '.$p['foundation'].' El presupuesto no registra ingresos reales; no se suman el escenario anual y las operaciones entre sí.';
    }
}
