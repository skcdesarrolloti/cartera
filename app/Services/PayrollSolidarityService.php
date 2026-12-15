<?php
declare(strict_types=1);
namespace App\Services;

final class PayrollSolidarityService
{
    public const REGIMES=['pending'=>'Por confirmar','legacy'=>'Transición · escala anterior','reform'=>'Sin transición · Ley 2381','provisional_reform'=>'Hipótesis presupuestal · nueva escala, por confirmar'];
    public static function rate(?float $ibc,?float $minimum,string $period,string $regime):?float
    {
        if($ibc===null||$minimum===null||$minimum<=0)return null;
        $multiple=$ibc/$minimum;
        // Both contribution scales exclude an IBC below four projected minimum wages.
        if($multiple<4)return 0.;
        if($period<'2027-04'||$regime==='legacy')return $multiple<16?1.:($multiple<=17?1.2:($multiple<=18?1.4:($multiple<=19?1.6:($multiple<=20?1.8:2.))));
        if(in_array($regime,['reform','provisional_reform'],true))return $multiple<7?1.5:($multiple<11?1.8:($multiple<19?2.5:($multiple<=20?2.8:3.)));
        return null;
    }
}
