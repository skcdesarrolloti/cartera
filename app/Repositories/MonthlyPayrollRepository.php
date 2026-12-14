<?php

declare(strict_types=1);

namespace App\Repositories;

final class MonthlyPayrollRepository
{
    public function __construct(private \mysqli $db) {}

    private function withRentalHistory(array $plan,int $area,int $year):array
    {
        $plan['rental_payroll_snapshot']=\App\Services\RentalAdvisorPayrollService::frozen((new BusinessAdvisorAllocationRepository($this->db))->latestPayrollApplied($area,$year));
        return $plan;
    }

    public function versions(int $area, int $year, int $month, int $limit = 100): array
    {
        $exists = $this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_presupuesto_nomina_mensual'");
        if (!$exists->num_rows) return [];
        $limit = max(1, min(100, $limit));
        $statement = $this->db->prepare('SELECT id,motivo,contenido,created_at FROM finanzas_presupuesto_nomina_mensual WHERE area_id=? AND anio=? AND mes=? ORDER BY id DESC LIMIT ' . $limit);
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
            $latest = $this->versions($area, $year, $month, 1);
            if ((int)($latest[0]['id'] ?? 0) !== $expected) throw new \RuntimeException('Existe una versión más reciente de este mes. Conserva tu propuesta y recarga para compararla antes de guardar.');
            $json = json_encode($this->withRentalHistory($plan,$area,$year), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $statement = $this->db->prepare('INSERT INTO finanzas_presupuesto_nomina_mensual(area_id,anio,mes,motivo,contenido) VALUES(?,?,?,?,?)');
            $statement->bind_param('iiiss', $area, $year, $month, $reason, $json);
            $statement->execute(); $id = (int)$statement->insert_id; $statement->close();
            return $id;
        } finally {
            $statement = $this->db->prepare('SELECT RELEASE_LOCK(?)');
            $statement->bind_param('s', $lock); $statement->execute(); $statement->close();
        }
    }

