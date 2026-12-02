<?php

declare(strict_types=1);

namespace App\Infrastructure;

use RuntimeException;

final class Database
{
    private static ?\mysqli $connection = null;

    public static function connection(): \mysqli
    {
        if (self::$connection instanceof \mysqli) {
            return self::$connection;
        }

        $dbBootstrap = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';
        if (!is_file($dbBootstrap)) {
            throw new RuntimeException('No se encontro el bootstrap de base de datos.');
        }

        require $dbBootstrap;

        if (!isset($mysqli) || !$mysqli instanceof \mysqli) {
            throw new RuntimeException('No fue posible inicializar la conexion de base de datos.');
        }

        self::$connection = $mysqli;

        return self::$connection;
    }
}
