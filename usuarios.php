<?php
require __DIR__ . '/src/vista.php';
$u = exigir_rol('admin');
const ROLES = ['cliente' => 'Cliente', 'tecnico' => 'Técnico', 'admin' => 'Administrador'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $id = (int) texto_post('id');
    $rol = texto_post('rol');
    if ($id === (int) $u['id']) {
        aviso('No puedes cambiar tu propia cuenta. Pídeselo a otro administrador.');
    } elseif (array_key_exists($rol, ROLES)) {
        consulta('UPDATE usuarios SET rol = ?, activo = ? WHERE id = ?', [$rol, isset($_POST['activo']) ? 1 : 0, $id]);
        aviso('Usuario actualizado.');
    }
    header('Location: usuarios.php');
    exit;
}
$lista = consulta('SELECT u.id, u.nombre, u.correo, u.rol, u.activo, COUNT(t.id) AS casos
    FROM usuarios u LEFT JOIN tickets t ON t.cliente_id = u.id
    GROUP BY u.id, u.nombre, u.correo, u.rol, u.activo ORDER BY u.nombre')->fetchAll();
cabecera('Usuarios', $u);
?>
<h1>Usuarios</h1>
<ul class="lista usuarios">
<?php foreach ($lista as $x): $yo = (int) $x['id'] === (int) $u['id']; ?>
  <li>
    <span><b><?= e($x['nombre']) ?></b><br><?= e($x['correo']) ?></span>
    <span><?= $x['casos'] ?> <?= (int) $x['casos'] === 1 ? 'caso reportado' : 'casos reportados' ?></span>
    <?php if ($yo): ?><span>Tu cuenta, administrador</span><?php else: ?>
    <form method="post"><?= campo_csrf() ?><input type="hidden" name="id" value="<?= $x['id'] ?>">
      <select name="rol" aria-label="Rol de <?= e($x['nombre']) ?>"><?= opciones(ROLES, $x['rol']) ?></select>
      <label class="check"><input type="checkbox" name="activo"<?= $x['activo'] ? ' checked' : '' ?>> Activo</label>
      <button class="boton suave">Guardar</button>
    </form>
    <?php endif ?>
  </li>
<?php endforeach ?>
</ul>
<?php pie();
