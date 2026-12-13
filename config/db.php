<?php
require_once __DIR__ . '/config.php';

/**
 * Devuelve una conexión PDO reutilizable a MySQL.
 * Prepared statements van siempre por parámetros ligados (nunca
 * concatenar valores en el SQL) para evitar inyección SQL.
 *
 * Nota: con ATTR_EMULATE_PREPARES = false, MySQL NO permite repetir el mismo
 * parámetro con nombre (:q ... :q) en una consulta. Usa nombres distintos.
 */
function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            // Alinea la zona horaria de MySQL con la de PHP (APP_TIMEZONE).
            // Se usa el desplazamiento (-06:00) porque XAMPP no suele tener
            // cargadas las tablas de zonas horarias con nombre.
            $offset = (new DateTime('now', new DateTimeZone(date_default_timezone_get())))->format('P');
            $pdo->exec("SET time_zone = '" . $offset . "'");
        } catch (PDOException $e) {
            error_log('MolinaPOS - error de conexión: ' . $e->getMessage());
            http_response_code(500);
            die('No se pudo conectar a la base de datos. Revisa config/config.php y que MySQL esté corriendo.'
                . (APP_DEBUG ? ' (' . htmlspecialchars($e->getMessage()) . ')' : ''));
        }
    }

    return $pdo;
}
