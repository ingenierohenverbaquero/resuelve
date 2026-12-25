// Entre menos tiempo le queda a un caso, más grande se lee.
// Horas que quedan -> nivel. El nivel 0 (vencido) es el más grande en estilos.css.
const NIVELES = [[0, 0], [3, 1], [6, 2], [24, 3]];

function nivel(seg) {
  const horas = seg / 3600;
  const encontrado = NIVELES.find(([limite]) => horas < limite);
  return encontrado ? encontrado[1] : 4;
}

function duracion(seg) {
  const m = Math.floor(Math.abs(seg) / 60);
  if (m < 60) return `${m} min`;
  const h = Math.floor(m / 60);
  if (h < 6 && m % 60) return `${h} h ${m % 60} min`;
  if (h < 48) return `${h} h`;
  return `${Math.floor(h / 24)} días`;
}

function pintarPlazos() {
  const ahora = Date.now() / 1000;
  document.querySelectorAll('.plazo').forEach((el) => {
    // En espera el reloj se detiene en el momento en que empezó la pausa.
    const pausa = Number(el.dataset.pausa);
    const queda = Number(el.dataset.vence) - (pausa || ahora);
    el.dataset.nivel = pausa ? 4 : nivel(queda);
    el.querySelector('b').textContent = duracion(queda);
    if (pausa) {
      el.querySelector('.plazo-nota').textContent = queda >= 0 ? 'En pausa, quedan' : 'En pausa, con retraso de';
      return;
    }
    el.querySelector('.plazo-nota').textContent = queda >= 0 ? 'Quedan' : (el.closest('.cola') ? 'de retraso' : 'Venció hace');
  });
}

pintarPlazos();
setInterval(pintarPlazos, 30000);
