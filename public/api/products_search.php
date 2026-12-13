<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireLoginJson();

$q = trim($_GET['q'] ?? '');
$categoria = trim($_GET['categoria'] ?? '');
// Solo el administrador puede listar los productos desactivados (Inventario > "Ver desactivados").
$activo = (($_GET['estado'] ?? '') === 'inactivos' && isAdmin()) ? 0 : 1;

$sql = "SELECT p.id, p.codigo, p.nombre, p.stock, p.precio, p.activo, c.nombre AS categoria, pr.empresa AS proveedor
        FROM productos p
        JOIN categorias c ON c.id = p.categoria_id
        LEFT JOIN proveedores pr ON pr.id = p.proveedor_id
        WHERE p.activo = :activo";
$params = ['activo' => $activo];

if ($q !== '') {
    // Dos nombres distintos: con prepares nativos MySQL no admite repetir :q.
    $sql .= ' AND (p.nombre LIKE :q_nombre OR p.codigo LIKE :q_codigo)';
    $params['q_nombre'] = "%$q%";
    $params['q_codigo'] = "%$q%";
}

if ($categoria !== '') {
    $sql .= ' AND c.nombre = :categoria';
    $params['categoria'] = $categoria;
}

$sql .= ' ORDER BY p.nombre ASC LIMIT 60';

$stmt = getDbConnection()->prepare($sql);
$stmt->execute($params);

jsonResponse(['ok' => true, 'productos' => $stmt->fetchAll()]);
