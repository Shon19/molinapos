<?php
// Punto de entrada común: toda página PHP bajo public/ empieza incluyendo esto.

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
date_default_timezone_set(APP_TIMEZONE);

// Con APP_DEBUG = false nunca se muestran avisos ni errores técnicos de PHP en
// pantalla (criterio 16); solo se guardan en el log de Apache.
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// Cualquier error no controlado se registra en el log y el usuario solo ve un
// mensaje amable (en JSON si la petición venía a api/).
set_exception_handler(function (Throwable $e): void {
    error_log('MolinaPOS - no controlado ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    $mensaje = 'Ocurrió un problema inesperado. Intenta de nuevo; si sigue pasando, avisa al administrador.';
    if (APP_DEBUG) {
        $mensaje .= ' (' . $e->getMessage() . ')';
    }
    if (str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode(['ok' => false, 'message' => $mensaje]);
    } else {
        echo '<p style="font-family:sans-serif;padding:2rem;color:#b91c1c">' . htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') . '</p>';
    }
});

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validaciones.php';
