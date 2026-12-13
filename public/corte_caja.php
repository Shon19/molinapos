<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pdo = getDbConnection();
asegurarEsquemaV2($pdo);
$user = currentUser();
$currentView = 'corte_caja';

$hoy = date('Y-m-d');
$fechaInicio = $_GET['fecha_inicio'] ?? $hoy;
$fechaFin = $_GET['fecha_fin'] ?? $hoy;
if (!fechaValida($fechaInicio)) {
    $fechaInicio = $hoy;
}
if (!fechaValida($fechaFin)) {
    $fechaFin = $hoy;
}
if ($fechaFin < $fechaInicio) {
    [$fechaInicio, $fechaFin] = [$fechaFin, $fechaInicio];
}
// Rango semiabierto [inicio, fin+1): aprovecha el índice de `fecha`.
$desde = $fechaInicio;
$hasta = diaSiguiente($fechaFin);

// Ventas directas cobradas en el periodo.
$stmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN metodo_pago = 'efectivo' THEN total ELSE 0 END), 0) AS efectivo,
        COALESCE(SUM(CASE WHEN metodo_pago = 'transferencia' THEN total ELSE 0 END), 0) AS transferencia,
        COALESCE(SUM(total), 0) AS total,
        COUNT(*) AS num_ventas
     FROM ventas
     WHERE estado = 'cobrada' AND fecha >= ? AND fecha < ?"
);
$stmt->execute([$desde, $hasta]);
$ventas = $stmt->fetch();

// Dinero de apartados que entró/salió en el periodo: anticipos, pagos del
// saldo al liquidar y devoluciones (negativas) al cancelar.
$stmt = $pdo->prepare(
    "SELECT tipo, metodo_pago, COALESCE(SUM(monto), 0) AS monto, COUNT(*) AS n
     FROM apartado_pagos
     WHERE fecha >= ? AND fecha < ?
     GROUP BY tipo, metodo_pago"
);
$stmt->execute([$desde, $hasta]);

$apartados = [
    'anticipo' => ['efectivo' => 0.0, 'transferencia' => 0.0, 'n' => 0],
    'liquidacion' => ['efectivo' => 0.0, 'transferencia' => 0.0, 'n' => 0],
    'devolucion' => ['efectivo' => 0.0, 'transferencia' => 0.0, 'n' => 0],
];
foreach ($stmt->fetchAll() as $fila) {
    $apartados[$fila['tipo']][$fila['metodo_pago']] = (float)$fila['monto'];
    $apartados[$fila['tipo']]['n'] += (int)$fila['n'];
}

$apartadosEfectivo = $apartados['anticipo']['efectivo'] + $apartados['liquidacion']['efectivo'] + $apartados['devolucion']['efectivo'];
$apartadosTransferencia = $apartados['anticipo']['transferencia'] + $apartados['liquidacion']['transferencia'] + $apartados['devolucion']['transferencia'];

$totalEfectivo = (float)$ventas['efectivo'] + $apartadosEfectivo;
$totalTransferencia = (float)$ventas['transferencia'] + $apartadosTransferencia;
$totalGeneral = $totalEfectivo + $totalTransferencia;

// Detalle de ventas del periodo (para reimprimir ticket o cancelar).
$stmt = $pdo->prepare(
    "SELECT v.id, v.fecha, v.total, v.metodo_pago, v.referencia_pago, v.estado, u.nombre_completo AS usuario
     FROM ventas v JOIN usuarios u ON u.id = v.usuario_id
     WHERE v.fecha >= ? AND v.fecha < ?
     ORDER BY v.fecha DESC"
);
$stmt->execute([$desde, $hasta]);
$listaVentas = $stmt->fetchAll();

