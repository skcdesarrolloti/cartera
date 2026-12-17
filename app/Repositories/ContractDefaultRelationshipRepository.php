<?php
declare(strict_types=1);
namespace App\Repositories;
final class ContractDefaultRelationshipRepository
{
    public function __construct(private \mysqli $db){}
    public function read(int $area,int $year):array
    {
        $first=$year-4;
        $s=$this->db->prepare("SELECT t.periodo_anio,t.periodo_mes,t.indicador,t.resultado FROM finanzas_otros_indicadores_mensual t JOIN (SELECT MAX(id) id FROM finanzas_otros_indicadores_mensual WHERE area_id=? AND COALESCE(funcionario_id,0)=0 AND periodo_anio BETWEEN ? AND ? GROUP BY periodo_anio,periodo_mes,UPPER(TRIM(indicador))) latest ON latest.id=t.id WHERE UPPER(TRIM(t.indicador)) IN ('FACTURACION ARRENDATARIOS','INGRESOS POR INCUMPLIMIENTO DE CONTRATO') ORDER BY t.periodo_anio,t.periodo_mes");
        $s->bind_param('iii',$area,$first,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $rows;
    }
}
