const salesState = { categoria: '', total: 0, totalLista: 0, anticipoMinimo: 0, cobrando: false, metodo: 'efectivo' };

// Reglas del cobro en efectivo
const COBRO_MAXIMO = 100000; // tope razonable para evitar errores de dedo

/**
 * Valida lo que escribió el cajero en "¿Con cuánto paga?".
 * Devuelve { ok, recibido, cambio, mensaje }.
 */
function validarCobro(texto, total) {
  const t = String(texto ?? '').trim();
  if (t === '') return { ok: false, mensaje: '' };
  if (t.includes('-')) return { ok: false, mensaje: 'No se permiten números negativos.' };
  if (!/^\d+(\.\d{0,2})?$/.test(t) && !/^\.\d{1,2}$/.test(t)) {
    return { ok: false, mensaje: 'Escribe una cantidad válida (máximo 2 decimales).' };
  }
  const recibido = Math.round(parseFloat(t) * 100) / 100;
  if (!isFinite(recibido)) return { ok: false, mensaje: 'Escribe una cantidad válida.' };
  if (recibido <= 0) return { ok: false, mensaje: 'La cantidad recibida debe ser mayor a $0.00.' };
  if (recibido > COBRO_MAXIMO) {
    return { ok: false, mensaje: 'La cantidad es demasiado alta (máximo ' + money(COBRO_MAXIMO) + '). Verifica el monto.' };
  }
  if (recibido < total) {
    const falta = Math.round((total - recibido) * 100) / 100;
    return { ok: false, recibido, mensaje: 'El dinero no alcanza: faltan ' + money(falta) + '. No se puede cobrar.' };
  }
  const cambio = Math.round((recibido - total) * 100) / 100;
  return { ok: true, recibido, cambio, mensaje: '' };
}

function mostrarAlertaCobro(mensaje) {
  const alerta = document.getElementById('cobrar-alerta');
  if (!mensaje) {
    alerta.classList.add('hidden');
    alerta.classList.remove('flex');
    return;
  }
  document.getElementById('cobrar-alerta-texto').textContent = mensaje;
  alerta.classList.remove('hidden');
  alerta.classList.add('flex');
}

function actualizarCobro() {
  const input = document.getElementById('cobrar-recibido');
  const cambioEl = document.getElementById('cobrar-cambio');
  const btn = document.getElementById('btn-confirmar-cobro');

  // Por transferencia se cobra el total exacto: no se captura efectivo ni hay cambio.
  if (salesState.metodo === 'transferencia') {
    mostrarAlertaCobro('');
    btn.disabled = salesState.cobrando;
    return { ok: true, recibido: salesState.total, cambio: 0, mensaje: '' };
  }
  const r = validarCobro(input.value, salesState.total);

  mostrarAlertaCobro(r.mensaje);
  input.classList.toggle('input-error', !!r.mensaje);
  input.classList.toggle('input-ok', r.ok);
  btn.disabled = !r.ok || salesState.cobrando;

  cambioEl.textContent = money(r.ok ? r.cambio : 0);
  cambioEl.classList.toggle('text-emerald-600', r.ok);
  cambioEl.classList.toggle('text-slate-400', !r.ok);
  return r;
}

function sacudir(el) {
  el.classList.remove('pos-shake');
  void el.offsetWidth;
  el.classList.add('pos-shake');
}

