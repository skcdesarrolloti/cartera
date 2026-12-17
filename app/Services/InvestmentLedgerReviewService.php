<?php
declare(strict_types=1);
namespace App\Services;

/** Evidence from an auxiliary; it never posts or allocates income to an investment. */
final class InvestmentLedgerReviewService
{
    public static function validate(?array $raw,int $year):?array
    {
        if($raw===null)return null;
        $out=['file_name'=>InterestBudgetService::text($raw['file_name']??'',190),'sheet'=>InterestBudgetService::text($raw['sheet']??'',100),'sha256'=>InterestBudgetService::text($raw['sha256']??'',64),'control_total'=>InterestBudgetService::number($raw['control_total']??null),'rows'=>[]];
        if($out['file_name']===''||!preg_match('/^[a-f0-9]{64}$/D',$out['sha256'])||$out['control_total']===null||!is_array($raw['rows']??null)||count($raw['rows'])>10000)throw new \InvalidArgumentException('Origen del auxiliar inválido.');
        $seen=[];$total=0.;
        foreach($raw['rows']as$v){$r=[];$row=$v['source_row']??0;if(!is_int($row)||$row<2||isset($seen[$row]))throw new \InvalidArgumentException('Fila duplicada o inválida del auxiliar.');$seen[$row]=true;$r['source_row']=$row;
            $r['type']=$v['type']??'';if(!in_array($r['type'],['C','NN','SA'],true))throw new \InvalidArgumentException('Tipo de movimiento no reconocido.');
            $r['date']=InterestBudgetService::date($v['date']??null);if(!$r['date']||(int)substr($r['date'],0,4)!==$year)throw new \InvalidArgumentException('Fecha fuera del año conciliado.');
            foreach(['voucher'=>80,'party'=>200,'description'=>1500]as$key=>$max)$r[$key]=InterestBudgetService::text($v[$key]??'',$max);
            foreach(['debit','credit']as$key){$r[$key]=InterestBudgetService::number($v[$key]??null);if($r[$key]===null)throw new \InvalidArgumentException('Débito o crédito pendiente.');}
            $r['income']=round($r['credit']-$r['debit'],2);$r['pending_note']=$r['type']==='NN';$total+=$r['income'];$out['rows'][]=$r;
        }
        if(abs(round($total,2)-$out['control_total'])>.01)throw new \InvalidArgumentException('El auxiliar no concilia con su total de control.');return$out;
    }
    public static function calculate(?array $ledger,array $source,int $year,string $lastClosed):?array
    {
        if($ledger===null)return null;$totals=[];$notes=[];$parties=[];$opening=0.;$last=null;$count=0;
        foreach($ledger['rows']as$r){if($r['type']==='SA'){$opening+=$r['income'];continue;}$m=(int)substr($r['date'],5,2);$totals[$m]=round(($totals[$m]??0.)+$r['income'],2);$parties[$r['party']]=round(($parties[$r['party']]??0.)+$r['income'],2);$last=max($last??$r['date'],$r['date']);$count++;if($r['pending_note'])$notes[]=$r;}
        $months=[];for($m=1;$m<=12;$m++){$closed=sprintf('%04d-%02d',$year,$m)<=$lastClosed;$pyg=$closed?($source[$year][$m]['42100503']['value']??null):null;$aux=$closed?($totals[$m]??null):null;$difference=$pyg===null||$aux===null?null:round($pyg-$aux,2);
            $months[$m]=['pyg'=>$pyg,'auxiliary'=>$aux,'difference'=>$difference,'status'=>!$closed?'Mes abierto / pendiente':($aux===null?'Sin movimientos aportados: no confirma cero':($difference===null?'P&G pendiente':(abs($difference)<=.01?'Cuadra el total mensual; falta vincular inversiones':'Revisar diferencia')) )];
        }
        return ['file_name'=>$ledger['file_name'],'sheet'=>$ledger['sheet'],'sha256'=>$ledger['sha256'],'last_movement'=>$last,'movements'=>$count,'opening_net'=>round($opening,2),'income_total'=>round(array_sum($totals),2),'control_total'=>$ledger['control_total'],'parties'=>$parties,'pending_notes'=>$notes,'pending_notes_total'=>round(array_sum(array_column($notes,'income')),2),'months'=>$months];
    }
}
