<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pdo = getDbConnection();
$user = currentUser();
$currentView = 'proveedores';
$esAdmin = isAdmin();
asegurarColumnaActivoProveedores($pdo);

// Activos primero; los desactivados se ven en gris con el botón "Activar".
$proveedores = $pdo->query(
    'SELECT pr.id, pr.empresa, pr.nombre_contacto, pr.telefono, pr.correo, pr.activo,
            (SELECT COUNT(*) FROM productos p WHERE p.proveedor_id = pr.id AND p.activo = 1) AS productos_activos
     FROM proveedores pr ORDER BY pr.activo DESC, pr.empresa'
)->fetchAll();

$title = 'MolinaPOS - Proveedores';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen bg-slate-50 flex">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

  <main class="ml-64 flex-1 h-screen overflow-hidden flex flex-col">
    <div class="flex-1 flex flex-col h-full bg-white">
      <div class="p-6 border-b border-slate-200 flex justify-between items-center bg-slate-50">
        <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
          <i data-lucide="truck" class="w-6 h-6 text-emerald-600"></i> Proveedores
        </h1>
        <button type="button" id="btn-new-provider" class="px-4 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors flex items-center gap-2 shadow-sm">
          <i data-lucide="plus" class="w-5 h-5"></i> Nuevo Proveedor
        </button>
      </div>

      <div class="flex-1 overflow-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 sticky top-0 border-b border-slate-200 z-10">
            <tr>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Empresa</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Contacto</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Teléfono</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Correo</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Estado</th>
              <?php if ($esAdmin): ?>
                <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Acciones</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody id="prov-body" class="divide-y divide-slate-100">
            <?php if (!$proveedores): ?>
              <tr><td colspan="<?= $esAdmin ? 6 : 5 ?>" class="text-center text-slate-400 py-10">No hay proveedores registrados.</td></tr>
            <?php endif; ?>
            <?php foreach ($proveedores as $p): ?>
              <?php $activo = (int)$p['activo'] === 1; ?>
              <tr class="hover:bg-slate-50/80 transition-colors<?= $activo ? '' : ' fila-inactiva' ?>">
                <td class="py-4 px-6 font-medium text-slate-800"><?= h($p['empresa']) ?></td>
                <td class="py-4 px-6 text-slate-600"><?= h($p['nombre_contacto'] ?? '—') ?></td>
                <td class="py-4 px-6 text-slate-600"><?= h($p['telefono'] ?? '—') ?></td>
                <td class="py-4 px-6 text-slate-600"><?= h($p['correo'] ?? '—') ?></td>
                <td class="py-4 px-6 text-sm <?= $activo ? 'text-emerald-600' : 'text-slate-400' ?>"><?= $activo ? 'Activo' : 'Inactivo' ?></td>
                <?php if ($esAdmin): ?>
                  <td class="py-4 px-6 acciones-celda">
                    <?php if ($activo): ?>
                      <button type="button" class="btn-accion btn-accion-editar" data-accion="editar" title="Editar proveedor" aria-label="Editar proveedor"
                        data-id="<?= (int)$p['id'] ?>" data-empresa="<?= h($p['empresa']) ?>" data-nombre_contacto="<?= h($p['nombre_contacto']) ?>"
                        data-telefono="<?= h($p['telefono']) ?>" data-correo="<?= h($p['correo']) ?>">
                        <i data-lucide="pencil"></i>
                      </button>
                      <button type="button" class="btn-accion btn-accion-borrar" data-accion="desactivar" title="Desactivar proveedor" aria-label="Desactivar proveedor"
                        data-id="<?= (int)$p['id'] ?>" data-empresa="<?= h($p['empresa']) ?>" data-productos="<?= (int)$p['productos_activos'] ?>">
                        <i data-lucide="trash-2"></i>
                      </button>
                    <?php else: ?>
                      <button type="button" class="btn-accion btn-accion-activar" data-accion="activar" title="Activar proveedor"
                        data-id="<?= (int)$p['id'] ?>" data-empresa="<?= h($p['empresa']) ?>">
                        <i data-lucide="rotate-ccw"></i> Activar
                      </button>
                    <?php endif; ?>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<div id="modal-new-provider" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden">
    <form id="form-new-provider">
      <!-- Vacío = alta nueva; con id = edición (Paso 4). -->
      <input type="hidden" name="id" id="prov-id" value="">
      <input type="hidden" name="accion" value="guardar">
      <div class="p-6 border-b border-slate-100">
        <h2 id="prov-titulo" class="text-xl font-bold text-slate-800">Nuevo Proveedor</h2>
      </div>
      <div class="p-6 space-y-4">
        <p id="new-provider-error" class="hidden text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2"></p>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Empresa</label>
          <input type="text" name="empresa" required maxlength="100" autocomplete="off" placeholder="Ej. Papelería del Centro" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Nombre de contacto</label>
          <input type="text" name="nombre_contacto" maxlength="100" autocomplete="off" placeholder="Ej. Juan Pérez" title="Solo letras y espacios" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Teléfono</label>
          <input type="text" name="telefono" maxlength="10" inputmode="numeric" autocomplete="off" placeholder="10 dígitos, ej. 2331234567" title="Solo números (10 dígitos)" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Correo electrónico</label>
          <input type="email" name="correo" maxlength="100" autocomplete="off" placeholder="ventas@empresa.com" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
        </div>
      </div>
      <div class="p-6 border-t border-slate-100 bg-slate-50 flex justify-end gap-3">
        <button type="button" onclick="closeModal('modal-new-provider')" class="px-4 py-2 font-medium text-slate-500 hover:text-slate-700">Cancelar</button>
        <button type="submit" class="px-6 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700">Guardar</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/partials/modal_success.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_error.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_confirm.php'; ?>

<script src="<?= asset('assets/js/common.js') ?>"></script>
<script src="<?= asset('assets/js/proveedores.js') ?>"></script>
</body>
</html>
