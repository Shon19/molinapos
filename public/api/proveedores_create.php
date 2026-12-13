<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireLoginJson();
requirePost();
requireCsrf(true);

// Mismas reglas que la edición (includes/validaciones.php).
[$error, $d] = validarProveedor($_POST);
if ($error !== null) {
    jsonError($error);
}

$pdo = getDbConnection();
asegurarColumnaActivoProveedores($pdo);
$stmt = $pdo->prepare('INSERT INTO proveedores (empresa, nombre_contacto, telefono, correo) VALUES (?, ?, ?, ?)');
$stmt->execute([$d['empresa'], $d['nombreContacto'], $d['telefono'], $d['correo']]);

jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
