<?php

function money(float $amount): string
{
    return ($amount < 0 ? '-$' : '$') . number_format(abs($amount), 2);
}

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Error cuyo mensaje SÍ se puede mostrar al usuario (p. ej. "Existencias
 * insuficientes"). Cualquier otra excepción se registra en el log y se
 * responde con un mensaje genérico, para no exponer detalles internos.
 */
class UserFacingException extends RuntimeException
{
}

/** Mensaje seguro para mostrar a partir de una excepción. */
function mensajeError(Throwable $e, string $generico): string
{
    if ($e instanceof UserFacingException) {
        return $e->getMessage();
    }
    error_log('MolinaPOS - ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    return $generico . (APP_DEBUG ? ' (' . $e->getMessage() . ')' : '');
}

/** Responde JSON y termina la ejecución. */
function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function jsonError(string $message, int $status = 200): never
{
    jsonResponse(['ok' => false, 'message' => $message], $status);
}

/** Valida una fecha YYYY-MM-DD real (rechaza 2026-02-31). */
function fechaValida(string $fecha): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $m)) {
        return false;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

/** Día siguiente a una fecha YYYY-MM-DD (para rangos fecha >= inicio AND fecha < fin+1). */
function diaSiguiente(string $fecha): string
{
    return (new DateTime($fecha))->modify('+1 day')->format('Y-m-d');
}

// ---------------------------------------------------------------------------
// Protección CSRF
// ---------------------------------------------------------------------------

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Campo oculto para formularios HTML tradicionales. */
function csrfField(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(csrfToken()) . '">';
}

function csrfValido(): bool
{
    $enviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_csrf'] ?? $_GET['_csrf'] ?? '';
    return is_string($enviado) && $enviado !== '' && hash_equals(csrfToken(), $enviado);
}

/** Corta con 403 si la petición no trae un token CSRF válido. */
function requireCsrf(bool $json = false): void
{
    if (csrfValido()) {
        return;
    }
    if ($json) {
        jsonError('La sesión expiró o la petición no es válida. Recarga la página e intenta de nuevo.', 403);
    }
    http_response_code(403);
    die('La sesión expiró o la petición no es válida. Regresa, recarga la página e intenta de nuevo.');
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonError('Método no permitido.', 405);
    }
}

/**
 * URL de un archivo de public/ con su fecha de modificación (?v=...), para que
 * el navegador descargue la versión nueva de CSS/JS cada vez que cambia.
 */
function asset(string $path): string
{
    $file = __DIR__ . '/../public/' . $path;
    return h($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}
