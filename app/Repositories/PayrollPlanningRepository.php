<?php
declare(strict_types=1);
namespace App\Repositories;

final class PayrollPlanningRepository
{
    public function __construct(private \mysqli $db) {}
    public function versions(int $area,int $year): array
    {
        $q=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_nomina_planes'");
        if(!$q->num_rows)return [];
        $s=$this->db->prepare('SELECT id,motivo,contenido,created_at FROM finanzas_nomina_planes WHERE area_id=? AND anio=? ORDER BY id DESC LIMIT 100');
        $s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        foreach($rows as&$r){$r['plan']=json_decode($r['contenido'],true,512,JSON_THROW_ON_ERROR);unset($r['contenido']);}unset($r);return $rows;
    }
    public function append(int $area,int $year,array $plan,string $reason,int $expected): int
    {
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_nomina_planes (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,motivo TEXT NOT NULL,contenido LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,anio,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='payroll-plan-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();
        if($ok!==1)throw new \RuntimeException('Otro analista está guardando. Intenta nuevamente.');
        try{
            $latest=$this->versions($area,$year);if((int)($latest[0]['id']??0)!==$expected)throw new \RuntimeException('Existe una versión más reciente. Recarga antes de guardar para evitar sobrescribirla.');
            $json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_nomina_planes(area_id,anio,motivo,contenido) VALUES(?,?,?,?)');$s->bind_param('iiss',$area,$year,$reason,$json);$s->execute();$id=(int)$s->insert_id;$s->close();return $id;
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
    /** Prevent transferring an obsolete payroll while another analyst saves a new one. */
    public function withLatest(int $area,int $year,int $expected,callable $action): mixed
    {
        $lock='payroll-plan-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();
        if($ok!==1)throw new \RuntimeException('Otro analista está guardando la nómina. Intenta nuevamente.');
        try{$latest=$this->versions($area,$year);if(!$latest||$expected<=0||(int)$latest[0]['id']!==$expected)throw new \RuntimeException('Guarda la nómina y recarga su última versión antes de incorporarla al presupuesto.');return $action($latest[0]);}
        finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
