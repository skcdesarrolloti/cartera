<?php
declare(strict_types=1);
namespace App\Repositories;
final class DashboardBudgetSyncRepository
{
    public function __construct(private \mysqli $db){}
    public function install():void
    {
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_dashboard_sync_config(area_id INT NOT NULL,anio INT NOT NULL,contenido LONGTEXT NOT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,PRIMARY KEY(area_id,anio)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_dashboard_sync_runs(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,destino VARCHAR(30) NOT NULL,estado VARCHAR(30) NOT NULL,contenido LONGTEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX scope(area_id,anio,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    public function config(int $area,int $year):array
    {
        $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_dashboard_sync_config'");if(!$exists->num_rows)return ['auto'=>false,'bindings'=>[],'version'=>''];
        $s=$this->db->prepare('SELECT contenido FROM finanzas_dashboard_sync_config WHERE area_id=? AND anio=?');$s->bind_param('ii',$area,$year);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();$body=$r['contenido']??'';return ($body?json_decode($body,true,64,JSON_THROW_ON_ERROR):['auto'=>false,'bindings'=>[]])+['version'=>hash('sha256',$body)];
    }
    public function saveConfig(int $area,int $year,array $settings,string $expected):void
    {
        $lock='dashboard-budget-sync-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,0) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Espera a que termine la actualización en curso antes de cambiar vinculaciones.');
        try{if(!hash_equals($this->config($area,$year)['version'],$expected))throw new \RuntimeException('Otra persona cambió las vinculaciones. Actualiza antes de guardar.');
            $json=json_encode($settings,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_dashboard_sync_config(area_id,anio,contenido)VALUES(?,?,?) ON DUPLICATE KEY UPDATE contenido=VALUES(contenido)');$s->bind_param('iis',$area,$year,$json);$s->execute();$s->close();
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
    public function create(int $area,int $year,string $destination,array $payload):int
    {
        $status=$payload['rows']?'pending':'blocked';$json=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_dashboard_sync_runs(area_id,anio,destino,estado,contenido)VALUES(?,?,?,?,?)');$s->bind_param('iisss',$area,$year,$destination,$status,$json);$s->execute();$id=(int)$s->insert_id;$s->close();return$id;
    }
    public function find(int $area,int $year,int $id):?array
    {
        $s=$this->db->prepare('SELECT * FROM finanzas_dashboard_sync_runs WHERE area_id=? AND anio=? AND id=?');$s->bind_param('iii',$area,$year,$id);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();if(!$r)return null;$r['payload']=json_decode($r['contenido'],true,128,JSON_THROW_ON_ERROR);unset($r['contenido']);return$r;
    }
    public function saveRun(int $area,int $year,int $id,string $status,array $payload):void
    {
        $json=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('UPDATE finanzas_dashboard_sync_runs SET estado=?,contenido=? WHERE area_id=? AND anio=? AND id=?');$s->bind_param('ssiii',$status,$json,$area,$year,$id);$s->execute();$s->close();
    }
    public function recent(int $area,int $year):array
    {
        $s=$this->db->prepare('SELECT id FROM finanzas_dashboard_sync_runs WHERE area_id=? AND anio=? ORDER BY id DESC LIMIT 25');$s->bind_param('ii',$area,$year);$s->execute();$ids=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return array_map(fn($r)=>$this->find($area,$year,(int)$r['id']),$ids);
    }
    /** Identity migration checks search the complete audit, not just the visible recent-history window. */
    public function previousIdentity(int $area,int $year,string $source):?array
    {
        $before=PHP_INT_MAX;
        while(true){$s=$this->db->prepare("SELECT id,contenido FROM finanzas_dashboard_sync_runs WHERE area_id=? AND anio=? AND id<? AND JSON_SEARCH(contenido,'one',?,NULL,'$.rows[*].data[*]._source') IS NOT NULL ORDER BY id DESC LIMIT 1");$s->bind_param('iiis',$area,$year,$before,$source);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();if(!$r)return null;$before=(int)$r['id'];$p=json_decode($r['contenido'],true,128,JSON_THROW_ON_ERROR);
            foreach(array_slice($p['rows'],0,$p['cursor'])as$old)if(($old['data'][0]['_source']??null)===$source)return$old['data'][0];
        }
    }
}
