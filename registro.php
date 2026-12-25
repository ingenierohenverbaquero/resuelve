<?php
require __DIR__ . '/src/vista.php';
if (usuario()) {
    header('Location: index.php');
    exit;
}
$errores = [];
$nombre = texto_post('nombre');
$correo = strtolower(texto_post('correo'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $clave = isset($_POST['clave']) && is_string($_POST['clave']) ? $_POST['clave'] : '';
    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 80) {
        $errores[] = 'Escribe tu nombre completo, de 3 a 80 letras.';
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 120) {
        $errores[] = 'Escribe un correo válido.';
    }
    if (strlen($clave) < 8 || strlen($clave) > 72) {
        $errores[] = 'La clave debe tener entre 8 y 72 caracteres.';
    }
    if (!$errores) {
        try {
            // Quien se registra siempre entra como cliente; solo un admin cambia roles.
            consulta('INSERT INTO usuarios (nombre, correo, clave_hash) VALUES (?, ?, ?)', [$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT)]);
            abrir_sesion((int) db()->lastInsertId());
            aviso('Cuenta creada. Ya puedes reportar tu primer caso.');
            header('Location: tickets.php');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errores[] = 'Ese correo ya tiene una cuenta. Prueba a entrar.';
        }
    }
}
cabecera('Crear cuenta');
?>
<form method="post" class="ficha sola">
  <h1>Crear cuenta</h1>
  <?php foreach ($errores as $x): ?><p class="error" role="alert"><?= e($x) ?></p><?php endforeach ?>
  <?= campo_csrf() ?>
  <label>Nombre <input name="nombre" required maxlength="80" autocomplete="name" value="<?= e($nombre) ?>"></label>
  <label>Correo <input type="email" name="correo" required maxlength="120" autocomplete="username" value="<?= e($correo) ?>"></label>
  <label>Clave <input type="password" name="clave" required minlength="8" autocomplete="new-password"><small>Mínimo 8 caracteres</small></label>
  <button class="boton">Crear cuenta</button>
  <p>¿Ya tienes cuenta? <a href="login.php">Entrar</a></p>
</form>
<?php pie();
