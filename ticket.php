<?php
require __DIR__ . '/src/vista.php';
$u = exigir_rol();
$equipo = es_equipo($u);
$t = buscar_ticket((int) texto_get('id'), $u);
if (!$t) {
    abortar(404, 'Este ticket no existe o no es tuyo.');
}
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = texto_post('accion');
    if ($accion === 'comentar') {
        $texto = texto_post('texto');
        if ($texto === '' || mb_strlen($texto) > 5000) {
            $error = 'Escribe un comentario de hasta 5000 caracteres.';
        } else {
            comentar((int) $t['id'], (int) $u['id'], $texto, $equipo && isset($_POST['interno']));
            aviso('Comentario publicado.');
        }
    } elseif ($accion === 'gestionar' && $equipo) {
        cambiar_estado($t, texto_post('estado'), (int) $u['id']);
        cambiar_prioridad($t, (int) texto_post('prioridad'), (int) $u['id']);
        asignar_tecnico($t, ((int) texto_post('tecnico')) ?: null, (int) $u['id']);
        aviso('Cambios guardados.');
    } else {
        abortar(403, 'Tu cuenta no puede hacer este cambio.');
    }
    if (!$error) {
        header("Location: ticket.php?id={$t['id']}");
        exit;
    }
}
cabecera("Ticket #{$t['id']}", $u);
?>
<div class="detalle">
  <article>
    <p class="num"><?= prioridad($t) ?> #<?= $t['id'] ?></p>
    <h1><?= e($t['titulo']) ?></h1>
    <p class="descripcion"><?= nl2br(e($t['descripcion'])) ?></p>
    <h2>Actividad</h2>
    <ol class="actividad">
    <?php foreach (actividad((int) $t['id'], $equipo) as $a): ?>
      <li class="<?= $a['tipo'] ?><?= $a['interno'] ? ' interno' : '' ?>">
        <p><b><?= e($a['nombre']) ?></b> <time><?= e(fecha($a['creado_en'])) ?></time><?= $a['interno'] ? ' <em>Nota interna</em>' : '' ?></p>
        <p><?= nl2br(e($a['texto'])) ?></p>
      </li>
    <?php endforeach ?>
    </ol>
    <form method="post" class="comentar">
      <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
      <?= campo_csrf() ?><input type="hidden" name="accion" value="comentar">
      <label>Comentario <textarea name="texto" rows="3" maxlength="5000" required></textarea></label>
      <?php if ($equipo): ?><label class="check"><input type="checkbox" name="interno"> Nota interna, el cliente no la ve</label><?php endif ?>
      <button class="boton">Publicar comentario</button>
    </form>
  </article>
  <aside>
    <?= plazo($t) ?>
    <?php if ($equipo): ?>
    <form method="post">
      <?= campo_csrf() ?><input type="hidden" name="accion" value="gestionar">
      <label>Estado <select name="estado"><?= opciones(ESTADOS, $t['estado']) ?></select></label>
      <label>Prioridad <select name="prioridad"><?= opciones(prioridades(), $t['prioridad_id']) ?></select></label>
      <label>Técnico <select name="tecnico"><option value="">Sin asignar</option><?= opciones(tecnicos(), $t['tecnico_id']) ?></select></label>
      <button class="boton">Guardar cambios</button>
    </form>
    <?php endif ?>
    <dl>
      <?php if (!$equipo): ?>
      <dt>Estado</dt><dd><?= ESTADOS[$t['estado']] ?></dd>
      <dt>Prioridad</dt><dd><?= e($t['prioridad']) ?></dd>
      <dt>Técnico</dt><dd><?= e($t['tecnico'] ?: 'Sin asignar') ?></dd>
      <?php endif ?>
      <dt>Reportó</dt><dd><?= e($t['cliente']) ?></dd>
      <dt>Categoría</dt><dd><?= e($t['categoria']) ?></dd>
      <dt>Creado</dt><dd><?= e(fecha($t['creado_en'])) ?></dd>
      <dt>Límite</dt><dd><?= $t['espera_desde'] ? 'En pausa' : e(fecha($t['vence_en'])) ?></dd>
    </dl>
  </aside>
</div>
<?php pie();
