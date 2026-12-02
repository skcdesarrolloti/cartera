<?php
declare(strict_types=1);
namespace App\Services;

use RuntimeException;

/** Criterios de lectura para una simulación. Nunca escribe cuentas ni altera originales. */
final class SimiEquityReviewService
{
    public function zeroCandidates(array $entries,int $year):array
    {
        usort($entries,static fn($a,$b)=>(int)$b['id']<=>(int)$a['id']);$seen=[];$out=[];
        foreach($entries as$entry){if(($entry['draft']['kind']??'balance')!=='balance'||!empty($entry['preview']))continue;
            foreach($entry['draft']['periods']as$period=>$cut){if((int)substr($period,0,4)!==$year||isset($seen[$period]))continue;$seen[$period]=true;
                foreach($entry['draft']['accounts']??[]as$code=>$account){if(($account['kind']??'')!=='Detalle'||!array_key_exists($period,$account['values']??[])||$account['values'][$period]!==null)continue;
                    $key=$entry['id'].':'.$period.':'.$code;$out[$key]=['receipt'=>(int)$entry['id'],'period'=>$period,'code'=>(string)$code,'name'=>$account['name']??''];
                }
            }
        }return $out;
    }

    public function validate(array $input,array $entries):array
    {
        $year=filter_var($input['review_year']??null,FILTER_VALIDATE_INT);$from=filter_var($input['reserve_from']??null,FILTER_VALIDATE_INT);
        if($year===false||$year<2000||$year>2100||$from===false||$from<1||$from>12)throw new RuntimeException('Confirma el año y el mes inicial de la reserva.');
        $values=[];foreach(['prior_accumulated','prior_result','reserve_amount']as$key){$v=$input[$key]??null;if(!is_scalar($v)||!preg_match('/^-?\d+(?:\.\d{1,2})?$/D',(string)$v)||abs((float)$v)>1e14)throw new RuntimeException('Introduce importes numéricos con hasta dos decimales, sin separadores de miles.');$values[$key]=round((float)$v,2);}
        if($values['reserve_amount']<0)throw new RuntimeException('El importe de la reserva debe ser cero o positivo.');
        $reason=trim((string)($input['policy_reason']??''));if(mb_strlen($reason)<10||mb_strlen($reason)>1500)throw new RuntimeException('Escribe el motivo y la fuente del cierre elegido (10 a 1.500 caracteres).');
        $candidates=$this->zeroCandidates($entries,$year);$keys=$input['confirmed_zeros']??[];
        if(!is_array($keys)||count($keys)>5000)throw new RuntimeException('Confirmaciones de cero no válidas.');
        $zeros=[];foreach($keys as$key){if(!is_string($key)||!isset($candidates[$key]))throw new RuntimeException('Un vacío confirmado no corresponde a la última recepción guardada. Recarga y revisa.');$zeros[$key]=$candidates[$key];}
        return ['version'=>1,'year'=>$year]+$values+['reserve_from'=>$from,'reason'=>$reason,'zeros'=>$zeros];
    }

    public function confirmedZeros(array $entry,string $period,?array $policy):array
    {
        if(!$policy||!empty($entry['preview'])||(int)substr($period,0,4)!==(int)$policy['year'])return [];
        $out=[];foreach($policy['zeros']??[]as$zero){$code=$zero['code'];$account=$entry['draft']['accounts'][$code]??null;
            if((int)$zero['receipt']===(int)$entry['id']&&$zero['period']===$period&&$account&&($account['kind']??'')==='Detalle'&&array_key_exists($period,$account['values'])&&$account['values'][$period]===null)$out[]=(string)$code;
        }return array_values(array_unique($out));
    }

    public function project(array $entry,string $period,?float $earnings,array $policy,int $missing):array
    {
        $cut=$entry['draft']['periods'][$period];$accounts=$entry['draft']['accounts']??[];$month=(int)substr($period,5,2);
        $base=round($policy['prior_accumulated']+$policy['prior_result'],2);
        $reserve=$month>=(int)$policy['reserve_from']?(float)$policy['reserve_amount']:0.0;
        $prior=round($base-$reserve,2);$original36=$accounts['36050501']['values'][$period]??null;$original37=$accounts['37050501']['values'][$period]??null;
        $originalReserve=$accounts['33100505']['values'][$period]??0.0;
        // No sumar un auxiliar si el original tiene otro descendiente o un padre ambiguo.
        $usable=$original36!==null&&$original37!==null&&($accounts['36050501']['kind']??'')==='Detalle'&&($accounts['37050501']['kind']??'')==='Detalle';
        $usableReserve=!isset($accounts['33100505'])||(($accounts['33100505']['kind']??'')==='Detalle'&&array_key_exists($period,$accounts['33100505']['values'])&&$accounts['33100505']['values'][$period]!==null);
        $projected=null;$difference=null;
        if($usable&&$usableReserve&&$earnings!==null){$projected=round($cut['equity']-$original36-$original37-$originalReserve+$prior+$reserve+$earnings,2);$difference=round($cut['assets']-$cut['liabilities']-$projected,2);}
        return ['original_3605'=>$original36,'original_3705'=>$original37,'base'=>$base,'reserve'=>$reserve,'proposed_3705'=>$prior,'proposed_3605'=>$earnings,'original_equity'=>(float)$cut['equity'],'proposed_equity'=>$projected,'difference'=>$difference,
            'state'=>$difference===null?'Faltan auxiliares o P&G para simular':($missing>0||!empty($cut['parent_differences'])?'Faltan validaciones del balance':(abs($difference)>0.01?'Diferencia pendiente · se conserva al aplicar':'Simulación cuadra · revisar aplicación'))];
    }
}
