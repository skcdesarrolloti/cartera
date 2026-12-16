<?php
declare(strict_types=1);
namespace App\Repositories;

final class BillingForecastRepository
{
    public function __construct(private \mysqli $db,private string $account='13802001'){if(!preg_match('/^(13802001|4[0-9]{1,19})$/',$account))throw new \InvalidArgumentException('Cuenta de pronóstico inválida.');}
    public function latestAdopted(int $area,int $year):?array
    {
        $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_facturacion_pronosticos'");if(!$exists->num_rows)return null;
        $s=$this->db->prepare("SELECT id,contenido,resultado,adopted,created_at FROM finanzas_facturacion_pronosticos WHERE area_id=? AND base_year=? AND cuenta=? AND adopted=1 ORDER BY id DESC LIMIT 1");$s->bind_param('iis',$area,$year,$this->account);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();if(!$row)return null;
        $row['plan']=json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR);$row['calculation']=json_decode($row['resultado'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido'],$row['resultado']);return $row;
    }
    /** Referencia común: última inflación guardada en Facturación del mismo período. */
    public function inflationReference(int $area,int $year):array
    {
        $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_facturacion_pronosticos'");
        if(!$exists->num_rows)return \App\Services\BillingInflationService::defaults($year);
        $s=$this->db->prepare("SELECT contenido FROM finanzas_facturacion_pronosticos WHERE area_id=? AND base_year=? AND cuenta='13802001' ORDER BY id DESC LIMIT 1");$s->bind_param('ii',$area,$year);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();
        $source=$row?json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR):[];
        return \App\Services\BillingInflationService::validate($source['inflation']??[],$year);
    }
    public function versions(int $area,int $year):array
    {
        $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_facturacion_pronosticos'");
        if(!$exists->num_rows)return [];
        $s=$this->db->prepare("SELECT id,contenido,resultado,adopted,created_at FROM finanzas_facturacion_pronosticos WHERE area_id=? AND base_year=? AND cuenta=? ORDER BY id DESC LIMIT 100");
        $s->bind_param('iis',$area,$year,$this->account);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        foreach($rows as&$row){$row['plan']=json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR);$row['calculation']=json_decode($row['resultado'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido'],$row['resultado']);}unset($row);return $rows;
    }
    /** Una sola versión adoptada por cuenta; los borradores no sustituyen el presupuesto. */
    public function adoptedByYear(int $area,int $year):array
    {
        $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_facturacion_pronosticos'");if(!$exists->num_rows)return [];
        $s=$this->db->prepare("SELECT p.id,p.cuenta,p.contenido,p.resultado,p.created_at FROM finanzas_facturacion_pronosticos p JOIN (SELECT cuenta,MAX(id) id FROM finanzas_facturacion_pronosticos WHERE area_id=? AND base_year=? AND adopted=1 AND LEFT(cuenta,1)='4' GROUP BY cuenta) latest ON latest.id=p.id");
        $s->bind_param('ii',$area,$year);$s->execute();$out=[];
        foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$row){$row['plan']=json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR);$row['calculation']=json_decode($row['resultado'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido'],$row['resultado']);$out[$row['cuenta']]=$row;}$s->close();return $out;
    }
    /** Estado de trabajo para distinguir borradores de cuentas sin diligenciar. */
    public function workStatusByYear(int $area,int $year):array
    {
        $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_facturacion_pronosticos'");if(!$exists->num_rows)return [];
        $s=$this->db->prepare("SELECT p.id,p.cuenta,p.adopted FROM finanzas_facturacion_pronosticos p JOIN (SELECT cuenta,MAX(id) id FROM finanzas_facturacion_pronosticos WHERE area_id=? AND base_year=? AND LEFT(cuenta,1)='4' GROUP BY cuenta) latest ON latest.id=p.id");$s->bind_param('ii',$area,$year);$s->execute();$out=[];foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$row)$out[$row['cuenta']]=$row;$s->close();return $out;
    }
    public function append(int $area,int $year,array $plan,array $result,int $expected,bool $adopt):int
    {
        if(($this->account==='13802001'&&isset($plan['account_code']))||($this->account!=='13802001'&&($plan['account_code']??null)!==$this->account))throw new \InvalidArgumentException('La propuesta no corresponde a esta cuenta.');
        if($area<=0||$year<2023||$year>2198||$expected<0)throw new \InvalidArgumentException('Ámbito o versión inválida.');
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_facturacion_pronosticos(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,base_year INT NOT NULL,cuenta VARCHAR(20) NOT NULL,contenido LONGTEXT NOT NULL,resultado LONGTEXT NOT NULL,adopted TINYINT NOT NULL DEFAULT 0,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,base_year,cuenta,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $lock='billing-forecast-'.$area.'-'.$year.($this->account==='13802001'?'':'-'.$this->account);$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro usuario está guardando. Intenta de nuevo.');
        try{
            $latest=$this->versions($area,$year);if((int)($latest[0]['id']??0)!==$expected)throw new \RuntimeException('Existe una versión más reciente. Conserva tu propuesta y vuelve a abrir la versión vigente antes de guardar.');
            $json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$calc=json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$adopted=(int)$adopt;
            $s=$this->db->prepare("INSERT INTO finanzas_facturacion_pronosticos(area_id,base_year,cuenta,contenido,resultado,adopted)VALUES(?,?,?,?,?,?)");$s->bind_param('iisssi',$area,$year,$this->account,$json,$calc,$adopted);$s->execute();$id=(int)$s->insert_id;$s->close();if($adopt)\App\Services\DashboardBudgetSyncRuntime::schedule($this->db,$area,$year+1);return $id;
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
