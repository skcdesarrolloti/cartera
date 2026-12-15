<?php
declare(strict_types=1);
namespace App\Repositories;
final class RoleCollectionBudgetRepository
{
    public function __construct(private \mysqli $db){}
    public function versions(int $area,int $year):array
    {
        $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_kpi_recaudo_presupuesto'");if(!$exists->num_rows)return [];
        $s=$this->db->prepare('SELECT id,contenido,resultado,created_at FROM finanzas_kpi_recaudo_presupuesto WHERE area_id=? AND target_year=? ORDER BY id DESC LIMIT 30');$s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        foreach($rows as&$r){$r['plan']=json_decode($r['contenido'],true,512,JSON_THROW_ON_ERROR);$r['result']=json_decode($r['resultado'],true,512,JSON_THROW_ON_ERROR);unset($r['contenido'],$r['resultado']);}return $rows;
    }
    public function append(int $area,int $year,array $plan,array $result,int $expected):int
    {
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_kpi_recaudo_presupuesto(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,target_year INT NOT NULL,contenido LONGTEXT NOT NULL,resultado LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,target_year,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $name='role-collection-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$name);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está guardando.');
        try{
            if((int)($this->versions($area,$year)[0]['id']??0)!==$expected)throw new \RuntimeException('Hay una versión más reciente. Conserva tus datos y recarga antes de guardar.');
            $p=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$r=json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_kpi_recaudo_presupuesto(area_id,target_year,contenido,resultado)VALUES(?,?,?,?)');$s->bind_param('iiss',$area,$year,$p,$r);$s->execute();$id=(int)$s->insert_id;$s->close();return $id;
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$name);$s->execute();$s->close();}
    }
}
