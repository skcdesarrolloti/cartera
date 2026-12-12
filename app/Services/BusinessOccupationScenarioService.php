<?php
declare(strict_types=1);
namespace App\Services;

/** Annual sensitivity scenarios; they do not fabricate monthly contract dates. */
final class BusinessOccupationScenarioService
{
    public static function validate(mixed $rows):array
    {
        if(!is_array($rows)||count($rows)>24)throw new \InvalidArgumentException('Usa hasta 24 escenarios anuales de ocupaciones.');$out=[];
        foreach($rows as$r){
            if(!is_array($r))throw new \InvalidArgumentException('Escenario anual inválido.');$v=[];
            $v['name']=InterestBudgetService::text($r['name']??'Escenario',80);if($v['name']==='')throw new \InvalidArgumentException('Identifica cada escenario con un nombre.');
            $v['date']=InterestBudgetService::date($r['date']??null);if($v['date']===null)throw new \InvalidArgumentException('Registra la fecha de revisión del escenario.');
            $v['notes']=InterestBudgetService::text($r['notes']??'',2000);
            $v['canon']=InterestBudgetService::number($r['canon']??null,1e11);$v['months']=InterestBudgetService::number($r['months']??null,12);$count=InterestBudgetService::number($r['count']??null,1000000);
            if($v['canon']===null||$v['canon']<.01||$v['months']===null||$v['months']<.01||$count===null||floor($count)!==$count)throw new \InvalidArgumentException('Cada escenario requiere canon positivo, meses entre 0,01 y 12, y una cantidad entera no negativa de negocios adicionales.');
            $v['canon']=round($v['canon'],2);$v['count']=(int)$count;if($v['canon']*$v['months']*$count>1e14)throw new \InvalidArgumentException('El aporte simulado supera el límite. Revisa canon, meses y negocios.');$out[]=$v;
        }
        return$out;
    }
    public static function calculate(array $rows,array $billing):array
    {
        if(!is_numeric($billing['reference']??null)||!is_numeric($billing['target']??null))return[];$gap=round($billing['target']-$billing['reference'],2);$out=[];
        foreach($rows as$r){$unit=$r['canon']*$r['months'];$contribution=round($r['count']*$unit,2);$out[]=$r+['contribution'=>$contribution,'required_count'=>(int)ceil(max(0.,$gap)/$unit),'projection'=>round($billing['reference']+$contribution,2),'remaining'=>round($gap-$contribution,2),'covered'=>$contribution>=$gap-.005,'billing_version'=>$billing['version']??null];}
        return$out;
    }
}
