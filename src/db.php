<?php
date_default_timezone_set('America/Bogota');

/** Devuelve siempre la misma conexión PDO durante la petición. */
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/../config.php';
        $pdo = new PDO(
            "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4",
            $c['db_user'],
            $c['db_pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        // PHP y MySQL deben usar la misma hora para que los vencimientos cuadren.
        $pdo->exec("SET time_zone = '-05:00'");
    }
    return $pdo;
}

/** Ejecuta una consulta preparada. Los datos nunca se pegan dentro del SQL. */
function consulta($sql, array $datos = [])
{
    $st = db()->prepare($sql);
    $st->execute($datos);
    return $st;
}
