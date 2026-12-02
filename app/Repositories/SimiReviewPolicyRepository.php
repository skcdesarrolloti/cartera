<?php
declare(strict_types=1);
namespace App\Repositories;

/** Historial independiente de criterios; ninguna escritura en saldos o matriz. */
final class SimiReviewPolicyRepository
{
    public function __construct(private \mysqli $db){}
    public function history(int $area,int $year):array
    {
        $exists=$this->db->query("SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_simi_criterios_revision'")->fetch_assoc();
        if(!(int)$exists['n'])return [];
        $s=$this->db->prepare('SELECT id,contenido_json,created_at FROM finanzas_simi_criterios_revision WHERE area_id=? AND anio=? ORDER BY id DESC LIMIT 50');$s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        foreach($rows as&$row){$row['policy']=json_decode($row['contenido_json'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido_json']);}unset($row);return $rows;
    }
    public function save(int $area,array $policy):int
    {
        if($area<=0||($policy['version']??null)!==1)throw new \RuntimeException('Criterios no válidos.');
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_simi_criterios_revision (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,contenido_json LONGTEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY ix_simi_criterio(area_id,anio,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $json=json_encode($policy,JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR);$year=(int)$policy['year'];
        $latest=$this->history($area,$year);if($latest&&$latest[0]['policy']===$policy)return (int)$latest[0]['id'];
        $s=$this->db->prepare('INSERT INTO finanzas_simi_criterios_revision(area_id,anio,contenido_json) VALUES(?,?,?)');$s->bind_param('iis',$area,$year,$json);$s->execute();$id=(int)$s->insert_id;$s->close();return $id;
    }
}
