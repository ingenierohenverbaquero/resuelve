<?php
// POST { id, estado } -> cambia el estado de un ticket desde el tablero
require __DIR__ . '/../src/vista.php';
header('Content-Type: application/json; charset=utf-8');
$u = usuario();
if (!$u || !es_equipo($u)) {
    abortar(403, 'Tu sesión no permite mover tickets.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    abortar(405, 'Usa POST.');
}
validar_csrf();
$d = json_decode(file_get_contents('php://input'), true);
$estado = isset($d['estado']) && is_string($d['estado']) ? $d['estado'] : '';
$id = isset($d['id']) && is_numeric($d['id']) ? (int) $d['id'] : 0;
$t = buscar_ticket($id, $u);
if (!$t || !array_key_exists($estado, ESTADOS)) {
    abortar(422, 'El ticket o el estado no existe.');
}
cambiar_estado($t, $estado, (int) $u['id']);
echo json_encode(['ok' => true, 'plazo' => plazo(buscar_ticket((int) $t['id'], $u))], JSON_UNESCAPED_UNICODE);
