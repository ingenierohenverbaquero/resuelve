// Dibuja el panel con los datos de api/estadisticas.php, sin librerías.
const $ = (id) => document.getElementById(id);

// Crea elementos con textContent: lo que escriben los usuarios nunca se toma como HTML.
function nodo(etiqueta, attrs = {}, texto = '') {
  const svg = ['svg', 'rect', 'text', 'line', 'title', 'g'].includes(etiqueta);
  const el = svg ? document.createElementNS('http://www.w3.org/2000/svg', etiqueta) : document.createElement(etiqueta);
  Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, v));
  if (texto !== '') el.textContent = texto;
  return el;
}

// Los casos abiertos, del más urgente al menos urgente.
function cola({ ahora, abiertos, enEspera }) {
  const VISIBLES = 8;
  const vencidos = abiertos.filter((t) => t.vence < ahora).length;
  const plural = (n, uno, varios) => `${n} ${n === 1 ? uno : varios}`;
  const activos = abiertos.length
    ? `${plural(abiertos.length, 'caso con el reloj corriendo', 'casos con el reloj corriendo')}, ${plural(vencidos, 'vencido', 'vencidos')}.`
    : 'Ningún caso tiene el reloj corriendo.';
  $('resumen').textContent = enEspera ? `${activos} ${enEspera} en espera, con el plazo en pausa.` : activos;

  const filas = abiertos.slice(0, VISIBLES).map((t) => {
    const li = nodo('li', { class: 'plazo', 'data-vence': t.vence });
    const caso = nodo('a', { href: `ticket.php?id=${t.id}` }, t.titulo);
    li.append(nodo('b'), caso, nodo('span', { class: 'plazo-nota' }), nodo('span', { class: 'cola-prioridad' }, `Prioridad ${t.nombrePrioridad.toLowerCase()}`));
    return li;
  });
  if (abiertos.length > VISIBLES) {
    const li = nodo('li', { class: 'mas' });
    li.append(nodo('a', { href: 'tablero.php' }, 'Ver todos los casos en el tablero'));
    filas.push(li);
  }
  $('cola').replaceChildren(...filas);
  pintarPlazos();
}

function columnasPorDia(dias) {
  const W = 640; const H = 210; const base = 178; const paso = W / dias.length;
  const max = Math.max(1, ...dias.flatMap((d) => [d.creados, d.resueltos]));
  const alto = (v) => (v / max) * 150;
  const svg = nodo('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': 'Tickets creados y resueltos por día' });
  svg.append(nodo('line', { x1: 0, x2: W, y1: base, y2: base, class: 'suelo' }));
  dias.forEach((d, i) => {
    const x = i * paso + paso / 2;
    const g = nodo('g');
    g.append(nodo('title', {}, `${d.dia}: ${d.creados} creados, ${d.resueltos} resueltos`));
    g.append(nodo('rect', { x: i * paso, y: 0, width: paso, height: H, fill: 'transparent' }));
    g.append(nodo('rect', { x: x - 14, y: base - alto(d.creados), width: 13, height: alto(d.creados), class: 'creados' }));
    g.append(nodo('rect', { x: x + 1, y: base - alto(d.resueltos), width: 13, height: alto(d.resueltos), class: 'resueltos' }));
    if (i % 2 === 1) g.append(nodo('text', { x, y: H - 10, 'text-anchor': 'middle' }, d.dia.slice(8) + '/' + d.dia.slice(5, 7)));
    svg.append(g);
  });
  const leyenda = nodo('p', { class: 'leyenda' });
  leyenda.append(nodo('span', { class: 'l-creados' }, 'Creados'), nodo('span', { class: 'l-resueltos' }, 'Resueltos'), nodo('span', {}, `Máximo en un día: ${max}`));
  $('dias').replaceChildren(svg, leyenda);
}

function barras(id, filas) {
  const max = Math.max(1, ...filas.map((f) => Number(f.total)));
  const ul = nodo('ul', { class: 'barras' });
  filas.forEach((f) => {
    const li = nodo('li');
    const pista = nodo('span', { class: 'pista' });
    pista.append(nodo('i', { style: `width:${(f.total / max) * 100}%` }));
    li.append(nodo('span', {}, f.nombre), pista, nodo('b', {}, f.total));
    ul.append(li);
  });
  $(id).replaceChildren(ul);
}

function cumplimiento({ resueltos, a_tiempo: aTiempo, horas }) {
  if (!Number(resueltos)) {
    $('cumplimiento').textContent = 'Aún no hay casos resueltos.';
    return;
  }
  const caja = nodo('div', { class: 'cuadros', 'aria-hidden': 'true' });
  for (let i = 0; i < Math.min(resueltos, 60); i++) {
    caja.append(nodo('i', { class: i < Math.round((aTiempo / resueltos) * Math.min(resueltos, 60)) ? 'si' : 'no' }));
  }
  $('cumplimiento').replaceChildren(
    nodo('p', {}, `${aTiempo} de ${resueltos} casos se resolvieron a tiempo.`),
    caja,
    nodo('p', {}, `Tiempo promedio de solución: ${String(horas).replace('.', ',')} horas.`),
  );
}

async function cargar() {
  try {
    const r = await fetch('api/estadisticas.php');
    const d = await r.json();
    if (!r.ok) throw new Error(d.error);
    cola(d);
    columnasPorDia(d.dias);
    barras('categorias', d.categorias);
    barras('tecnicos', d.tecnicos);
    cumplimiento(d.cumplimiento);
  } catch (err) {
    $('resumen').textContent = `No se pudo cargar el panel. ${err.message || ''} Recarga la página.`;
  }
}

cargar();
setInterval(cargar, 60000);
