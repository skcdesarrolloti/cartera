<?php
declare(strict_types=1);
namespace App\Repositories;
final class CollectionHistoryRepository
{
    public function __construct(private \mysqli $db){}
    public function read(int $area,int $lastYear):array
    {
        $s=$this->db->prepare("SELECT t.id,t.periodo_anio,t.periodo_mes,t.indicador,t.resultado,t.updated_at FROM finanzas_otros_indicadores_mensual t JOIN (SELECT MAX(id) id FROM finanzas_otros_indicadores_mensual WHERE area_id=? AND periodo_anio<=? AND COALESCE(funcionario_id,0)=0 GROUP BY periodo_anio,periodo_mes,UPPER(TRIM(indicador))) latest ON latest.id=t.id WHERE UPPER(TRIM(t.indicador)) IN ('FACTURACION ARRENDATARIOS','RECAUDOS TOTALES','RECAUDOS PRIMERA FECHA','RECAUDOS SEGUNDA FECHA','RECAUDOS TERCERA FECHA','RECAUDOS CUARTA FECHA') ORDER BY t.periodo_anio,t.periodo_mes,t.id");
        $s->bind_param('ii',$area,$lastYear);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $rows;
    }
}
