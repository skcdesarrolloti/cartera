<?php
declare(strict_types=1);
namespace App\Repositories;
final class InvestmentHistoryRepository
{
    public function __construct(private \mysqli $db){}
    public function latest(int $area,int $year):?array
    {
        if(!$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_inversiones_conciliacion'")->num_rows)return null;
        $s=$this->db->prepare('SELECT id,contenido,created_at FROM finanzas_inversiones_conciliacion WHERE area_id=? AND anio=? ORDER BY id DESC LIMIT 1');$s->bind_param('ii',$area,$year);$s->execute();$v=$s->get_result()->fetch_assoc();$s->close();if(!$v)return null;$v['data']=json_decode($v['contenido'],true,512,JSON_THROW_ON_ERROR);unset($v['contenido']);return$v;
    }
    public function append(int $area,int $year,array $data,int $expected):int
    {
        if($area<=0||$year<1900||$year>2199||$data['year']!==$year||$expected<0)throw new \InvalidArgumentException('Ámbito de conciliación inválido.');
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_inversiones_conciliacion (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,contenido LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,anio,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='investment-history-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está guardando la conciliación.');
        try{if((int)($this->latest($area,$year)['id']??0)!==$expected)throw new \RuntimeException('La conciliación cambió; conserva tu edición y consulta la versión reciente.');$json=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_inversiones_conciliacion(area_id,anio,contenido) VALUES(?,?,?)');$s->bind_param('iis',$area,$year,$json);$s->execute();$id=(int)$s->insert_id;$s->close();return$id;}
        finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
