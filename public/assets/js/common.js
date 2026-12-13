function openModal(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.remove('hidden');
  el.classList.add('flex');
}

function closeModal(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.add('hidden');
  el.classList.remove('flex');
}

function csrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

/**
 * POST con FormData + token CSRF. Siempre devuelve un objeto {ok, message, ...}
 * aunque el servidor falle o responda algo que no es JSON.
 */
async function postForm(url, formData) {
  try {
    const res = await fetch(url, {
      method: 'POST',
      body: formData,
      headers: { 'X-CSRF-Token': csrfToken() },
    });
    return await parseJsonResponse(res);
  } catch (err) {
    return { ok: false, message: 'No se pudo contactar al servidor. Revisa la conexión.' };
  }
}

async function getJson(url) {
  try {
    return await parseJsonResponse(await fetch(url));
  } catch (err) {
    return { ok: false, message: 'No se pudo contactar al servidor. Revisa la conexión.' };
  }
}

async function parseJsonResponse(res) {
  let data;
  try {
    data = await res.json();
  } catch (err) {
    return { ok: false, message: 'Respuesta inesperada del servidor (código ' + res.status + ').' };
  }
  if (res.status === 401) {
    window.location.href = 'login.php';
  }
  return data;
}

function showError(message) {
  const el = document.getElementById('modal-error-message');
  if (!el) {
    alert(message);
    return;
  }
  el.textContent = message;
  openModal('modal-error');
}

/**
 * Muestra el aviso de éxito. Con conTicket = true (solo al cobrar una venta)
 * aparecen "Imprimir Ticket" / "Finalizar sin imprimir"; si no, solo "Aceptar".
 */
function showSuccess(message, conTicket = false) {
  document.getElementById('modal-success-message').textContent = message;
  const ticket = document.getElementById('modal-success-ticket-actions');
  const ok = document.getElementById('modal-success-ok-actions');
  if (ticket && ok) {
    ticket.classList.toggle('hidden', !conTicket);
    ticket.classList.toggle('flex', conTicket);
    ok.classList.toggle('hidden', conTicket);
    ok.classList.toggle('flex', !conTicket);
  }
  openModal('modal-success');
}

function stockBajo() {
  return Number(document.querySelector('meta[name="stock-bajo"]')?.content || 3);
}

function money(n) {
  const v = Number(n);
  return (v < 0 ? '-$' : '$') + Math.abs(v).toFixed(2);
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}

function debounce(fn, delay) {
  let timer;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), delay);
  };
}

function refreshIcons() {
  if (window.lucide) window.lucide.createIcons();
}

/**
 * Pide confirmación con el modal #modal-confirm (includes/partials/modal_confirm.php).
 * Devuelve una promesa que se resuelve en true (Sí) o false (Cancelar).
 */
function confirmar(titulo, mensaje, textoSi = 'Sí, continuar') {
  const modal = document.getElementById('modal-confirm');
  if (!modal) return Promise.resolve(window.confirm(mensaje));
  document.getElementById('modal-confirm-titulo').textContent = titulo;
  document.getElementById('modal-confirm-mensaje').textContent = mensaje;
  const si = document.getElementById('modal-confirm-si');
  const no = document.getElementById('modal-confirm-no');
  si.textContent = textoSi;
  openModal('modal-confirm');
  return new Promise((resolve) => {
    const terminar = (valor) => {
      si.onclick = null;
      no.onclick = null;
      closeModal('modal-confirm');
      resolve(valor);
    };
    si.onclick = () => terminar(true);
    no.onclick = () => terminar(false);
  });
}

/** Envía un POST simple (sin formulario) con los datos de un objeto. */
function postDatos(url, datos) {
  const fd = new FormData();
  for (const [k, v] of Object.entries(datos)) fd.append(k, v);
  return postForm(url, fd);
}

document.addEventListener('DOMContentLoaded', () => {
  refreshIcons();

  const printBtn = document.getElementById('modal-success-print');
  if (printBtn) {
    printBtn.addEventListener('click', () => {
      if (window.lastVentaId) {
        let url = 'ticket.php?venta_id=' + window.lastVentaId;
        if (window.lastRecibido) url += '&recibido=' + encodeURIComponent(window.lastRecibido);
        window.open(url, '_blank');
      }
      closeModal('modal-success');
    });
  }
});
