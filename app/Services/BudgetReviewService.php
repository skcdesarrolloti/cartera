<?php
declare(strict_types=1);
namespace App\Services;

/** Read-only coverage and projected P&L from saved detail budgets, never forecasts or draft totals. */
final class BudgetReviewService
{
    public const RUBRICS=['income_op'=>'Ingresos operacionales','income_other'=>'Otros ingresos','cost'=>'Costos de ventas / operación (clase 6)','production'=>'Costos de producción presupuestados (clase 7)','admin'=>'Gastos de administración','sales'=>'Gastos de ventas','financial'=>'Gastos financieros (5305)','expense_other'=>'Otros gastos no operacionales','tax'=>'Impuesto sobre ganancias presupuestado','review'=>'Otras cuentas de resultado por revisar'];
    public static function coverage(array $matrix,array $catalog):array
    {
        $out=[];foreach($matrix['groups']as$key=>$group)foreach($group['rows']as$row){if($row['parent'])continue;$prefix=substr($row['code'],0,4);if(!isset($out[$prefix]))$out[$prefix]=['prefix'=>$prefix,'name'=>$catalog[$prefix]['name']??'Grupo '.$prefix,'count'=>0,'ready'=>0,'excluded'=>0,'missing'=>0,'partial'=>0,'known'=>0.,'rows'=>[]];$g=&$out[$prefix];$g['count']++;$state=$row['total']['status'];$g[match($state){'sin_fuente'=>'missing','parcial'=>'partial','excluido'=>'excluded',default=>'ready'}]++;$g['known']=round($g['known']+$row['total']['known'],2);$g['rows'][]=$row+['category'=>$key];unset($g);}ksort($out,SORT_STRING);return array_values($out);
    }
    public static function matches(array $row,string $prefix,string $status):bool
    {
        if($prefix!==''&&!str_starts_with((string)$row['code'],$prefix))return false;$s=$row['total']['status'];return match($status){'pendientes'=>in_array($s,['sin_fuente','parcial'],true),'sin_presupuestar'=>$s==='sin_fuente','incompletas'=>$s==='parcial','completas'=>$s==='calculado','excluidas'=>$s==='excluido',default=>true};
    }
    private static function cells(array $cells):array
    {
        $r=self::aggregate($cells);$has=false;$sources=[];foreach($cells as$c){$has=$has||($c['status']??'')!=='sin_fuente';foreach($c['sources']??[]as$s)$sources[$s]=$s;}return $r+['status'=>$r['value']!==null?'calculado':($has?'parcial':'sin_fuente'),'sources'=>array_values($sources)];
    }
    public static function filterMatrix(array $matrix,string $prefix,string $status):array
    {
        if($prefix===''&&$status==='todos')return $matrix;
        foreach($matrix['groups']as$key=>$group){$leaves=array_values(array_filter($group['rows'],static fn($r)=>!$r['parent']&&self::matches($r,$prefix,$status)));$rows=$leaves;
            foreach($group['rows']as$row){if(!$row['parent'])continue;$children=array_values(array_filter($leaves,static fn($r)=>str_starts_with((string)$r['code'],(string)$row['code'])));if(!$children)continue;for($m=1;$m<=12;$m++)$row['months'][$m]=self::cells(array_map(static fn($r)=>$r['months'][$m],$children));$row['total']=self::cells(array_values($row['months']));$rows[]=$row;}
            usort($rows,static fn($a,$b)=>strcmp((string)$a['code'],(string)$b['code']));$months=[];for($m=1;$m<=12;$m++)$months[$m]=self::cells(array_map(static fn($r)=>$r['months'][$m],$leaves));$matrix['groups'][$key]=['rows'=>$rows,'count'=>count($leaves),'months'=>$months,'total'=>self::cells(array_values($months))];
        }return $matrix;
    }
    private static function aggregate(array $cells):array
    {
        $known=0.;$complete=true;foreach($cells as$c){$known+=$c['known'];if($c['value']===null)$complete=false;}return ['known'=>round($known,2),'value'=>$complete?round($known,2):null];
    }
    private static function arithmetic(array $terms):array
    {
        $known=0.;$complete=true;foreach($terms as[$c,$sign]){$known+=$sign*$c['known'];$complete=$complete&&$c['value']!==null;}return ['known'=>round($known,2),'value'=>$complete?round($known,2):null];
    }
    public static function statement(array $matrix,array $rules,string $profile):array
    {
        $buckets=array_fill_keys(array_keys(self::RUBRICS),[]);$warnings=[];$leaves=[];$assigned=[];$classifier=new ResultadoClassificationService();
        foreach($matrix['groups']as$group)foreach($group['rows']as$row){if($row['parent'])continue;$code=$row['code'];$rule=$rules[$code]??[];if((int)($rule['aplica_'.$profile]??2)===0)continue;
            $effective=$classifier->effectiveCode($code,(string)($rule['clasificacion_indicador']??''));$warning=$classifier->categoryWarning($code,(string)($rule['clasificacion_indicador']??''));if($warning!=='')$warnings[]=$warning;
            $rubric=match(true){str_starts_with($code,'5305')=>'financial',str_starts_with($effective,'41')=>'income_op',str_starts_with($effective,'4')=>'income_other',str_starts_with($effective,'6')=>'cost',str_starts_with($effective,'7')=>'production',str_starts_with($effective,'51')&&str_starts_with($code,'52')=>'sales',str_starts_with($effective,'51')=>'admin',str_starts_with($effective,'52')=>'sales',str_starts_with($effective,'53')=>'expense_other',str_starts_with($effective,'54')=>'tax',default=>'review'};
            $buckets[$rubric][]=$row;$leaves[$code]=$row;$assigned[$code]=$rubric;
        }
        $lines=[];foreach(self::RUBRICS as$key=>$label){$months=[];for($m=1;$m<=12;$m++)$months[$m]=self::aggregate(array_map(static fn($r)=>$r['months'][$m],$buckets[$key]));$lines[$key]=['label'=>$label,'months'=>$months,'total'=>self::aggregate(array_values($months)),'count'=>count($buckets[$key]),'accounts'=>$buckets[$key]];}
        if(!$buckets['tax']){for($m=1;$m<=12;$m++)$lines['tax']['months'][$m]=['known'=>0.,'value'=>null];$lines['tax']['total']=['known'=>0.,'value'=>null];$warnings[]='No hay una cuenta 54 de impuesto sobre ganancias en el presupuesto de este perfil. El resultado neto permanece pendiente; no se supone impuesto cero.';}
        $definitions=['income_total'=>['Ingresos totales',[['income_op',1],['income_other',1]]],'gross'=>['Resultado bruto operacional',[['income_op',1],['cost',-1],['production',-1]]],'operating'=>['Resultado operacional (EBIT)',[['gross',1],['admin',-1],['sales',-1]]],'before_tax'=>['Resultado antes de impuestos',[['operating',1],['income_other',1],['expense_other',-1],['financial',-1],['review',-1]]],'net'=>['Resultado neto proyectado',[['before_tax',1],['tax',-1]]]];
        foreach($definitions as$key=>[$label,$terms]){$months=[];for($m=1;$m<=12;$m++)$months[$m]=self::arithmetic(array_map(static fn($term)=>[$lines[$term[0]]['months'][$m],$term[1]],$terms));$lines[$key]=['label'=>$label,'months'=>$months,'total'=>self::aggregate(array_values($months))];}
        $depreciation=[];$interest=[];$financial=[];foreach($leaves as$code=>$r){if(in_array($assigned[$code],['admin','sales'],true)&&(str_starts_with((string)$code,'5160')||str_starts_with((string)$code,'5260')||str_starts_with((string)$code,'5165')||str_starts_with((string)$code,'5265')))$depreciation[]=$r['total'];if((string)$code==='53052005')$interest[]=$r['total'];if(in_array((string)$code,['53050505','53050510','53051505','53052005'],true))$financial[]=$r['total'];}
        $ebitda=self::arithmetic([[$lines['operating']['total'],1],[self::aggregate($depreciation),1]]);$dependencies=['gross'=>$lines['gross']['total'],'operating'=>$lines['operating']['total'],'net'=>$lines['net']['total'],'ebitda'=>$ebitda,'income_op'=>$lines['income_op']['total'],'income_total'=>$lines['income_total']['total'],'financial'=>self::aggregate($financial),'interest'=>self::aggregate($interest)];
        if($buckets['production'])$warnings[]='La clase 7 está incluida en el costo operacional proyectado. Conciliar sus transferencias con la clase 6 para no duplicar costos.';
        if($buckets['review'])$warnings[]='Hay cuentas fuera de los rubros usuales, incluidas cuentas de cierre si existen: su clasificación requiere revisión. No se aplica impuesto automáticamente.';
        $pending=array_values(array_filter($leaves,static fn($r)=>$r['total']['value']===null));
        return ['lines'=>$lines,'dependencies'=>$dependencies,'pending'=>$pending,'warnings'=>array_values(array_unique($warnings)),'review_required'=>boolval(!$leaves||$buckets['review']||$buckets['production'])];
    }
    public static function indicators(array $report,array $targets,array $thresholds,array $catalog,array $plans,int $year):array
    {
        $defs=[
            'MARGEN_BRUTO'=>['Margen bruto','gross','income_total',100.,'min','(C_UTILIDAD_BRUTA / C_INGRESOS_TOTALES) * 100','Revisar precios, mezcla comercial y costos directos.'],
            'MARGEN_OPERACIONAL'=>['Margen operacional','operating','income_total',100.,'min','(C_UTILIDAD_OPERACIONAL / C_INGRESOS_TOTALES) * 100','Revisar ingresos propios y gastos de administración y ventas.'],
            'MARGEN_EBITDA'=>['Margen EBITDA','ebitda','income_total',100.,'min','(C_EBITDA / C_INGRESOS_TOTALES) * 100','Mejorar contribución operativa y revisar gastos recurrentes; EBITDA no equivale a caja.'],
            'MARGEN_NETO'=>['Margen neto','net','income_total',100.,'min','(C_UTILIDAD_NETA / C_INGRESOS_TOTALES) * 100','Revisar operación, carga financiera y provisión del impuesto.'],
            'COBERTURA_INTERESES'=>['Cobertura de intereses','ebitda','interest',1.,'min','C_EBITDA / C_INTERESES_FINANCIEROS','Mejorar EBITDA o revisar el costo de deuda; esta razón no mide el pago de capital.'],
            'PESO_GASTOS_FINANCIEROS_PCT'=>['Peso de gastos financieros y gravamen','financial','income_total',100.,'max','(C_COSTOS_FINANCIEROS_GRAVAMEN / C_INGRESOS_TOTALES) * 100','Revisar intereses, comisiones y transacciones que generan gravamen.'],
        ];$out=[];$normalize=static fn($s)=>str_replace(['C_',' ','(',')'],['','','',''],str_replace('INGRESOS_OPERACIONALES','INGRESOS_OPERATIVOS',strtoupper($s)));
        foreach($defs as$code=>[$name,$num,$den,$factor,$direction,$formula,$action]){
            $target=$targets[$code]??($code==='MARGEN_NETO'?($targets['MARGEN_UTILIDAD_NETA']??null):null);$goal=isset($target['meta'])?(float)$target['meta']:null;$source=$target['budget_source']??'Sin meta guardada';$tolerance=$goal!==null&&is_numeric($target['umbral_pct']??null)?abs($goal)*(float)$target['umbral_pct']/100:0.;$basis=$catalog[$code]['formula_text']??($code==='MARGEN_NETO'?($catalog['MARGEN_UTILIDAD_NETA']['formula_text']??''):'');
            // Recognize the existing margin aliases and their explicit revenue base.
            // Percent goals use percentage points even when the stored ratio omits * 100.
            $equivalent=static function($a,$b)use($normalize,$factor){$a=$normalize($a);$b=$normalize($b);return $a===$b||($factor===100.&&$a===preg_replace('/\*100$/','',$b));};
            if(in_array($code,['MARGEN_BRUTO','MARGEN_OPERACIONAL','MARGEN_EBITDA','MARGEN_NETO'],true)&&$basis!==''){
                $operatingFormula=str_replace('C_INGRESOS_TOTALES','C_INGRESOS_OPERATIVOS',$formula);
                if($equivalent($basis,$operatingFormula)){$den='income_op';$formula=$operatingFormula;}
            }
            $n=$report['dependencies'][$num];$d=$report['dependencies'][$den];$value=$n['value']!==null&&$d['value']!==null&&$d['value']>0?$n['value']/$d['value']*$factor:null;$partial=$d['known']>0?$n['known']/$d['known']*$factor:null;
            $compatible=$basis===''||$equivalent($basis,$formula);$reason='';
            if($basis!==''&&!$compatible)$reason='La fórmula guardada del indicador usa una base distinta. Revisar equivalencia antes de comparar la meta.';
            $latest=null;foreach($plans as$version){$p=$version['plan'];if($p['code']===$code&&$p['effective_month']<=sprintf('%04d-12',$year))$latest=$version;}
            if($latest){$p=$latest['plan'];$month=sprintf('%04d-12',$year);$next=null;$previous=['month'=>$p['base_month'],'value'=>$p['base_value']];foreach($p['milestones']as$h){if($h['month']>=$month){$next=$h;break;}$previous=$h;}
                if($next&&($next['month']===$month||$p['interpolation']==='linear')){
                    if(!$equivalent($p['formula'],$formula)||$p['unit']!==($factor===100.?'%':'veces')){$compatible=false;$reason='Plan vigente con fórmula o unidad distinta; requiere conciliación.';}
                    else{$compatible=true;$reason='';$tolerance=(float)$p['tolerance'];$source='Plan vigente · versión '.$latest['id'].' · diciembre '.$year;$direction=match($p['direction']){'increase'=>'min','decrease'=>'max',default=>'range'};$index=static fn($s)=>(int)substr($s,0,4)*12+(int)substr($s,5,2);$ratio=($index($month)-$index($previous['month']))/max(1,$index($next['month'])-$index($previous['month']));$lerp=static fn($k)=>$next['month']===$month?$next[$k]:($previous[$k]??$next[$k])+($next[$k]-($previous[$k]??$next[$k]))*$ratio;if($direction==='range'){$goal=null;$lower=$lerp('lower');$upper=$lerp('upper');}else $goal=$lerp('value');}
                }
            }
            $gap=null;$level='gris';$label='Sin meta guardada';if(!$compatible)$label='Revisar fórmula';elseif($value===null){$label='Presupuesto incompleto o base no positiva';}elseif($report['review_required']){$label='Revisar clasificación de cuentas';}elseif($direction==='range'&&isset($lower,$upper)){$gap=max($lower-$value,$value-$upper,0.);$level=$gap<=1e-9?'verde':($gap<=$tolerance?'amarillo':'rojo');$label=$level==='verde'?'Dentro de banda':($level==='amarillo'?'Alerta frente a banda':'Fuera de banda');}elseif($goal!==null){$gap=$direction==='min'?max($goal-$value,0.):max($value-$goal,0.);$yellow=$thresholds[$code]['umbral_amarillo']??null;if(is_numeric($yellow)&&($direction==='min'?(float)$yellow<=$goal:(float)$yellow>=$goal))$tolerance=max($tolerance,abs($goal-(float)$yellow));$level=$gap<=1e-9?'verde':($gap<=$tolerance?'amarillo':'rojo');$label=$level==='verde'?'Cumple la meta':($level==='amarillo'?'Alerta: cerca de la meta':'No alcanza la meta');}
            if($latest&&$compatible&&str_starts_with($source,'Plan vigente'))$action=($latest['plan']['action']??$action).(empty($latest['plan']['owner'])?'':' Responsable: '.$latest['plan']['owner'].'.');elseif(trim((string)($thresholds[$code]['accion_correctiva']??''))!=='')$action=$thresholds[$code]['accion_correctiva'];
            $moneyGap=$gap!==null&&$direction!=='range'?$gap/$factor*$d['value']:null;
            $out[]=['code'=>$code,'name'=>$name,'unit'=>$factor===100.?'%':'veces','formula'=>$formula,'configured_formula'=>$basis,'value'=>$value,'partial'=>$partial,'goal'=>$goal,'goal_label'=>$direction==='range'&&isset($lower,$upper)?$lower.' a '.$upper:($goal===null?'Sin meta':($direction==='min'?'Mínimo ':'Máximo ').$goal),'source'=>$source,'gap'=>$gap,'money_gap'=>$moneyGap,'level'=>$level,'label'=>$label,'reason'=>$reason,'action'=>$action];unset($lower,$upper);
        }return $out;
    }
}
