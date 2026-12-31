<?php
declare(strict_types=1);
namespace App\Repositories;

final class DiscardReviews
{
    public function __construct(private \mysqli $db,private int $area){
        $db->query("CREATE TABLE IF NOT EXISTS finanzas_revision_descarte (
            area_id INT NOT NULL, periodo CHAR(7) NOT NULL, linea VARCHAR(10) NOT NULL, llamada BIGINT NOT NULL,
            version INT NOT NULL, supervisor INT NOT NULL, fecha DATETIME NOT NULL, resultado VARCHAR(20) NOT NULL,
            soporte VARCHAR(60) NOT NULL, siguiente DATE NULL, permiso TINYINT NOT NULL,
            PRIMARY KEY(area_id,periodo,linea,llamada,version)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function read(string $month,string $line):array
    {
        $q=$this->db->prepare('SELECT llamada,version,supervisor,fecha,resultado,soporte,siguiente,permiso FROM finanzas_revision_descarte WHERE area_id=? AND periodo=? AND linea=? ORDER BY version');
        $q->execute([$this->area,$month,$line]);
        $out=[];
        foreach($q->get_result() as $row)$out[$row['llamada']][]=$row;
        return $out;
    }

    public function append(string $month,string $line,array $case,array $fields,int $actor,string $name,\DateTimeImmutable $now):void
    {
        $history=$this->read($month,$line)[$case['id']]??[];
        if((string)count($history)!==$fields['version'])throw new \RuntimeException('Recargue el historial.');
        [$result,$ref,$next]=\App\Services\DiscardAudit17::validate($case,$fields,$actor,$name,
            $history?end($history)['resultado']:null,$now->format('Y-m-d'));
        $answers=new AuditReplies($this->db,$this->area);
        $this->db->begin_transaction();
        try{
            $q=$this->db->prepare('INSERT INTO finanzas_revision_descarte
            (area_id,periodo,linea,llamada,version,supervisor,fecha,resultado,soporte,siguiente,permiso)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            if(!$q->execute([$this->area,$month,$line,$case['id'],count($history)+1,$actor,$now->format('Y-m-d H:i:s'),
            $result,$ref,$next,(int)($fields['authorized']==='1')]))throw new \RuntimeException();
            $answers->record($month,$line,$case,count($history)+1,$result,$actor,$now->format('Y-m-d H:i:s'));
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }
}
