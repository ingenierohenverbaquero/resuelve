<?php
// GET -> datos del panel en JSON
require __DIR__ . '/../src/vista.php';
header('Content-Type: application/json; charset=utf-8');
$u = usuario();
if (!$u || !es_equipo($u)) {
    abortar(403, 'Tu sesión no permite ver el panel.');
}

$porDia = function ($campo) {
    return consulta(
        "SELECT DATE($campo) AS d, COUNT(*) FROM tickets WHERE $campo >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE($campo)"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
};
$creados = $porDia('creado_en');
$resueltos = $porDia('resuelto_en');
$dias = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $dias[] = ['dia' => $d, 'creados' => isset($creados[$d]) ? (int) $creados[$d] : 0, 'resueltos' => isset($resueltos[$d]) ? (int) $resueltos[$d] : 0];
}

$abiertos = [];
foreach (consulta(SQL_TICKET . " WHERE t.estado IN ('abierto', 'proceso') ORDER BY t.vence_en")->fetchAll() as $t) {
    $abiertos[] = [
        'id' => (int) $t['id'],
        'titulo' => $t['titulo'],
        'nombrePrioridad' => $t['prioridad'],
        'vence' => strtotime($t['vence_en']),
    ];
}

echo json_encode([
    'ahora' => time(),
    'abiertos' => $abiertos,
    'enEspera' => (int) consulta("SELECT COUNT(*) FROM tickets WHERE estado = 'espera'")->fetchColumn(),
    'dias' => $dias,
    'categorias' => consulta('SELECT c.nombre, COUNT(t.id) AS total FROM categorias c LEFT JOIN tickets t ON t.categoria_id = c.id GROUP BY c.id, c.nombre ORDER BY total DESC, c.nombre')->fetchAll(),
    'tecnicos' => consulta("SELECT u.nombre, COUNT(t.id) AS total FROM usuarios u LEFT JOIN tickets t ON t.tecnico_id = u.id AND t.estado <> 'resuelto' WHERE u.rol = 'tecnico' AND u.activo = 1 GROUP BY u.id, u.nombre ORDER BY total DESC, u.nombre")->fetchAll(),
    'cumplimiento' => consulta("SELECT COUNT(*) AS resueltos, COALESCE(SUM(resuelto_en <= vence_en), 0) AS a_tiempo, ROUND(AVG(TIMESTAMPDIFF(MINUTE, creado_en, resuelto_en)) / 60, 1) AS horas FROM tickets WHERE estado = 'resuelto'")->fetch(),
], JSON_UNESCAPED_UNICODE);
