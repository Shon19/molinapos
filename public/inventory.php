<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pdo = getDbConnection();
$user = currentUser();
$currentView = 'inventory';
$esAdmin = isAdmin();
asegurarColumnaActivoProveedores($pdo);
asegurarEsquemaV2($pdo);

$categorias = $pdo->query('SELECT id, nombre, tipo FROM categorias ORDER BY nombre')->fetchAll();
// Solo proveedores activos para dar de alta / cambiar proveedor.
$proveedores = $pdo->query('SELECT id, empresa FROM proveedores WHERE activo = 1 ORDER BY empresa')->fetchAll();
$inventario = $pdo->query(
    "SELECT p.id, p.codigo, p.nombre, p.stock, p.precio, p.activo, c.nombre AS categoria, pr.empresa AS proveedor
     FROM productos p
     JOIN categorias c ON c.id = p.categoria_id
     LEFT JOIN proveedores pr ON pr.id = p.proveedor_id
     WHERE p.activo = 1 ORDER BY p.nombre"
)->fetchAll();

$title = 'MolinaPOS - Inventario';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen bg-slate-50 flex">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

  <main class="ml-64 flex-1 h-screen overflow-hidden flex flex-col">
    <div class="flex-1 flex flex-col h-full bg-white">
      <div class="p-6 border-b border-slate-200 flex justify-between items-center bg-slate-50">
        <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
          <i data-lucide="package" class="w-6 h-6 text-emerald-600"></i> Inventario
        </h1>
        <button type="button" id="btn-new-product" class="px-4 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors flex items-center gap-2 shadow-sm">
          <i data-lucide="plus" class="w-5 h-5"></i> Nuevo Producto
        </button>
      </div>

      <div class="p-6 border-b border-slate-200 flex gap-4">
        <div class="relative flex-1 max-w-md">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i data-lucide="search" class="w-5 h-5 text-slate-400"></i>
          </div>
          <input
            type="text"
            id="inv-search"
            class="block w-full pl-10 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all"
            placeholder="Buscar por código o nombre..."
          />
        </div>
        <select id="inv-categoria" class="px-4 py-2 border border-slate-300 rounded-lg bg-white outline-none focus:ring-2 focus:ring-emerald-500 text-slate-700 font-medium">
          <option value="">Todas las categorías</option>
          <?php foreach ($categorias as $c): ?>
            <option value="<?= h($c['nombre']) ?>"><?= h($c['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($esAdmin): ?>
          <label class="chk-inactivos" title="Muestra los productos desactivados para poder activarlos de nuevo">
            <input type="checkbox" id="inv-inactivos"> Ver desactivados
          </label>
        <?php endif; ?>
      </div>

      <div class="flex-1 overflow-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 sticky top-0 border-b border-slate-200 z-10">
            <tr>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Código</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Nombre</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Categoría</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Proveedor</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Existencias</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Precio Venta</th>
              <?php if ($esAdmin): ?>
                <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Acciones</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody id="inv-body" class="divide-y divide-slate-100" data-admin="<?= $esAdmin ? '1' : '0' ?>">
            <?php foreach ($inventario as $item): ?>
              <?php include __DIR__ . '/../includes/partials/inventory_row.php'; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p id="inv-empty" class="text-slate-400 text-center py-10 hidden">Sin resultados.</p>
      </div>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/partials/modal_new_product.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_success.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_error.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_confirm.php'; ?>

<script src="<?= asset('assets/js/common.js') ?>"></script>
<script src="<?= asset('assets/js/inventory.js') ?>"></script>
</body>
</html>
