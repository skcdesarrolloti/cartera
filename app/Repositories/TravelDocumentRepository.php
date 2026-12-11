<?php
declare(strict_types=1);
namespace App\Repositories;

/** Document versions live in the database so deployments do not replace user uploads. */
final class TravelDocumentRepository
{
    public const LABELS=['policy'=>'Política de viáticos','form'=>'Solicitud, recomendaciones y legalización'];
    public function __construct(private \mysqli $db){}
    private function exists():bool{return $this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_viaticos_documentos'")->num_rows>0;}
    public function versions(int $area,string $kind):array
    {
        if(!isset(self::LABELS[$kind]))throw new \InvalidArgumentException('Tipo de documento inválido.');if(!$this->exists())return [];
        $s=$this->db->prepare('SELECT id,nombre_original,observaciones,tamano,sha256,created_at FROM finanzas_viaticos_documentos WHERE area_id=? AND tipo=? ORDER BY id DESC LIMIT 100');$s->bind_param('is',$area,$kind);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $rows;
    }
    public function download(int $area,string $kind,?int $id=null):?array
    {
        if(!isset(self::LABELS[$kind])||!$this->exists())return null;
        $sql='SELECT id,contenido FROM finanzas_viaticos_documentos WHERE area_id=? AND tipo=?';if($id!==null)$sql.=' AND id=?';$sql.=' ORDER BY id DESC LIMIT 1';$s=$this->db->prepare($sql);if($id===null)$s->bind_param('is',$area,$kind);else $s->bind_param('isi',$area,$kind,$id);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();return $row;
    }
    public static function validatePdf(string $bytes,string $name):void
    {
        if(strlen($bytes)<20||strlen($bytes)>2*1024*1024)throw new \InvalidArgumentException('El PDF debe pesar como máximo 2 MB.');
        if(strtolower(pathinfo($name,PATHINFO_EXTENSION))!=='pdf'||!str_starts_with($bytes,'%PDF-')||!str_contains(substr($bytes,-2048),'%%EOF')||(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes)!=='application/pdf')throw new \InvalidArgumentException('Selecciona un archivo PDF válido, completo y con extensión .pdf.');
    }
    public function append(int $area,string $kind,string $bytes,string $name,string $notes,int $expected):int
    {
        if($area<1||!isset(self::LABELS[$kind])||$expected<0)throw new \InvalidArgumentException('Destino o versión inválidos.');self::validatePdf($bytes,$name);
        $name=basename(str_replace('\\','/',$name));if(mb_strlen($name)>240||mb_strlen($notes)>2000)throw new \InvalidArgumentException('Nombre u observaciones demasiado largos.');
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_viaticos_documentos (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,tipo VARCHAR(12) NOT NULL,nombre_original VARCHAR(240) NOT NULL,observaciones TEXT NOT NULL,tamano INT UNSIGNED NOT NULL,sha256 CHAR(64) NOT NULL,contenido LONGBLOB NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,tipo,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $lock='travel-doc-'.$area.'-'.$kind;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro usuario está actualizando este documento. Intenta nuevamente.');
        try{$versions=$this->versions($area,$kind);if((int)($versions[0]['id']??0)!==$expected)throw new \RuntimeException('Ya existe una versión más reciente del PDF. Recarga y revísala antes de reemplazarla.');
            $size=strlen($bytes);$hash=hash('sha256',$bytes);$s=$this->db->prepare('INSERT INTO finanzas_viaticos_documentos(area_id,tipo,nombre_original,observaciones,tamano,sha256,contenido) VALUES(?,?,?,?,?,?,?)');$s->bind_param('isssiss',$area,$kind,$name,$notes,$size,$hash,$bytes);$s->execute();$id=(int)$s->insert_id;$s->close();return $id;
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
