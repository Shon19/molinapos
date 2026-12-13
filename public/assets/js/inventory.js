// ---------------------------------------------------------------------------
// Reglas del formulario de producto (Paso 6). El servidor también las revisa
// en includes/validaciones.php.
// ---------------------------------------------------------------------------
const REGLA_CODIGO = /^[A-Za-z0-9]+$/;
const REGLA_DECIMAL = /^\d{1,8}(\.\d{1,2})?$/;

// Código que tenía el producto al abrir la edición (los códigos viejos con
// guion se aceptan mientras no se cambien).
let codigoOriginal = null;

function validarProducto(form) {
  const codigo = form.codigo.value.trim();
  const nombre = form.nombre.value.trim();
  const compra = form.precio_compra.value.trim();
  const venta = form.precio.value.trim();
  const stock = form.stock.value.trim();

  if (!codigo) return 'El código es obligatorio.';
  if (!REGLA_CODIGO.test(codigo) && codigo !== codigoOriginal) {
    return 'El código solo puede llevar números y letras (sin espacios, guiones ni acentos).';
  }
  if (!nombre) return 'El nombre del artículo es obligatorio.';
  if (!form.categoria_id.value) return 'Selecciona una categoría.';
  if (!form.proveedor_id.value) return 'Selecciona un proveedor.';

  if (compra.startsWith('-')) return 'El precio de compra no puede ser negativo.';
  if (compra && !REGLA_DECIMAL.test(compra)) return 'El precio de compra no es un número válido (máximo 2 decimales).';
  if (!venta) return 'El precio de venta es obligatorio.';
  if (venta.startsWith('-')) return 'El precio de venta no puede ser negativo.';
  if (!REGLA_DECIMAL.test(venta)) return 'El precio de venta no es un número válido (máximo 2 decimales).';
  if (compra && Number(venta) < Number(compra)) {
    return 'El precio de venta debe ser mayor o igual al precio de compra.';
  }

  if (!stock) return 'Las existencias son obligatorias.';
  if (stock.startsWith('-')) return 'Las existencias no pueden ser negativas.';
  if (!/^\d{1,7}$/.test(stock)) return 'Las existencias deben ser un número entero (sin decimales).';
  return '';
}

function avisoProducto(mensaje) {
  const box = document.getElementById('new-product-error');
  box.textContent = mensaje;
  box.classList.toggle('hidden', !mensaje);
  if (mensaje) box.scrollIntoView({ block: 'nearest' });
}

// ---------------------------------------------------------------------------
// Tabla
// ---------------------------------------------------------------------------
function esAdmin() {
  return document.getElementById('inv-body').dataset.admin === '1';
}

function verInactivos() {
  return document.getElementById('inv-inactivos')?.checked || false;
}

function celdaAcciones(p) {
  if (!esAdmin()) return '';
  if (Number(p.activo) === 0) {
    return `<td class="py-4 px-6 acciones-celda">
      <button type="button" class="btn-accion btn-accion-activar" data-accion="activar" data-id="${p.id}" data-nombre="${escapeHtml(p.nombre)}" title="Activar producto">
        <i data-lucide="rotate-ccw"></i> Activar
      </button>
    </td>`;
  }
  return `<td class="py-4 px-6 acciones-celda">
    <button type="button" class="btn-accion btn-accion-editar" data-accion="editar" data-id="${p.id}" title="Editar producto" aria-label="Editar producto">
      <i data-lucide="pencil"></i>
    </button>
    <button type="button" class="btn-accion btn-accion-borrar" data-accion="desactivar" data-id="${p.id}" data-nombre="${escapeHtml(p.nombre)}" title="Desactivar producto" aria-label="Desactivar producto">
      <i data-lucide="trash-2"></i>
    </button>
  </td>`;
}

