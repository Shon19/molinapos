<?php

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Si un administrador desactivó la cuenta mientras tenía la sesión abierta,
 * la sesión se cierra en la siguiente petición (Paso 5).
 */
function cerrarSesionSiInactivo(): void
{
    if (!isLoggedIn()) {
        return;
    }
    $stmt = getDbConnection()->prepare('SELECT activo FROM usuarios WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    if ((int)$stmt->fetchColumn() !== 1) {
        logoutUsuario();
    }
}

/** Corta la ejecución y manda a login.php si no hay sesión activa. */
function requireLogin(): void
{
    cerrarSesionSiInactivo();
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'nombre_completo' => $_SESSION['nombre_completo'],
        'rol' => $_SESSION['rol'],
    ];
}

function isAdmin(): bool
{
    return isLoggedIn() && $_SESSION['rol'] === 'administrador';
}

/** Corta la ejecución con 403 si el usuario no es administrador. */
function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        http_response_code(403);
        die('No tienes permiso para acceder a esta sección.');
    }
}

/** Versión para endpoints JSON (api/): responde JSON en vez de redirigir. */
function requireLoginJson(): void
{
    cerrarSesionSiInactivo();
    if (!isLoggedIn()) {
        jsonError('Tu sesión terminó. Vuelve a iniciar sesión.', 401);
    }
}

function requireAdminJson(): void
{
    requireLoginJson();
    if (!isAdmin()) {
        jsonError('Solo un administrador puede realizar esta acción.', 403);
    }
}

function loginUsuario(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $usuario['id'];
    $_SESSION['username'] = $usuario['username'];
    $_SESSION['nombre_completo'] = $usuario['nombre_completo'];
    $_SESSION['rol'] = $usuario['rol'];
    unset($_SESSION['csrf_token']); // token nuevo para la sesión autenticada
}

function logoutUsuario(): void
{
    $_SESSION = [];
    session_destroy();
}

// ---------------------------------------------------------------------------
// Límite de intentos de inicio de sesión
// ---------------------------------------------------------------------------

function clientIp(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/** true si el usuario o la IP superaron LOGIN_MAX_INTENTOS en la ventana de bloqueo. */
function loginBloqueado(PDO $pdo, string $username): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_intentos
         WHERE (username = ? OR ip = ?) AND fecha > (NOW() - INTERVAL ? MINUTE)'
    );
    $stmt->execute([$username, clientIp(), LOGIN_BLOQUEO_MINUTOS]);
    return (int)$stmt->fetchColumn() >= LOGIN_MAX_INTENTOS;
}

function registrarIntentoFallido(PDO $pdo, string $username): void
{
    $stmt = $pdo->prepare('INSERT INTO login_intentos (username, ip) VALUES (?, ?)');
    $stmt->execute([substr($username, 0, 50), clientIp()]);

    // Limpieza de registros viejos.
    $pdo->exec('DELETE FROM login_intentos WHERE fecha < (NOW() - INTERVAL 1 DAY)');
}

function limpiarIntentos(PDO $pdo, string $username): void
{
    $stmt = $pdo->prepare('DELETE FROM login_intentos WHERE username = ? OR ip = ?');
    $stmt->execute([$username, clientIp()]);
}
