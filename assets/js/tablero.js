// Mover tarjetas arrastrando (ratón) o con la lista de cada tarjeta (teclado y celular).
const csrf = document.querySelector('meta[name=csrf]').content;
const mensaje = document.getElementById('mensaje');
let arrastrada = null;

function contar() {
  document.querySelectorAll('.columna').forEach((c) => {
    c.querySelector('.cuenta').textContent = c.querySelectorAll('.tarjeta').length;
  });
}

async function mover(tarjeta, columna) {
  const origen = tarjeta.closest('.columna');
  if (origen === columna) return;
  const siguiente = tarjeta.nextElementSibling;
  const lista = tarjeta.querySelector('.mover');

  // Se mueve de una vez y, si el servidor dice que no, vuelve a su lugar.
  columna.querySelector('.tarjetas').prepend(tarjeta);
  lista.value = columna.dataset.estado;
  contar();
  try {
    const r = await fetch('api/mover.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF': csrf },
      body: JSON.stringify({ id: tarjeta.dataset.id, estado: columna.dataset.estado }),
    });
    const datos = await r.json();
    if (!r.ok) throw new Error(datos.error);
    tarjeta.querySelector('.hueco-plazo').innerHTML = datos.plazo;
    pintarPlazos();
    avisar(`Ticket #${tarjeta.dataset.id} movido a ${columna.getAttribute('aria-label')}.`);
  } catch (err) {
    origen.querySelector('.tarjetas').insertBefore(tarjeta, siguiente);
    lista.value = origen.dataset.estado;
    contar();
    avisar(`No se movió el ticket. ${err.message || 'Revisa tu conexión.'}`);
  }
}

let reloj;
function avisar(texto) {
  mensaje.textContent = texto;
  mensaje.className = 'flotante';
  clearTimeout(reloj);
  reloj = setTimeout(() => { mensaje.className = 'sr'; }, 4000);
}

document.querySelectorAll('.tarjeta').forEach((t) => {
  t.addEventListener('dragstart', (e) => {
    arrastrada = t;
    e.dataTransfer.setData('text/plain', t.dataset.id);
    e.dataTransfer.effectAllowed = 'move';
    t.classList.add('en-mano');
  });
  t.addEventListener('dragend', () => {
    t.classList.remove('en-mano');
    arrastrada = null;
    document.querySelectorAll('.recibe').forEach((c) => c.classList.remove('recibe'));
  });
  t.querySelector('.mover').addEventListener('change', (e) => {
    mover(t, document.querySelector(`.columna[data-estado="${e.target.value}"]`));
  });
});

document.querySelectorAll('.columna').forEach((c) => {
  c.addEventListener('dragover', (e) => {
    if (!arrastrada) return;
    e.preventDefault();
    c.classList.add('recibe');
  });
  c.addEventListener('dragleave', (e) => {
    if (!c.contains(e.relatedTarget)) c.classList.remove('recibe');
  });
  c.addEventListener('drop', (e) => {
    e.preventDefault();
    if (arrastrada) mover(arrastrada, c);
  });
});
