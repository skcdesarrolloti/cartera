<?php
declare(strict_types=1);
namespace App\Repositories;
final class BusinessAdvisorAllocationRepository
{
    public function __construct(private \mysqli $db){}
    public function index(int $area,int $year):array
    {
        if(!$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_negocios_asesores'")->num_rows)return [];
        $s=$this->db->prepare("SELECT id,created_at,JSON_UNQUOTE(JSON_EXTRACT(contenido,'$.edit_kind')) edit_kind FROM finanzas_negocios_asesores WHERE area_id=? AND anio=? ORDER BY id DESC LIMIT 100");$s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();foreach($rows as&$r){$r['plan']=['edit_kind'=>$r['edit_kind']];unset($r['edit_kind']);}unset($r);return $rows;
    }
    public function find(int $area,int $year,int $id):?array
    {
        if($id<1||!$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_negocios_asesores'")->num_rows)return null;
        $s=$this->db->prepare('SELECT id,contenido,resultado,created_at FROM finanzas_negocios_asesores WHERE area_id=? AND anio=? AND id=?');$s->bind_param('iii',$area,$year,$id);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();if(!$r)return null;
        $r['plan']=json_decode($r['contenido'],true,512,JSON_THROW_ON_ERROR);$r['result']=json_decode($r['resultado'],true,512,JSON_THROW_ON_ERROR);unset($r['contenido'],$r['resultado']);return $r;
    }
    public function latestPayrollApplied(int $area,int $year):?array
    {
        if(!$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_negocios_asesores'")->num_rows)return null;
        $s=$this->db->prepare("SELECT id,contenido,resultado,created_at FROM finanzas_negocios_asesores WHERE area_id=? AND anio=? AND JSON_UNQUOTE(JSON_EXTRACT(contenido,'$.payroll_applied'))='true' ORDER BY id DESC LIMIT 1");$s->bind_param('ii',$area,$year);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();if(!$r)return null;
        $r['plan']=json_decode($r['contenido'],true,512,JSON_THROW_ON_ERROR);$r['result']=json_decode($r['resultado'],true,512,JSON_THROW_ON_ERROR);unset($r['contenido'],$r['resultado']);return $r;
    }
    public function versions(int $area,int $year):array
    {
        if(!$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_negocios_asesores'")->num_rows)return [];
        $s=$this->db->prepare('SELECT id,contenido,resultado,created_at FROM finanzas_negocios_asesores WHERE area_id=? AND anio=? ORDER BY id DESC LIMIT 100');$s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();foreach($rows as&$r){$r['plan']=json_decode($r['contenido'],true,512,JSON_THROW_ON_ERROR);$r['result']=json_decode($r['resultado'],true,512,JSON_THROW_ON_ERROR);unset($r['contenido'],$r['resultado']);}unset($r);return $rows;
    }
    public function append(int $area,int $year,array $plan,array $result,int $expected):int
    {
        if($area<1||$year<2024||$year>2101||$expected<0)throw new \InvalidArgumentException('Período inválido.');
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_negocios_asesores(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,contenido LONGTEXT NOT NULL,resultado LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,anio,id))ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='business-advisors-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está guardando el reparto.');
        try{if((int)($this->index($area,$year)[0]['id']??0)!==$expected)throw new \RuntimeException('Existe una versión más reciente; recarga antes de guardar.');$json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$calc=json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_negocios_asesores(area_id,anio,contenido,resultado)VALUES(?,?,?,?)');$s->bind_param('iiss',$area,$year,$json,$calc);$s->execute();$id=(int)$s->insert_id;$s->close();if(($plan['edit_kind']??'')==='allocation'&&($result['complete']??false))\App\Services\DashboardBudgetSyncRuntime::schedule($this->db,$area,$year);return $id;}
        finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
    /** Commits provisional positions and their commission source together, preserving every prior version. */
    public function applyWithPayroll(int $area,int $year,array $plan,array $result,int $expected,array $targets):int
    {
        if($area<1||$year<2024||$year>2101||$expected<1||count($targets)!==12||!($result['complete']??false))throw new \InvalidArgumentException('Aplicación anual inválida.');
        foreach(range(1,12)as$m)if(!isset($targets[$m]['plan'])||!is_int($targets[$m]['expected'])||$targets[$m]['expected']<1)throw new \InvalidArgumentException('Falta una nómina mensual guardada.');
        $locks=[];$transaction=false;
        try{
            foreach(['business-advisors-'.$area.'-'.$year,...array_map(static fn($m)=>'budget-payroll-month-'.$area.'-'.$year.'-'.$m,range(1,12))]as$lock){$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está guardando nómina o consultores.');$locks[]=$lock;}
            $this->db->begin_transaction();$transaction=true;
            if((int)($this->index($area,$year)[0]['id']??0)!==$expected)throw new \RuntimeException('Cambió el reparto. No se guardó ningún puesto.');
            $payroll=new MonthlyPayrollRepository($this->db);foreach($targets as$m=>$t)if((int)($payroll->versions($area,$year,(int)$m,1)[0]['id']??0)!==$t['expected'])throw new \RuntimeException('Cambió la nómina del mes '.$m.'. No se guardó ningún cambio.');
            $plan['payroll_applied']=true;$plan['edit_kind']='allocation';$json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$calc=json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $s=$this->db->prepare('INSERT INTO finanzas_negocios_asesores(area_id,anio,contenido,resultado)VALUES(?,?,?,?)');$s->bind_param('iiss',$area,$year,$json,$calc);$s->execute();$id=(int)$s->insert_id;$s->close();
            $frozen=\App\Services\RentalAdvisorPayrollService::frozen(['id'=>$id,'plan'=>$plan,'result'=>$result]);
            $reason='Puestos provisionales de consultoras y comisiones automáticas de arriendos · fuente '.$id.'. Se conservan las comisiones de ventas.';
            foreach($targets as$m=>$t){$p=$t['plan'];$p['rental_payroll_snapshot']=$frozen;$body=json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_presupuesto_nomina_mensual(area_id,anio,mes,motivo,contenido)VALUES(?,?,?,?,?)');$s->bind_param('iiiss',$area,$year,$m,$reason,$body);$s->execute();$s->close();}
            $this->db->commit();$transaction=false;\App\Services\DashboardBudgetSyncRuntime::schedule($this->db,$area,$year);return $id;
        }catch(\Throwable $e){if($transaction)$this->db->rollback();throw $e;}
        finally{foreach(array_reverse($locks)as$lock){$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}}
    }
}