async function confirmarCobro() {
  if (salesState.cobrando) return;
  const input = document.getElementById('cobrar-recibido');
  const r = actualizarCobro();
  if (!r.ok) {
    if (!r.mensaje) mostrarAlertaCobro('Escribe con cuánto paga el cliente.');
    input.classList.add('input-error');
    sacudir(input);
    input.focus();
    return;
  }

  salesState.cobrando = true;
  document.getElementById('btn-confirmar-cobro').disabled = true;

  const form = new FormData();
  form.set('action', 'checkout');
  form.set('metodo_pago', salesState.metodo);
  if (salesState.metodo === 'transferencia') {
    form.set('referencia', document.getElementById('cobrar-referencia').value.trim());
  } else {
    form.set('recibido', r.recibido.toFixed(2));
  }
  const data = await postForm('api/cart.php', form);

  salesState.cobrando = false;
  if (!data.ok) {
    actualizarCobro();
    showError(data.message);
    return;
  }

  closeModal('modal-cobrar');
  window.lastVentaId = data.venta_id;
  window.lastRecibido = data.metodo_pago === 'efectivo' ? data.recibido : null;
  renderCartData({ items: [], total: 0, total_lista: 0, anticipo_minimo: 0 });
  searchProducts();
  if (data.metodo_pago === 'transferencia') {
    showSuccess(
      'Venta procesada por transferencia: ' + money(data.total) +
        (data.referencia ? ' (referencia ' + data.referencia + ')' : '') + '. ¿Desea imprimir el ticket?',
      true
    );
  } else {
    showSuccess(
      'Venta procesada. Recibido: ' + money(data.recibido) + ' · CAMBIO A ENTREGAR: ' + money(data.cambio) + '. ¿Desea imprimir el ticket?',
      true
    );
  }
}

function renderProducts(productos) {
  const grid = document.getElementById('product-grid');
  const noResults = document.getElementById('no-results');
  grid.innerHTML = '';

  if (!productos.length) {
    noResults.classList.remove('hidden');
    return;
  }
  noResults.classList.add('hidden');

  for (const p of productos) {
    const card = document.createElement('div');
    card.className =
      'product-card bg-white p-4 rounded-xl border border-slate-200 hover:border-emerald-500 hover:shadow-md transition-all cursor-pointer group';
    card.dataset.id = p.id;
    card.innerHTML = `
      <div class="w-full h-24 bg-slate-100 rounded-lg mb-3 flex items-center justify-center">
        <i data-lucide="package" class="w-8 h-8 text-slate-300 group-hover:text-emerald-400 transition-colors"></i>
      </div>
      <p class="font-medium text-slate-800 line-clamp-2 text-sm">${escapeHtml(p.nombre)}</p>
      <p class="text-emerald-600 font-bold mt-1">${money(p.precio)}</p>
      <p class="text-xs text-slate-400 mt-1">${p.stock} en existencia</p>
    `;
    grid.appendChild(card);
  }
  refreshIcons();
}

async function searchProducts() {
  const q = document.getElementById('search-input').value.trim();
  const params = new URLSearchParams();
  if (q) params.set('q', q);
  if (salesState.categoria) params.set('categoria', salesState.categoria);

  const data = await getJson('api/products_search.php?' + params.toString());
  if (data.ok) renderProducts(data.productos);
}

function renderCartData(data) {
  salesState.totalLista = data.total_lista || 0;
  salesState.anticipoMinimo = data.anticipo_minimo || 0;
  salesState.total = Number(data.total || 0);
  renderCart(data.items || [], data.total || 0);
}

function renderCart(items, total) {
  const body = document.getElementById('cart-body');
  const empty = document.getElementById('cart-empty');
  body.innerHTML = '';

  if (!items.length) {
    empty.classList.remove('hidden');
  } else {
    empty.classList.add('hidden');
    for (const item of items) {
      const tr = document.createElement('tr');
      tr.className = 'border-b border-slate-100 hover:bg-slate-100/50 transition-colors';
      tr.innerHTML = `
        <td class="py-4 px-2 font-medium">${item.qty}</td>
        <td class="py-4 px-2 text-slate-800 max-w-[120px] truncate">${escapeHtml(item.nombre)}</td>
        <td class="py-4 px-2 text-slate-600">${money(item.precio)}</td>
        <td class="py-4 px-2">
          <input type="number" min="0" step="0.01" value="${item.descuento}" data-descuento="${item.id}"
            class="w-20 px-1.5 py-1 border border-slate-200 rounded text-sm">
        </td>
        <td class="py-4 px-2 font-medium text-slate-800">${money(item.subtotal)}</td>
        <td class="py-4 px-2 text-center">
          <button type="button" class="p-2 text-red-400 hover:bg-red-50 hover:text-red-600 rounded-lg transition-colors" data-remove="${item.id}">
            <i data-lucide="trash-2" class="w-4 h-4"></i>
          </button>
        </td>
      `;
      body.appendChild(tr);
    }
  }

  document.getElementById('cart-total').textContent = money(total);
  // El apartado se calcula a precio de lista (sin descuentos), igual que en el servidor.
  const apartarTotal = document.getElementById('apartar-total');
  if (apartarTotal) apartarTotal.textContent = money(salesState.totalLista);
  const apartarMinimo = document.getElementById('apartar-minimo');
  if (apartarMinimo) apartarMinimo.textContent = money(salesState.anticipoMinimo);
  refreshIcons();
}