function renderInventoryRows(productos) {
  const body = document.getElementById('inv-body');
  const empty = document.getElementById('inv-empty');
  body.innerHTML = '';

  if (!productos.length) {
    empty.textContent = verInactivos() ? 'No hay productos desactivados.' : 'Sin resultados.';
    empty.classList.remove('hidden');
    return;
  }
  empty.classList.add('hidden');

  for (const p of productos) {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-slate-50/80 transition-colors' + (Number(p.activo) === 0 ? ' fila-inactiva' : '');
    tr.dataset.id = p.id;

    const stockCell =
      p.stock < stockBajo()
        ? `<span class="text-red-600 bg-red-50 px-2.5 py-1 rounded-lg inline-flex items-center justify-end gap-1 w-fit ml-auto">
             <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> ${p.stock}
           </span>`
        : `<span class="text-slate-800">${p.stock}</span>`;

    tr.innerHTML = `
      <td class="py-4 px-6 text-slate-500 font-mono text-sm">${escapeHtml(p.codigo)}</td>
      <td class="py-4 px-6 font-medium text-slate-800">${escapeHtml(p.nombre)}</td>
      <td class="py-4 px-6">
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">${escapeHtml(p.categoria)}</span>
      </td>
      <td class="py-4 px-6 text-slate-600 text-sm">${escapeHtml(p.proveedor || '—')}</td>
      <td class="py-4 px-6 text-right font-medium">${stockCell}</td>
      <td class="py-4 px-6 text-right font-medium text-slate-800">${money(p.precio)}</td>
      ${celdaAcciones(p)}
    `;
    body.appendChild(tr);
  }
  refreshIcons();
}

async function searchInventory() {
  const q = document.getElementById('inv-search').value.trim();
  const categoria = document.getElementById('inv-categoria').value;

  const params = new URLSearchParams();
  if (q) params.set('q', q);
  if (categoria) params.set('categoria', categoria);
  if (verInactivos()) params.set('estado', 'inactivos');

  const data = await getJson('api/products_search.php?' + params.toString());
  if (data.ok) renderInventoryRows(data.productos);
  else showError(data.message);
}

// ---------------------------------------------------------------------------
// Campos según categoría
// ---------------------------------------------------------------------------
function toggleCategorySpecificFields() {
  const select = document.getElementById('np-categoria');
  const tipo = select.options[select.selectedIndex]?.dataset.tipo || '';
  document.getElementById('np-campo-papeleria').classList.toggle('hidden', tipo !== 'papeleria');
  document.getElementById('np-campo-electronica').classList.toggle('hidden', tipo !== 'electronica');
  document.getElementById('np-campo-perfumeria').classList.toggle('hidden', tipo !== 'perfumeria');
  document.getElementById('np-campo-joyeria').classList.toggle('hidden', tipo !== 'joyeria');
  toggleQuilataje();
}

// El quilataje solo tiene sentido para joyería de oro.
function toggleQuilataje() {
  const esOro = document.getElementById('np-joya-material').value === 'oro';
  const quilataje = document.getElementById('np-quilataje');
  quilataje.disabled = !esOro;
  quilataje.classList.toggle('bg-slate-100', !esOro);
  if (!esOro) quilataje.value = '';
}

// ---------------------------------------------------------------------------
// Alta / edición con el mismo formulario
// ---------------------------------------------------------------------------
function quitarProveedorTemporal() {
  document.querySelectorAll('#np-proveedor option[data-temporal]').forEach((o) => o.remove());
}

function prepararFormulario(modo) {
  const form = document.getElementById('form-new-product');
  form.reset();
  quitarProveedorTemporal();
  avisoProducto('');
  const editar = modo === 'editar';
  document.getElementById('np-titulo').textContent = editar ? 'Editar Producto' : 'Agregar Nuevo Producto';
  document.getElementById('np-guardar-texto').textContent = editar ? 'Guardar Cambios' : 'Guardar Producto';
  document.getElementById('np-stock-label').textContent = editar ? 'Existencias' : 'Stock Inicial';
  if (!editar) {
    document.getElementById('np-id').value = '';
    codigoOriginal = null;
  }
  return form;
}

