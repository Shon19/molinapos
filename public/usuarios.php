<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pdo = getDbConnection();
$user = currentUser();
$currentView = 'usuarios';

$usuarios = $pdo->query('SELECT id, username, nombre_completo, rol, activo FROM usuarios ORDER BY nombre_completo')->fetchAll();

$title = 'MolinaPOS - Usuarios';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen bg-slate-50 flex">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

  <main class="ml-64 flex-1 h-screen overflow-hidden flex flex-col">
    <div class="flex-1 flex flex-col h-full bg-white">
      <div class="p-6 border-b border-slate-200 flex justify-between items-center bg-slate-50">
        <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
          <i data-lucide="users" class="w-6 h-6 text-emerald-600"></i> Usuarios
        </h1>
        <button type="button" id="btn-new-user" class="px-4 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors flex items-center gap-2 shadow-sm">
          <i data-lucide="plus" class="w-5 h-5"></i> Nuevo Usuario
        </button>
      </div>

      <div class="flex-1 overflow-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 sticky top-0 border-b border-slate-200 z-10">
            <tr>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Usuario</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Nombre completo</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Rol</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Estado</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Acciones</th>
            </tr>
          </thead>
          <tbody id="usu-body" class="divide-y divide-slate-100">
            <?php foreach ($usuarios as $u): ?>
              <?php $esYo = (int)$u['id'] === (int)$user['id']; ?>
              <tr class="hover:bg-slate-50/80 transition-colors<?= $u['activo'] ? '' : ' fila-inactiva' ?>">
                <td class="py-4 px-6 font-mono text-sm text-slate-600"><?= h($u['username']) ?></td>
                <td class="py-4 px-6 font-medium text-slate-800"><?= h($u['nombre_completo']) ?></td>
                <td class="py-4 px-6">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800"><?= h(ucfirst($u['rol'])) ?></span>
                </td>
                <td class="py-4 px-6 text-sm <?= $u['activo'] ? 'text-emerald-600' : 'text-slate-400' ?>">
                  <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
                </td>
                <td class="py-4 px-6 acciones-celda">
                  <?php if ($esYo): ?>
                    <span class="etiqueta-tu" title="Por seguridad no puedes desactivar tu propia cuenta">(tu cuenta)</span>
                  <?php elseif ($u['activo']): ?>
                    <button type="button" class="btn-accion btn-accion-desactivar-texto" data-accion="desactivar"
                      data-id="<?= (int)$u['id'] ?>" data-username="<?= h($u['username']) ?>" title="Desactivar usuario">
                      <i data-lucide="user-x"></i> Desactivar
                    </button>
                  <?php else: ?>
                    <button type="button" class="btn-accion btn-accion-activar" data-accion="activar"
                      data-id="<?= (int)$u['id'] ?>" data-username="<?= h($u['username']) ?>" title="Activar usuario">
                      <i data-lucide="user-check"></i> Activar
                    </button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<div id="modal-new-user" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden">
    <form id="form-new-user">
      <div class="p-6 border-b border-slate-100">
        <h2 class="text-xl font-bold text-slate-800">Nuevo Usuario</h2>
      </div>
      <div class="p-6 space-y-4">
        <p id="new-user-error" class="hidden text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2"></p>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Nombre completo</label>
          <input type="text" name="nombre_completo" required maxlength="150" autocomplete="off" placeholder="Ej. María López Hernández" title="Solo letras y espacios" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Usuario</label>
          <input type="text" name="username" required maxlength="50" autocomplete="off" placeholder="Ej. marialopez" title="Solo letras" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña</label>
          <input type="password" name="password" required minlength="8" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Rol</label>
          <select name="rol" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white">
            <option value="auxiliar">Auxiliar</option>
            <option value="administrador">Administrador</option>
          </select>
        </div>
      </div>
      <div class="p-6 border-t border-slate-100 bg-slate-50 flex justify-end gap-3">
        <button type="button" onclick="closeModal('modal-new-user')" class="px-4 py-2 font-medium text-slate-500 hover:text-slate-700">Cancelar</button>
        <button type="submit" class="px-6 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700">Guardar</button>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../includes/partials/modal_success.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_error.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_confirm.php'; ?>

<script src="<?= asset('assets/js/common.js') ?>"></script>
<script src="<?= asset('assets/js/usuarios.js') ?>"></script>
</body>
</html>
