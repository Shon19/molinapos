<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Requiere el token para que otra página no pueda cerrar la sesión del cajero.
if (isLoggedIn()) {
    requireCsrf();
}

logoutUsuario();
header('Location: login.php');
exit;
