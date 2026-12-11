<?php
declare(strict_types=1);
namespace App\Repositories;

/** Immutable private sources, retained in the DB across automatic deployments. */
final class InterestDocumentRepository
{
    public function __construct(private \mysqli $db){}
    private function exists():bool{return $this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_intereses_documentos'")->num_rows>0;}
    public function find(int $area,int $year,int $id):?array
    {
        if(!$this->exists())return null;$s=$this->db->prepare('SELECT id,nombre_original,contenido,sha256 FROM finanzas_intereses_documentos WHERE area_id=? AND anio=? AND id=?');$s->bind_param('iii',$area,$year,$id);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();return $row;
    }
    public function append(int $area,int $year,string $bytes,string $name):int
    {
        TravelDocumentRepository::validatePdf($bytes,$name);$name=basename(str_replace('\\','/',$name));if(mb_strlen($name)>240)throw new \InvalidArgumentException('Nombre del PDF demasiado largo.');
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_intereses_documentos (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,nombre_original VARCHAR(240) NOT NULL,sha256 CHAR(64) NOT NULL,contenido LONGBLOB NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,anio,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $hash=hash('sha256',$bytes);$s=$this->db->prepare('INSERT INTO finanzas_intereses_documentos(area_id,anio,nombre_original,sha256,contenido) VALUES(?,?,?,?,?)');$s->bind_param('iisss',$area,$year,$name,$hash,$bytes);$s->execute();$id=(int)$s->insert_id;$s->close();return $id;
    }
}
