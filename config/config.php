<?php
// Credenciales de conexión a MySQL.
// Ajusta esto según tu instalación local de XAMPP / MySQL Workbench.
//
// IMPORTANTE: como vas a trabajar con datos reales, no dejes el usuario
// "root" sin contraseña. Crea un usuario dedicado para la app (o pon
// una contraseña al root) en MySQL Workbench y actualiza estos valores.

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307'); // MySQL de XAMPP (MySQL80 usa 3306)
define('DB_NAME', 'molinapos');
define('DB_USER', 'root');
define('DB_PASS', '');