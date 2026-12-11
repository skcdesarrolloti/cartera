<?php
declare(strict_types=1);
namespace App\Services;

/** Decision support only: never selects a quote or changes budget amounts. */
final class FinancingDecisionService
{
    public const PURPOSES=[''=>'Selecciona el destino','working_capital'=>'Capital de trabajo / liquidez','construction'=>'Construcción de edificación','property'=>'Compra o adecuación de inmueble','vehicle'=>'Compra de vehículo','equipment'=>'Maquinaria o equipos','technology'=>'Tecnología / software','refinancing'=>'Refinanciar obligaciones','other'=>'Otra inversión'];
    public static function defaults():array{return ['purpose'=>'','description'=>'','investment_cost'=>null,'own_funds'=>null,'requested_amount'=>null,'monthly_capacity'=>null,'max_term'=>null,'useful_life'=>null,'preferred_product'=>'any','priority'=>'cost','restrictions'=>'','observations'=>''];}
    public static function validate(array $raw):array
    {
        $r=self::defaults();foreach(['purpose'=>self::PURPOSES,'preferred_product'=>['any'=>'Cualquier producto']+InterestBudgetService::PRODUCTS,'priority'=>['cost'=>'Costo total','payment'=>'Pago mensual máximo']]as$key=>$options){$v=$raw[$key]??$r[$key];if(!is_string($v)||!isset($options[$v]))throw new \InvalidArgumentException('Opción de análisis de financiación inválida.');$r[$key]=$v;}
        foreach(['description'=>1000,'restrictions'=>2000,'observations'=>4000]as$key=>$max)$r[$key]=InterestBudgetService::text($raw[$key]??'',$max);
        foreach(['investment_cost','own_funds','requested_amount','monthly_capacity','max_term','useful_life']as$key){$max=in_array($key,['max_term','useful_life'],true)?1200:1e13;$r[$key]=InterestBudgetService::number($raw[$key]??null,$max);if($r[$key]!==null&&in_array($key,['max_term','useful_life'],true)&&($r[$key]<1||floor($r[$key])!==$r[$key]))throw new \InvalidArgumentException('Los plazos del análisis deben ser meses enteros positivos.');}
        if(!is_array($raw['construction']??[]))throw new \InvalidArgumentException('Estimación de construcción inválida.');$r['construction']=ConstructionEstimateService::validate($raw['construction']??[]);if($r['purpose']==='construction'&&$r['construction']['use_as_investment']){$estimate=ConstructionEstimateService::calculate($r['construction']);if($estimate['known_estimate']===null)throw new \InvalidArgumentException('Completa las partidas y porcentajes de obra antes de vincular la estimación.');$r['investment_cost']=$estimate['known_estimate'];}
        if($r['investment_cost']!==null&&$r['own_funds']!==null&&$r['own_funds']>$r['investment_cost'])throw new \InvalidArgumentException('Los recursos propios no pueden superar el valor de la inversión.');return $r;
    }
    public static function analyze(array $r,array $quotes,?string $start):array
    {
        $r=self::validate($r);$suggested=$r['investment_cost']!==null&&$r['own_funds']!==null?round($r['investment_cost']-$r['own_funds'],2):null;$missing=[];
        if($r['purpose']==='')$missing[]='Destino de la financiación';if($r['description']==='')$missing[]='Descripción de la inversión';if(($r['requested_amount']??0)<=0)$missing[]='Monto a financiar positivo';if($r['monthly_capacity']===null)$missing[]='Caja mensual disponible';if($r['max_term']===null)$missing[]='Plazo máximo aceptado';if($start===null)$missing[]='Fecha prevista de inicio';
        if($r['purpose']==='construction'&&$r['construction']['use_as_investment']&&ConstructionEstimateService::calculate($r['construction'])['missing'])$missing[]='Resolver partidas pendientes de la estimación de construcción antes de recomendar una financiación';
        $rows=[];$eligible=[];
        foreach($quotes as$q){$issues=$missing;$failed=[];$metrics=['term'=>null,'interest'=>null,'fees'=>null,'cost'=>null,'total'=>null,'peak'=>null,'headroom'=>null];$schedule=InterestBudgetService::schedule($q)['rows'];
            if(!$schedule||end($schedule)['balance']>.005)$issues[]='Tabla de amortización completa hasta cancelar el capital';
            if(($q['currency']??'COP')!=='COP')$issues[]='Importes comparables expresados en COP';
            if(($q['product_type']??'unspecified')==='unspecified')$issues[]='Identificar el producto financiero';
            if(InterestBudgetService::isLease($q['product_type']??'')&&($q['interest_treatment']??'pending')!=='finance')$issues[]='Tratamiento del leasing confirmado como financiación';
            if(InterestBudgetService::isLease($q['product_type']??'')&&($q['option_amount']??0)>0){$option=false;foreach($schedule as$p)if($p['date']===($q['option_date']??null)&&$p['capital']>=$q['option_amount'])$option=true;if(!$option)$issues[]='Opción de compra identificada en el capital de la tabla';}
            if(!empty($q['document_id'])&&empty($q['pdf_reviewed']))$issues[]='Revisión de la extracción del PDF';
            if(($q['upfront_cost']??null)===null||($q['monthly_cost']??null)===null)$issues[]='Costos iniciales y cargos mensuales confirmados (0 si no existen)';
            if($r['requested_amount']!==null&&$q['balance']!==null&&abs($q['balance']-$r['requested_amount'])>.01)$failed[]='El monto cotizado difiere del solicitado; solicita una oferta por el mismo monto';
            if($r['preferred_product']!=='any'&&$r['preferred_product']!==($q['product_type']??'unspecified'))$failed[]='No corresponde al tipo de crédito solicitado';
            if($schedule){$metrics['interest']=round(array_sum(array_column($schedule,'interest')),2);
                if($start!==null){$a=new \DateTimeImmutable($start);$b=new \DateTimeImmutable(end($schedule)['date']);$first=$schedule[0]['date'];if($start>=$first)$issues[]='El inicio debe ser anterior a la primera cuota';else{$d=$a->diff($b);$metrics['term']=$d->y*12+$d->m+($d->d>0?1:0);}}
                if($metrics['term']!==null&&$r['max_term']!==null&&$metrics['term']>$r['max_term'])$failed[]='Supera el plazo máximo aceptado';
                if($metrics['term']!==null&&$r['useful_life']!==null&&$metrics['term']>$r['useful_life'])$failed[]='El plazo supera la vida útil declarada';
                if(($q['upfront_cost']??null)!==null&&($q['monthly_cost']??null)!==null&&$start!==null&&$start<$schedule[0]['date']){
                    $payments=[];foreach($schedule as$payment){$month=substr($payment['date'],0,7);$payments[$month]=($payments[$month]??0)+$payment['capital']+$payment['interest'];}
                    $month=(new \DateTimeImmutable($start))->modify('first day of this month');$last=substr(end($schedule)['date'],0,7);$periods=0;
                    while($month->format('Y-m')<=$last){$key=$month->format('Y-m');$payments[$key]=($payments[$key]??0)+$q['monthly_cost'];$periods++;$month=$month->modify('+1 month');}
                    $key=substr($start,0,7);$payments[$key]=($payments[$key]??0)+$q['upfront_cost'];$metrics['fees']=round($q['upfront_cost']+$periods*$q['monthly_cost'],2);$metrics['cost']=round($metrics['interest']+$metrics['fees'],2);$metrics['total']=round(array_sum($payments),2);$metrics['peak']=round(max($payments),2);$metrics['headroom']=$r['monthly_capacity']===null?null:round($r['monthly_capacity']-$metrics['peak'],2);if($metrics['headroom']!==null&&$metrics['headroom']<0)$failed[]='El pago máximo supera la caja mensual disponible';
                }
            }
            $ok=!$issues&&!$failed;$row=['id'=>$q['id'],'name'=>$q['name'],'metrics'=>$metrics,'status'=>$ok?'viable':($issues?'incomplete':'outside'),'issues'=>array_values(array_unique($issues)),'failed'=>$failed];$rows[]=$row;if($ok)$eligible[]=$row;
        }
        $sort=$r['priority']==='payment'?'peak':'cost';usort($eligible,static fn($a,$b)=>($a['metrics'][$sort]<=>$b['metrics'][$sort])?:($a['metrics']['cost']<=>$b['metrics']['cost'])?:strcmp($a['id'],$b['id']));
        return ['request'=>$r,'suggested_amount'=>$suggested,'missing'=>$missing,'rows'=>$rows,'recommended'=>$eligible[0]['id']??null,'priority'=>$r['priority']];
    }
}
