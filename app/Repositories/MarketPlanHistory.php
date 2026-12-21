<?php
declare(strict_types=1);
namespace App\Repositories;

final class MarketPlanHistory
{
    public static function read(\mysqli $db,int $area,int $year,array $model):array
    {
        $db->query("CREATE TABLE IF NOT EXISTS finanzas_mercadeo_modelos (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, area_id INT NOT NULL, anio INT NOT NULL,
            firma CHAR(64) NOT NULL, modelo MEDIUMTEXT NOT NULL, creado DATETIME NOT NULL,
            UNIQUE KEY version_modelo(area_id,anio,firma)
        ) DEFAULT CHARSET=utf8mb4");
        if($model){
            $json=json_encode($model,JSON_THROW_ON_ERROR);
            $hash=hash('sha256',$json);
            $save=$db->prepare("INSERT INTO finanzas_mercadeo_modelos(area_id,anio,firma,modelo,creado)
                VALUES (?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id");
            $save->bind_param('iiss',$area,$year,$hash,$json);
            $save->execute();
        }
        $q=$db->prepare("SELECT id,anio,modelo,creado FROM finanzas_mercadeo_modelos
            WHERE area_id=? AND anio<=? ORDER BY anio DESC,id DESC");
        $q->bind_param('ii',$area,$year);
        $q->execute();
        return $q->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
