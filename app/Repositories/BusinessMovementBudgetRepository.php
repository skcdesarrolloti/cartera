<?php
declare(strict_types=1);
namespace App\Repositories;

/** Plan operativo separado de las cuentas contables: nunca se suma otra vez a ingresos. */
final class BusinessMovementBudgetRepository
{
    public function __construct(private \mysqli $db){}
    public function versions(int $area,int $year,bool $onlyAdopted=false,int $limit=60):array
    {
        if(!$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_negocios_presupuesto'")->num_rows)return[];
        $s=$this->db->prepare('SELECT id,contenido,resultado,adopted,created_at FROM finanzas_negocios_presupuesto WHERE area_id=? AND base_year=?'.($onlyAdopted?' AND adopted=1':'').' ORDER BY id DESC LIMIT '.($onlyAdopted?1:max(1,min(60,$limit))));$s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        foreach($rows as&$row){$row['plan']=json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR);$row['calculation']=json_decode($row['resultado'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido'],$row['resultado']);}unset($row);return$rows;
    }
    public function adopted(int $area,int $year):?array{return $this->versions($area,$year,true)[0]??null;}
    public function version(int $area,int $year,int $id):?array
    {
        if(!$this->versions($area,$year))return null;
        $s=$this->db->prepare('SELECT id,contenido,resultado,adopted,created_at FROM finanzas_negocios_presupuesto WHERE area_id=? AND base_year=? AND id=?');$s->bind_param('iii',$area,$year,$id);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();if(!$row)return null;
        $row['plan']=json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR);$row['calculation']=json_decode($row['resultado'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido'],$row['resultado']);return$row;
    }
    public function append(int $area,int $year,array $plan,array $result,int $expected,bool $adopt):int
    {
        if($area<1||$year<2023||$year>2100||$expected<0||($plan['base_year']??0)!==$year)throw new \InvalidArgumentException('Período o propuesta inválidos.');
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_negocios_presupuesto(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,base_year INT NOT NULL,contenido LONGTEXT NOT NULL,resultado LONGTEXT NOT NULL,adopted TINYINT NOT NULL DEFAULT 0,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,base_year,id))ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='business-movements-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está guardando este plan.');
        try{if((int)($this->versions($area,$year)[0]['id']??0)!==$expected)throw new \RuntimeException('Hay una versión más reciente. Recarga antes de guardar; no se sobrescribió el plan.');
            $json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$calc=json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$adopted=(int)$adopt;
            $s=$this->db->prepare('INSERT INTO finanzas_negocios_presupuesto(area_id,base_year,contenido,resultado,adopted)VALUES(?,?,?,?,?)');$s->bind_param('iissi',$area,$year,$json,$calc,$adopted);$s->execute();$id=(int)$s->insert_id;$s->close();if($adopt)\App\Services\DashboardBudgetSyncRuntime::schedule($this->db,$area,$year+1);return$id;
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
