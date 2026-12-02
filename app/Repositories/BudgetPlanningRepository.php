<?php
declare(strict_types=1);
namespace App\Repositories;

/** Legacy sources are read only. New plans are append-only snapshots. */
final class BudgetPlanningRepository
{
    public function __construct(private \mysqli $db) {}
    public function latestActualMonth(int $area,int $year): int
    {
        $s=$this->db->prepare("SELECT MAX(m.mes) month FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id WHERE c.area_id=? AND c.activo=1 AND m.anio=? AND LEFT(c.cuenta_aux,1) IN ('4','5','6','7') AND ABS(m.resultado)>0.000001");$s->bind_param('ii',$area,$year);$s->execute();$month=(int)($s->get_result()->fetch_assoc()['month']??0);$s->close();return $month?:12;
    }
    public function catalog(int $area): array
    {
        $s=$this->db->prepare("SELECT cuenta_aux code,MAX(nombre) name FROM cuentas_catalogo WHERE area_id=? AND activo=1 AND LEFT(cuenta_aux,1) IN ('4','5','6','7') GROUP BY cuenta_aux ORDER BY cuenta_aux");$s->bind_param('i',$area);$s->execute();$out=[];foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$r)$out[(string)$r['code']]=['name'=>$r['name']];$s->close();return $out;
    }
    public function baseline(int $area,int $year): array
    {
        $s=$this->db->prepare('SELECT c.cuenta_aux code,MAX(c.nombre) name,m.mes month,SUM(m.presupuesto) value FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id WHERE c.area_id=? AND c.activo=1 AND m.anio=? AND LEFT(c.cuenta_aux,1) IN (\'4\',\'5\',\'6\',\'7\') GROUP BY c.cuenta_aux,m.mes ORDER BY c.cuenta_aux,m.mes');
        $s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        $out=[];foreach($rows as$r){$c=(string)$r['code'];$out[$c]['name']=$r['name'];$out[$c]['months'][(int)$r['month']]=['value'=>(float)$r['value'],'source'=>'cargado','certain'=>(float)$r['value']!=0];}return $out;
    }
    public function versions(int $area,int $year): array
    {
        $q=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_presupuesto_versiones'");
        if(!$q->num_rows)return [];
        $s=$this->db->prepare('SELECT id,estado,motivo,contenido,created_at FROM finanzas_presupuesto_versiones WHERE area_id=? AND anio=? ORDER BY id DESC');
        $s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        foreach($rows as &$r)$r['plan']=json_decode($r['contenido'],true,512,JSON_THROW_ON_ERROR);unset($r);return $rows;
    }
    public function parametric(int $area): array
    {
        $q=$this->db->query("SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('presupuesto_parametrico_maestros','presupuesto_parametrico_componentes','presupuesto_parametrico_variables')");
        if((int)$q->fetch_assoc()['n']!==3)return [];
        $s=$this->db->prepare('SELECT p.id,p.nombre,p.periodo_anio,p.version,p.estado,c.cuenta_aux,MAX(c.nombre) cuenta,SUM(v.cantidad*v.base*v.tasa) importe FROM presupuesto_parametrico_maestros p LEFT JOIN presupuesto_parametrico_componentes co ON co.presupuesto_id=p.id LEFT JOIN presupuesto_parametrico_variables v ON v.componente_id=co.id LEFT JOIN cuentas_catalogo c ON c.id=v.catalogo_id WHERE p.area_id=? GROUP BY p.id,p.nombre,p.periodo_anio,p.version,p.estado,c.cuenta_aux ORDER BY p.periodo_anio DESC,p.id DESC');
        $s->bind_param('i',$area);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $rows;
    }
    public function append(int $area,int $year,array $plan,string $state,string $reason,int $expected): int
    {
        return $this->store($area,$year,$plan,$state,$reason,$expected,null);
    }
    public function appendPayroll(int $area,int $year,array $contribution,int $payrollVersion,string $reason,int $expected): int
    {
        return $this->store($area,$year,[],'borrador',$reason,$expected,['accounts'=>$contribution,'version'=>$payrollVersion]);
    }
    private function store(int $area,int $year,array $plan,string $state,string $reason,int $expected,?array $helper): int
    {
        // Invoked only by an explicit, CSRF-checked save; never during consultation.
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_presupuesto_versiones (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,estado VARCHAR(16) NOT NULL,motivo TEXT NOT NULL,contenido LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope (area_id,anio,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='budget-plan-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está guardando. Intenta de nuevo.');
        try{
            $latest=$this->versions($area,$year);if((int)($latest[0]['id']??0)!==$expected)throw new \RuntimeException('Hay una revisión más reciente. Recarga y compara antes de guardar.');
            $previous=$latest[0]['plan']??($helper!==null?$this->baseline($area,$year):[]);
            if($helper!==null){
                $plan=\App\Services\PayrollBudgetService::merge($previous,$helper['accounts'],$helper['version']);
                if($latest&&$latest[0]['estado']==='borrador'&&$plan==$previous)return (int)$latest[0]['id'];
            }else $plan=\App\Services\PayrollBudgetService::preserveManaged($plan,$previous);
            $json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $s=$this->db->prepare('INSERT INTO finanzas_presupuesto_versiones(area_id,anio,estado,motivo,contenido) VALUES(?,?,?,?,?)');$s->bind_param('iisss',$area,$year,$state,$reason,$json);$s->execute();$id=(int)$s->insert_id;$s->close();return $id;
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
