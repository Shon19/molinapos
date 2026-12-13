<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireLoginJson();
requirePost();
requireCsrf(true);

// Reglas en includes/validaciones.php (Paso 6): precio y stock no negativos,
// precio de venta >= precio de compra, código solo letras y números, nombre obligatorio.
[$errors, $d] = validarProducto($_POST);
if ($errors) {
    jsonError(implode(' ', $errors));
}

$pdo = getDbConnection();
asegurarColumnaActivoProveedores($pdo);

$stmt = $pdo->prepare('SELECT nombre, tipo FROM categorias WHERE id = ?');
$stmt->execute([$d['categoria_id']]);
$categoria = $stmt->fetch();
if (!$categoria) {
    jsonError('La categoría seleccionada no existe.');
}

$stmt = $pdo->prepare('SELECT id FROM proveedores WHERE id = ? AND activo = 1');
$stmt->execute([$d['proveedor_id']]);
if (!$stmt->fetch()) {
    jsonError('El proveedor seleccionado no existe o está desactivado.');
}

$stmt = $pdo->prepare('SELECT activo FROM productos WHERE codigo = ?');
$stmt->execute([$d['codigo']]);
$existente = $stmt->fetch();
if ($existente) {
    jsonError((int)$existente['activo'] === 1
        ? 'Ya existe un producto con ese código.'
        : 'Ya existe un producto DESACTIVADO con ese código. Actívalo desde "Ver desactivados" en lugar de darlo de alta otra vez.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO productos (codigo, nombre, categoria_id, proveedor_id, stock, precio_compra, precio)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$d['codigo'], $d['nombre'], $d['categoria_id'], $d['proveedor_id'], $d['stock'], $d['precio_compra'], $d['precio']]);
    $productoId = (int)$pdo->lastInsertId();

    guardarDetalleProducto($pdo, $productoId, $categoria['tipo'], $_POST);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonError(mensajeError($e, 'No se pudo guardar el producto.'));
}

jsonResponse(['ok' => true, 'id' => $productoId]);
