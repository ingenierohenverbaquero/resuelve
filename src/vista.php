<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/tickets.php';

/** Escapa texto antes de mostrarlo: así un comentario no puede inyectar HTML. */
function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function texto_get($k)
{
    return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : '';
}

function texto_post($k)
{
    return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : '';
}

function campo_csrf()
{
    return '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
}

function fecha($f)
{
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $t = strtotime($f);
    return date('j', $t) . ' ' . $meses[date('n', $t) - 1] . ', ' . date('H:i', $t);
}

function prioridad(array $t)
{
    return '<span class="prioridad p' . (int) $t['prioridad_id'] . '">' . e($t['prioridad']) . '</span>';
}

/** Tiempo que le queda a un caso. tiempo.js lo mantiene al día y decide su tamaño. */
function plazo(array $t)
{
    if ($t['estado'] === 'resuelto') {
        $ok = $t['resuelto_en'] <= $t['vence_en'];
        return '<span class="plazo-fin ' . ($ok ? 'ok' : 'tarde') . '">' . ($ok ? 'Resuelto a tiempo' : 'Resuelto tarde') . '</span>';
    }
    return sprintf(
        '<span class="plazo" data-vence="%d" data-pausa="%s"><span class="plazo-nota">Vence</span> <b>%s</b></span>',
        strtotime($t['vence_en']),
        $t['espera_desde'] ? strtotime($t['espera_desde']) : '',
        e(fecha($t['vence_en']))
    );
}

function opciones(array $lista, $actual)
{
    $h = '';
    foreach ($lista as $k => $v) {
        $h .= '<option value="' . e((string) $k) . '"' . ((string) $k === (string) $actual ? ' selected' : '') . '>' . e(is_array($v) ? $v['nombre'] : $v) . '</option>';
    }
    return $h;
}

function aviso($mensaje = null)
{
    if ($mensaje !== null) {
        $_SESSION['aviso'] = $mensaje;
        return null;
    }
    $m = isset($_SESSION['aviso']) ? $_SESSION['aviso'] : null;
    unset($_SESSION['aviso']);
    return $m;
}

function cabecera($titulo, array $u = null, array $scripts = [])
{
    $aqui = basename($_SERVER['SCRIPT_NAME']);
    $menu = [];
    if ($u) {
        if (es_equipo($u)) {
            $menu += ['panel.php' => 'Panel', 'tablero.php' => 'Tablero'];
        }
        $menu += ['tickets.php' => es_equipo($u) ? 'Tickets' : 'Mis tickets'];
        if ($u['rol'] === 'admin') {
            $menu += ['categorias.php' => 'Categorías', 'usuarios.php' => 'Usuarios'];
        }
    }
    ?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(token_csrf()) ?>">
<title><?= e($titulo) ?> | Resuelve</title>
<link rel="icon" href="assets/icono.svg">
<link rel="stylesheet" href="assets/css/estilos.css">
<?php foreach (array_merge(['tiempo.js'], $scripts) as $s): ?>
<script src="assets/js/<?= $s ?>" defer></script>
<?php endforeach ?>
</head>
<body<?= $u ? ' class="app"' : '' ?>>
<?php if ($u): ?>
<header class="barra">
  <a class="marca" href="index.php"><img src="assets/icono.svg" alt="" width="26" height="26">Resuelve</a>
  <nav aria-label="Principal">
    <?php foreach ($menu as $url => $txt): ?>
    <a href="<?= $url ?>"<?= $url === $aqui ? ' aria-current="page"' : '' ?>><?= $txt ?></a>
    <?php endforeach ?>
  </nav>
  <a class="boton claro" href="nuevo.php">Crear ticket</a>
  <form method="post" action="salir.php" class="salir"><?= campo_csrf() ?><span><?= e($u['nombre']) ?></span><button>Salir</button></form>
</header>
<?php endif ?>
<main>
<?php if ($m = aviso()): ?><p class="aviso" role="status"><?= e($m) ?></p><?php endif;
}

function pie()
{
    echo "</main>\n</body>\n</html>\n";
}

function abortar($codigo, $mensaje)
{
    http_response_code($codigo);
    if (strpos($_SERVER['SCRIPT_NAME'], '/api/') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['error' => $mensaje], JSON_UNESCAPED_UNICODE));
    }
    cabecera('No se pudo abrir', usuario());
    echo '<h1>No se pudo abrir</h1><p>' . e($mensaje) . '</p><p><a href="index.php">Volver al inicio</a></p>';
    pie();
    exit;
}
