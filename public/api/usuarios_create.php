<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdminJson();
requirePost();
requireCsrf(true);

$nombreCompleto = trim($_POST['nombre_completo'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');
$rol = $_POST['rol'] ?? 'auxiliar';

if (!in_array($rol, ['administrador', 'auxiliar'], true)) {
    $rol = 'auxiliar';
}

// Espacios repetidos se reducen a uno solo.
$nombreCompleto = preg_replace('/\s+/u', ' ', $nombreCompleto);

$errors = [];
if ($nombreCompleto === '') {
    $errors[] = 'El nombre completo es obligatorio.';
} elseif (!preg_match("/^[\p{L}][\p{L} .'-]*$/u", $nombreCompleto)) {
    $errors[] = 'El nombre solo puede llevar letras y espacios (sin números ni símbolos).';
} elseif (mb_strlen($nombreCompleto) < 3 || mb_strlen($nombreCompleto) > 150) {
    $errors[] = 'El nombre debe tener entre 3 y 150 caracteres.';
}
if ($username === '') {
    $errors[] = 'El usuario es obligatorio.';
} elseif (!preg_match('/^[A-Za-z]{3,50}$/', $username)) {
    $errors[] = 'El usuario solo puede llevar letras (de 3 a 50, sin números, espacios, acentos ni símbolos).';
}
if (strlen($password) < 8) {
    $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
}

if ($errors) {
    jsonError(implode(' ', $errors));
}

$pdo = getDbConnection();

$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE username = ?');
$stmt->execute([$username]);
if ($stmt->fetch()) {
    jsonError('Ese nombre de usuario ya existe.');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('INSERT INTO usuarios (username, password_hash, nombre_completo, rol) VALUES (?, ?, ?, ?)');
$stmt->execute([$username, $hash, $nombreCompleto, $rol]);

jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
