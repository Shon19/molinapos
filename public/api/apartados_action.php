<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireLoginJson();
requirePost();
requireCsrf(true);

$apartadoId = (int)($_POST['apartado_id'] ?? 0);
$accion = $_POST['accion'] ?? '';
$metodoPago = in_array($_POST['metodo_pago'] ?? '', ['efectivo', 'transferencia'], true) ? $_POST['metodo_pago'] : 'efectivo';

if (!in_array($accion, ['liquidar', 'cancelar'], true)) {
    jsonError('Acción no reconocida.');
}

// Cancelar mueve inventario y puede devolver dinero: solo administradores.
if ($accion === 'cancelar' && !isAdmin()) {
    jsonError('Solo un administrador puede cancelar apartados.', 403);
}

$pdo = getDbConnection();
asegurarEsquemaV2($pdo);

$referencia = null;
if ($metodoPago === 'transferencia') {
    try {
        $referencia = referenciaPagoValida($_POST['referencia'] ?? null);
    } catch (UserFacingException $e) {
        jsonError($e->getMessage());
    }
}

try {
    $pdo->beginTransaction();

    // FOR UPDATE bloquea la fila: si dos cajeros pulsan a la vez, el segundo
    // ve el estado ya actualizado y no se cobra/cancela dos veces.
    $stmt = $pdo->prepare('SELECT * FROM apartados WHERE id = ? FOR UPDATE');
    $stmt->execute([$apartadoId]);
    $apartado = $stmt->fetch();

    if (!$apartado) {
        throw new UserFacingException('Apartado no encontrado.');
    }
    if ($apartado['estado'] !== 'pendiente') {
        throw new UserFacingException('Este apartado ya fue procesado.');
    }

    $stmtPago = $pdo->prepare(
        'INSERT INTO apartado_pagos (apartado_id, usuario_id, tipo, metodo_pago, referencia_pago, monto) VALUES (?, ?, ?, ?, ?, ?)'
    );

    if ($accion === 'liquidar') {
        $saldo = (float)$apartado['saldo_pendiente'];
        if ($saldo > 0) {
            // El saldo se cobra hoy: queda registrado para el corte de caja.
            $stmtPago->execute([$apartadoId, $_SESSION['user_id'], 'liquidacion', $metodoPago, $referencia, $saldo]);
        }

        $stmt = $pdo->prepare(
            "UPDATE apartados SET estado = 'liquidado', saldo_pendiente = 0, fecha_liquidacion = NOW() WHERE id = ?"
        );
        $stmt->execute([$apartadoId]);
    } else {
        // Cancelar: se restituye el stock reservado.
        $stmt = $pdo->prepare('SELECT producto_id, cantidad FROM apartado_detalle WHERE apartado_id = ?');
        $stmt->execute([$apartadoId]);
        $items = $stmt->fetchAll();

        $stmtStock = $pdo->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?');
        foreach ($items as $item) {
            $stmtStock->execute([$item['cantidad'], $item['producto_id']]);
        }

        // Si se le regresa el anticipo al cliente, sale dinero de caja hoy.
        $devolver = ($_POST['devolver_anticipo'] ?? '') === '1';
        if ($devolver && (float)$apartado['anticipo'] > 0) {
            $stmtPago->execute([$apartadoId, $_SESSION['user_id'], 'devolucion', $metodoPago, $referencia, -(float)$apartado['anticipo']]);
        }

        $stmt = $pdo->prepare("UPDATE apartados SET estado = 'cancelado', fecha_cancelacion = NOW() WHERE id = ?");
        $stmt->execute([$apartadoId]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonError(mensajeError($e, 'No se pudo actualizar el apartado.'));
}

jsonResponse(['ok' => true]);
