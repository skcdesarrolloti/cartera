<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Services\BillingForecastService as Forecast;

/** Reinicio acotado y reversible: conserva filas originales y versión previa. */
final class BillingClosingResetRepository
{
    public function __construct(private \mysqli $db){}
    public static function isIncome(string $name):bool
    {
        $name=strtr(mb_strtoupper(trim($name)),['Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U']);$name=trim(preg_replace('/[^A-Z0-9]+/u',' ',$name));
        foreach(['FACTURACION ARRENDATARIOS','FACTURACION NUEVOS NEGOCIOS','FACTURACION TOTAL','VALOR FACTURADO EN EL MES','FACTURADO EN EL MES','INGRESOS POR INCUMPLIMIENTO']as$token)if(str_contains($name,$token))return true;
        return $name==='FACTURADO';
    }
    public function run(int $area,int $year,int $expected,bool $restore=false):int
    {
        if($area<=0||$expected<=0||$year<2023||$year>2198)throw new \InvalidArgumentException('Guarda primero una versión del período.');
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_facturacion_reinicios(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,base_year INT NOT NULL,contenido LONGTEXT NOT NULL,restored TINYINT NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY scope(area_id,base_year,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='billing-forecast-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro usuario está guardando. Intenta de nuevo.');
        try{
            $this->db->begin_transaction();$versions=(new BillingForecastRepository($this->db))->versions($area,$year);
            if((int)($versions[0]['id']??0)!==$expected)throw new \RuntimeException('Existe una versión más reciente. Actualiza antes de reiniciar o restaurar.');
            $s=$this->db->prepare('SELECT * FROM finanzas_otros_indicadores_mensual WHERE area_id=? AND periodo_anio=? AND periodo_mes IN (11,12) FOR UPDATE');$s->bind_param('ii',$area,$year);$s->execute();$rows=array_values(array_filter($s->get_result()->fetch_all(MYSQLI_ASSOC),static fn($r)=>self::isIncome($r['indicador'])));$s->close();
            if($restore){
                if($rows)throw new \RuntimeException('Ya hay una nueva carga de ingresos en estos meses. No se sobrescribe con el respaldo.');
                $s=$this->db->prepare('SELECT id,contenido FROM finanzas_facturacion_reinicios WHERE area_id=? AND base_year=? AND restored=0 ORDER BY id DESC LIMIT 1 FOR UPDATE');$s->bind_param('ii',$area,$year);$s->execute();$backup=$s->get_result()->fetch_assoc();$s->close();if(!$backup)throw new \RuntimeException('No hay reinicio pendiente de restaurar.');
                $data=json_decode($backup['contenido'],true,512,JSON_THROW_ON_ERROR);$plan=Forecast::validate($data['plan'],$year);
                foreach($data['rows']as$row){$columns=array_keys($row);foreach($columns as$c)if(!preg_match('/^[a-zA-Z0-9_]+$/',$c))throw new \RuntimeException('Respaldo inválido.');$sql='INSERT INTO finanzas_otros_indicadores_mensual (`'.implode('`,`',$columns).'`) VALUES ('.implode(',',array_fill(0,count($columns),'?')).')';$st=$this->db->prepare($sql);$vals=array_values($row);$st->bind_param(str_repeat('s',count($vals)),...$vals);$st->execute();$st->close();}
                $id=(int)$backup['id'];$this->db->query('UPDATE finanzas_facturacion_reinicios SET restored=1 WHERE id='.$id);
            }else{
                $plan=Forecast::validate($versions[0]['plan'],$year);$json=json_encode(['plan'=>$plan,'rows'=>$rows,'previous_version'=>$expected],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
                $s=$this->db->prepare('INSERT INTO finanzas_facturacion_reinicios(area_id,base_year,contenido) VALUES(?,?,?)');$s->bind_param('iis',$area,$year,$json);$s->execute();$s->close();
                foreach($rows as$row){$id=(int)$row['id'];$s=$this->db->prepare('DELETE FROM finanzas_otros_indicadores_mensual WHERE id=? AND area_id=?');$s->bind_param('ii',$id,$area);$s->execute();$s->close();}
                foreach([11,12]as$m)$plan['records'][sprintf('%04d-%02d',$year,$m)]=['value'=>null,'kind'=>'real','notes'=>'Pendiente nueva carga en Gestión Financiera; se mantiene sin dato hasta confirmación del analista.'];
                $plan['close_mode']='december_only';$plan['observations']=mb_substr('Reinicio solicitado: noviembre y diciembre de '.$year.' quedan pendientes de nueva carga de ingresos en Gestión Financiera. Las estimaciones anteriores se conservan solo en el historial y el respaldo. '."\n".$plan['observations'],0,10000);
            }
            $json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$result=json_encode(Forecast::calculate($plan),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $s=$this->db->prepare("INSERT INTO finanzas_facturacion_pronosticos(area_id,base_year,cuenta,contenido,resultado,adopted) VALUES(?,?,'13802001',?,?,0)");$s->bind_param('iiss',$area,$year,$json,$result);$s->execute();$id=(int)$s->insert_id;$s->close();$this->db->commit();return $id;
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
        finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
