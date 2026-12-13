// Reglas del formulario de proveedor (el servidor también las revisa).
const REGLA_EMPRESA = /^[\p{L}0-9 .,&'-]+$/u;
const REGLA_CONTACTO = /^[\p{L}][\p{L} .'-]*$/u;
const REGLA_CORREO = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

function validarProveedor(form) {
  const empresa = form.empresa.value.trim().replace(/\s+/g, ' ');
  const contacto = form.nombre_contacto.value.trim().replace(/\s+/g, ' ');
  const telefono = form.telefono.value.trim();
  const correo = form.correo.value.trim();

  if (!empresa) return 'El nombre de la empresa es obligatorio.';
  if (!REGLA_EMPRESA.test(empresa) || !/\p{L}/u.test(empresa)) {
    return 'La empresa solo puede llevar letras, números, espacios y . , & - (y al menos una letra).';
  }
  if (empresa.length < 2) return 'La empresa debe tener al menos 2 caracteres.';
  if (contacto) {
    if (/\d/.test(contacto)) return 'El nombre de contacto no puede llevar números.';
    if (!REGLA_CONTACTO.test(contacto)) return 'El nombre de contacto solo puede llevar letras y espacios.';
    if (contacto.length < 3) return 'El nombre de contacto debe tener al menos 3 letras.';
  }
  if (telefono && !/^\d{10}$/.test(telefono)) return 'El teléfono debe tener exactamente 10 números.';
  if (correo && !REGLA_CORREO.test(correo)) return 'El correo electrónico no es válido (ejemplo: ventas@empresa.com).';
  return '';
}

function avisoProveedor(mensaje) {
  const errorBox = document.getElementById('new-provider-error');
  errorBox.textContent = mensaje;
  errorBox.classList.toggle('hidden', !mensaje);
}

/** Borra al teclear los caracteres no permitidos y muestra el aviso. */
function filtrarCampo(input, permitido, mensaje) {
  input.addEventListener('input', () => {
    const limpio = input.value.replace(permitido, '');
    if (limpio !== input.value) {
      input.value = limpio;
      avisoProveedor(mensaje);
    }
  });
}

document.addEventListener('DOMContentLoaded', () => {
  const formProveedor = document.getElementById('form-new-provider');

  filtrarCampo(formProveedor.nombre_contacto, /[^\p{L} .'-]/gu,
    'El nombre de contacto solo puede llevar letras y espacios (sin números ni símbolos).');
  filtrarCampo(formProveedor.telefono, /\D/g,
    'El teléfono solo puede llevar números (10 dígitos).');
  filtrarCampo(formProveedor.empresa, /[^\p{L}0-9 .,&'-]/gu,
    'La empresa solo puede llevar letras, números, espacios y . , & -');

  function prepararFormulario(editar) {
    formProveedor.reset();
    avisoProveedor('');
    document.getElementById('prov-id').value = '';
    document.getElementById('prov-titulo').textContent = editar ? 'Editar Proveedor' : 'Nuevo Proveedor';
  }

  document.getElementById('btn-new-provider').addEventListener('click', () => {
    prepararFormulario(false);
    openModal('modal-new-provider');
  });

  // Botones ✏️ / 🗑️ / Activar de cada fila (Paso 4).
  document.getElementById('prov-body').addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-accion]');
    if (!btn) return;
    const d = btn.dataset;

    if (d.accion === 'editar') {
      prepararFormulario(true);
      document.getElementById('prov-id').value = d.id;
      formProveedor.empresa.value = d.empresa || '';
      formProveedor.nombre_contacto.value = d.nombre_contacto || '';
      formProveedor.telefono.value = d.telefono || '';
      formProveedor.correo.value = d.correo || '';
      openModal('modal-new-provider');
      return;
    }

    if (d.accion === 'desactivar') {
      const n = Number(d.productos || 0);
      const extra = n > 0
        ? ` Tiene ${n} producto(s) activo(s): seguirán a la venta, pero ya no podrás elegir este proveedor para productos nuevos.`
        : '';
      const ok = await confirmar('¿Desactivar proveedor?',
        `"${d.empresa}" no se borra; solo deja de estar disponible.${extra}`, 'Sí, desactivar');
      if (!ok) return;
    }

    const data = await postDatos('api/proveedores_update.php', { id: d.id, accion: d.accion });
    if (!data.ok) {
      showError(data.message);
      return;
    }
    window.location.reload();
  });

  formProveedor.addEventListener('submit', async (e) => {
    e.preventDefault();
    const errorRegla = validarProveedor(e.target);
    if (errorRegla) {
      avisoProveedor(errorRegla);
      return;
    }

    const form = new FormData(e.target);
    const editando = document.getElementById('prov-id').value !== '';
    const data = await postForm(editando ? 'api/proveedores_update.php' : 'api/proveedores_create.php', form);
    if (!data.ok) {
      avisoProveedor(data.message);
      return;
    }

    window.location.reload();
  });
});
