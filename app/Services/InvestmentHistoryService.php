<?php
declare(strict_types=1);
namespace App\Services;

/** Documentary reconciliation, separate from the original ledger and approved forecasts. */
final class InvestmentHistoryService
{
    public const AMOUNTS=['statement_income','statement_opening','statement_closing','book_income','book_fee','received_interest'];
    public static function validate(array $raw,int $year,array $instruments):array
    {
        if(($raw['year']??null)!==$year)throw new \InvalidArgumentException('Año de conciliación inválido.');
        $out=['year'=>$year,'instruments'=>[],'ledger_review'=>InvestmentLedgerReviewService::validate($raw['ledger_review']??null,$year)];
        foreach($instruments as$r){$id=$r['id'];$old=$raw['instruments'][$id]??[];$out['instruments'][$id]=['entity'=>$r['entity'],'reference'=>$r['reference'],'months'=>[]];
            for($m=1;$m<=12;$m++){$v=$old['months'][$m]??[];$row=[];
                foreach(self::AMOUNTS as$key){$value=$v[$key]??null;if($value===null||$value==='')$row[$key]=null;else{if(!is_scalar($value)||!is_numeric($value)||!is_finite((float)$value)||abs((float)$value)>1e13||(!in_array($key,['statement_income','book_income'],true)&&(float)$value<0))throw new \InvalidArgumentException('Importe de conciliación inválido.');$row[$key]=round((float)$value,2);}}
                $row['presentation']=$v['presentation']??'pending';if(!in_array($row['presentation'],['pending','net','gross'],true))throw new \InvalidArgumentException('Confirma la presentación contable.');
                foreach(['support','ledger_ref','notes']as$key)$row[$key]=InterestBudgetService::text($v[$key]??'',1500);
                if(($row['statement_income']!==null||$row['statement_opening']!==null||$row['statement_closing']!==null||$row['received_interest']!==null)&&$row['support']==='')throw new \InvalidArgumentException('Identifica el extracto o soporte de los valores documentados.');
                if(($row['book_income']!==null||$row['book_fee']!==null)&&$row['ledger_ref']==='')throw new \InvalidArgumentException('Identifica el auxiliar y comprobante del importe contable.');
                $out['instruments'][$id]['months'][$m]=$row;
            }
        }return$out;
    }
    public static function calculate(array $history,array $source,array $portfolio,string $lastClosed):array
    {
        $year=$history['year'];$monthly=[];$byInstrument=[];$estimates=[];
        foreach($portfolio['instruments']as$r)if(($r['method']??null)==='certificate'&&$r['type']==='cdt'){
            $copy=$r;$copy['separate_fund_fee']=false;$c=InvestmentBudgetService::validate(['year'=>$year,'instruments'=>[$copy]],$year);
            $estimates[$r['id']]=InvestmentBudgetService::calculate($c)['instruments'][$r['id']]['gross'];
        }
        for($m=1;$m<=12;$m++){$closed=sprintf('%04d-%02d',$year,$m)<=$lastClosed;$pyg=$closed?($source[$year][$m]['42100503']['value']??null):null;$feePyg=$closed?($source[$year][$m]['53051505']['value']??null):null;
            $bookKnown=$supportKnown=0.;$bookCount=$supportCount=0;$allComparable=true;$feeKnown=0.;$feeCount=0;
            foreach($history['instruments']as$id=>$r){$v=$r['months'][$m];$book=$closed?$v['book_income']:null;$document=$closed?$v['statement_income']:null;
                if($book!==null){$bookKnown+=$book;$bookCount++;}if($document!==null){$supportKnown+=$document;$supportCount++;}if($closed&&$v['book_fee']!==null){$feeKnown+=$v['book_fee'];$feeCount++;}
                $bookNet=$book===null||$v['presentation']==='pending'?null:($v['presentation']==='net'?$book:($v['book_fee']===null?null:round($book-$v['book_fee'],2)));
                $difference=$bookNet===null||$document===null?null:round($bookNet-$document,2);$allComparable=$allComparable&&$difference!==null&&abs($difference)<=.01;
                $periodPct=$document===null||!$v['statement_opening']?null:100*$document/$v['statement_opening'];
                $byInstrument[$id][$m]=['closed'=>$closed,'statement_income'=>$document,'book_income'=>$book,'book_net'=>$bookNet,'difference'=>$difference,'period_pct'=>$periodPct,'estimated_income'=>$estimates[$id][$m]??null,'status'=>!$closed?'Mes abierto / pendiente':($difference===null?'Pendiente de auxiliar / extracto':(abs($difference)<=.01?'Conciliado':'Revisar diferencia'))];
            }
            $count=count($history['instruments']);$remaining=$pyg===null?null:round($pyg-$bookKnown,2);
            $monthly[$m]=['closed'=>$closed,'pyg'=>$pyg,'pyg_fee'=>$feePyg,'book_known'=>$bookCount?round($bookKnown,2):null,'book_count'=>$bookCount,'unassigned'=>$remaining,'support_known'=>$supportCount?round($supportKnown,2):null,'support_count'=>$supportCount,'fee_known'=>$feeCount?round($feeKnown,2):null,'fee_unassigned'=>$feePyg===null?null:round($feePyg-$feeKnown,2),'status'=>!$closed?'Mes abierto / pendiente':($pyg!==null&&$bookCount===$count&&$allComparable&&abs($remaining)<=.01?'Conciliado':'Pendiente de auxiliar / soportes')];
        }
        return ['year'=>$year,'cutoff'=>$lastClosed,'months'=>$monthly,'instruments'=>$byInstrument,'pyg_known_total'=>round(array_sum(array_map(static fn($v)=>$v['pyg']??0.,$monthly)),2),'pyg_months'=>count(array_filter($monthly,static fn($v)=>$v['pyg']!==null)),'ledger_review'=>InvestmentLedgerReviewService::calculate($history['ledger_review']??null,$source,$year,$lastClosed)];
    }
}
