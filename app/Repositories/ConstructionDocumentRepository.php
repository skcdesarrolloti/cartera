<?php
declare(strict_types=1);
namespace App\Repositories;

/** Private, immutable responses and quotations, retained independently of budget values. */
final class ConstructionDocumentRepository
{
    public function __construct(private \mysqli $db){}
    private function exists():bool{return $this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_construccion_documentos'")->num_rows>0;}
    public function versions(int $area,int $year):array
    {
        if(!$this->exists())return [];
        $s=$this->db->prepare('SELECT id,serie,anterior_id,tipo,nombre_original,mime,tamano,sha256,proveedor,referencia,fecha_documento,observaciones,created_at FROM finanzas_construccion_documentos WHERE area_id=? AND anio=? ORDER BY id DESC');$s->bind_param('ii',$area,$year);$s->execute();$r=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $r;
    }
    public function find(int $area,int $year,int $id):?array
    {
        if(!$this->exists())return null;$s=$this->db->prepare('SELECT * FROM finanzas_construccion_documentos WHERE area_id=? AND anio=? AND id=?');$s->bind_param('iii',$area,$year,$id);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();return $r;
    }
    public static function validateFile(string $bytes,string $name):string
    {
        if(strlen($bytes)<20||strlen($bytes)>5*1024*1024)throw new \InvalidArgumentException('El archivo debe pesar como máximo 5 MB.');
        $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));$mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if($ext==='pdf'&&$mime==='application/pdf'&&str_starts_with($bytes,'%PDF-')&&str_contains(substr($bytes,-2048),'%%EOF'))return 'application/pdf';
        if($ext==='xlsx'&&in_array($mime,['application/zip','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/octet-stream'],true)){
            $tmp=tempnam(sys_get_temp_dir(),'construction-xlsx-');if($tmp===false)throw new \RuntimeException('No se pudo validar el archivo.');
            try{file_put_contents($tmp,$bytes);$zip=new \ZipArchive();if($zip->open($tmp)!==true)throw new \InvalidArgumentException('El XLSX no es válido.');
                try{$total=0;if($zip->numFiles>2000||$zip->locateName('[Content_Types].xml')===false||$zip->locateName('xl/workbook.xml')===false)throw new \InvalidArgumentException('El XLSX no contiene un libro válido.');
                    for($i=0;$i<$zip->numFiles;$i++){$entry=$zip->statIndex($i);$total+=(int)$entry['size'];if($total>40*1024*1024||stripos($entry['name'],'vbaProject')!==false)throw new \InvalidArgumentException('El libro supera los límites permitidos o contiene macros.');}
                }finally{$zip->close();}return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            }finally{unlink($tmp);}
        }
        throw new \InvalidArgumentException('Selecciona un PDF completo o un libro XLSX sin macros.');
    }
    public function append(int $area,int $year,array $meta,string $bytes,string $name,int $previous=0):int
    {
        if($area<1||$year<2000||$year>2199||$previous<0)throw new \InvalidArgumentException('Destino inválido.');
        $mime=self::validateFile($bytes,$name);$name=basename(str_replace('\\','/',$name));if(mb_strlen($name)>240)throw new \InvalidArgumentException('Nombre del archivo demasiado largo.');
        $kind=$meta['tipo']??'';if(!in_array($kind,['response','quotation'],true))throw new \InvalidArgumentException('Tipo de soporte inválido.');
        $supplier=\App\Services\InterestBudgetService::text($meta['proveedor']??'',200);$reference=\App\Services\InterestBudgetService::text($meta['referencia']??'',200);$notes=\App\Services\InterestBudgetService::text($meta['observaciones']??'',3000);$date=\App\Services\InterestBudgetService::text($meta['fecha_documento']??'',10);
        if($date===''||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!($parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date))||$parsed->format('Y-m-d')!==$date)throw new \InvalidArgumentException('Completa una fecha válida del documento.');
        if($supplier===''||$reference==='')throw new \InvalidArgumentException('Completa remitente o proveedor y referencia del documento.');
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_construccion_documentos (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,anio INT NOT NULL,serie CHAR(32) NOT NULL,anterior_id BIGINT UNSIGNED NOT NULL DEFAULT 0,tipo VARCHAR(12) NOT NULL,nombre_original VARCHAR(240) NOT NULL,mime VARCHAR(100) NOT NULL,tamano INT UNSIGNED NOT NULL,sha256 CHAR(64) NOT NULL,proveedor VARCHAR(200) NOT NULL,referencia VARCHAR(200) NOT NULL,fecha_documento DATE NOT NULL,observaciones TEXT NOT NULL,contenido LONGBLOB NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,anio,id),INDEX series_scope(area_id,anio,serie,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $lock='construction-doc-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro usuario está cargando un soporte. Intenta nuevamente.');
        try{$series=bin2hex(random_bytes(16));if($previous){$prior=$this->find($area,$year,$previous);if(!$prior||$prior['tipo']!==$kind)throw new \InvalidArgumentException('La versión anterior no corresponde al período o tipo de documento.');$series=$prior['serie'];$s=$this->db->prepare('SELECT MAX(id) id FROM finanzas_construccion_documentos WHERE area_id=? AND anio=? AND serie=?');$s->bind_param('iis',$area,$year,$series);$s->execute();$latest=(int)$s->get_result()->fetch_assoc()['id'];$s->close();if($latest!==$previous)throw new \RuntimeException('Existe una versión de soporte más reciente. Recarga antes de cargar otra revisión.');}
            $size=strlen($bytes);$hash=hash('sha256',$bytes);$s=$this->db->prepare('INSERT INTO finanzas_construccion_documentos(area_id,anio,serie,anterior_id,tipo,nombre_original,mime,tamano,sha256,proveedor,referencia,fecha_documento,observaciones,contenido) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');$s->bind_param('iisisssissssss',$area,$year,$series,$previous,$kind,$name,$mime,$size,$hash,$supplier,$reference,$date,$notes,$bytes);$s->execute();$id=(int)$s->insert_id;$s->close();return $id;
        }finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
