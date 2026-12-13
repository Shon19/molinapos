<?php
// Editar, desactivar y activar proveedores (Paso 4). Solo administrador.
//   POST accion=guardar    id=N + campos -> guarda los cambios (mismas reglas que el alta)
//   POST accion=desactivar id=N          -> activo = 0 (no se borra: sus productos y compras lo siguen usando)
//   POST accion=activar    id=N          -> activo = 1
require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdminJson();
requirePost();
requireCsrf(true);

$pdo = getDbConnection();
asegurarColumnaActivoProveedores($pdo);

$id = (int)($_POST['id'] ?? 0);
$accion = (string)($_POST['accion'] ?? '');

$stmt = $pdo->prepare('SELECT id, activo FROM proveedores WHERE id = ?');
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    jsonError('El proveedor no existe.');
}

if ($accion === 'desactivar' || $accion === 'activar') {
    $stmt = $pdo->prepare('UPDATE proveedores SET activo = ? WHERE id = ?');
    $stmt->execute([$accion === 'activar' ? 1 : 0, $id]);
    jsonResponse(['ok' => true]);
}

if ($accion !== 'guardar') {
    jsonError('Acción no válida.');
}

[$error, $d] = validarProveedor($_POST);
if ($error !== null) {
    jsonError($error);
}

$stmt = $pdo->prepare('UPDATE proveedores SET empresa = ?, nombre_contacto = ?, telefono = ?, correo = ? WHERE id = ?');
$stmt->execute([$d['empresa'], $d['nombreContacto'], $d['telefono'], $d['correo'], $id]);

jsonResponse(['ok' => true, 'id' => $id]);
