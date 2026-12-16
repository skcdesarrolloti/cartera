<?php
declare(strict_types=1);
namespace App\Repositories;
final class PortfolioOpeningRepository
{
    public function __construct(private \mysqli $db){}
    public function read(int $area,int $year):array
    {
        $s=$this->db->prepare("SELECT id,periodo_anio,periodo_mes,resultado,updated_at FROM finanzas_otros_indicadores_mensual WHERE area_id=? AND periodo_anio=? AND periodo_mes IN (11,12) AND COALESCE(funcionario_id,0)=0 AND UPPER(TRIM(indicador))='SALDOS DE CARTERA' ORDER BY id");
        $s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();$out=[];foreach($rows as$r)$out[(int)$r['periodo_mes']]=$r;return $out;
    }
}
