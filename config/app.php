<?php
// Configuración general de la aplicación (no credenciales: esas van en config.php).

// Zona horaria de la tienda. Se aplica a PHP y a la sesión de MySQL para que
// "hoy", el corte de caja y los reportes usen el mismo día en ambos lados.
// XAMPP trae por defecto Europe/Berlin, por eso se fija aquí explícitamente.
// Ejemplos: 'America/Mexico_City', 'America/Guatemala'.
define('APP_TIMEZONE', 'America/Mexico_City');

// Un producto con menos de estas existencias se marca como "bajo stock".
define('STOCK_BAJO', 3);

// Descuento máximo por línea (en % del importe de la línea) que puede aplicar
// un auxiliar. Los administradores no tienen límite.
define('MAX_DESCUENTO_AUXILIAR_PCT', 10);

// Porcentaje mínimo de anticipo para registrar un apartado (RF-09).
define('ANTICIPO_MINIMO_PCT', 50);

// Días antes de la fecha límite en que un apartado pendiente se marca como
// "por vencer" (aviso en el panel de resumen y en Apartados).
define('DIAS_AVISO_APARTADO', 3);

// Bloqueo de login tras varios intentos fallidos.
define('LOGIN_MAX_INTENTOS', 5);
define('LOGIN_BLOQUEO_MINUTOS', 15);

// En true se muestran los mensajes técnicos de error (solo para desarrollo).
define('APP_DEBUG', false);
