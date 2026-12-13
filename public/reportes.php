<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pdo = getDbConnection();
asegurarEsquemaV2($pdo);
$user = currentUser();
$currentView = 'reportes';

$fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fechaFin = $_GET['fecha_fin'] ?? date('Y-m-d');
$categoria = trim($_GET['categoria'] ?? '');
$producto = trim($_GET['producto'] ?? '');

if (!fechaValida($fechaInicio)) {
    $fechaInicio = date('Y-m-01');
}
if (!fechaValida($fechaFin)) {
    $fechaFin = date('Y-m-d');
}
if ($fechaFin < $fechaInicio) {
    [$fechaInicio, $fechaFin] = [$fechaFin, $fechaInicio];
}

$categorias = $pdo->query('SELECT nombre FROM categorias ORDER BY nombre')->fetchAll();

// Se consideran vendidos: las ventas directas cobradas (por su fecha) y los
// apartados liquidados (por la fecha en que se liquidaron). Los nombres de
// parámetro no se repiten porque MySQL no lo permite con prepares nativos.
$sql = "SELECT p.nombre AS producto, c.nombre AS categoria,
               SUM(m.cantidad) AS cantidad_vendida,
               SUM(m.subtotal) AS importe_total,
               SUM(CASE WHEN m.origen = 'apartado' THEN m.cantidad ELSE 0 END) AS cantidad_apartados
        FROM (
            SELECT d.producto_id, d.cantidad, d.subtotal, 'venta' AS origen
            FROM venta_detalle d
            JOIN ventas v ON v.id = d.venta_id
            WHERE v.estado = 'cobrada' AND v.fecha >= :v_desde AND v.fecha < :v_hasta
            UNION ALL
            SELECT d.producto_id, d.cantidad, d.subtotal, 'apartado' AS origen
            FROM apartado_detalle d
            JOIN apartados a ON a.id = d.apartado_id
            WHERE a.estado = 'liquidado' AND a.fecha_liquidacion >= :a_desde AND a.fecha_liquidacion < :a_hasta
        ) m
        JOIN productos p ON p.id = m.producto_id
        JOIN categorias c ON c.id = p.categoria_id
        WHERE 1 = 1";
$hasta = diaSiguiente($fechaFin);
$params = ['v_desde' => $fechaInicio, 'v_hasta' => $hasta, 'a_desde' => $fechaInicio, 'a_hasta' => $hasta];

if ($categoria !== '') {
    $sql .= ' AND c.nombre = :categoria';
    $params['categoria'] = $categoria;
}

if ($producto !== '') {
    $sql .= ' AND p.nombre LIKE :producto';
    $params['producto'] = "%$producto%";
}

$sql .= ' GROUP BY p.id, p.nombre, c.nombre ORDER BY importe_total DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$filas = $stmt->fetchAll();

$totalCantidad = array_sum(array_column($filas, 'cantidad_vendida'));
$totalImporte = array_sum(array_column($filas, 'importe_total'));

$title = 'MolinaPOS - Reportes';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen bg-slate-50 flex">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

  <main class="ml-64 flex-1 h-screen overflow-hidden flex flex-col">
    <div class="flex-1 overflow-y-auto p-8">
      <h1 class="text-3xl font-bold text-slate-800 mb-6 flex items-center gap-2">
        <i data-lucide="bar-chart-3" class="w-7 h-7 text-emerald-600"></i> Reportes de Ventas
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
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">Categoría</label>
          <select name="categoria" class="px-3 py-2 border border-slate-300 rounded-lg outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
            <option value="">Todas</option>
            <?php foreach ($categorias as $c): ?>
              <option value="<?= h($c['nombre']) ?>" <?= $categoria === $c['nombre'] ? 'selected' : '' ?>><?= h($c['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">Producto</label>
          <input type="text" name="producto" value="<?= h($producto) ?>" placeholder="Nombre del producto" class="px-3 py-2 border border-slate-300 rounded-lg outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <button type="submit" class="px-4 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors">Filtrar</button>
      </form>

      <p class="text-xs text-slate-400 mb-3">Incluye ventas directas cobradas y apartados liquidados en el periodo (por fecha de liquidación).</p>
      <div class="bg-white rounded-2xl border border-slate-100 overflow-hidden">
        <table class="w-full text-left">
          <thead class="bg-slate-50 border-b border-slate-200">
            <tr>
              <th class="py-3 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Producto</th>
              <th class="py-3 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Categoría</th>
              <th class="py-3 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Cantidad vendida</th>
              <th class="py-3 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Importe</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (!$filas): ?>
              <tr><td colspan="4" class="text-center text-slate-400 py-10">Sin ventas en el periodo seleccionado.</td></tr>
            <?php endif; ?>
            <?php foreach ($filas as $fila): ?>
              <tr class="hover:bg-slate-50/80">
                <td class="py-3 px-6 font-medium text-slate-800"><?= h($fila['producto']) ?></td>
                <td class="py-3 px-6 text-slate-600"><?= h($fila['categoria']) ?></td>
                <td class="py-3 px-6 text-right">
                  <?= (int)$fila['cantidad_vendida'] ?>
                  <?php if ((int)$fila['cantidad_apartados'] > 0): ?>
                    <span class="block text-xs text-slate-400"><?= (int)$fila['cantidad_apartados'] ?> por apartado</span>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-6 text-right font-medium"><?= money((float)$fila['importe_total']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <?php if ($filas): ?>
            <tfoot class="bg-slate-50 border-t border-slate-200 font-semibold text-slate-800">
              <tr>
                <td class="py-3 px-6" colspan="2">Total</td>
                <td class="py-3 px-6 text-right"><?= (int)$totalCantidad ?></td>
                <td class="py-3 px-6 text-right"><?= money((float)$totalImporte) ?></td>
              </tr>
            </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </main>
</div>
<script src="<?= asset('assets/js/common.js') ?>"></script>
</body>
</html>
