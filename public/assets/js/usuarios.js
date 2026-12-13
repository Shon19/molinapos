// Reglas del formulario de usuario (el servidor también las revisa).
const REGLA_NOMBRE = /^[\p{L}][\p{L} .'-]*$/u;
const REGLA_USUARIO = /^[A-Za-z]{3,50}$/;

function validarNuevoUsuario(form) {
  const nombre = form.nombre_completo.value.trim().replace(/\s+/g, ' ');
  const usuario = form.username.value.trim();
  if (!nombre) return 'El nombre completo es obligatorio.';
  if (/\d/.test(nombre)) return 'El nombre no puede llevar números.';
  if (!REGLA_NOMBRE.test(nombre)) return 'El nombre solo puede llevar letras y espacios (sin números ni símbolos).';
  if (nombre.length < 3) return 'El nombre debe tener al menos 3 letras.';
  if (!REGLA_USUARIO.test(usuario)) {
    return 'El usuario solo puede llevar letras (de 3 a 50, sin números, espacios, acentos ni símbolos).';
  }
  if (form.password.value.length < 8) return 'La contraseña debe tener al menos 8 caracteres.';
  return '';
}

document.addEventListener('DOMContentLoaded', () => {
  const formUsuario = document.getElementById('form-new-user');
  const errorUsuario = document.getElementById('new-user-error');

  // En el usuario solo se pueden escribir letras.
  formUsuario.username.addEventListener('input', (e) => {
    const limpio = e.target.value.replace(/[^A-Za-z]/g, '');
    if (limpio !== e.target.value) {
      e.target.value = limpio;
      errorUsuario.textContent = 'El usuario solo puede llevar letras (sin números, espacios, acentos ni símbolos).';
      errorUsuario.classList.remove('hidden');
    }
  });

  // En el nombre no se pueden escribir números ni símbolos.
  formUsuario.nombre_completo.addEventListener('input', (e) => {
    const limpio = e.target.value.replace(/[^\p{L} .'-]/gu, '');
    if (limpio !== e.target.value) {
      e.target.value = limpio;
      errorUsuario.textContent = 'El nombre solo puede llevar letras y espacios (sin números ni símbolos).';
      errorUsuario.classList.remove('hidden');
    }
  });

  // Activar / desactivar (Paso 5). El servidor impide desactivar la cuenta propia.
  document.getElementById('usu-body').addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-accion]');
    if (!btn) return;
    const { accion, id, username } = btn.dataset;
    if (accion === 'desactivar') {
      const ok = await confirmar('¿Desactivar usuario?',
        `"${username}" ya no podrá iniciar sesión. No se borra: sus ventas y movimientos se conservan.`,
        'Sí, desactivar');
      if (!ok) return;
    }
    const data = await postDatos('api/usuarios_update.php', { id, accion });
    if (!data.ok) {
      showError(data.message);
      return;
    }
    window.location.reload();
  });

  document.getElementById('btn-new-user').addEventListener('click', () => {
    document.getElementById('form-new-user').reset();
    document.getElementById('new-user-error').classList.add('hidden');
    openModal('modal-new-user');
  });

  document.getElementById('form-new-user').addEventListener('submit', async (e) => {
    e.preventDefault();
    const errorRegla = validarNuevoUsuario(e.target);
    if (errorRegla) {
      errorUsuario.textContent = errorRegla;
      errorUsuario.classList.remove('hidden');
      return;
    }
    const form = new FormData(e.target);
    const data = await postForm('api/usuarios_create.php', form);

    const errorBox = document.getElementById('new-user-error');
    if (!data.ok) {
      errorBox.textContent = data.message;
      errorBox.classList.remove('hidden');
      return;
    }

    closeModal('modal-new-user');
    showSuccess('Usuario creado correctamente.');
    setTimeout(() => window.location.reload(), 1200);
  });
});
