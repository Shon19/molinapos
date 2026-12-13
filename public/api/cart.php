<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireLoginJson();

// $_SESSION['cart'][producto_id] = ['qty' => int, 'descuento' => float]
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$pdo = getDbConnection();
asegurarEsquemaV2($pdo);
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Todo lo que modifica algo va por POST y con token CSRF.
if ($action !== 'get') {
    requirePost();
    requireCsrf(true);
}

/** Descuento máximo permitido para una línea según el rol del usuario. */
function descuentoMaximo(float $bruto): float
{
    if (isAdmin()) {
        return $bruto;
    }
    return round($bruto * MAX_DESCUENTO_AUXILIAR_PCT / 100, 2);
}

/** Reconstruye el carrito desde la sesión con datos frescos de MySQL (precio/stock actuales). */
function buildCart(PDO $pdo): array
{
    $items = [];
    $total = 0.0;
    $totalLista = 0.0;

    if (!empty($_SESSION['cart'])) {
        $ids = array_map('intval', array_keys($_SESSION['cart']));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, nombre, precio, stock FROM productos WHERE id IN ($placeholders) AND activo = 1");
        $stmt->execute($ids);

        $byId = [];
        foreach ($stmt->fetchAll() as $p) {
            $byId[(int)$p['id']] = $p;
        }

        foreach ($_SESSION['cart'] as $id => $entry) {
            $id = (int)$id;
            if (!isset($byId[$id])) {
                unset($_SESSION['cart'][$id]);
                continue;
            }
            $p = $byId[$id];
            $qty = (int)$entry['qty'];
            $bruto = round((float)$p['precio'] * $qty, 2);
            // El tope se vuelve a aplicar aquí por si cambió el precio o la cantidad.
            $descuento = max(0.0, min((float)$entry['descuento'], descuentoMaximo($bruto)));
            $subtotal = round($bruto - $descuento, 2);

            $items[] = [
                'id' => $id,
                'nombre' => $p['nombre'],
                'precio' => (float)$p['precio'],
                'qty' => $qty,
                'descuento' => $descuento,
                'subtotal' => $subtotal,
                'stock' => (int)$p['stock'],
            ];
            $total += $subtotal;
            $totalLista += $bruto;
        }
    }

    return ['items' => $items, 'total' => round($total, 2), 'total_lista' => round($totalLista, 2)];
}

function respondWithCart(PDO $pdo): never
{
    $cart = buildCart($pdo);
    jsonResponse([
        'ok' => true,
        'items' => $cart['items'],
        'total' => $cart['total'],
        // Total a precio de lista (sin descuentos): es la base de los apartados.
        'total_lista' => $cart['total_lista'],
        'anticipo_minimo' => round($cart['total_lista'] * ANTICIPO_MINIMO_PCT / 100, 2),
    ]);
}

function metodoPagoValido(?string $metodo): string
{
    return in_array($metodo, ['efectivo', 'transferencia'], true) ? $metodo : 'efectivo';
}

