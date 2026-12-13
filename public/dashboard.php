<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pdo = getDbConnection();
asegurarEsquemaV2($pdo);
$user = currentUser();
$currentView = 'dashboard';

// "Hoy" según APP_TIMEZONE (PHP y MySQL usan la misma zona, ver db.php).
$hoy = date('Y-m-d');
$manana = diaSiguiente($hoy);

// Ventas directas cobradas hoy.
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(total), 0) AS total, COUNT(*) AS n
     FROM ventas WHERE estado = 'cobrada' AND fecha >= ? AND fecha < ?"
);
$stmt->execute([$hoy, $manana]);
$resumenHoy = $stmt->fetch();

// Dinero de apartados que entró o salió hoy (anticipos, liquidaciones y
// devoluciones). Se suma igual que en el corte de caja para que ambos cuadren.
$stmt = $pdo->prepare(
    'SELECT COALESCE(SUM(monto), 0) AS total, COUNT(*) AS n
     FROM apartado_pagos WHERE fecha >= ? AND fecha < ?'
);
$stmt->execute([$hoy, $manana]);
$apartadosHoy = $stmt->fetch();

$ventasDirectasHoy = (float)$resumenHoy['total'];
$dineroApartadosHoy = (float)$apartadosHoy['total'];
$ventasHoy = $ventasDirectasHoy + $dineroApartadosHoy;
$transaccionesHoy = (int)$resumenHoy['n'] + (int)$apartadosHoy['n'];

$stmt = $pdo->prepare('SELECT COUNT(*) FROM productos WHERE activo = 1 AND stock < ?');
$stmt->execute([STOCK_BAJO]);
$bajoStock = (int)$stmt->fetchColumn();

// Apartados pendientes vencidos o por vencer (dentro de DIAS_AVISO_APARTADO días).
$limiteAviso = date('Y-m-d', strtotime($hoy . ' +' . DIAS_AVISO_APARTADO . ' days'));
$stmt = $pdo->prepare(
    "SELECT id, cliente_nombre, cliente_telefono, saldo_pendiente, fecha_limite
     FROM apartados
     WHERE estado = 'pendiente' AND fecha_limite <= ?
     ORDER BY fecha_limite ASC"
);
$stmt->execute([$limiteAviso]);
$apartadosAviso = $stmt->fetchAll();

$title = 'MolinaPOS - Dashboard';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen bg-slate-50 flex">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

  <main class="ml-64 flex-1 h-screen overflow-hidden flex flex-col">
    <div class="flex-1 overflow-y-auto p-8">
      <h1 class="text-3xl font-bold text-slate-800 mb-8">Resumen de Hoy</h1>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
          <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center">
            <i data-lucide="dollar-sign" class="w-6 h-6"></i>
          </div>
          <div>
            <p class="text-sm text-slate-500 font-medium">Ventas de hoy</p>
            <p class="text-2xl font-bold text-slate-800"><?= money($ventasHoy) ?></p>
            <p class="text-xs text-slate-400 mt-1">Ventas <?= money($ventasDirectasHoy) ?> · Apartados <?= money($dineroApartadosHoy) ?></p>
          </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
          <div class="w-12 h-12 bg-red-100 text-red-600 rounded-xl flex items-center justify-center">
            <i data-lucide="alert-triangle" class="w-6 h-6"></i>
          </div>
          <div>
            <p class="text-sm text-slate-500 font-medium">Artículos con bajo stock</p>
            <p class="text-2xl font-bold text-slate-800"><?= $bajoStock ?></p>
          </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
          <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-xl flex items-center justify-center">
            <i data-lucide="shopping-cart" class="w-6 h-6"></i>
          </div>
          <div>
            <p class="text-sm text-slate-500 font-medium">Transacciones de hoy</p>
            <p class="text-2xl font-bold text-slate-800"><?= $transaccionesHoy ?></p>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 mt-6 overflow-hidden" id="aviso-apartados">
        <div class="p-6 border-b border-slate-100 flex items-center gap-2">
          <i data-lucide="clock" class="w-5 h-5 text-amber-700"></i>
          <h2 class="text-lg font-bold text-slate-800">Apartados vencidos o por vencer</h2>
          <span class="text-sm text-slate-500">(próximos <?= (int)DIAS_AVISO_APARTADO ?> días)</span>
        </div>
        <?php if (!$apartadosAviso): ?>
          <p class="text-slate-400 text-center py-6">No hay apartados vencidos ni por vencer.</p>
        <?php else: ?>
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 border-b border-slate-200">
              <tr>
                <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider">Cliente</th>
                <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider text-right">Saldo</th>
                <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider">Fecha límite</th>
                <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider">Situación</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($apartadosAviso as $a): ?>
                <?php $vencido = $a['fecha_limite'] < $hoy; ?>
                <tr>
                  <td class="py-3 px-6">
                    <p class="font-medium text-slate-800"><?= h($a['cliente_nombre']) ?></p>
                    <?php if ($a['cliente_telefono']): ?><p class="text-xs text-slate-500"><?= h($a['cliente_telefono']) ?></p><?php endif; ?>
                  </td>
                  <td class="py-3 px-6 text-right font-medium text-slate-800"><?= money((float)$a['saldo_pendiente']) ?></td>
                  <td class="py-3 px-6 text-slate-600"><?= h(date('d/m/Y', strtotime($a['fecha_limite']))) ?></td>
                  <td class="py-3 px-6">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $vencido ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700' ?>">
                      <?= $vencido ? 'Vencido' : 'Por vencer' ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div class="p-4 border-t border-slate-100 text-right">
            <a href="apartados.php" class="text-emerald-600 hover:underline text-sm font-medium">Ir a Apartados</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="<?= asset('assets/js/common.js') ?>"></script>
</body>
</html>
