<?php
require __DIR__ . '/src/vista.php';
$u = exigir_rol('tecnico', 'admin');
$f = ['q' => texto_get('q'), 'estado' => texto_get('estado'), 'prioridad' => texto_get('prioridad'), 'mios' => texto_get('mios')];
list($filas) = listar_tickets($u, $f, 5000);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="tickets-' . date('Y-m-d') . '.csv"');

/** Una celda de CSV. Excel ejecuta las que empiezan por = + - @, y el apóstrofo lo evita. */
function celda($v)
{
    if (preg_match('/^[=+\-@\t\r]/', (string) $v)) {
        $v = "'" . $v;
    }
    return '"' . str_replace('"', '""', (string) $v) . '"';
}

function fila($valores)
{
    echo implode(';', array_map('celda', $valores)) . "\r\n";
}

echo "\xEF\xBB\xBF"; // marca para que Excel lea bien las tildes
fila(['Número', 'Título', 'Estado', 'Prioridad', 'Categoría', 'Cliente', 'Técnico', 'Creado', 'Límite', 'Resuelto']);
foreach ($filas as $t) {
    fila([
        $t['id'], $t['titulo'], ESTADOS[$t['estado']], $t['prioridad'], $t['categoria'], $t['cliente'],
        $t['tecnico'] ?: 'Sin asignar', $t['creado_en'], $t['vence_en'], $t['resuelto_en'],
    ]);
}