switch ($action) {
    case 'get':
        respondWithCart($pdo);

    case 'add':
        $productoId = (int)($_POST['producto_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, stock FROM productos WHERE id = ? AND activo = 1');
        $stmt->execute([$productoId]);
        $producto = $stmt->fetch();

        if (!$producto) {
            jsonError('Producto no encontrado.');
        }

        $current = (int)($_SESSION['cart'][$productoId]['qty'] ?? 0);
        if ($current + 1 > (int)$producto['stock']) {
            jsonError('No hay suficientes existencias de este producto.');
        }

        $descuento = (float)($_SESSION['cart'][$productoId]['descuento'] ?? 0);
        $_SESSION['cart'][$productoId] = ['qty' => $current + 1, 'descuento' => $descuento];
        respondWithCart($pdo);

    case 'remove':
        $productoId = (int)($_POST['producto_id'] ?? 0);
        unset($_SESSION['cart'][$productoId]);
        respondWithCart($pdo);

    case 'set_descuento':
        $productoId = (int)($_POST['producto_id'] ?? 0);
        $descuento = round(max(0, (float)($_POST['descuento'] ?? 0)), 2);

        if (isset($_SESSION['cart'][$productoId])) {
            $stmt = $pdo->prepare('SELECT precio FROM productos WHERE id = ?');
            $stmt->execute([$productoId]);
            $precio = (float)$stmt->fetchColumn();
            $bruto = round($precio * (int)$_SESSION['cart'][$productoId]['qty'], 2);
            $maximo = descuentoMaximo($bruto);

            if ($descuento > $maximo) {
                // Se deja el máximo permitido y se avisa.
                $_SESSION['cart'][$productoId]['descuento'] = $maximo;
                $cart = buildCart($pdo);
                jsonResponse([
                    'ok' => false,
                    'message' => isAdmin()
                        ? 'El descuento no puede ser mayor al importe de la línea.'
                        : 'Como auxiliar puedes descontar hasta ' . MAX_DESCUENTO_AUXILIAR_PCT . '% por línea (' . money($maximo) . '). Pide a un administrador un descuento mayor.',
                    'items' => $cart['items'],
                    'total' => $cart['total'],
                    'total_lista' => $cart['total_lista'],
                    'anticipo_minimo' => round($cart['total_lista'] * ANTICIPO_MINIMO_PCT / 100, 2),
                ]);
            }

            $_SESSION['cart'][$productoId]['descuento'] = $descuento;
        }
        respondWithCart($pdo);

    case 'checkout':
        $cart = buildCart($pdo);
        if (empty($cart['items'])) {
            jsonError('El carrito está vacío.');
        }

        $metodoPago = metodoPagoValido($_POST['metodo_pago'] ?? null);
        $referencia = null;

        if ($metodoPago === 'transferencia') {
            // Por transferencia se cobra el total exacto: no hay cambio. La
            // referencia (folio o clave de rastreo) es opcional.
            try {
                $referencia = referenciaPagoValida($_POST['referencia'] ?? null);
            } catch (UserFacingException $e) {
                jsonError($e->getMessage());
            }
            $recibido = $cart['total'];
            $cambio = 0.0;
        } else {
            // Reglas del cobro en efectivo (se repiten aquí aunque el navegador ya las valide).
            $recibidoTxt = trim((string)($_POST['recibido'] ?? ''));
            if ($recibidoTxt === '') {
                jsonError('Indica con cuánto paga el cliente.');
            }
            if (str_contains($recibidoTxt, '-')) {
                jsonError('No se permiten números negativos.');
            }
            if (!preg_match('/^\d+(\.\d{1,2})?$/', $recibidoTxt)) {
                jsonError('La cantidad recibida no es válida (máximo 2 decimales).');
            }
            $recibido = round((float)$recibidoTxt, 2);
            if ($recibido <= 0) {
                jsonError('La cantidad recibida debe ser mayor a $0.00.');
            }
            if ($recibido > 100000) {
                jsonError('La cantidad recibida es demasiado alta. Verifica el monto.');
            }
            if ($recibido < $cart['total']) {
                jsonError('El dinero no alcanza: faltan ' . money($cart['total'] - $recibido) . '. No se puede cobrar.');
            }
            $cambio = round($recibido - $cart['total'], 2);
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('INSERT INTO ventas (usuario_id, metodo_pago, referencia_pago, total) VALUES (?, ?, ?, ?)');
            $stmt->execute([$_SESSION['user_id'], $metodoPago, $referencia, $cart['total']]);
            $ventaId = (int)$pdo->lastInsertId();

            $stmtDetalle = $pdo->prepare(
                'INSERT INTO venta_detalle (venta_id, producto_id, cantidad, precio_unitario, descuento_aplicado, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmtStock = $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?');

            foreach ($cart['items'] as $item) {
                $stmtDetalle->execute([$ventaId, $item['id'], $item['qty'], $item['precio'], $item['descuento'], $item['subtotal']]);

                $stmtStock->execute([$item['qty'], $item['id'], $item['qty']]);
                if ($stmtStock->rowCount() === 0) {
                    throw new UserFacingException('Existencias insuficientes para "' . $item['nombre'] . '".');
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonError('No se pudo completar la venta: ' . mensajeError($e, 'error interno, intenta de nuevo.'));
        }

        $_SESSION['cart'] = [];
        jsonResponse(['ok' => true, 'venta_id' => $ventaId, 'metodo_pago' => $metodoPago, 'referencia' => $referencia,
            'total' => $cart['total'], 'recibido' => $recibido, 'cambio' => $cambio]);

    case 'apartar':
        $cart = buildCart($pdo);
        if (empty($cart['items'])) {
            jsonError('El carrito está vacío.');
        }

        $clienteNombre = trim($_POST['cliente_nombre'] ?? '');
        $clienteTelefono = trim($_POST['cliente_telefono'] ?? '') ?: null;
        $fechaLimite = trim($_POST['fecha_limite'] ?? '');
        $anticipo = round((float)($_POST['anticipo'] ?? 0), 2);
        $metodoPago = metodoPagoValido($_POST['metodo_pago'] ?? null);
        $referencia = null;
        if ($metodoPago === 'transferencia') {
            try {
                $referencia = referenciaPagoValida($_POST['referencia'] ?? null);
            } catch (UserFacingException $e) {
                jsonError($e->getMessage());
            }
        }

        // Los apartados reservan la mercancía por su precio de lista, sin
        // aplicar los descuentos por línea (esos solo aplican a venta directa).
        $totalApartado = $cart['total_lista'];
        $anticipoMinimo = round($totalApartado * ANTICIPO_MINIMO_PCT / 100, 2);

        if ($clienteNombre === '') {
            jsonError('El nombre del cliente es obligatorio para apartar.');
        }
        if (!fechaValida($fechaLimite)) {
            jsonError('Indica una fecha límite de pago válida.');
        }
        if ($fechaLimite < date('Y-m-d')) {
            jsonError('La fecha límite no puede ser anterior a hoy.');
        }
        if ($anticipo < $anticipoMinimo) {
            jsonError('El anticipo debe ser de al menos ' . money($anticipoMinimo) . ' (' . ANTICIPO_MINIMO_PCT . '% de ' . money($totalApartado) . ').');
        }
        if ($anticipo > $totalApartado) {
            jsonError('El anticipo no puede ser mayor al total del apartado (' . money($totalApartado) . ').');
        }

        $saldoPendiente = round($totalApartado - $anticipo, 2);

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO apartados (usuario_id, cliente_nombre, cliente_telefono, total, anticipo, saldo_pendiente, fecha_limite)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$_SESSION['user_id'], $clienteNombre, $clienteTelefono, $totalApartado, $anticipo, $saldoPendiente, $fechaLimite]);
            $apartadoId = (int)$pdo->lastInsertId();

            $stmtDetalle = $pdo->prepare(
                'INSERT INTO apartado_detalle (apartado_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmtStock = $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?');

            foreach ($cart['items'] as $item) {
                $bruto = round($item['precio'] * $item['qty'], 2);
                $stmtDetalle->execute([$apartadoId, $item['id'], $item['qty'], $item['precio'], $bruto]);

                $stmtStock->execute([$item['qty'], $item['id'], $item['qty']]);
                if ($stmtStock->rowCount() === 0) {
                    throw new UserFacingException('Existencias insuficientes para "' . $item['nombre'] . '".');
                }
            }

            // El anticipo entra a caja hoy, con su método de pago.
            $stmt = $pdo->prepare(
                "INSERT INTO apartado_pagos (apartado_id, usuario_id, tipo, metodo_pago, referencia_pago, monto) VALUES (?, ?, 'anticipo', ?, ?, ?)"
            );
            $stmt->execute([$apartadoId, $_SESSION['user_id'], $metodoPago, $referencia, $anticipo]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonError('No se pudo registrar el apartado: ' . mensajeError($e, 'error interno, intenta de nuevo.'));
        }

        $_SESSION['cart'] = [];
        jsonResponse(['ok' => true, 'apartado_id' => $apartadoId]);

    default:
        jsonError('Acción no reconocida.');
}