    /** Bloquea origen y destinos antes de insertar; confirma todos o ninguno. Conserva historial. */
    public function copyMonths(int $area, int $year, int $sourceMonth, int $sourceVersion, array $targets, string $reason, bool $includeNovelties): array
    {
        if ($area <= 0 || $year < 1900 || $year > 2199 || $sourceVersion <= 0 || $reason === '') throw new \InvalidArgumentException('Origen de copia inválido.');
        $months = \App\Services\PayrollCopyService::months(array_keys($targets), $sourceMonth);
        $locks = []; $ids = []; $transaction = false;
        $lockMonths = array_values(array_unique([$sourceMonth, ...$months])); sort($lockMonths, SORT_NUMERIC);
        try {
            foreach ($lockMonths as $month) {
                $lock = 'budget-payroll-month-' . $area . '-' . $year . '-' . $month;
                $statement = $this->db->prepare('SELECT GET_LOCK(?,5) ok'); $statement->bind_param('s', $lock); $statement->execute();
                $ok = (int)$statement->get_result()->fetch_assoc()['ok']; $statement->close();
                if ($ok !== 1) throw new \RuntimeException('Otro analista está guardando alguno de los meses. Intenta nuevamente.');
                $locks[] = $lock;
            }
            $this->db->begin_transaction(); $transaction = true;
            $source = $this->versions($area, $year, $sourceMonth, 1);
            if ((int)($source[0]['id'] ?? 0) !== $sourceVersion) throw new \RuntimeException('La nómina origen cambió. Vuelve a revisar la copia.');
            foreach ($months as $month) {
                $latest = $this->versions($area, $year, $month, 1);
                if ((int)($latest[0]['id'] ?? 0) !== (int)$targets[$month]['expected']) throw new \RuntimeException('El mes ' . $month . ' cambió desde la revisión. No se copió ningún mes. Vuelve a revisar.');
            }
            foreach ($months as $month) {
                $plan = $targets[$month]['plan'];
                $plan['copy_source'] = ['month' => $sourceMonth, 'year' => $year, 'version' => $sourceVersion, 'include_novelties' => $includeNovelties];
                $json = json_encode($this->withRentalHistory($plan,$area,$year), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                $statement = $this->db->prepare('INSERT INTO finanzas_presupuesto_nomina_mensual(area_id,anio,mes,motivo,contenido) VALUES(?,?,?,?,?)');
                $statement->bind_param('iiiss', $area, $year, $month, $reason, $json); $statement->execute(); $ids[$month] = (int)$statement->insert_id; $statement->close();
            }
            $this->db->commit(); $transaction = false;
            return $ids;
        } catch (\Throwable $error) {
            if ($transaction) $this->db->rollback();
            throw $error;
        } finally {
            foreach (array_reverse($locks) as $lock) {
                $statement = $this->db->prepare('SELECT RELEASE_LOCK(?)'); $statement->bind_param('s', $lock); $statement->execute(); $statement->close();
            }
        }
    }

    /** Actualiza variables de varios meses atomicamente, incluso el mes origen. */
    public function updateMonthlyInputs(int $area, int $year, int $originMonth, int $originVersion, array $targets, string $reason): array
    {
        if ($area <= 0 || $year < 1900 || $year > 2199 || $originMonth < 1 || $originMonth > 12 || $originVersion <= 0 || !$targets || count($targets) > 12 || trim($reason) === '') throw new \InvalidArgumentException('Cuadro mensual inválido.');
        foreach ($targets as $month => $target) if (!ctype_digit((string)$month) || (int)$month < 1 || (int)$month > 12 || !is_array($target) || !is_int($target['expected'] ?? null) || $target['expected'] < 0 || !is_array($target['plan'] ?? null)) throw new \InvalidArgumentException('Destino mensual inválido.');
        $months = array_values(array_unique([$originMonth, ...array_map('intval', array_keys($targets))])); sort($months, SORT_NUMERIC);
        $locks = []; $transaction = false; $ids = [];
        try {
            foreach ($months as $month) {
                $lock = 'budget-payroll-month-' . $area . '-' . $year . '-' . $month;
                $statement = $this->db->prepare('SELECT GET_LOCK(?,5) ok'); $statement->bind_param('s', $lock); $statement->execute();
                $ok = (int)$statement->get_result()->fetch_assoc()['ok']; $statement->close();
                if ($ok !== 1) throw new \RuntimeException('Otro analista está guardando uno de los meses. Intenta nuevamente.');
                $locks[] = $lock;
            }
            $this->db->begin_transaction(); $transaction = true;
            $source = $this->versions($area, $year, $originMonth, 1);
            if ((int)($source[0]['id'] ?? 0) !== $originVersion) throw new \RuntimeException('Cambió la nómina origen. No se guardó el cuadro anual; recarga antes de reintentar.');
            foreach ($targets as $month => $target) {
                $latest = $this->versions($area, $year, (int)$month, 1);
                if ((int)($latest[0]['id'] ?? 0) !== $target['expected']) throw new \RuntimeException('Cambió el mes ' . $month . '. No se guardó ningún mes; recarga el cuadro anual.');
            }
            foreach ($targets as $month => $target) {
                $json = json_encode($this->withRentalHistory($target['plan'],$area,$year), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                $statement = $this->db->prepare('INSERT INTO finanzas_presupuesto_nomina_mensual(area_id,anio,mes,motivo,contenido) VALUES(?,?,?,?,?)');
                $statement->bind_param('iiiss', $area, $year, $month, $reason, $json); $statement->execute(); $ids[(int)$month] = (int)$statement->insert_id; $statement->close();
            }
            $this->db->commit(); $transaction = false;
            return $ids;
        } catch (\Throwable $error) {
            if ($transaction) $this->db->rollback();
            throw $error;
        } finally {
            foreach (array_reverse($locks) as $lock) {
                $statement = $this->db->prepare('SELECT RELEASE_LOCK(?)'); $statement->bind_param('s', $lock); $statement->execute(); $statement->close();
            }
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
