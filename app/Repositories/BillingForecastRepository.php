<?php
declare(strict_types=1);
namespace App\Repositories;

final class BillingForecastRepository
{
    public function __construct(private \mysqli $db){}
    public function latestAdopted(int $area,int $year):?array
    {
        $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_facturacion_pronosticos'");if(!$exists->num_rows)return null;
        $s=$this->db->prepare("SELECT id,contenido,resultado,adopted,created_at FROM finanzas_facturacion_pronosticos WHERE area_id=? AND base_year=? AND cuenta='13802001' AND adopted=1 ORDER BY id DESC LIMIT 1");$s->bind_param('ii',$area,$year);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();if(!$row)return null;
        $row['plan']=json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR);$row['calculation']=json_decode($row['resultado'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido'],$row['resultado']);return $row;
    }
    public function versions(int $area,int $year):array
    {
        $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_facturacion_pronosticos'");
        if(!$exists->num_rows)return [];
        $s=$this->db->prepare("SELECT id,contenido,resultado,adopted,created_at FROM finanzas_facturacion_pronosticos WHERE area_id=? AND base_year=? AND cuenta='13802001' ORDER BY id DESC LIMIT 100");
        $s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        foreach($rows as&$row){$row['plan']=json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR);$row['calculation']=json_decode($row['resultado'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido'],$row['resultado']);}unset($row);return $rows;
    }
    public function append(int $area,int $year,array $plan,array $result,int $expected,bool $adopt):int
    {
        if($area<=0||$year<2023||$year>2198||$expected<0)throw new \InvalidArgumentException('Ámbito o versión inválida.');
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_facturacion_pronosticos(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,base_year INT NOT NULL,cuenta VARCHAR(20) NOT NULL,contenido LONGTEXT NOT NULL,resultado LONGTEXT NOT NULL,adopted TINYINT NOT NULL DEFAULT 0,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,base_year,cuenta,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $lock='billing-forecast-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro usuario está guardando. Intenta de nuevo.');
        try{
            $latest=$this->versions($area,$year);if((int)($latest[0]['id']??0)!==$expected)throw new \RuntimeException('Existe una versión más reciente. Conserva tu propuesta y vuelve a abrir la versión vigente antes de guardar.');
            $json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$calc=json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$adopted=(int)$adopt;
            $s=$this->db->prepare("INSERT INTO finanzas_facturacion_pronosticos(area_id,base_year,cuenta,contenido,resultado,adopted)VALUES(?,?,'13802001',?,?,?)");$s->bind_param('iissi',$area,$year,$json,$calc,$adopted);$s->execute();$id=(int)$s->insert_id;$s->close();return $id;
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
