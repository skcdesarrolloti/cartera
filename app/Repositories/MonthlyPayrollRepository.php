<?php

declare(strict_types=1);

namespace App\Repositories;

final class MonthlyPayrollRepository
{
    public function __construct(private \mysqli $db) {}

    public function versions(int $area, int $year, int $month): array
    {
        $exists = $this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_presupuesto_nomina_mensual'");
        if (!$exists->num_rows) return [];
        $statement = $this->db->prepare('SELECT id,motivo,contenido,created_at FROM finanzas_presupuesto_nomina_mensual WHERE area_id=? AND anio=? AND mes=? ORDER BY id DESC LIMIT 100');
        $statement->bind_param('iii', $area, $year, $month);
        $statement->execute();
        $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();
        foreach ($rows as &$row) {
            $row['plan'] = json_decode($row['contenido'], true, 512, JSON_THROW_ON_ERROR);
            unset($row['contenido']);
        }
        return $rows;
    }

    public function append(int $area, int $year, int $month, array $plan, string $reason, int $expected): int
    {
        if ($month < 1 || $month > 12 || $year < 1900 || $year > 2199 || $area <= 0 || $expected < 0) throw new \InvalidArgumentException('Período de nómina inválido.');
        // Se crea solamente en un guardado explicito, despues de validar CSRF y contenido.
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_presupuesto_nomina_mensual (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,mes TINYINT UNSIGNED NOT NULL,motivo TEXT NOT NULL,contenido LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,anio,mes,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock = 'budget-payroll-month-' . $area . '-' . $year . '-' . $month;
        $statement = $this->db->prepare('SELECT GET_LOCK(?,5) ok');
        $statement->bind_param('s', $lock); $statement->execute();
        $locked = (int)$statement->get_result()->fetch_assoc()['ok']; $statement->close();
        if ($locked !== 1) throw new \RuntimeException('Otro analista está guardando este mes. Intenta nuevamente.');
        try {
            $latest = $this->versions($area, $year, $month);
            if ((int)($latest[0]['id'] ?? 0) !== $expected) throw new \RuntimeException('Existe una versión más reciente de este mes. Conserva tu propuesta y recarga para compararla antes de guardar.');
            $json = json_encode($plan, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $statement = $this->db->prepare('INSERT INTO finanzas_presupuesto_nomina_mensual(area_id,anio,mes,motivo,contenido) VALUES(?,?,?,?,?)');
            $statement->bind_param('iiiss', $area, $year, $month, $reason, $json);
            $statement->execute(); $id = (int)$statement->insert_id; $statement->close();
            return $id;
        } finally {
            $statement = $this->db->prepare('SELECT RELEASE_LOCK(?)');
            $statement->bind_param('s', $lock); $statement->execute(); $statement->close();
        }
    }

    /** Una sola version, la mas reciente, de cada mes; nunca suma revisiones. */
    public function latestByYear(int $area, int $year): array
    {
        $exists = $this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_presupuesto_nomina_mensual'");
        if (!$exists->num_rows) return [];
        $statement = $this->db->prepare('SELECT p.id,p.mes,p.contenido,p.created_at FROM finanzas_presupuesto_nomina_mensual p JOIN (SELECT MAX(id) id FROM finanzas_presupuesto_nomina_mensual WHERE area_id=? AND anio=? GROUP BY mes) latest ON latest.id=p.id ORDER BY p.mes');
        $statement->bind_param('ii', $area, $year); $statement->execute();
        $out = [];
        foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $row) $out[(int)$row['mes']] = ['id' => (int)$row['id'], 'created_at' => $row['created_at'], 'plan' => json_decode($row['contenido'], true, 512, JSON_THROW_ON_ERROR)];
        $statement->close();
        return $out;
    }
}
