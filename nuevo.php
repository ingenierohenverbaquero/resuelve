<?php
require __DIR__ . '/src/vista.php';
$u = exigir_rol();
$cats = categorias();
$pris = prioridades();
$errores = [];
$titulo = texto_post('titulo');
$desc = texto_post('descripcion');
$cat = (int) texto_post('categoria');
$pri = (int) (texto_post('prioridad') ?: 3);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    if (mb_strlen($titulo) < 5 || mb_strlen($titulo) > 120) {
        $errores[] = 'Resume el problema en 5 a 120 caracteres.';
    }
    if (mb_strlen($desc) < 10 || mb_strlen($desc) > 5000) {
        $errores[] = 'Cuenta qué pasa en al menos 10 caracteres.';
    }
    if (!isset($cats[$cat]) || !isset($pris[$pri])) {
        $errores[] = 'Elige una categoría y una prioridad.';
    }
    if (!$errores) {
        $id = crear_ticket((int) $u['id'], $titulo, $desc, $cat, $pri);
        aviso("Ticket #$id creado.");
        header("Location: ticket.php?id=$id");
        exit;
    }
}
cabecera('Crear ticket', $u);
?>
<form method="post" class="ficha ancha">
  <h1>Crear ticket</h1>
  <?php foreach ($errores as $x): ?><p class="error" role="alert"><?= e($x) ?></p><?php endforeach ?>
  <?= campo_csrf() ?>
  <label>¿Qué pasa? <input name="titulo" required minlength="5" maxlength="120" value="<?= e($titulo) ?>" placeholder="No puedo imprimir desde mi equipo"></label>
  <label>Detalles <textarea name="descripcion" required minlength="10" maxlength="5000" rows="6" placeholder="Desde cuándo pasa, qué mensaje aparece y qué has intentado"><?= e($desc) ?></textarea></label>
  <label>Categoría <select name="categoria" required><option value="">Elige una</option><?= opciones($cats, $cat) ?></select></label>
  <fieldset>
    <legend>Prioridad</legend>
    <div class="prioridades">
    <?php foreach ($pris as $id => $p): ?>
      <label class="p<?= $id ?>"><input type="radio" name="prioridad" value="<?= $id ?>"<?= $id === $pri ? ' checked' : '' ?>><b><?= e($p['nombre']) ?></b> <?= $p['horas_limite'] ?> horas</label>
    <?php endforeach ?>
    </div>
  </fieldset>
  <button class="boton">Crear ticket</button>
</form>
<?php pie();
