<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Services\CompetitionClose as Close;

/** 4.4 · Cortes mensuales de competencia. Nada se borra: cada archivo es una versión y vale la última aprobada del mes. */
final class CompetitionCuts
{
    public function __construct(private \mysqli $db,private int $area)
    {
        $db->query("CREATE TABLE IF NOT EXISTS finanzas_competencia_cortes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, area_id INT NOT NULL, mes CHAR(7) NOT NULL, fecha DATE NOT NULL, version INT NOT NULL,
            estado VARCHAR(12) NOT NULL, huella CHAR(64) NOT NULL, controles MEDIUMTEXT NOT NULL, datos LONGTEXT NOT NULL,
            actor INT NOT NULL, creado DATETIME NOT NULL, revisor INT NULL, revisado DATETIME NULL, parcial TINYINT NOT NULL DEFAULT 0, motivo VARCHAR(500) NOT NULL DEFAULT '',
            UNIQUE KEY version_mes(area_id,mes,version), KEY estado_mes(area_id,estado,mes)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function query(string $sql,array $args):\mysqli_result|bool
    {
        $q=$this->db->prepare($sql);
        if(!$q||!$q->execute($args))throw new \RuntimeException('Error de registro');
        return $q->field_count?$q->get_result():true;
    }

    private function locked(callable $fn):mixed
    {
        $name='competencia-corte-'.$this->area;
        if((int)$this->query('SELECT GET_LOCK(?,5)',[$name])->fetch_row()[0]!==1)throw new \RuntimeException('Otro cierre está en curso. Intente de nuevo.');
        try{
            $this->db->begin_transaction();
            try{$r=$fn();$this->db->commit();return $r;}catch(\Throwable $e){$this->db->rollback();throw $e;}
        }finally{$this->query('SELECT RELEASE_LOCK(?)',[$name]);}
    }

    /** Versiones, sin los anuncios. */
    public function history():array
    {
        $out=$this->query('SELECT id,mes,fecha,version,estado,controles,actor,creado,revisor,revisado,parcial,motivo FROM finanzas_competencia_cortes WHERE area_id=? ORDER BY mes DESC,version DESC LIMIT 60',[$this->area])->fetch_all(MYSQLI_ASSOC);
        foreach($out as &$r)$r['controles']=json_decode($r['controles'],true,512,JSON_THROW_ON_ERROR);
        return $out;
    }

    /** Un corte aprobado por mes: el de la versión más alta. */
    public function approved():array
    {
        $out=[];
        foreach($this->query("SELECT mes,fecha,controles,datos FROM finanzas_competencia_cortes WHERE area_id=? AND estado='aprobado' ORDER BY mes DESC,version DESC",[$this->area]) as $r){
            if(isset($out[$r['mes']]))continue;
            $controls=json_decode($r['controles'],true,512,JSON_THROW_ON_ERROR);
            $out[$r['mes']]=['date'=>$r['fecha'],'rows'=>json_decode($r['datos'],true,512,JSON_THROW_ON_ERROR)['rows'],'controls'=>$controls,'blocked'=>Close::blocked($controls)];
        }
        return array_values($out);
    }

    /** @param callable $previous fn(string $mes): ?array corte publicado del mes anterior */
    public function prepare(string $day,string $csv,string $control,bool $only,int $actor,callable $previous):int
    {
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$day);
        if(!$d||$d->format('Y-m-d')!==$day||$day>(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d'))throw new \InvalidArgumentException('La fecha del corte no puede ser futura.');
        $parsed=Close::parse($csv);$sources=$control===''?[]:Close::sources($control);
        $month=substr($day,0,7);$prior=$previous($d->modify('first day of previous month')->format('Y-m'));
        return $this->locked(function()use($day,$month,$parsed,$sources,$only,$actor,$prior){
            $last=$this->query('SELECT id,version,estado,huella,datos FROM finanzas_competencia_cortes WHERE area_id=? AND mes=? ORDER BY version DESC LIMIT 1 FOR UPDATE',[$this->area,$month])->fetch_assoc();
            $data=['rows'=>$parsed['rows'],'tally'=>$parsed['tally'],'sources'=>$sources];
            if($only){
                if(!$last)throw new \InvalidArgumentException('No hay un corte de este mes para completar.');
                $data=Close::merge(json_decode($last['datos'],true,512,JSON_THROW_ON_ERROR),$parsed,$sources);
            }
            usort($data['rows'],static fn($a,$b)=>[$a[0],$a[1],$a[2]]<=>[$b[0],$b[1],$b[2]]);ksort($data['tally']);ksort($data['sources']);
            $json=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);
            $hash=hash('sha256',$day.$json);
            // El mismo archivo otra vez no crea otra versión.
            if($last&&$last['huella']===$hash&&in_array($last['estado'],['preparado','aprobado'],true))return (int)$last['id'];
            $controls=Close::controls($data['rows'],$data['tally'],$data['sources'],$prior);
            $this->query("INSERT INTO finanzas_competencia_cortes(area_id,mes,fecha,version,estado,huella,controles,datos,actor,creado) VALUES (?,?,?,?,'preparado',?,?,?,?,UTC_TIMESTAMP())",
                [$this->area,$month,$day,(int)($last['version']??0)+1,$hash,json_encode($controls,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$json,$actor]);
            return $this->db->insert_id;
        });
    }

    /** aprobar, devolver o revertir. Quien preparó no aprueba. Al revertir vuelve la versión aprobada anterior. */
    public function decide(int $id,string $action,bool $partial,string $why,int $actor):void
    {
        $why=trim($why);
        $to=['aprobar'=>['preparado','aprobado'],'devolver'=>['preparado','devuelto'],'revertir'=>['aprobado','revertido']][$action]??throw new \InvalidArgumentException('Acción no válida.');
        if($action!=='aprobar'&&mb_strlen($why)<5)throw new \InvalidArgumentException('Escriba el motivo.');
        $this->locked(function()use($id,$action,$to,$partial,$why,$actor){
            $r=$this->query('SELECT mes,version,estado,controles,actor FROM finanzas_competencia_cortes WHERE id=? AND area_id=? FOR UPDATE',[$id,$this->area])->fetch_assoc();
            if(!$r||$r['estado']!==$to[0])throw new \RuntimeException('El corte cambió. Vuelva a consultar.');
            $incomplete=0;
            if($action==='aprobar'){
                if((int)$r['actor']===$actor)throw new \InvalidArgumentException('Lo aprueba una persona distinta de quien lo preparó.');
                $newer=$this->query('SELECT COUNT(*) FROM finanzas_competencia_cortes WHERE area_id=? AND mes=? AND version>?',[$this->area,$r['mes'],(int)$r['version']])->fetch_row()[0];
                if((int)$newer>0)throw new \RuntimeException('Hay una versión más reciente de este mes.');
                $n=Close::counts(json_decode($r['controles'],true,512,JSON_THROW_ON_ERROR));
                $incomplete=(int)($n['green']<32);
                if($incomplete&&!$partial)throw new \InvalidArgumentException('Hay fuentes sin comparar. Confirme que lo aprueba como corte parcial.');
                if($incomplete&&mb_strlen($why)<5)throw new \InvalidArgumentException('Escriba por qué se aprueba parcial.');
            }
            $this->query('UPDATE finanzas_competencia_cortes SET estado=?,revisor=?,revisado=UTC_TIMESTAMP(),parcial=?,motivo=? WHERE id=?',[$to[1],$actor,$incomplete,mb_substr($why,0,500),$id]);
        });
    }
}
