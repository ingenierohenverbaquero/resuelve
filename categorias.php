<?php
require __DIR__ . '/src/vista.php';
$u = exigir_rol('admin');
$error = null;
$nuevo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $id = (int) texto_post('id'); // sin id es una categoría nueva
    $nombre = texto_post('nombre');

    if (texto_post('accion') === 'eliminar') {
        try {
            consulta('DELETE FROM categorias WHERE id = ?', [$id]);
            aviso('Categoría eliminada.');
            header('Location: categorias.php');
            exit;
        } catch (PDOException $ex) {
            // La llave foránea de tickets impide borrar una categoría en uso.
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $error = 'Esta categoría tiene casos y no se puede eliminar. Puedes cambiarle el nombre.';
        }
    } elseif (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 40) {
        $error = 'El nombre debe tener entre 3 y 40 letras.';
    } else {
        try {
            if ($id) {
                consulta('UPDATE categorias SET nombre = ? WHERE id = ?', [$nombre, $id]);
                aviso('Nombre guardado.');
            } else {
                consulta('INSERT INTO categorias (nombre) VALUES (?)', [$nombre]);
                aviso("Categoría \"$nombre\" agregada.");
            }
            header('Location: categorias.php');
            exit;
        } catch (PDOException $ex) {
            // 23000: la base rechaza el nombre porque la columna es única.
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $error = "Ya existe una categoría llamada \"$nombre\".";
        }
    }
    $nuevo = $id ? '' : $nombre;
}

$lista = consulta('SELECT c.id, c.nombre, COUNT(t.id) AS casos
    FROM categorias c LEFT JOIN tickets t ON t.categoria_id = c.id
    GROUP BY c.id, c.nombre ORDER BY c.nombre')->fetchAll();
cabecera('Categorías', $u);
?>
<h1>Categorías</h1>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="agregar">
  <?= campo_csrf() ?>
  <label>Nueva categoría <input name="nombre" required minlength="3" maxlength="40" value="<?= e($nuevo) ?>"></label>
  <button class="boton">Agregar</button>
</form>
<ul class="lista categorias">
<?php foreach ($lista as $c): ?>
  <li>
    <form method="post">
      <?= campo_csrf() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
      <input name="nombre" required minlength="3" maxlength="40" value="<?= e($c['nombre']) ?>" aria-label="Nombre de <?= e($c['nombre']) ?>">
      <button class="boton suave">Guardar</button>
    </form>
    <?php if ((int) $c['casos'] === 0): ?>
    <form method="post">
      <?= campo_csrf() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
      <button class="enlace" name="accion" value="eliminar" aria-label="Eliminar <?= e($c['nombre']) ?>">Eliminar</button>
    </form>
    <?php else: ?>
    <span><?= $c['casos'] ?> <?= (int) $c['casos'] === 1 ? 'caso' : 'casos' ?></span>
    <?php endif ?>
  </li>
<?php endforeach ?>
</ul>
<?php pie();
