<?php
declare(strict_types=1);
namespace App\Services;

/** Construye valores definitivos sin escribir. Originales y criterios permanecen trazables. */
final class SimiApplicationService
{
    public function prepare(array $entries,array $policy,?array $periods=null):array
    {
        $year=(int)$policy['year'];$by=[];usort($entries,static fn($a,$b)=>(int)$b['id']<=>(int)$a['id']);
        if($periods!==null){if(!$periods||count($periods)>12)throw new \RuntimeException('Selecciona meses válidos.');foreach($periods as$period)if(!is_string($period)||!preg_match('/^'.$year.'-(0[1-9]|1[0-2])$/D',$period))throw new \RuntimeException('El mes no corresponde al ejercicio de revisión.');}
        foreach($entries as$entry){if(!empty($entry['preview']))continue;$kind=$entry['draft']['kind']??'balance';foreach($entry['draft']['periods']as$period=>$cut)if((int)substr($period,0,4)===$year&&!isset($by[$kind][$period]))$by[$kind][$period]=$entry;}
        $cross=(new SimiReconciliationService())->build($entries,[$year=>$policy]);$cuts=[];
        foreach($cross as$row){$period=$row['period'];if((int)substr($period,0,4)!==$year)continue;
            if($periods!==null&&!in_array($period,$periods,true))continue;
            if(!$row['ready_for_application']||$row['is_preview']||!$row['equity_review']||$row['equity_review']['proposed_equity']===null)throw new \RuntimeException('No se puede aplicar '.$period.': completa el cruce, los criterios y los vacíos.');
            $balance=$by['balance'][$period];$pyg=$by['pyg'][$period];$values=[];$names=[];
            foreach($balance['draft']['accounts']as$code=>$a){if($a['kind']!=='Detalle')continue;$value=$a['values'][$period];if($value===null&&!in_array((string)$code,$row['confirmed_zeros'],true))throw new \RuntimeException('Saldo vacío sin confirmar.');$values[$code]=(float)($value??0);$names[$code]=$a['name'];}
            $e=$row['equity_review'];$values['36050501']=$e['proposed_3605'];$values['37050501']=$e['proposed_3705'];$values['33100505']=$e['reserve'];
            $names+=['36050501'=>'UTILIDADES Y PERDIDAS EJERCICIO','37050501'=>'UTILIDADES O EXCEDENTES ACUMULADOS','33100505'=>'RESERVAS VOLUNTARIAS'];
            $pg=[];$mode=$pyg['draft']['mode'];$previous=null;$month=(int)substr($period,5,2);
            if($mode==='accumulated'&&$month>1){$previous=$by['pyg'][sprintf('%04d-%02d',$year,$month-1)]??null;if(!$previous||$previous['draft']['mode']!==$mode||$previous['draft']['signs']!==$pyg['draft']['signs'])throw new \RuntimeException('Se necesita el acumulado anterior para convertir P&G a movimiento mensual.');}
            foreach($pyg['draft']['accounts']as$code=>$a){if($a['kind']!=='Detalle')continue;$value=$a['values'][$period];if($value===null)throw new \RuntimeException('P&G incompleto.');
                if($previous){$prevPeriod=sprintf('%04d-%02d',$year,$month-1);$prev=$previous['draft']['accounts'][$code]??null;if(!$prev||$prev['kind']!=='Detalle'||!isset($prev['values'][$prevPeriod]))throw new \RuntimeException('Falta cuenta en P&G acumulado anterior: '.$code);$value-=$prev['values'][$prevPeriod];}
                if($pyg['draft']['signs']==='accounting'&&str_starts_with((string)$code,'4'))$value=-$value;
                $pg[$code]=round((float)$value,2);$names[$code]=$a['name'];
            }
            if($previous){foreach($previous['draft']['accounts']as$code=>$a)if($a['kind']==='Detalle'&&!array_key_exists($code,$pg))throw new \RuntimeException('Cambió el catálogo entre acumulados: '.$code);}
            $cuts[$period]=['balance'=>$values,'pyg'=>$pg,'names'=>$names,'balance_id'=>$balance['id'],'pyg_ids'=>$row['pyg_ids'],'difference'=>$e['difference'],'assets'=>$balance['draft']['periods'][$period]['assets'],'liabilities'=>$balance['draft']['periods'][$period]['liabilities'],'equity'=>$e['proposed_equity']];
        }
        if(!$cuts)throw new \RuntimeException('No hay meses conciliados para aplicar.');
        if($periods!==null&&count(array_unique($periods))!==count($cuts))throw new \RuntimeException('Faltan originales del mes seleccionado.');
        ksort($cuts);return ['year'=>$year,'cuts'=>$cuts,'policy'=>$policy];
    }
}
