<?php
declare(strict_types=1);
namespace App\Services;

/** Cruza únicamente recepciones separadas: no toca el balance vigente ni contabiliza utilidad. */
final class SimiReconciliationService
{
    public function build(array $entries,array $policies=[]):array
    {
        usort($entries,static fn($a,$b)=>(int)$b['id']<=>(int)$a['id']);$by=['balance'=>[],'pyg'=>[]];
        foreach($entries as$entry){$kind=$entry['draft']['kind']??'balance';if(!isset($by[$kind]))continue;foreach($entry['draft']['periods']as$key=>$cut)if(!isset($by[$kind][$key]))$by[$kind][$key]=['cut'=>$cut,'entry'=>$entry];}
        $keys=array_unique([...array_keys($by['balance']),...array_keys($by['pyg'])]);sort($keys,SORT_STRING);$rows=[];
        foreach($keys as$key){$balance=$by['balance'][$key]??null;$pyg=$by['pyg'][$key]??null;$accum=null;$issue='';$sources=[];$previewSource=false;
            if($pyg){$cut=$pyg['cut'];$draft=$pyg['entry']['draft'];
                if(($draft['mode']??'')==='accumulated'){
                    if(!empty($cut['missing'])||!empty($cut['review_class7'])||empty($cut['has_income_expense']))$issue='Revisar integridad o costos del P&G.';
                    else{$accum=(float)$cut['earnings'];$sources[]=(int)$pyg['entry']['id'];}
                }else{$sum=0.0;for($m=1;$m<=(int)$cut['month'];$m++){
                    $p=sprintf('%04d-%02d',$cut['year'],$m);$part=$by['pyg'][$p]??null;
                    if(!$part||($part['entry']['draft']['mode']??'')!=='monthly'||($part['entry']['draft']['signs']??'')!==($draft['signs']??'')||!empty($part['cut']['missing'])||!empty($part['cut']['review_class7'])||empty($part['cut']['has_income_expense'])){$issue='Faltan meses mensuales consistentes desde enero o hay datos/costos por revisar.';break;}
                    $sum+=(float)$part['cut']['earnings'];$sources[]=(int)$part['entry']['id'];$previewSource=$previewSource||!empty($part['entry']['preview']);
                }if($issue==='')$accum=round($sum,2);}
            }
            $policy=$policies[(int)substr($key,0,4)]??null;$equityService=new SimiEquityReviewService();
            $confirmed=$balance?$equityService->confirmedZeros($balance['entry'],$key,$policy):[];
            $missing=$balance?max(0,(int)($balance['cut']['missing']??0)-count($confirmed)):0;
            $gap=$balance?(float)$balance['cut']['difference']:null;$delta=$gap!==null&&$accum!==null?round($gap-$accum,2):null;
            if(!$balance)$state='Falta balance del mes';elseif(!$pyg)$state='Falta P&G del corte';elseif($issue!=='')$state=$issue;
            elseif($missing>0||!empty($balance['cut']['parent_differences']))$state='Revisar vacíos o totales del balance';
            elseif($delta!==null&&abs($delta)<=0.01)$state='Coincidencia aritmética · revisión pendiente';else $state='Diferencia pendiente de explicar';
            $ready=$balance&&$pyg&&$issue===''&&$missing===0&&empty($balance['cut']['parent_differences'])&&$accum!==null;
            $rows[]=['period'=>$key,'balance_id'=>$balance['entry']['id']??null,'pyg_ids'=>array_values(array_unique($sources)),'balance_gap'=>$gap,'pyg_accumulated'=>$accum,'difference'=>$delta,'ready_for_application'=>(bool)$ready,
                'state'=>$state,'matched'=>$state==='Coincidencia aritmética · revisión pendiente','confirmed_zeros'=>$confirmed,'unresolved_missing'=>$missing,
                'equity_review'=>$balance&&$policy?$equityService->project($balance['entry'],$key,$accum,$policy,$missing):null,
                'is_preview'=>$previewSource||(bool)($balance['entry']['preview']??false)||(bool)($pyg['entry']['preview']??false)];
        }
        return $rows;
    }
}
