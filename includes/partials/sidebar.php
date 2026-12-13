<?php
/** @var string $currentView */
/** @var array $user */

function navClasses(string $view, string $current): string
{
    return $view === $current
        ? 'bg-emerald-600 text-white'
        : 'hover:bg-slate-800 hover:text-white';
}
?>
<aside class="w-64 bg-slate-900 text-slate-300 flex flex-col h-screen fixed left-0 top-0 overflow-y-auto">
  <div class="p-6 text-white border-b border-slate-800">
    <h1 class="text-2xl font-bold tracking-tight text-white mb-1">MolinaPOS</h1>
    <p class="text-sm text-slate-400 flex items-center gap-2">
      <i data-lucide="user" class="w-3.5 h-3.5"></i>
      <?= h($user['nombre_completo']) ?> - <?= h(ucfirst($user['rol'])) ?>
    </p>
  </div>
  <nav class="flex-1 px-4 py-6 space-y-2">
    <a href="sales.php" class="w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors <?= navClasses('sales', $currentView) ?>">
      <i data-lucide="shopping-cart" class="w-5 h-5"></i> <span class="font-medium">Nueva Venta</span>
    </a>
    <a href="inventory.php" class="w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors <?= navClasses('inventory', $currentView) ?>">
      <i data-lucide="package" class="w-5 h-5"></i> <span class="font-medium">Inventario</span>
    </a>
    <a href="proveedores.php" class="w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors <?= navClasses('proveedores', $currentView) ?>">
      <i data-lucide="truck" class="w-5 h-5"></i> <span class="font-medium">Proveedores</span>
    </a>
    <a href="apartados.php" class="w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors <?= navClasses('apartados', $currentView) ?>">
      <i data-lucide="clock" class="w-5 h-5"></i> <span class="font-medium">Apartados</span>
    </a>
    <a href="corte_caja.php" class="w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors <?= navClasses('corte_caja', $currentView) ?>">
      <i data-lucide="dollar-sign" class="w-5 h-5"></i> <span class="font-medium">Corte de Caja</span>
    </a>
    <a href="reportes.php" class="w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors <?= navClasses('reportes', $currentView) ?>">
      <i data-lucide="bar-chart-3" class="w-5 h-5"></i> <span class="font-medium">Reportes</span>
    </a>
    <?php if (isAdmin()): ?>
      <a href="usuarios.php" class="w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors <?= navClasses('usuarios', $currentView) ?>">
        <i data-lucide="users" class="w-5 h-5"></i> <span class="font-medium">Usuarios</span>
      </a>
    <?php endif; ?>
  </nav>
  <div class="p-4 border-t border-slate-800">
    <a href="logout.php?_csrf=<?= h(csrfToken()) ?>" class="w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors hover:bg-red-500/10 text-red-400 hover:text-red-300">
      <i data-lucide="log-out" class="w-5 h-5"></i> <span class="font-medium">Cerrar Sesión</span>
    </a>
  </div>
</aside>
