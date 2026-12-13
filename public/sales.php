<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pdo = getDbConnection();
asegurarEsquemaV2($pdo);
$user = currentUser();
$currentView = 'sales';

$categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
$productosIniciales = $pdo->query(
    "SELECT p.id, p.codigo, p.nombre, p.stock, p.precio, c.nombre AS categoria
     FROM productos p JOIN categorias c ON c.id = p.categoria_id
     WHERE p.activo = 1 ORDER BY p.nombre LIMIT 60"
)->fetchAll();

$title = 'MolinaPOS - Ventas';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen bg-slate-50 flex">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

  <main class="ml-64 flex-1 h-screen overflow-hidden flex flex-col">
    <div class="flex-1 flex h-full">
      <!-- Lado Izquierdo (Búsqueda) -->
      <div class="w-1/2 lg:w-3/5 bg-white border-r border-slate-200 flex flex-col">
        <div class="p-6 border-b border-slate-100">
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
              <i data-lucide="search" class="w-6 h-6 text-slate-400"></i>
            </div>
            <input
              type="text"
              id="search-input"
              class="block w-full pl-12 pr-4 py-4 text-lg border-2 border-slate-200 rounded-xl focus:ring-0 focus:border-emerald-500 outline-none transition-all bg-slate-50 focus:bg-white"
              placeholder="Escanear código o buscar por nombre..."
              autofocus
            />
          </div>
          <div class="flex gap-2 mt-4 overflow-x-auto pb-2" id="category-filters">
            <button type="button" data-categoria="" class="category-btn px-4 py-2 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg font-medium whitespace-nowrap transition-colors">
              Todas
            </button>
            <?php foreach ($categorias as $c): ?>
              <button type="button" data-categoria="<?= h($c['nombre']) ?>" class="category-btn px-4 py-2 bg-slate-100 text-slate-700 rounded-lg font-medium hover:bg-slate-200 whitespace-nowrap transition-colors">
                <?= h($c['nombre']) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="flex-1 overflow-y-auto p-6 bg-slate-50/50">
          <div id="product-grid" class="grid grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($productosIniciales as $p): ?>
              <div class="product-card bg-white p-4 rounded-xl border border-slate-200 hover:border-emerald-500 hover:shadow-md transition-all cursor-pointer group" data-id="<?= (int)$p['id'] ?>">
                <div class="w-full h-24 bg-slate-100 rounded-lg mb-3 flex items-center justify-center">
                  <i data-lucide="package" class="w-8 h-8 text-slate-300 group-hover:text-emerald-400 transition-colors"></i>
                </div>
                <p class="font-medium text-slate-800 line-clamp-2 text-sm"><?= h($p['nombre']) ?></p>
                <p class="text-emerald-600 font-bold mt-1"><?= money((float)$p['precio']) ?></p>
                <p class="text-xs text-slate-400 mt-1"><?= (int)$p['stock'] ?> en existencia</p>
              </div>
            <?php endforeach; ?>
          </div>
          <p id="no-results" class="text-slate-400 text-center py-10 hidden">Sin resultados.</p>
        </div>
      </div>

      <!-- Lado Derecho (Ticket de Compra) -->
      <div class="flex-1 bg-slate-50 flex flex-col">
        <div class="p-6 border-b border-slate-200 bg-white">
          <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
            <i data-lucide="shopping-cart" class="w-5 h-5"></i> Ticket de Compra
          </h2>
        </div>

        <div class="flex-1 overflow-y-auto p-4">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-slate-200 text-sm text-slate-500">
                <th class="pb-3 font-medium px-2">Cant.</th>
                <th class="pb-3 font-medium px-2">Producto</th>
                <th class="pb-3 font-medium px-2">Precio</th>
                <th class="pb-3 font-medium px-2" <?php if (!isAdmin()): ?>title="Máximo <?= (int)MAX_DESCUENTO_AUXILIAR_PCT ?>% por línea"<?php endif; ?>>Desc.<?= isAdmin() ? '' : ' (máx. ' . (int)MAX_DESCUENTO_AUXILIAR_PCT . '%)' ?></th>
                <th class="pb-3 font-medium px-2">Subtotal</th>
                <th class="pb-3 font-medium px-2 text-center"></th>
              </tr>
            </thead>
            <tbody id="cart-body"></tbody>
          </table>
          <p id="cart-empty" class="text-slate-400 text-center py-10">El carrito está vacío.</p>
        </div>

        <div class="bg-white border-t border-slate-200 p-6 shadow-[0_-10px_20px_-15px_rgba(0,0,0,0.1)]">
          <div class="flex items-center gap-4 mb-4">
            <span class="text-sm font-medium text-slate-600">Método de pago:</span>
            <label class="flex items-center gap-1.5 text-sm text-slate-700">
              <input type="radio" name="metodo_pago" value="efectivo" checked> Efectivo
            </label>
            <label class="flex items-center gap-1.5 text-sm text-slate-700">
              <input type="radio" name="metodo_pago" value="transferencia"> Transferencia
            </label>
          </div>
          <div class="flex justify-between items-end mb-6">
            <span class="text-slate-500 font-medium">TOTAL A PAGAR:</span>
            <span class="text-5xl font-bold text-slate-900 tracking-tighter" id="cart-total">$0.00</span>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <button type="button" id="btn-apartar" class="py-4 px-4 bg-slate-100 text-slate-700 font-semibold rounded-xl hover:bg-slate-200 transition-colors">
              Apartar
            </button>
            <button type="button" id="btn-cobrar" class="py-4 px-4 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xl rounded-xl shadow-lg shadow-emerald-500/30 flex items-center justify-center gap-2 transition-all transform hover:scale-[1.02] active:scale-[0.98]">
              <i data-lucide="dollar-sign" class="w-6 h-6"></i> Cobrar
            </button>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/partials/modal_cobrar.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_apartar.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_success.php'; ?>
<?php include __DIR__ . '/../includes/partials/modal_error.php'; ?>

<script src="<?= asset('assets/js/common.js') ?>"></script>
<script src="<?= asset('assets/js/sales.js') ?>"></script>
</body>
</html>
