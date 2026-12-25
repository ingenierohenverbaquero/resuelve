<?php
require_once __DIR__ . '/db.php';

const MAX_INTENTOS = 5;

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
} else {
    session_set_cookie_params(0, '/', '', $https, true);
}
session_start();

/** Usuario de la sesión, leído de la base en cada petición: si lo desactivan, sale de inmediato. */
function usuario()
{
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null : (consulta(
            'SELECT id, nombre, correo, rol FROM usuarios WHERE id = ? AND activo = 1',
            [$_SESSION['uid']]
        )->fetch() ?: null);
    }
    return $u;
}

function es_equipo(array $u)
{
    return in_array($u['rol'], ['tecnico', 'admin'], true);
}

/** Exige sesión y, si se indican, uno de los roles permitidos. */
function exigir_rol(...$roles)
{
    $u = usuario();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    if ($roles && !in_array($u['rol'], $roles, true)) {
        abortar(403, 'Tu cuenta no tiene permiso para ver esta página.');
    }
    return $u;
}

function iniciar_sesion($correo, $clave)
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $fallos = consulta(
        'SELECT COUNT(*) FROM intentos_login WHERE correo = ? AND ip = ? AND creado_en > NOW() - INTERVAL 10 MINUTE',
        [$correo, $ip]
    )->fetchColumn();
    if ($fallos >= MAX_INTENTOS) {
        return 'Demasiados intentos fallidos. Espera 10 minutos y vuelve a probar.';
    }

    $u = consulta('SELECT id, clave_hash FROM usuarios WHERE correo = ? AND activo = 1', [$correo])->fetch();
    if (!$u || !password_verify($clave, $u['clave_hash'])) {
        consulta('INSERT INTO intentos_login (correo, ip) VALUES (?, ?)', [$correo, $ip]);
        return 'El correo o la clave no coinciden.';
    }

    consulta('DELETE FROM intentos_login WHERE correo = ? AND ip = ?', [$correo, $ip]);
    abrir_sesion((int) $u['id']);
    return null;
}

function abrir_sesion($id)
{
    session_regenerate_id(true); // evita que se reutilice un id de sesión anterior
    $_SESSION['uid'] = $id;
}

function token_csrf()
{
    if (empty($_SESSION['csrf'])) {
        // random_bytes() existe desde PHP 7; en PHP 5.6 se usa OpenSSL.
        $azar = function_exists('random_bytes') ? random_bytes(32) : openssl_random_pseudo_bytes(32);
        $_SESSION['csrf'] = bin2hex($azar);
    }
    return $_SESSION['csrf'];
}

/** Rechaza formularios enviados desde otro sitio. */
function validar_csrf()
{
    $recibido = '';
    if (isset($_POST['csrf'])) {
        $recibido = $_POST['csrf'];
    } elseif (isset($_SERVER['HTTP_X_CSRF'])) {
        $recibido = $_SERVER['HTTP_X_CSRF'];
    }
    if (!is_string($recibido) || !hash_equals(token_csrf(), $recibido)) {
        abortar(403, 'La página estuvo abierta mucho tiempo. Vuelve atrás, recárgala e inténtalo de nuevo.');
    }
}
