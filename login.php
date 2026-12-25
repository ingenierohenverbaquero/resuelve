<?php
require __DIR__ . '/src/vista.php';
if (usuario()) {
    header('Location: index.php');
    exit;
}
$error = null;
$correo = strtolower(texto_post('correo'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $clave = isset($_POST['clave']) && is_string($_POST['clave']) ? $_POST['clave'] : '';
    $error = iniciar_sesion($correo, $clave);
    if (!$error) {
        header('Location: index.php');
        exit;
    }
}
cabecera('Entrar');
?>
<div class="acceso">
  <section class="acceso-idea">
    <p class="marca grande"><img src="assets/icono.svg" alt="" width="38" height="38">Resuelve</p>
    <p class="escala" aria-hidden="true"><span>Mañana</span><span>Esta tarde</span><span>En una hora</span><span>Ahora</span></p>
    <h1>Entre menos tiempo queda, más grande se lee.</h1>
    <p>Resuelve es una mesa de ayuda que ordena los casos por lo que les falta para vencer.</p>
  </section>
  <form method="post" class="ficha">
    <h2>Entrar</h2>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= campo_csrf() ?>
    <label>Correo <input type="email" name="correo" required autocomplete="username" value="<?= e($correo) ?>"></label>
    <label>Clave <input type="password" name="clave" required autocomplete="current-password"></label>
    <button class="boton">Entrar</button>
    <p>¿No tienes cuenta? <a href="registro.php">Crear cuenta</a></p>
  </form>
</div>
<?php pie();