async function loadCart() {
  const data = await getJson('api/cart.php?action=get');
  if (data.ok) renderCartData(data);
}

async function addToCart(id) {
  const form = new FormData();
  form.set('action', 'add');
  form.set('producto_id', id);
  const data = await postForm('api/cart.php', form);
  if (!data.ok) {
    showError(data.message);
    return;
  }
  renderCartData(data);
}

async function removeFromCart(id) {
  const form = new FormData();
  form.set('action', 'remove');
  form.set('producto_id', id);
  const data = await postForm('api/cart.php', form);
  if (data.ok) renderCartData(data);
  else showError(data.message);
}

async function setDescuento(id, descuento) {
  const form = new FormData();
  form.set('action', 'set_descuento');
  form.set('producto_id', id);
  form.set('descuento', descuento);
  const data = await postForm('api/cart.php', form);
  // Si el descuento excede el permitido, el servidor aplica el máximo y avisa.
  if (data.items) renderCartData(data);
  if (!data.ok) showError(data.message);
}

document.addEventListener('DOMContentLoaded', () => {
  loadCart();

  // Delegación de eventos: cubre tanto las tarjetas renderizadas por PHP al
  // cargar la página como las que el JS vuelve a dibujar tras una búsqueda.
  document.getElementById('product-grid').addEventListener('click', (e) => {
    const card = e.target.closest('.product-card');
    if (!card) return;
    addToCart(card.dataset.id);
  });

  document.getElementById('search-input').addEventListener('input', debounce(searchProducts, 300));

  document.getElementById('category-filters').addEventListener('click', (e) => {
    const btn = e.target.closest('.category-btn');
    if (!btn) return;

    salesState.categoria = btn.dataset.categoria;
    document.querySelectorAll('.category-btn').forEach((b) => {
      b.classList.remove('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200');
      b.classList.add('bg-slate-100', 'text-slate-700');
    });
    btn.classList.remove('bg-slate-100', 'text-slate-700');
    btn.classList.add('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200');
    searchProducts();
  });

  document.getElementById('cart-body').addEventListener('click', (e) => {
    const btn = e.target.closest('[data-remove]');
    if (!btn) return;
    removeFromCart(btn.dataset.remove);
  });

  document.getElementById('cart-body').addEventListener('change', (e) => {
    const input = e.target.closest('[data-descuento]');
    if (!input) return;
    setDescuento(input.dataset.descuento, input.value);
  });

  // ---- Cobro en efectivo: pide con cuánto paga el cliente y calcula el cambio ----
  document.getElementById('btn-cobrar').addEventListener('click', () => {
    if (salesState.total <= 0) {
      showError('El carrito está vacío. Agrega productos antes de cobrar.');
      return;
    }
    document.getElementById('cobrar-total').textContent = money(salesState.total);
    salesState.metodo = document.querySelector('input[name="metodo_pago"]:checked')?.value || 'efectivo';
    const esTransferencia = salesState.metodo === 'transferencia';
    document.getElementById('cobrar-titulo').textContent = esTransferencia ? 'Cobrar por transferencia' : 'Cobrar en efectivo';
    document.getElementById('cobrar-transferencia').classList.toggle('hidden', !esTransferencia);
    document.getElementById('cobrar-efectivo-campos').classList.toggle('hidden', esTransferencia);
    document.getElementById('cobrar-cambio-wrap').classList.toggle('hidden', esTransferencia);
    document.getElementById('cobrar-cambio-wrap').classList.toggle('flex', !esTransferencia);
    const input = document.getElementById('cobrar-recibido');
    const referencia = document.getElementById('cobrar-referencia');
    input.value = '';
    referencia.value = '';
    actualizarCobro();
    openModal('modal-cobrar');
    setTimeout(() => (esTransferencia ? referencia : input).focus(), 50);
  });

  const inputRecibido = document.getElementById('cobrar-recibido');
  inputRecibido.addEventListener('input', () => {
    // Solo dígitos y un punto decimal: el signo "-" y las letras no se pueden escribir.
    let v = inputRecibido.value.replace(/[^0-9.]/g, '');
    const partes = v.split('.');
    if (partes.length > 2) v = partes[0] + '.' + partes.slice(1).join('');
    inputRecibido.value = v;
    actualizarCobro();
  });
  inputRecibido.addEventListener('keydown', (e) => {
    if (e.key === '-' || e.key === '+' || e.key === 'e' || e.key === 'E') {
      e.preventDefault();
      mostrarAlertaCobro('No se permiten números negativos ni signos.');
    }
    if (e.key === 'Enter') {
      e.preventDefault();
      confirmarCobro();
    }
  });

  document.getElementById('cobrar-rapidos').addEventListener('click', (e) => {
    const btn = e.target.closest('[data-rapido]');
    if (!btn) return;
    inputRecibido.value = btn.dataset.rapido === 'exacto' ? salesState.total.toFixed(2) : btn.dataset.rapido;
    actualizarCobro();
    inputRecibido.focus();
  });

  document.getElementById('btn-confirmar-cobro').addEventListener('click', confirmarCobro);

  document.getElementById('cobrar-referencia').addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      confirmarCobro();
    }
  });

  // En el apartado, la referencia solo se pide si el anticipo es por transferencia.
  document.querySelectorAll('input[name="apartar_metodo_pago"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      const transferencia = document.querySelector('input[name="apartar_metodo_pago"]:checked')?.value === 'transferencia';
      document.getElementById('apartar-referencia-wrap').classList.toggle('hidden', !transferencia);
    });
  });

  document.getElementById('btn-apartar').addEventListener('click', () => {
    document.getElementById('apartar-cliente-nombre').value = '';
    document.getElementById('apartar-cliente-telefono').value = '';
    document.getElementById('apartar-anticipo').value = '';
    document.getElementById('apartar-fecha-limite').value = '';
    document.querySelector('input[name="apartar_metodo_pago"][value="efectivo"]').checked = true;
    document.getElementById('apartar-referencia').value = '';
    document.getElementById('apartar-referencia-wrap').classList.add('hidden');
    openModal('modal-apartar');
  });

  document.getElementById('btn-confirmar-apartar').addEventListener('click', async () => {
    const form = new FormData();
    form.set('action', 'apartar');
    form.set('cliente_nombre', document.getElementById('apartar-cliente-nombre').value);
    form.set('cliente_telefono', document.getElementById('apartar-cliente-telefono').value);
    form.set('anticipo', document.getElementById('apartar-anticipo').value);
    form.set('fecha_limite', document.getElementById('apartar-fecha-limite').value);
    form.set('metodo_pago', document.querySelector('input[name="apartar_metodo_pago"]:checked')?.value || 'efectivo');
    form.set('referencia', document.getElementById('apartar-referencia').value.trim());
    const data = await postForm('api/cart.php', form);
    if (!data.ok) {
      // El modal queda abierto para que el cajero corrija el dato.
      showError(data.message);
      return;
    }
    closeModal('modal-apartar');
    window.lastVentaId = null;
    renderCartData({ items: [], total: 0, total_lista: 0, anticipo_minimo: 0 });
    searchProducts();
    showSuccess('Apartado registrado correctamente.');
  });
});
