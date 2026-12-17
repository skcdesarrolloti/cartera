<?php
declare(strict_types=1);
namespace App\Repositories;
final class InvestmentPygRepository
{
    public function __construct(private \mysqli $db){}
    public function read(int $area,int $year):array
    {
        $has=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_resultado_ausencias'")->num_rows>0;
        $absence=$has?' AND NOT EXISTS(SELECT 1 FROM finanzas_resultado_ausencias a WHERE a.catalogo_id=m.catalogo_id AND a.anio=m.anio AND a.mes=m.mes AND m.updated_at<=a.created_at) ':'';
        $s=$this->db->prepare("SELECT m.anio,m.mes,c.cuenta_aux,SUM(m.resultado) value FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id WHERE c.area_id=? AND c.activo=1 AND m.anio=? AND c.cuenta_aux IN('42100503','53051505') AND m.resultado IS NOT NULL AND (m.resultado<>0 OR m.updated_at>=DATE_ADD(STR_TO_DATE(CONCAT(m.anio,'-',LPAD(m.mes,2,'0'),'-01'),'%Y-%m-%d'),INTERVAL 1 MONTH)) $absence GROUP BY m.anio,m.mes,c.cuenta_aux");$s->bind_param('ii',$area,$year);$s->execute();$out=[];foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$r)$out[(int)$r['anio']][(int)$r['mes']][$r['cuenta_aux']]=['value'=>(float)$r['value']];$s->close();return$out;
    }
}