$title = 'MolinaPOS - Corte de Caja';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen bg-slate-50 flex">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

  <main class="ml-64 flex-1 h-screen overflow-hidden flex flex-col">
    <div class="flex-1 overflow-y-auto p-8">
      <h1 class="text-3xl font-bold text-slate-800 mb-6 flex items-center gap-2">
        <i data-lucide="dollar-sign" class="w-7 h-7 text-emerald-600"></i> Corte de Caja
      </h1>

      <form method="get" class="flex flex-wrap items-end gap-4 bg-white p-4 rounded-xl border border-slate-200 mb-8">
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">Desde</label>
          <input type="date" name="fecha_inicio" value="<?= h($fechaInicio) ?>" class="px-3 py-2 border border-slate-300 rounded-lg outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">Hasta</label>
          <input type="date" name="fecha_fin" value="<?= h($fechaFin) ?>" class="px-3 py-2 border border-slate-300 rounded-lg outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <button type="submit" class="px-4 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors">Consultar</button>
      </form>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
          <p class="text-sm text-slate-500 font-medium">Efectivo esperado en caja</p>
          <p class="text-2xl font-bold text-slate-800 mt-1"><?= money($totalEfectivo) ?></p>
          <p class="text-xs text-slate-400 mt-1">Ventas <?= money((float)$ventas['efectivo']) ?> · Apartados <?= money($apartadosEfectivo) ?></p>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
          <p class="text-sm text-slate-500 font-medium">Transferencias</p>
          <p class="text-2xl font-bold text-slate-800 mt-1"><?= money($totalTransferencia) ?></p>
          <p class="text-xs text-slate-400 mt-1">Ventas <?= money((float)$ventas['transferencia']) ?> · Apartados <?= money($apartadosTransferencia) ?></p>
        </div>
        <div class="bg-emerald-600 text-white p-6 rounded-2xl shadow-sm">
          <p class="text-sm font-medium text-emerald-100">Total del periodo</p>
          <p class="text-2xl font-bold mt-1"><?= money($totalGeneral) ?></p>
          <p class="text-xs text-emerald-100 mt-1"><?= (int)$ventas['num_ventas'] ?> venta(s) cobradas</p>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-slate-100 overflow-hidden mb-8">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 border-b border-slate-200">
            <tr>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider">Movimientos de apartados</th>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider text-right">Efectivo</th>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider text-right">Transferencia</th>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider text-right">Movimientos</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach (['anticipo' => 'Anticipos recibidos', 'liquidacion' => 'Saldos cobrados (liquidaciones)', 'devolucion' => 'Anticipos devueltos (cancelaciones)'] as $tipo => $etiqueta): ?>
              <tr>
                <td class="py-3 px-6 text-slate-700"><?= h($etiqueta) ?></td>
                <td class="py-3 px-6 text-right"><?= money($apartados[$tipo]['efectivo']) ?></td>
                <td class="py-3 px-6 text-right"><?= money($apartados[$tipo]['transferencia']) ?></td>
                <td class="py-3 px-6 text-right text-slate-500"><?= (int)$apartados[$tipo]['n'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <h2 class="text-xl font-bold text-slate-800 mb-3">Ventas del periodo</h2>
      <div class="bg-white rounded-2xl border border-slate-100 overflow-hidden">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 border-b border-slate-200">
            <tr>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider">Ticket</th>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider">Fecha</th>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider">Atendió</th>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider">Método</th>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider text-right">Total</th>
              <th class="py-3 px-6 font-semibold text-slate-600 uppercase tracking-wider text-center">Acciones</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (!$listaVentas): ?>
              <tr><td colspan="6" class="text-center text-slate-400 py-8">Sin ventas en el periodo.</td></tr>
            <?php endif; ?>
            <?php foreach ($listaVentas as $v): ?>
              <?php $cancelada = $v['estado'] === 'cancelada'; ?>
              <tr class="<?= $cancelada ? 'text-slate-400' : '' ?>">
                <td class="py-3 px-6 font-mono">#<?= (int)$v['id'] ?></td>
                <td class="py-3 px-6"><?= h(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
                <td class="py-3 px-6"><?= h($v['usuario']) ?></td>
                <td class="py-3 px-6"><?= $v['metodo_pago'] === 'efectivo' ? 'Efectivo' : 'Transferencia' ?><?php if (!empty($v['referencia_pago'])): ?><span class="block text-xs text-slate-500">Ref. <?= h($v['referencia_pago']) ?></span><?php endif; ?></td>
                <td class="py-3 px-6 text-right font-medium <?= $cancelada ? 'line-through' : '' ?>"><?= money((float)$v['total']) ?></td>
                <td class="py-3 px-6 text-center">
                  <a href="ticket.php?venta_id=<?= (int)$v['id'] ?>" target="_blank" class="text-emerald-600 hover:underline font-medium mr-3">Ticket</a>
                  <?php if (!$cancelada && isAdmin() && date('Y-m-d', strtotime($v['fecha'])) === $hoy): ?>
                    <button type="button" data-cancelar-venta="<?= (int)$v['id'] ?>" class="text-red-500 hover:underline font-medium">Cancelar</button>
                  <?php elseif ($cancelada): ?>
                    <span class="text-xs">Cancelada</span>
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

<?php include __DIR__ . '/../includes/partials/modal_error.php'; ?>

<script src="<?= asset('assets/js/common.js') ?>"></script>
<script src="<?= asset('assets/js/corte_caja.js') ?>"></script>
</body>
</html>
