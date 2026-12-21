<?php
declare(strict_types=1);
namespace App\Repositories;

final class PropertyNeedsLog
{
    public function __construct(private \mysqli $db, private int $area)
    {
        $db->query("CREATE TABLE IF NOT EXISTS finanzas_mercadeo_necesidades (
            area_id INT NOT NULL,slot INT NOT NULL,seq INT NOT NULL,kind VARCHAR(20) NOT NULL,
            day DATE NOT NULL,owner VARCHAR(100) NOT NULL,due DATE NOT NULL,note VARCHAR(500) NOT NULL,
            extra VARCHAR(500) NOT NULL,cost INT NOT NULL,property_ref VARCHAR(64),ticket VARCHAR(64),contact_ref VARCHAR(64),
            actor INT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(area_id,slot,seq),UNIQUE KEY inmueble(area_id,property_ref),UNIQUE KEY busqueda(area_id,ticket)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function rows():array
    {
        $q=$this->db->prepare('SELECT * FROM finanzas_mercadeo_necesidades WHERE area_id=? ORDER BY slot,seq');
        $q->bind_param('i',$this->area);$q->execute();
        return $q->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function append(array $e,int $actor):void
    {
        if($actor<=0)throw new \InvalidArgumentException('Se necesita un usuario identificado para guardar.');
        $q=$this->db->prepare('INSERT INTO finanzas_mercadeo_necesidades
            (area_id,slot,seq,kind,day,owner,due,note,extra,cost,property_ref,ticket,contact_ref,actor)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $q->bind_param('iiissssssisssi',$this->area,$e['id'],$e['seq'],$e['kind'],$e['on'],$e['owner'],$e['due'],
            $e['note'],$e['extra'],$e['cost'],$e['property'],$e['ticket'],$e['contact'],$actor);
        try{
            if($q->execute())return;
            $code=$q->errno;
        }catch(\mysqli_sql_exception $error){$code=$error->getCode();}
        if($code===1062)throw new \InvalidArgumentException('El ticket o inmueble ya está vinculado o la ficha cambió. Revisa el historial.');
        throw new \RuntimeException('Registro pendiente');
    }
}
