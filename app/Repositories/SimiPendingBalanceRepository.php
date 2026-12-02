<?php
declare(strict_types=1);
namespace App\Repositories;

use mysqli;
use RuntimeException;

/** Solo escribe en su propio archivo de recepciones. No escribe en cuentas ni matriz. */
final class SimiPendingBalanceRepository
{
    public function __construct(private mysqli $db) {}

    private function exists(): bool
    {
        $result = $this->db->query("SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_balance_simi_pendientes'");
        return $result && (int)$result->fetch_assoc()['n'] === 1;
    }

    public function recent(int $area): array
    {
        if (!$this->exists()) return [];
        $s = $this->db->prepare("SELECT id,archivo,sha256,periodos,estado,created_at,COALESCE(JSON_UNQUOTE(JSON_EXTRACT(contenido_json,'$.kind')),'balance') tipo FROM finanzas_balance_simi_pendientes WHERE area_id=? ORDER BY id DESC LIMIT 100");
        $s->bind_param('i',$area);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $rows;
    }

    public function find(int $area, int $id): ?array
    {
        if (!$this->exists()) return null;
        $s=$this->db->prepare('SELECT id,archivo,sha256,periodos,estado,contenido_json,created_at FROM finanzas_balance_simi_pendientes WHERE area_id=? AND id=?');
        $s->bind_param('ii',$area,$id);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();
        if (!$row) return null;
        $row['draft']=json_decode($row['contenido_json'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido_json']);return $row;
    }

    public function save(int $area, string $file, string $original, array $draft): int
    {
        if ($area<=0 || $original==='' || strlen($original)>\App\Services\SimiPendingBalanceService::MAX_BYTES || ($draft['version']??0)!==1 || empty($draft['accounts']) || empty($draft['periods'])) throw new RuntimeException('Recepción pendiente no válida.');
        $hash=hash('sha256',$original);$file=mb_substr(basename(str_replace('\\','/',$file)),0,180);
        // La única tabla se prepara al guardar explícitamente una recepción.
        $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_balance_simi_pendientes (
          id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,archivo VARCHAR(180) NOT NULL,
          sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,hoja VARCHAR(150) NOT NULL,periodos VARCHAR(220) NOT NULL,estado VARCHAR(60) NOT NULL,
          contenido_json LONGTEXT NOT NULL,original_blob LONGBLOB NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          UNIQUE KEY uq_simi_area_hash(area_id,sha256,hoja)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $periods=implode(', ',array_keys($draft['periods']));$kind=$draft['kind']??'balance';
        $status=$kind==='pyg'?'Pendiente de cruzar con balance':'Pendiente de conciliar con P&G';$sheet=mb_substr((string)$draft['sheet'],0,90);
        if($kind==='pyg')$sheet.='|pyg:'.$draft['year'].':'.$draft['mode'].':'.$draft['signs'];
        $payload=json_encode($draft,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION);
        $s=$this->db->prepare('INSERT INTO finanzas_balance_simi_pendientes(area_id,archivo,sha256,hoja,periodos,estado,contenido_json,original_blob) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
        $s->bind_param('isssssss',$area,$file,$hash,$sheet,$periods,$status,$payload,$original);
        if (!$s->execute()) throw new RuntimeException('No se pudo guardar la recepción pendiente. Los saldos actuales no cambiaron.');
        $id=(int)$s->insert_id;$s->close();return $id;
    }

    public function reconciliationEntries(int $area):array
    {
        if(!$this->exists())return [];
        $s=$this->db->prepare('SELECT id,archivo,contenido_json FROM finanzas_balance_simi_pendientes WHERE area_id=? ORDER BY id DESC LIMIT 1000');
        $s->bind_param('i',$area);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
        foreach($rows as&$row){$row['draft']=json_decode($row['contenido_json'],true,512,JSON_THROW_ON_ERROR);unset($row['contenido_json']);}unset($row);return $rows;
    }
}
