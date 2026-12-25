<?php
// Valores por defecto de XAMPP. Para usar otros, crea config.local.php
// (no se sube a GitHub) y devuelve ahí solo lo que cambia.
$config = [
    'db_host'  => '127.0.0.1',
    'db_port'  => 3306,
    'db_name'  => 'resuelve',
    'db_user'  => 'root',
    'db_pass'  => '',
];

if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}

return $config;
