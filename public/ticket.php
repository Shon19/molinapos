<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$ventaId = (int)($_GET['venta_id'] ?? 0);
$pdo = getDbConnection();
asegurarEsquemaV2($pdo);

$stmt = $pdo->prepare(
    'SELECT v.id, v.total, v.metodo_pago, v.referencia_pago, v.fecha, v.estado, u.nombre_completo
     FROM ventas v JOIN usuarios u ON u.id = v.usuario_id
     WHERE v.id = ?'
);
$stmt->execute([$ventaId]);
$venta = $stmt->fetch();

if (!$venta) {
    http_response_code(404);
    die('Venta no encontrada.');
}

$stmt = $pdo->prepare(
    'SELECT p.nombre, d.cantidad, d.precio_unitario, d.descuento_aplicado, d.subtotal
     FROM venta_detalle d JOIN productos p ON p.id = d.producto_id
     WHERE d.venta_id = ?'
);
$stmt->execute([$ventaId]);
$detalle = $stmt->fetchAll();

// "Pagó con" y "Cambio" solo se muestran si el dato que llega es válido.
$recibido = null;
$recibidoTxt = (string)($_GET['recibido'] ?? '');
if ($venta['metodo_pago'] === 'efectivo' && preg_match('/^\d+(\.\d{1,2})?$/', $recibidoTxt)
    && (float)$recibidoTxt >= (float)$venta['total']) {
    $recibido = round((float)$recibidoTxt, 2);
}

$title = 'Ticket #' . $venta['id'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title><?= h($title) ?></title>
  <style>
    body { font-family: 'Courier New', monospace; max-width: 320px; margin: 0 auto; padding: 16px; color: #111; }
    h1 { font-size: 16px; text-align: center; margin: 0 0 4px; }
    .center { text-align: center; }
    .muted { color: #555; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 12px; }
    th, td { text-align: left; padding: 2px 0; }
    td.right, th.right { text-align: right; }
    hr { border: none; border-top: 1px dashed #999; margin: 10px 0; }
    .total { font-size: 16px; font-weight: bold; text-align: right; margin-top: 8px; }
  </style>
</head>
<body onload="window.print()">
  <h1>MolinaPOS</h1>
  <p class="center muted">Novedades Molina</p>
  <?php if ($venta['estado'] === 'cancelada'): ?>
    <p class="center" style="font-weight: bold; border: 2px solid #111; padding: 4px;">VENTA CANCELADA</p>
  <?php endif; ?>
  <hr>
  <p class="muted">
    Ticket #<?= (int)$venta['id'] ?><br>
    Fecha: <?= h(date('d/m/Y H:i', strtotime($venta['fecha']))) ?><br>
    Atendió: <?= h($venta['nombre_completo']) ?><br>
    Método de pago: <?= $venta['metodo_pago'] === 'efectivo' ? 'Efectivo' : 'Transferencia' ?>
    <?php if ($venta['metodo_pago'] === 'transferencia' && !empty($venta['referencia_pago'])): ?>
      <br>Referencia: <?= h($venta['referencia_pago']) ?>
    <?php endif; ?>
  </p>
  <hr>
  <table>
    <thead>
      <tr>
        <th>Cant</th>
        <th>Producto</th>
        <th class="right">Subt.</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($detalle as $item): ?>
        <tr>
          <td><?= (int)$item['cantidad'] ?></td>
          <td><?= h($item['nombre']) ?></td>
          <td class="right"><?= money((float)$item['subtotal']) ?></td>
        </tr>
        <?php if ((float)$item['descuento_aplicado'] > 0): ?>
          <tr>
            <td></td>
            <td colspan="2" class="muted">Desc: -<?= money((float)$item['descuento_aplicado']) ?></td>
          </tr>
        <?php endif; ?>
      <?php endforeach; ?>
    </tbody>
  </table>
  <hr>
  <p class="total">TOTAL: <?= money((float)$venta['total']) ?></p>
  <?php if ($recibido !== null): ?>
    <p class="right" style="text-align: right; margin: 4px 0;">Pagó con: <?= money($recibido) ?></p>
    <p class="right" style="text-align: right; margin: 4px 0; font-weight: bold;">Cambio: <?= money($recibido - (float)$venta['total']) ?></p>
  <?php endif; ?>
  <p class="center muted" style="margin-top: 16px;">¡Gracias por su compra!</p>
</body>
</html>
