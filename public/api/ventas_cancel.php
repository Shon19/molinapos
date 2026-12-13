<?php
// Cancela una venta directa (solo administradores, solo ventas del día).
// Restituye el stock. Se limita al día actual para no alterar cortes de caja
// ya cerrados de días anteriores.
require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdminJson();
requirePost();
requireCsrf(true);

$ventaId = (int)($_POST['venta_id'] ?? 0);
$pdo = getDbConnection();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT id, estado, DATE(fecha) AS dia FROM ventas WHERE id = ? FOR UPDATE');
    $stmt->execute([$ventaId]);
    $venta = $stmt->fetch();

    if (!$venta) {
        throw new UserFacingException('Venta no encontrada.');
    }
    if ($venta['estado'] !== 'cobrada') {
        throw new UserFacingException('Esta venta ya estaba cancelada.');
    }
    if ($venta['dia'] !== date('Y-m-d')) {
        throw new UserFacingException('Solo se pueden cancelar ventas del día de hoy.');
    }

    $stmt = $pdo->prepare('SELECT producto_id, cantidad FROM venta_detalle WHERE venta_id = ?');
    $stmt->execute([$ventaId]);
    $stmtStock = $pdo->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?');
    foreach ($stmt->fetchAll() as $item) {
        $stmtStock->execute([$item['cantidad'], $item['producto_id']]);
    }

    $stmt = $pdo->prepare(
        "UPDATE ventas SET estado = 'cancelada', fecha_cancelacion = NOW(), cancelada_por = ? WHERE id = ?"
    );
    $stmt->execute([$_SESSION['user_id'], $ventaId]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonError(mensajeError($e, 'No se pudo cancelar la venta.'));
}

jsonResponse(['ok' => true]);
