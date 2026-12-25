<?php
require __DIR__ . '/src/vista.php';
$u = exigir_rol('tecnico', 'admin');
$mios = texto_get('mios');
$columnas = [];
foreach (ESTADOS as $clave => $nombre) {
    // En "Resuelto" solo se muestran los últimos, para no llenar la pantalla.
    list($columnas[$clave]) = listar_tickets($u, ['estado' => $clave, 'mios' => $mios], $clave === 'resuelto' ? 5 : 100);
}
cabecera('Tablero', $u, ['tablero.js']);
?>
<div class="titular">
  <h1>Tablero</h1>
  <a href="tablero.php<?= $mios ? '' : '?mios=1' ?>"><?= $mios ? 'Ver todos' : 'Ver solo los míos' ?></a>
</div>
<p id="mensaje" class="sr" role="status"></p>
<div class="tablero">
<?php foreach (ESTADOS as $clave => $nombre): ?>
  <section class="columna" data-estado="<?= $clave ?>" aria-label="<?= $nombre ?>">
    <h2><?= $nombre ?> <span class="cuenta"><?= count($columnas[$clave]) ?></span></h2>
    <div class="tarjetas">
    <?php foreach ($columnas[$clave] as $t): ?>
      <article class="tarjeta" draggable="true" data-id="<?= $t['id'] ?>">
        <a href="ticket.php?id=<?= $t['id'] ?>" draggable="false"><?= e($t['titulo']) ?></a>
        <p><?= prioridad($t) ?> #<?= $t['id'] ?>, <?= e($t['tecnico'] ?: 'sin asignar') ?></p>
        <div class="hueco-plazo"><?= plazo($t) ?></div>
        <label><span class="sr">Mover #<?= $t['id'] ?> a</span><select class="mover"><?= opciones(ESTADOS, $clave) ?></select></label>
      </article>
    <?php endforeach ?>
    </div>
  </section>
<?php endforeach ?>
</div>
<?php pie();
