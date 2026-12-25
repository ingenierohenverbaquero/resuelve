<?php
require __DIR__ . '/src/vista.php';
$u = exigir_rol();
const POR_PAGINA = 10;
$f = ['q' => texto_get('q'), 'estado' => texto_get('estado'), 'prioridad' => texto_get('prioridad'), 'mios' => es_equipo($u) ? texto_get('mios') : ''];
$pagina = max(1, min(100000, (int) texto_get('pagina')));
list($filas, $total) = listar_tickets($u, $f, POR_PAGINA, ($pagina - 1) * POR_PAGINA);
$paginas = max(1, (int) ceil($total / POR_PAGINA));
$url = function ($p) use ($f) {
    return 'tickets.php?' . http_build_query(array_filter($f) + ['pagina' => $p]);
};
cabecera(es_equipo($u) ? 'Tickets' : 'Mis tickets', $u);
?>
<div class="titular">
  <h1><?= es_equipo($u) ? 'Tickets' : 'Mis tickets' ?></h1>
  <?php if (es_equipo($u)): ?><a href="exportar.php?<?= e(http_build_query(array_filter($f))) ?>">Descargar CSV</a><?php endif ?>
</div>
<form class="filtros">
  <label>Buscar <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Texto o número"></label>
  <label>Estado <select name="estado"><option value="">Todos</option><?= opciones(ESTADOS, $f['estado']) ?></select></label>
  <label>Prioridad <select name="prioridad"><option value="">Todas</option><?= opciones(prioridades(), $f['prioridad']) ?></select></label>
  <?php if (es_equipo($u)): ?><label class="check"><input type="checkbox" name="mios" value="1"<?= $f['mios'] ? ' checked' : '' ?>> Asignados a mí</label><?php endif ?>
  <button class="boton">Filtrar</button>
</form>
<?php if (!$filas): ?>
<p class="vacio">No hay tickets con estos filtros. <a href="tickets.php">Quitar filtros</a> o <a href="nuevo.php">crear un ticket</a>.</p>
<?php else: ?>
<ul class="lista">
<?php foreach ($filas as $t): ?>
  <li>
    <?= prioridad($t) ?>
    <a href="ticket.php?id=<?= $t['id'] ?>"><span class="num">#<?= $t['id'] ?></span> <?= e($t['titulo']) ?></a>
    <span class="quien"><?= e($t['categoria']) ?><br><?= e($t['tecnico'] ?: 'Sin asignar') ?></span>
    <span class="estado <?= $t['estado'] ?>"><?= ESTADOS[$t['estado']] ?></span>
    <?= plazo($t) ?>
  </li>
<?php endforeach ?>
</ul>
<nav class="paginas" aria-label="Páginas">
  <?php if ($pagina > 1): ?><a href="<?= e($url($pagina - 1)) ?>">Anterior</a><?php endif ?>
  <span>Página <?= $pagina ?> de <?= $paginas ?>, <?= $total ?> tickets</span>
  <?php if ($pagina < $paginas): ?><a href="<?= e($url($pagina + 1)) ?>">Siguiente</a><?php endif ?>
</nav>
<?php endif;
pie();
