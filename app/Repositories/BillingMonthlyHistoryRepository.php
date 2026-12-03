<?php
declare(strict_types=1);
namespace App\Repositories;

/** Misma serie operativa que «Valor facturado en el mes / Facturación Arrendatarios». */
final class BillingMonthlyHistoryRepository
{
    public function __construct(private \mysqli $db){}
    public function read(int $area,int $baseYear):array
    {
        $repo=new IndicadoresFinancierosRepository($this->db);$out=[];
        for($year=$baseYear-3;$year<=$baseYear;$year++)foreach($repo->monthlyCollectionBase($area,$year)as$row){
            if(empty($row['facturacion_arrendatarios_present'])||$row['facturacion_arrendatarios_resultado']===null)continue;
            $date=sprintf('%04d-%02d',$year,(int)$row['mes']);
            $out[$date]=['value'=>(float)$row['facturacion_arrendatarios_resultado'],'kind'=>'real','notes'=>'Origen: otros indicadores mensuales · Facturación Arrendatarios · área '.$area.' · '.$date.'. Resultado real facturado del mes; no es presupuesto ni saldo de cartera.'];
        }
        return $out;
    }
}
