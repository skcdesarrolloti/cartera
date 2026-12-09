<?php
declare(strict_types=1);
namespace App\Services;

final class BillingGrowthSignalService
{
    public static function classify(?float $real):array
    {
        if($real===null)return ['state'=>'pending','label'=>'Pendiente de datos o inflación'];
        if($real<0)return ['state'=>'loss','label'=>'ALERTA: LA FACTURACIÓN PIERDE VALOR REAL'];
        if($real===0.)return ['state'=>'red','label'=>'Sin crecimiento real'];
        if($real<=2.)return ['state'=>'yellow','label'=>'Crecimiento real cercano a cero'];
        return ['state'=>'green','label'=>'Crecimiento real superior al 2 %'];
    }
}
