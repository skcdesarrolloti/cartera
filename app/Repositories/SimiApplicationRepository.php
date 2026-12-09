<?php
declare(strict_types=1);
namespace App\Repositories;

final class SimiApplicationRepository
{
    public function __construct(private \mysqli $db){}
    public function rows(int $area,int $year,bool $lock=false):array
    {
        $s=$this->db->prepare("SELECT m.*,c.cuenta_aux FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id WHERE c.area_id=? AND m.anio=? AND LEFT(c.cuenta_aux,1) IN ('1','2','3','4','5','6','7') ORDER BY m.id".($lock?' FOR UPDATE':''));$s->bind_param('ii',$area,$year);$s->execute();$out=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $out;
    }
    public static function hash(array $rows):string{return hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION));}
    public function history(int $area,int $year):array
    {
        $exists=$this->db->query("SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_simi_aplicaciones'")->fetch_assoc();if(!(int)$exists['n'])return [];
        $s=$this->db->prepare('SELECT id,plan_json,created_at FROM finanzas_simi_aplicaciones WHERE area_id=? AND anio=? ORDER BY id DESC LIMIT 50');$s->bind_param('ii',$area,$year);$s->execute();$out=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $out;
    }
    public function apply(int $area,array $plan,string $expected,string $token):int
    {
        mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
        if($area<=0||!preg_match('/^[a-f0-9]{64}$/D',$token))throw new \RuntimeException('Confirmación inválida.');
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_simi_aplicaciones(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,token CHAR(64) NOT NULL UNIQUE,antes_json LONGTEXT NOT NULL,plan_json LONGTEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY ix_simi_aplicacion(area_id,anio,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_resultado_ausencias(catalogo_id INT UNSIGNED NOT NULL,anio SMALLINT NOT NULL,mes TINYINT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(catalogo_id,anio,mes)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $tables=$this->db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('cuentas_catalogo','cuentas_proyeccion_mensual','finanzas_simi_aplicaciones','finanzas_resultado_ausencias','finanzas_balance_simi_pendientes','finanzas_simi_criterios_revision')")->fetch_all(MYSQLI_ASSOC);
        if(count($tables)!==6)throw new \RuntimeException('Faltan tablas de origen o destino.');foreach($tables as$t)if(strtoupper($t['ENGINE'])!=='INNODB')throw new \RuntimeException('Se requiere almacenamiento transaccional.');
        $year=(int)$plan['year'];$this->db->begin_transaction();
        try{
            // Bloquear las fuentes antes de reconstruir: jamás aceptar importes enviados por el navegador.
            $this->db->query('SELECT id FROM finanzas_balance_simi_pendientes WHERE area_id='.(int)$area.' FOR UPDATE');
            $this->db->query('SELECT id FROM finanzas_simi_criterios_revision WHERE area_id='.(int)$area.' AND anio='.$year.' FOR UPDATE');
            $entries=(new SimiPendingBalanceRepository($this->db))->reconciliationEntries($area);$policies=(new SimiReviewPolicyRepository($this->db))->history($area,$year);
            if(!$policies)throw new \RuntimeException('Faltan criterios guardados.');$fresh=(new \App\Services\SimiApplicationService())->prepare($entries,$policies[0]['policy'],array_keys($plan['cuts']));
            if(self::hash($fresh)!==self::hash($plan))throw new \RuntimeException('Cambiaron los originales o criterios. Revisa nuevamente.');
            $before=$this->rows($area,$year,true);if(!hash_equals($expected,self::hash($before)))throw new \RuntimeException('Los saldos cambiaron. Revisa nuevamente.');
            $absences=$this->db->query("SELECT a.* FROM finanzas_resultado_ausencias a JOIN cuentas_catalogo c ON c.id=a.catalogo_id WHERE c.area_id=$area AND a.anio=$year ORDER BY a.catalogo_id,a.mes")->fetch_all(MYSQLI_ASSOC);
            $backup=json_encode(['rows'=>$before,'absences'=>$absences],JSON_THROW_ON_ERROR);$json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION);
            $s=$this->db->prepare('INSERT INTO finanzas_simi_aplicaciones(area_id,anio,token,antes_json,plan_json) VALUES(?,?,?,?,?)');$s->bind_param('iisss',$area,$year,$token,$backup,$json);$s->execute();$id=(int)$s->insert_id;$s->close();
            $catalog=$this->db->prepare('INSERT INTO cuentas_catalogo(area_id,cuenta_mayor,cuenta_aux,nombre,orden_vis,activo) VALUES(?,?,?,?,0,1) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
            $catalogMap=[];foreach($this->db->query("SELECT id,cuenta_aux,activo FROM cuentas_catalogo WHERE area_id=$area FOR UPDATE")->fetch_all(MYSQLI_ASSOC)as$c)$catalogMap[$c['cuenta_aux']]=$c;
            foreach($plan['cuts']as$period=>$cut){$month=(int)substr($period,5,2);
                // Se conservan presupuesto y catálogo. Solo se retiran resultados de estos meses.
                $this->db->query("UPDATE cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id SET m.resultado=0 WHERE c.area_id=$area AND m.anio=$year AND m.mes=$month AND LEFT(c.cuenta_aux,1) IN ('1','2','3','4','5','6','7')");
                $this->db->query("DELETE a FROM finanzas_resultado_ausencias a JOIN cuentas_catalogo c ON c.id=a.catalogo_id WHERE c.area_id=$area AND a.anio=$year AND a.mes=$month");
                $tuples=[];$obs=$this->db->real_escape_string('Originales SIMI aplicados. Respaldo #'.$id);
                $values=$cut['balance']+$cut['pyg'];foreach($values as$rawCode=>$value){$code=(string)$rawCode;
                    if(!isset($catalogMap[$code])){$major=substr($code,0,4);$name=$cut['names'][$code]??('Cuenta '.$code);$catalog->bind_param('isss',$area,$major,$code,$name);$catalog->execute();$catalogMap[$code]=['id'=>(int)$catalog->insert_id,'activo'=>1];}
                    if((int)$catalogMap[$code]['activo']!==1)throw new \RuntimeException('Cuenta inactiva: '.$code);
                    $catalogId=(int)$catalogMap[$code]['id'];$amount=number_format((float)$value,2,'.','');$tuples[]="($catalogId,$year,$month,0,$amount,'$obs')";
                }
                foreach(array_chunk($tuples,500)as$chunk)$this->db->query('INSERT INTO cuentas_proyeccion_mensual(catalogo_id,anio,mes,presupuesto,resultado,observaciones) VALUES '.implode(',',$chunk).' ON DUPLICATE KEY UPDATE resultado=VALUES(resultado),observaciones=VALUES(observaciones)');
                $codes=implode(',',array_map(static fn($c)=>"'".$c."'",array_keys($cut['pyg'])));
                $this->db->query("INSERT INTO finanzas_resultado_ausencias(catalogo_id,anio,mes) SELECT m.catalogo_id,m.anio,m.mes FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id WHERE c.area_id=$area AND m.anio=$year AND m.mes=$month AND LEFT(c.cuenta_aux,1) IN ('4','5','6','7') AND c.cuenta_aux NOT IN ($codes)");
            }
            $after=$this->rows($area,$year);$map=[];foreach($after as$r)$map[$r['mes']][$r['cuenta_aux']]=$r;
            foreach($plan['cuts']as$period=>$cut){$m=(int)substr($period,5,2);foreach($cut['balance']+$cut['pyg']as$c=>$v)if(!isset($map[$m][$c])||round((float)$map[$m][$c]['resultado'],2)!==$v)throw new \RuntimeException('Verificación posterior falló: '.$c);}
            foreach($before as$r){$now=$map[$r['mes']][$r['cuenta_aux']]??null;if(!$now||$now['presupuesto']!==$r['presupuesto'])throw new \RuntimeException('Cambió un presupuesto.');if(!isset($plan['cuts'][sprintf('%04d-%02d',$year,$r['mes'])])&&$now['resultado']!==$r['resultado'])throw new \RuntimeException('Cambió un mes fuera de alcance.');}
            $this->db->commit();return $id;
        }catch(\Throwable$e){$this->db->rollback();throw $e;}
    }
}
