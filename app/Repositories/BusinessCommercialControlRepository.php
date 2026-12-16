<?php
declare(strict_types=1);
namespace App\Repositories;

/** Frozen commercial handoffs have their own versions; they do not invalidate advisor targets. */
final class BusinessCommercialControlRepository
{
    public function __construct(private \mysqli $db){}
    public function latest(int $area,int $year):?array{return $this->read($area,$year,null);}
    public function find(int $area,int $year,int $id):?array{return $this->read($area,$year,$id);}
    private function read(int $area,int $year,?int $id):?array
    {
        if(!$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_control_comercial'")->num_rows)return null;
        $s=$this->db->prepare('SELECT id,contenido,created_at FROM finanzas_control_comercial WHERE area_id=? AND base_year=?'.($id===null?' ORDER BY id DESC LIMIT 1':' AND id=?'));if($id===null)$s->bind_param('ii',$area,$year);else$s->bind_param('iii',$area,$year,$id);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();if(!$r)return null;$r['control']=json_decode($r['contenido'],true,512,JSON_THROW_ON_ERROR);unset($r['contenido']);return $r;
    }
    public function append(int $area,int $year,array $control,int $expected):int
    {
        if($area<1||$year<2023||$year>2100||$expected<0||!($control['available']??false)||($control['year']??0)!==$year+1)throw new \InvalidArgumentException('Control comercial incompleto o período inválido.');
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_control_comercial(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,base_year INT NOT NULL,contenido LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,base_year,id))ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='business-control-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está guardando el control.');
        try{if((int)($this->latest($area,$year)['id']??0)!==$expected)throw new \RuntimeException('Hay un control más reciente; actualiza antes de guardar.');$json=json_encode($control,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_control_comercial(area_id,base_year,contenido)VALUES(?,?,?)');$s->bind_param('iis',$area,$year,$json);$s->execute();$id=(int)$s->insert_id;$s->close();\App\Services\DashboardBudgetSyncRuntime::schedule($this->db,$area,$year+1);return $id;}finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
