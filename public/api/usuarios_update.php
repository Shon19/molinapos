<?php
// Activar / desactivar usuarios (Paso 5). Solo administrador.
//   POST accion=desactivar id=N -> activo = 0 (no puede iniciar sesión; no se borra)
//   POST accion=activar    id=N -> activo = 1
// Reglas: el administrador no puede desactivarse a sí mismo, y siempre debe
// quedar al menos un administrador activo.
require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdminJson();
requirePost();
requireCsrf(true);

$id = (int)($_POST['id'] ?? 0);
$accion = (string)($_POST['accion'] ?? '');
if (!in_array($accion, ['activar', 'desactivar'], true)) {
    jsonError('Acción no válida.');
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT id, username, rol, activo FROM usuarios WHERE id = ?');
$stmt->execute([$id]);
$usuario = $stmt->fetch();
if (!$usuario) {
    jsonError('El usuario no existe.');
}

if ($accion === 'desactivar') {
    if ((int)$usuario['id'] === (int)currentUser()['id']) {
        jsonError('No puedes desactivar tu propia cuenta. Pide a otro administrador que lo haga.');
    }
    if ($usuario['rol'] === 'administrador' && (int)$usuario['activo'] === 1) {
        $activos = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'administrador' AND activo = 1")->fetchColumn();
        if ($activos <= 1) {
            jsonError('Debe quedar al menos un administrador activo.');
        }
    }
}

$stmt = $pdo->prepare('UPDATE usuarios SET activo = ? WHERE id = ?');
$stmt->execute([$accion === 'activar' ? 1 : 0, $id]);

jsonResponse(['ok' => true]);
