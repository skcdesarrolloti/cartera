<?php
declare(strict_types=1);
namespace App\Repositories;

/** Quién entregó a Reportes los cobros de los negocios recuperados. Solo agrega filas; los cobros quedan en Reportes. */
final class RecoveryDeliveries
{
    public function __construct(private \mysqli $db,private int $area)
    {
        $db->query("CREATE TABLE IF NOT EXISTS finanzas_recuperacion_envios (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, area_id INT NOT NULL, id_corte VARCHAR(80) NOT NULL, linea VARCHAR(10) NOT NULL, desde DATE NOT NULL, hasta DATE NOT NULL,
            negocios INT NOT NULL, movimientos INT NOT NULL, ingreso DECIMAL(16,2) NOT NULL, respuesta INT NOT NULL, detalle VARCHAR(500) NOT NULL DEFAULT '', actor INT NOT NULL, creado DATETIME NOT NULL,
            KEY envio_area(area_id,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function add(array $payload,array $summary,int $status,string $detail,int $actor):void
    {
        $q=$this->db->prepare('INSERT INTO finanzas_recuperacion_envios(area_id,id_corte,linea,desde,hasta,negocios,movimientos,ingreso,respuesta,detalle,actor,creado) VALUES (?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
        if(!$q||!$q->execute([$this->area,$payload['id_corte'],$payload['linea'],$payload['desde'],$payload['hasta'],$summary['deals'],$summary['moves'],$summary['own'],$status,mb_substr($detail,0,500),$actor]))throw new \RuntimeException('Error de registro');
    }
    public function recent():array
    {
        $q=$this->db->prepare('SELECT id_corte,linea,desde,hasta,negocios,movimientos,ingreso,respuesta,detalle,actor,creado FROM finanzas_recuperacion_envios WHERE area_id=? ORDER BY id DESC LIMIT 20');
        $q->execute([$this->area]);
        return $q->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