async function abrirEdicion(id) {
  const data = await getJson('api/inventory_update.php?id=' + encodeURIComponent(id));
  if (!data.ok) {
    showError(data.message);
    return;
  }
  const p = data.producto;
  const d = data.detalle || {};
  const form = prepararFormulario('editar');

  document.getElementById('np-id').value = p.id;
  codigoOriginal = p.codigo;
  form.codigo.value = p.codigo;
  form.nombre.value = p.nombre;
  form.categoria_id.value = p.categoria_id;

  // Si su proveedor actual está desactivado no aparece en la lista: se agrega
  // solo para esta edición, marcado como (desactivado).
  const selProv = document.getElementById('np-proveedor');
  if (p.proveedor_id && !selProv.querySelector(`option[value="${p.proveedor_id}"]`)) {
    const opt = document.createElement('option');
    opt.value = p.proveedor_id;
    opt.textContent = (p.proveedor || 'Proveedor') + ' (desactivado)';
    opt.dataset.temporal = '1';
    selProv.appendChild(opt);
  }
  selProv.value = p.proveedor_id || '';

  form.precio_compra.value = p.precio_compra ?? '';
  form.precio.value = p.precio;
  form.stock.value = p.stock;

  toggleCategorySpecificFields();

  // Datos propios de la categoría
  const set = (name, val) => { if (form[name] && val !== null && val !== undefined) form[name].value = val; };
  if (p.categoria_tipo === 'papeleria') set('material', d.material);
  if (p.categoria_tipo === 'electronica') {
    set('modelo', d.modelo); set('numero_serie', d.numero_serie); set('garantia_meses', d.garantia_meses);
  }
  if (p.categoria_tipo === 'perfumeria') {
    set('perf_marca', d.marca); set('contenido_ml', d.contenido_ml);
    set('concentracion', d.concentracion); set('genero', d.genero);
  }
  if (p.categoria_tipo === 'joyeria') {
    set('joya_material', d.material);
    toggleQuilataje();
    set('quilataje', d.quilataje); set('peso_gramos', d.peso_gramos); set('talla', d.talla);
  }

  openModal('modal-new-product');
}

async function cambiarEstadoProducto(id, nombre, accion) {
  if (accion === 'desactivar') {
    const ok = await confirmar(
      '¿Desactivar producto?',
      `"${nombre}" ya no aparecerá en Inventario ni en Ventas. No se borra: su historial de ventas se conserva y puedes activarlo de nuevo en "Ver desactivados".`,
      'Sí, desactivar'
    );
    if (!ok) return;
  }
  const data = await postDatos('api/inventory_update.php', { id, accion });
  if (!data.ok) {
    showError(data.message);
    return;
  }
  searchInventory();
  showSuccess(accion === 'desactivar' ? 'Producto desactivado.' : 'Producto activado de nuevo.');
}

document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('form-new-product');

  document.getElementById('inv-search').addEventListener('input', debounce(searchInventory, 300));
  document.getElementById('inv-categoria').addEventListener('change', searchInventory);
  document.getElementById('inv-inactivos')?.addEventListener('change', searchInventory);
  document.getElementById('np-categoria').addEventListener('change', toggleCategorySpecificFields);
  document.getElementById('np-joya-material').addEventListener('change', toggleQuilataje);

  // En el código solo se pueden escribir letras y números.
  form.codigo.addEventListener('input', (e) => {
    if (e.target.value === codigoOriginal) return;
    const limpio = e.target.value.replace(/[^A-Za-z0-9]/g, '');
    if (limpio !== e.target.value) {
      e.target.value = limpio;
      avisoProducto('El código solo puede llevar números y letras (sin espacios, guiones ni acentos).');
    }
  });
  // Precio y stock: no se permite escribir el signo menos.
  for (const name of ['precio_compra', 'precio', 'stock']) {
    form[name].addEventListener('keydown', (e) => {
      if (e.key === '-' || e.key === 'e' || e.key === 'E' || e.key === '+') {
        e.preventDefault();
        avisoProducto(name === 'stock'
          ? 'Las existencias solo aceptan números enteros, sin signo negativo.'
          : 'El precio solo acepta números, sin signo negativo.');
      }
    });
  }

  document.getElementById('btn-new-product').addEventListener('click', () => {
    prepararFormulario('nuevo');
    toggleCategorySpecificFields();
    openModal('modal-new-product');
  });

  // Botones ✏️ / 🗑️ / Activar de cada fila (delegación: también sirve para filas nuevas).
  document.getElementById('inv-body').addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-accion]');
    if (!btn) return;
    const { accion, id, nombre } = btn.dataset;
    if (accion === 'editar') abrirEdicion(id);
    else cambiarEstadoProducto(id, nombre, accion);
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const errorRegla = validarProducto(e.target);
    if (errorRegla) {
      avisoProducto(errorRegla);
      return;
    }

    const editando = document.getElementById('np-id').value !== '';
    const url = editando ? 'api/inventory_update.php' : 'api/inventory_create.php';
    const data = await postForm(url, new FormData(e.target));
    if (!data.ok) {
      avisoProducto(data.message);
      return;
    }

    closeModal('modal-new-product');
    searchInventory();
    showSuccess(editando ? 'Cambios guardados correctamente.' : 'Producto agregado correctamente.');
  });
});
