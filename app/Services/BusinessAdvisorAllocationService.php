<?php
declare(strict_types=1);
namespace App\Services;

/** Reparto operativo: conserva la meta global y nunca modifica ingresos ni contratos. */
final class BusinessAdvisorAllocationService
{
    public static function defaults():array{return ['mode'=>'balanced','advisors'=>[],'manual'=>[],'notes'=>'','statistics'=>null,'payroll_account'=>'','payroll_notes'=>''];}
    public static function validate(array $raw):array
    {
        $p=self::defaults();$p['mode']=$raw['mode']??'balanced';if(!in_array($p['mode'],['balanced','remainder','manual'],true))throw new \InvalidArgumentException('Método de reparto inválido.');
        $p['notes']=InterestBudgetService::text($raw['notes']??'',6000);$p['statistics']=$raw['statistics']??null;
        $p['payroll_account']=InterestBudgetService::text($raw['payroll_account']??'',24);$p['payroll_notes']=InterestBudgetService::text($raw['payroll_notes']??'',4000);$employees=[];
        $rows=$raw['advisors']??[];if(!is_array($rows)||count($rows)>20)throw new \InvalidArgumentException('Máximo 20 asesores.');$ids=[];$sources=[];
        foreach($rows as$r){if(!is_array($r))throw new \InvalidArgumentException('Asesor inválido.');$id=InterestBudgetService::text($r['id']??'',64);if(!preg_match('/^[A-Za-z0-9_-]{1,64}$/D',$id)||isset($ids[$id]))throw new \InvalidArgumentException('Identificador de asesor vacío o repetido.');$ids[$id]=true;
            $a=['id'=>$id,'name'=>InterestBudgetService::text($r['name']??'',160),'new'=>($r['new']??false)===true,'source_id'=>InterestBudgetService::text($r['source_id']??'',64),'notes'=>InterestBudgetService::text($r['notes']??'',2000)];
            $a=array_replace($a,RentalAdvisorRateService::validate($r));
            $a['payroll_pct']=InterestBudgetService::number($r['payroll_pct']??null,100);$a['payroll_employee_id']=InterestBudgetService::text($r['payroll_employee_id']??'',64);
            $growth=$r['commercial_growth_pct']??null;if($growth==='')$growth=null;if($growth!==null&&(!is_scalar($growth)||!is_numeric($growth)||!is_finite((float)$growth)||(float)$growth < -100||(float)$growth>10000))throw new \InvalidArgumentException('El crecimiento comercial debe estar entre -100 y 10.000 %.');$a['commercial_growth_pct']=$growth===null?null:(float)$growth;
            $a['forecast_model']=$r['forecast_model']??'auto';if(!is_string($a['forecast_model'])||!in_array($a['forecast_model'],['auto',...array_keys(BillingAdvancedModelService::LABELS)],true))throw new \InvalidArgumentException('Modelo de asesor inválido.');
            if($a['payroll_employee_id']!==''){if(!preg_match('/^[A-Za-z0-9_-]{1,64}$/D',$a['payroll_employee_id'])||isset($employees[$a['payroll_employee_id']]))throw new \InvalidArgumentException('Vinculación de nómina inválida o repetida.');$employees[$a['payroll_employee_id']]=true;}
            if($a['source_id']!==''){if(isset($sources[$a['source_id']]))throw new \InvalidArgumentException('Un responsable de la API no puede estar dos veces en el equipo.');$sources[$a['source_id']]=true;}
            foreach(['start'=>12,'end'=>12,'reference_count'=>100000,'reference_canon'=>1e11,'effort_pct'=>500]as$k=>$max){$a[$k]=InterestBudgetService::number($r[$k]??null,$max);if(in_array($k,['start','end'],true)&&$a[$k]!==null){if($a[$k]<1||floor($a[$k])!==$a[$k])throw new \InvalidArgumentException('Usa meses entre 1 y 12.');$a[$k]=(int)$a[$k];}}
            if($a['start']!==null&&$a['end']!==null&&$a['start']>$a['end'])throw new \InvalidArgumentException('El mes final no puede ser anterior al inicial.');$p['advisors'][]=$a;
        }
        if(!is_array($raw['manual']??[]))throw new \InvalidArgumentException('Reparto mensual inválido.');
        foreach($p['advisors']as$a)for($m=1;$m<=12;$m++){$r=$raw['manual'][$a['id']][$m]??[];if(!is_array($r))throw new \InvalidArgumentException('Mes de asesor inválido.');$q=InterestBudgetService::number($r['count']??null,1000000);if($q!==null&&floor($q)!==$q)throw new \InvalidArgumentException('Los negocios deben ser enteros.');$v=InterestBudgetService::number($r['canon']??null,1e13);$p['manual'][$a['id']][$m]=['count'=>$q===null?null:(int)$q,'canon'=>$v===null?null:round($v,2)];}
        return $p;
    }
    /** Mayor resto; cantidades enteras y centavos se distribuyen sin alterar el total. */
    private static function distribute(int $total,array $weights,array &$credits=[]):array
    {
        $out=array_fill_keys(array_keys($weights),0);$sum=array_sum($weights);if($total<=0||$sum<=0)return $out;$fractions=[];$used=0;
        foreach($weights as$id=>$w){$v=$total*$w/$sum;$out[$id]=(int)floor($v);$used+=$out[$id];if($w>0){$fractions[$id]=$v-$out[$id];$credits[$id]=($credits[$id]??0)+$fractions[$id];}}uksort($fractions,static function($a,$b)use($fractions,$credits){$difference=$fractions[$b]-$fractions[$a];return abs($difference)>1e-9?($difference<=>0):(($credits[$b]??0)<=>($credits[$a]??0));});$keys=array_keys($fractions);for($i=0;$i<$total-$used;$i++){$id=$keys[$i%count($keys)];$out[$id]++;$credits[$id]--;}return $out;
    }
    public static function calculate(array $p,array $target,bool $includeForecasts=true):array
    {
        $issues=[];$rows=[];$monthTotals=[];$reference=0.;$assignedCount=0;$assignedCanon=0.;$missingCount=0;$missingCanon=0.;
        if(!$p['advisors'])$issues[]='Agrega el equipo comercial.';
        foreach($p['advisors']as$a){if($a['name']==='')$issues[]='Identifica cada asesor.';foreach(['start','end','reference_count','reference_canon','effort_pct']as$k)if($a[$k]===null)$issues[]='Completa disponibilidad y referencias de '.$a['name'].'.';$active=$a['start']!==null&&$a['end']!==null?$a['end']-$a['start']+1:0;$baseline=($a['reference_count']??0)*$active;$reference+=$baseline;$rows[$a['id']]=['name'=>$a['name'],'new'=>$a['new'],'start'=>$a['start'],'end'=>$a['end'],'reference_count'=>$a['reference_count'],'reference_canon'=>$a['reference_canon'],'effort_pct'=>$a['effort_pct'],'reference_annual'=>$baseline,'months'=>[],'count'=>0,'canon'=>0.,'notes'=>$a['notes']];}
        $countCredits=$oldCredits=$newCredits=$valueCredits=[];
        for($m=1;$m<=12;$m++){
            $goal=$target['months'][$m];$weights=$new=$old=[];
            foreach($p['advisors']as$a){$active=$a['start']!==null&&$a['end']!==null&&$m>=$a['start']&&$m<=$a['end'];$w=$active?($a['reference_count']??0)*($a['effort_pct']??0)/100:0.;$weights[$a['id']]=$w;if($a['new'])$new[$a['id']]=$w;else$old[$a['id']]=$w;}
            if($p['mode']==='remainder'){$normal=min($goal['count'],(int)round(array_sum($old)));$q=self::distribute($normal,$old,$oldCredits);$extra=self::distribute($goal['count']-array_sum($q),$new,$newCredits);foreach($weights as$id=>$w)$q[$id]=($q[$id]??0)+($extra[$id]??0);}
            else $q=self::distribute($goal['count'],$weights,$countCredits);
            $allocated=array_sum($q);$valueTotal=$goal['count']>0?(int)round($goal['canon']*100*$allocated/$goal['count']):0;$valueWeights=[];foreach($p['advisors']as$a)$valueWeights[$a['id']]=($q[$a['id']]??0)*($a['reference_canon']??0);$v=self::distribute($valueTotal,$valueWeights,$valueCredits);
            $mc=0;$mv=0.;foreach($p['advisors']as$a){$id=$a['id'];$cell=$p['mode']==='manual'?($p['manual'][$id][$m]??['count'=>null,'canon'=>null]):['count'=>$q[$id]??0,'canon'=>round(($v[$id]??0)/100,2)];
                if($cell['count']===null||$cell['canon']===null)$issues[]='Completa los doce meses del reparto manual.';
                if(($cell['count']??0)>0||($cell['canon']??0)>0){if(($weights[$id]??0)<=0)$issues[]='Mes '.$m.': '.$a['name'].' tiene meta fuera de su disponibilidad o con capacidad cero.';if(($cell['count']??0)===0)$issues[]='Mes '.$m.': un valor positivo requiere al menos un negocio en '.$a['name'].'.';}
                $rows[$id]['months'][$m]=$cell;$rows[$id]['count']+=$cell['count']??0;$rows[$id]['canon']=round($rows[$id]['canon']+($cell['canon']??0),2);$mc+=$cell['count']??0;$mv=round($mv+($cell['canon']??0),2);
            }
            $dc=$goal['count']-$mc;$dv=round($goal['canon']-$mv,2);if($dc!==0||abs($dv)>.005)$issues[]='Mes '.$m.': el reparto no coincide con la meta global.';
            $monthTotals[$m]=['count'=>$mc,'canon'=>$mv,'count_gap'=>$dc,'canon_gap'=>$dv];$assignedCount+=$mc;$assignedCanon=round($assignedCanon+$mv,2);$missingCount+=$dc;$missingCanon=round($missingCanon+$dv,2);
        }
        foreach($rows as&$r){$r['canon_average']=$r['count']>0?$r['canon']/$r['count']:null;$r['growth_vs_reference']=$r['reference_annual']>0?100*($r['count']/$r['reference_annual']-1):null;}unset($r);
        $result=['target'=>$target,'complete'=>!$issues,'issues'=>array_values(array_unique($issues)),'advisors'=>$rows,'months'=>$monthTotals,'count'=>$assignedCount,'canon'=>$assignedCanon,'count_gap'=>$missingCount,'canon_gap'=>$missingCanon,'reference_capacity'=>$reference,'required_growth'=>$reference>0?100*($target['count']/$reference-1):null];if($includeForecasts)$result['forecasts']=BusinessAdvisorGoalRiskService::attach(BusinessAdvisorForecastService::calculate($p,$target),$rows);return $result;
    }
}
