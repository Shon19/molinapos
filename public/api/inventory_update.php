<?php
// Editar, desactivar y reactivar productos (Paso 3, criterio 5). Solo administrador.
//   GET  ?id=N                        -> datos del producto para llenar el formulario
//   POST accion=guardar  id=N + campos -> guarda los cambios
//   POST accion=desactivar id=N        -> activo = 0 (NO se borra: ventas y apartados lo siguen usando)
//   POST accion=activar    id=N        -> activo = 1
require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdminJson();

$pdo = getDbConnection();
asegurarColumnaActivoProveedores($pdo);

function buscarProducto(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT p.id, p.codigo, p.nombre, p.categoria_id, p.proveedor_id, p.stock, p.precio_compra, p.precio, p.activo,
                c.tipo AS categoria_tipo, pr.empresa AS proveedor, pr.activo AS proveedor_activo
         FROM productos p
         JOIN categorias c ON c.id = p.categoria_id
         LEFT JOIN proveedores pr ON pr.id = p.proveedor_id
         WHERE p.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// ----------------------------------------------------------------- GET: leer
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $producto = buscarProducto($pdo, (int)($_GET['id'] ?? 0));
    if (!$producto) {
        jsonError('El producto no existe.', 404);
    }

    $tablas = [
        'papeleria' => 'detalle_papeleria',
        'electronica' => 'detalle_electronica',
        'perfumeria' => 'detalle_perfumeria',
        'joyeria' => 'detalle_joyeria',
    ];
    $detalle = [];
    if (isset($tablas[$producto['categoria_tipo']])) {
        $stmt = $pdo->prepare('SELECT * FROM ' . $tablas[$producto['categoria_tipo']] . ' WHERE producto_id = ?');
        $stmt->execute([$producto['id']]);
        $detalle = $stmt->fetch() ?: [];
        unset($detalle['producto_id']);
    }

    jsonResponse(['ok' => true, 'producto' => $producto, 'detalle' => $detalle]);
}

// ---------------------------------------------------------------- POST
requirePost();
requireCsrf(true);

$id = (int)($_POST['id'] ?? 0);
$accion = (string)($_POST['accion'] ?? '');
$producto = buscarProducto($pdo, $id);
if (!$producto) {
    jsonError('El producto no existe.');
}

if ($accion === 'desactivar' || $accion === 'activar') {
    $nuevo = $accion === 'activar' ? 1 : 0;
    $stmt = $pdo->prepare('UPDATE productos SET activo = ? WHERE id = ?');
    $stmt->execute([$nuevo, $id]);
    jsonResponse(['ok' => true, 'activo' => $nuevo]);
}

if ($accion !== 'guardar') {
    jsonError('Acción no válida.');
}

[$errors, $d] = validarProducto($_POST, $producto['codigo']);
if ($errors) {
    jsonError(implode(' ', $errors));
}

$stmt = $pdo->prepare('SELECT tipo FROM categorias WHERE id = ?');
$stmt->execute([$d['categoria_id']]);
$tipo = $stmt->fetchColumn();
if ($tipo === false) {
    jsonError('La categoría seleccionada no existe.');
}

// Se puede dejar el proveedor que ya tenía aunque esté desactivado; uno nuevo debe estar activo.
$stmt = $pdo->prepare('SELECT activo FROM proveedores WHERE id = ?');
$stmt->execute([$d['proveedor_id']]);
$provActivo = $stmt->fetchColumn();
if ($provActivo === false || ((int)$provActivo !== 1 && $d['proveedor_id'] !== (int)$producto['proveedor_id'])) {
    jsonError('El proveedor seleccionado no existe o está desactivado.');
}

$stmt = $pdo->prepare('SELECT id FROM productos WHERE codigo = ? AND id <> ?');
$stmt->execute([$d['codigo'], $id]);
if ($stmt->fetch()) {
    jsonError('Ya existe otro producto con ese código.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'UPDATE productos
         SET codigo = ?, nombre = ?, categoria_id = ?, proveedor_id = ?, stock = ?, precio_compra = ?, precio = ?
         WHERE id = ?'
    );
    $stmt->execute([$d['codigo'], $d['nombre'], $d['categoria_id'], $d['proveedor_id'], $d['stock'], $d['precio_compra'], $d['precio'], $id]);

    guardarDetalleProducto($pdo, $id, (string)$tipo, $_POST);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonError(mensajeError($e, 'No se pudieron guardar los cambios del producto.'));
}

jsonResponse(['ok' => true, 'id' => $id]);
