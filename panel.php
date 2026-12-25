<?php
require __DIR__ . '/src/vista.php';
$u = exigir_rol('tecnico', 'admin');
cabecera('Panel', $u, ['panel.js']);
?>
<section aria-labelledby="t-cola">
  <h1 id="t-cola">Lo que sigue</h1>
  <p id="resumen">Cargando los casos abiertos.</p>
  <ol id="cola" class="cola"></ol>
</section>
<div class="graficas">
  <section class="g-dias"><h2>Creados y resueltos, últimos 14 días</h2><div id="dias"></div></section>
  <section><h2>Casos por categoría</h2><div id="categorias"></div></section>
  <section><h2>Carga por técnico</h2><div id="tecnicos"></div></section>
  <section><h2>Cumplimiento del plazo</h2><div id="cumplimiento"></div></section>
</div>
<?php pie();
