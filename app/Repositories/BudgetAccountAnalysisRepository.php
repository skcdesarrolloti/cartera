<?php
declare(strict_types=1);
namespace App\Repositories;

final class BudgetAccountAnalysisRepository
{
    public function __construct(private \mysqli $db) {}

    private function exists(): bool
    {
        return $this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_presupuesto_analisis_cuenta'")->num_rows>0;
    }

    public function latestByYear(int $area,int $year): array
    {
        if (!$this->exists()) return [];
        $s=$this->db->prepare('SELECT p.id,p.cuenta,p.contenido,p.created_at FROM finanzas_presupuesto_analisis_cuenta p JOIN (SELECT MAX(id) id FROM finanzas_presupuesto_analisis_cuenta WHERE area_id=? AND anio=? GROUP BY cuenta) x ON p.id=x.id');
        $s->bind_param('ii',$area,$year); $s->execute(); $rows=$s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close();
        $out=[];
        foreach ($rows as $row) { $row['plan']=json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR); unset($row['contenido']); $out[(string)$row['cuenta']]=$row; }
        return $out;
    }

    public function versions(int $area,int $year,string $code): array
    {
        if (!$this->exists()) return [];
        $s=$this->db->prepare('SELECT id,contenido,created_at FROM finanzas_presupuesto_analisis_cuenta WHERE area_id=? AND anio=? AND cuenta=? ORDER BY id DESC LIMIT 100');
        $s->bind_param('iis',$area,$year,$code); $s->execute(); $rows=$s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close();
        foreach ($rows as &$row) { $row['plan']=json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR); unset($row['contenido']); } unset($row);
        return $rows;
    }

    public function append(int $area,int $year,string $code,array $plan,int $expected): int
    {
        if ($area<=0||$year<1900||$year>2199||!preg_match('/^[4567]\d{1,19}$/D',$code)||$expected<0) throw new \InvalidArgumentException('Cuenta o período inválido.');
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_presupuesto_analisis_cuenta (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,cuenta VARCHAR(20) NOT NULL,contenido LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,anio,cuenta,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='budget-account-'.$area.'-'.$year.'-'.$code;
        $s=$this->db->prepare('SELECT GET_LOCK(?,5) ok'); $s->bind_param('s',$lock); $s->execute(); $ok=(int)$s->get_result()->fetch_assoc()['ok']; $s->close();
        if ($ok!==1) throw new \RuntimeException('Otro usuario está guardando esta cuenta. Intenta nuevamente.');
        try {
            $latest=$this->versions($area,$year,$code);
            if ((int)($latest[0]['id']??0)!==$expected) throw new \RuntimeException('La cuenta tiene una versión más reciente. Conserva tu propuesta y recarga antes de guardar.');
            $json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $s=$this->db->prepare('INSERT INTO finanzas_presupuesto_analisis_cuenta(area_id,anio,cuenta,contenido) VALUES(?,?,?,?)');
            $s->bind_param('iiss',$area,$year,$code,$json); $s->execute(); $id=(int)$s->insert_id; $s->close(); return $id;
        } finally { $s=$this->db->prepare('SELECT RELEASE_LOCK(?)'); $s->bind_param('s',$lock); $s->execute(); $s->close(); }
    }
}
