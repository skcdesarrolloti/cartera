<?php
declare(strict_types=1);
namespace App\Repositories;

/** Private immutable instrument supports, retained independently of annual budget versions. */
final class InvestmentDocumentRepository
{
    public function __construct(private \mysqli $db){}
    private function exists():bool{return $this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_inversiones_documentos'")->num_rows>0;}
    public function versions(int $area):array
    {
        if(!$this->exists())return[];$s=$this->db->prepare('SELECT id,instrumento,nombre_original,observaciones,sha256,created_at FROM finanzas_inversiones_documentos WHERE area_id=? ORDER BY id DESC LIMIT 1000');$s->bind_param('i',$area);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return$rows;
    }
    public function find(int $area,int $id):?array
    {
        if(!$this->exists())return null;$s=$this->db->prepare('SELECT id,nombre_original,contenido FROM finanzas_inversiones_documentos WHERE area_id=? AND id=?');$s->bind_param('ii',$area,$id);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();return$r;
    }
    public function append(int $area,string $instrument,string $bytes,string $name,string $notes):int
    {
        if($area<1||!preg_match('/^[a-zA-Z0-9_-]{8,70}$/D',$instrument))throw new \InvalidArgumentException('Inversión inválida.');\App\Services\InvestmentDocumentService::validate($bytes,$name);
        $name=basename(str_replace('\\','/',$name));if(mb_strlen($name)>240||mb_strlen($notes)>2000)throw new \InvalidArgumentException('Nombre u observaciones del PDF demasiado largos.');
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_inversiones_documentos(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,instrumento VARCHAR(70) NOT NULL,nombre_original VARCHAR(240) NOT NULL,observaciones TEXT NOT NULL,sha256 CHAR(64) NOT NULL,contenido LONGBLOB NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,instrumento,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $hash=hash('sha256',$bytes);$s=$this->db->prepare('INSERT INTO finanzas_inversiones_documentos(area_id,instrumento,nombre_original,observaciones,sha256,contenido)VALUES(?,?,?,?,?,?)');$s->bind_param('isssss',$area,$instrument,$name,$notes,$hash,$bytes);$s->execute();$id=(int)$s->insert_id;$s->close();return$id;
    }
}
