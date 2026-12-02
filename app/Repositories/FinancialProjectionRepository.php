<?php
declare(strict_types=1);
namespace App\Repositories;

/** Separate append-only planning scenarios. Never updates actual balances or targets. */
final class FinancialProjectionRepository
{
    public function __construct(private \mysqli $db) {}
    public function catalog(int $area): array
    {
        $s=$this->db->prepare("SELECT cuenta_aux code,MAX(nombre) name FROM cuentas_catalogo WHERE area_id=? AND activo=1 AND LEFT(cuenta_aux,1) IN ('1','2','3','4','5','6','7') GROUP BY cuenta_aux ORDER BY cuenta_aux");
        $s->bind_param('i',$area);$s->execute();$out=[];foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$r)$out[(string)$r['code']]=['name'=>$r['name']];$s->close();return $out;
    }
    public function versions(int $area,int $year,string $component): array
    {
        $q=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_proyeccion_escenarios'");if(!$q->num_rows)return [];
        $s=$this->db->prepare('SELECT id,motivo,contenido,created_at FROM finanzas_proyeccion_escenarios WHERE area_id=? AND anio=? AND componente=? ORDER BY id DESC');$s->bind_param('iis',$area,$year,$component);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();foreach($rows as&$r)$r['plan']=json_decode($r['contenido'],true,512,JSON_THROW_ON_ERROR);unset($r);return $rows;
    }
    public function append(int $area,int $year,string $component,array $plan,string $reason,int $expected): int
    {
        if(!in_array($component,['balance','flujo'],true))throw new \InvalidArgumentException('Componente inválido.');
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_proyeccion_escenarios (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,componente VARCHAR(16) NOT NULL,motivo TEXT NOT NULL,contenido LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,anio,componente,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='projection-'.$area.'-'.$year.'-'.$component;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está guardando; intenta de nuevo.');
        try{$latest=$this->versions($area,$year,$component);if((int)($latest[0]['id']??0)!==$expected)throw new \RuntimeException('Hay una versión más reciente. Recarga antes de guardar.');
            $json=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_proyeccion_escenarios(area_id,anio,componente,motivo,contenido) VALUES(?,?,?,?,?)');$s->bind_param('iisss',$area,$year,$component,$reason,$json);$s->execute();$id=(int)$s->insert_id;$s->close();return $id;
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
