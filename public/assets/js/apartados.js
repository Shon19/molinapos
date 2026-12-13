const accionState = { id: null, accion: null };

function abrirAccion(id, accion, btn) {
  accionState.id = id;
  accionState.accion = accion;

  const titulo = document.getElementById('aa-titulo');
  const descripcion = document.getElementById('aa-descripcion');
  const devolverWrap = document.getElementById('aa-devolver-wrap');
  const devolver = document.getElementById('aa-devolver');
  const metodoWrap = document.getElementById('aa-metodo-wrap');
  const metodoLabel = document.getElementById('aa-metodo-label');
  const confirmar = document.getElementById('aa-confirmar');

  document.querySelector('input[name="aa_metodo_pago"][value="efectivo"]').checked = true;
  devolver.checked = false;
  document.getElementById('aa-referencia').value = '';
  document.getElementById('aa-referencia-wrap').classList.add('hidden');

  if (accion === 'liquidar') {
    titulo.textContent = 'Liquidar apartado';
    descripcion.textContent = `Cliente: ${btn.dataset.cliente}. Saldo a cobrar hoy: ${money(btn.dataset.saldo)}.`;
    devolverWrap.classList.add('hidden');
    devolverWrap.classList.remove('flex');
    metodoWrap.classList.remove('hidden');
    metodoLabel.textContent = 'Saldo pagado con:';
    confirmar.textContent = 'Cobrar y liquidar';
    confirmar.className = 'px-6 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors';
  } else {
    titulo.textContent = 'Cancelar apartado';
    descripcion.textContent = `Cliente: ${btn.dataset.cliente}. El stock reservado se devolverá al inventario. Anticipo recibido: ${money(btn.dataset.anticipo)}.`;
    devolverWrap.classList.remove('hidden');
    devolverWrap.classList.add('flex');
    metodoWrap.classList.add('hidden');
    metodoLabel.textContent = 'Devuelto en:';
    confirmar.textContent = 'Cancelar apartado';
    confirmar.className = 'px-6 py-2 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors';
  }

  openModal('modal-apartado-accion');
}

async function confirmarAccion() {
  const form = new FormData();
  form.set('apartado_id', accionState.id);
  form.set('accion', accionState.accion);
  form.set('metodo_pago', document.querySelector('input[name="aa_metodo_pago"]:checked')?.value || 'efectivo');
  form.set('devolver_anticipo', document.getElementById('aa-devolver').checked ? '1' : '0');
  form.set('referencia', document.getElementById('aa-referencia').value.trim());

  const data = await postForm('api/apartados_action.php', form);
  closeModal('modal-apartado-accion');
  if (!data.ok) {
    showError(data.message);
    return;
  }
  window.location.reload();
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-liquidar]').forEach((btn) => {
    btn.addEventListener('click', () => abrirAccion(btn.dataset.liquidar, 'liquidar', btn));
  });
  document.querySelectorAll('[data-cancelar]').forEach((btn) => {
    btn.addEventListener('click', () => abrirAccion(btn.dataset.cancelar, 'cancelar', btn));
  });

  // Al cancelar, el método solo importa si se devuelve el anticipo.
  document.getElementById('aa-devolver').addEventListener('change', (e) => {
    document.getElementById('aa-metodo-wrap').classList.toggle('hidden', !e.target.checked);
  });

  // La referencia solo aplica cuando el dinero se mueve por transferencia.
  document.querySelectorAll('input[name="aa_metodo_pago"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      const transferencia = document.querySelector('input[name="aa_metodo_pago"]:checked')?.value === 'transferencia';
      document.getElementById('aa-referencia-wrap').classList.toggle('hidden', !transferencia);
    });
  });

  document.getElementById('aa-confirmar').addEventListener('click', confirmarAccion);
});
