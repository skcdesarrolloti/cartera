<?php
declare(strict_types=1);
namespace App\Repositories;

/** Solo guarda versiones narrativas; no accede para escritura a fuentes financieras. */
final class GriReportDraftRepository
{
    public function __construct(private \mysqli $db) {}

    private function exists(): bool
    {
        $s=$this->db->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_gri_borradores'");
        $s->execute();$exists=$s->get_result()->num_rows>0;$s->close();return $exists;
    }

    public function versions(int $area,int $year): array
    {
        if(!$this->exists())return [];
        $s=$this->db->prepare('SELECT revision,contenido_json,created_at FROM finanzas_gri_borradores WHERE area_id=? AND anio=? ORDER BY revision DESC');
        $s->bind_param('ii',$area,$year);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        foreach($rows as&$row){$row['content']=json_decode($row['contenido_json'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido_json']);}unset($row);return $rows;
    }

    public function save(int $area,int $year,int $expectedRevision,array $content): int
    {
        // Se crea únicamente al guardar explícitamente el primer borrador, nunca al consultar.
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_gri_borradores (area_id INT NOT NULL, anio INT NOT NULL, revision INT NOT NULL, contenido_json LONGTEXT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(area_id,anio,revision)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->db->begin_transaction();
        try{
            $s=$this->db->prepare('SELECT revision FROM finanzas_gri_borradores WHERE area_id=? AND anio=? ORDER BY revision DESC LIMIT 1 FOR UPDATE');$s->bind_param('ii',$area,$year);$s->execute();$last=$s->get_result()->fetch_assoc();$s->close();
            $current=(int)($last['revision']??0);if($current!==$expectedRevision)throw new \RuntimeException('Otro usuario guardó una versión más reciente. Copia tus cambios y recarga antes de volver a guardar.');
            $revision=$current+1;$json=json_encode($content,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);$created=gmdate('Y-m-d H:i:s');
            $s=$this->db->prepare('INSERT INTO finanzas_gri_borradores (area_id,anio,revision,contenido_json,created_at) VALUES (?,?,?,?,?)');$s->bind_param('iiiss',$area,$year,$revision,$json,$created);$s->execute();$s->close();$this->db->commit();return $revision;
        }catch(\Throwable $e){$this->db->rollback();if((int)$e->getCode()===1062)throw new \RuntimeException('Se guardó otra versión simultáneamente. Copia tus cambios y recarga.');throw $e;}
    }
}
