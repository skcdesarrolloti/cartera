<?php
declare(strict_types=1);
namespace App\Repositories;

/**
 * Consultas que Reportes gerenciales hacía directo a esta base de datos.
 * Son las mismas sentencias (CompensacionSKC::serviciosArrendatarioIndicadores y
 * ReporteFinanciero en reportes), para que las cifras no cambien al pasar a la API.
 */
final class ReportesApiRepository
{
    private const TABLE='finanzas_otros_indicadores_mensual';
    public function __construct(private \mysqli $db){}

    /** Última versión de cada indicador por área y funcionario, sumada por indicador. */
    public function indicatorRows(int $year,int $month,?int $area):array
    {
        $table=self::TABLE;$whereArea=$area!==null?' AND s.area_id = ?':'';
        $sql="
            SELECT src.indicador, SUM(src.presupuesto) AS presupuesto, SUM(src.resultado) AS resultado
            FROM (
              SELECT t.area_id, t.indicador, t.presupuesto, t.resultado
              FROM `{$table}` t
              INNER JOIN (
                SELECT
                  s.area_id,
                  UPPER(TRIM(s.indicador)) AS indicador_key,
                  COALESCE(s.funcionario_id, 0) AS funcionario_key,
                  MAX(s.id) AS keep_id
                FROM `{$table}` s
                WHERE s.periodo_anio = ?
                  AND s.periodo_mes = ?
                  {$whereArea}
                GROUP BY s.area_id, UPPER(TRIM(s.indicador)), COALESCE(s.funcionario_id, 0)
              ) latest ON latest.keep_id = t.id
            ) src
            GROUP BY src.indicador
          ";
        $s=$this->db->prepare($sql);
        if($area!==null)$s->bind_param('iii',$year,$month,$area);else $s->bind_param('ii',$year,$month);
        $s->execute();
        return $s->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Áreas con datos en el período, en el orden en que las devuelve la base. */
    public function indicatorAreas(int $year,int $month):array
    {
        $s=$this->db->prepare('SELECT DISTINCT area_id FROM `'.self::TABLE.'` WHERE periodo_anio = ? AND periodo_mes = ? AND area_id > 0');
        $s->bind_param('ii',$year,$month);$s->execute();
        return array_map(static fn($r)=>(int)$r['area_id'],$s->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    /** Créditos a propietarios (área 3) del año y el anterior, en número y en valor. */
    public function credits(int $year):array
    {
        $sql="
      SELECT
        periodo_anio AS year,
        periodo_mes AS month,
        SUM(CASE WHEN UPPER(indicador) LIKE '%EN NUMERO%' THEN presupuesto ELSE 0 END) AS budget_count,
        SUM(CASE WHEN UPPER(indicador) LIKE '%EN NUMERO%' THEN resultado ELSE 0 END) AS placed_count,
        SUM(CASE WHEN UPPER(indicador) LIKE '%EN VALORES%' THEN presupuesto ELSE 0 END) AS budget_value,
        SUM(CASE WHEN UPPER(indicador) LIKE '%EN VALORES%' THEN resultado ELSE 0 END) AS placed_value
      FROM finanzas_otros_indicadores_mensual
      WHERE area_id = 3
        AND periodo_anio IN (?, ?)
        AND (
          UPPER(indicador) LIKE '%PRESTAM%PROPIET%'
          OR UPPER(indicador) LIKE '%CREDIT%PROPIET%'
        )
      GROUP BY periodo_anio, periodo_mes
      ORDER BY periodo_anio, periodo_mes";
        $previous=$year-1;$s=$this->db->prepare($sql);$s->bind_param('ii',$year,$previous);$s->execute();
        return $s->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Presupuesto y resultado mensual de una cuenta auxiliar del área 1, año y anterior. */
    public function account(int $year,string $code):array
    {
        $sql="
      SELECT
        p.anio AS year,
        p.mes AS month,
        SUM(p.presupuesto) AS budget,
        SUM(p.resultado) AS income
      FROM cuentas_proyeccion_mensual p
      INNER JOIN cuentas_catalogo c ON c.id = p.catalogo_id
      WHERE c.area_id = 1
        AND REPLACE(REPLACE(c.cuenta_aux, '.', ''), ' ', '') = ?
        AND p.anio IN (?, ?)
      GROUP BY p.anio, p.mes
      ORDER BY p.anio, p.mes";
        $previous=$year-1;$s=$this->db->prepare($sql);$s->bind_param('sii',$code,$year,$previous);$s->execute();
        $rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);
        $s=$this->db->prepare("SELECT nombre FROM cuentas_catalogo WHERE area_id = 1 AND REPLACE(REPLACE(cuenta_aux, '.', ''), ' ', '') = ? LIMIT 1");
        $s->bind_param('s',$code);$s->execute();
        return ['nombre'=>$s->get_result()->fetch_assoc()['nombre']??null,'filas'=>$rows];
    }

    public function updatedAt(string $table):?string
    {
        if(!in_array($table,[self::TABLE,'cuentas_proyeccion_mensual'],true))return null;
        $row=$this->db->query("SELECT MAX(updated_at) AS updated_at FROM {$table}")->fetch_assoc();
        return !empty($row['updated_at'])?(string)$row['updated_at']:null;
    }
}
