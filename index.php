<?php
require __DIR__ . '/src/vista.php';
$u = usuario();
header('Location: ' . (!$u ? 'login.php' : (es_equipo($u) ? 'panel.php' : 'tickets.php')));
