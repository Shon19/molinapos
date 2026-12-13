<?php
// Script de arranque de un solo uso: define/actualiza la contraseña del
// usuario "admin" con un hash seguro (bcrypt vía password_hash()).
//
// Solo funciona mientras el usuario "admin" conserve el hash de relleno de
// sql/seed.sql. En cuanto se define una contraseña real, este script queda
// bloqueado y ya no permite cambiarla. Aun así, bórralo después de usarlo.

require_once __DIR__ . '/../includes/bootstrap.php';

const SEED_PLACEHOLDER_HASH = '$2y$10$invalidinvalidinvalidueYQXhPvLhV0i8QJHmS8p1r1o1r1o1r1';

$stmt = getDbConnection()->prepare('SELECT password_hash FROM usuarios WHERE username = ?');
$stmt->execute(['admin']);
$hashActual = $stmt->fetchColumn();

if ($hashActual !== SEED_PLACEHOLDER_HASH) {
    http_response_code(403);
    die('La configuración inicial ya se realizó. Para cambiar contraseñas usa la sección de Usuarios. Borra public/setup.php del servidor.');
}

$mensaje = '';
$exito = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $password = (string)($_POST['password'] ?? '');
    $confirmar = (string)($_POST['password_confirm'] ?? '');

    if (strlen($password) < 8) {
        $mensaje = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($password !== $confirmar) {
        $mensaje = 'Las contraseñas no coinciden.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // La condición sobre el hash evita que dos peticiones simultáneas la fijen dos veces.
        $stmt = getDbConnection()->prepare('UPDATE usuarios SET password_hash = ? WHERE username = ? AND password_hash = ?');
        $stmt->execute([$hash, 'admin', SEED_PLACEHOLDER_HASH]);
        $exito = true;
        $mensaje = 'Contraseña actualizada. Ya puedes borrar public/setup.php y usar login.php.';
    }
}

$title = 'MolinaPOS - Configuración inicial';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen flex items-center justify-center p-4 bg-slate-100">
  <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8">
    <h1 class="text-2xl font-bold text-slate-900 mb-2">Configurar contraseña de "admin"</h1>
    <p class="text-slate-500 mb-6 text-sm">Este paso se corre una sola vez, después de crear la base con sql/schema.sql y sql/seed.sql.</p>

    <?php if ($mensaje): ?>
      <p class="mb-4 text-sm px-3 py-2 rounded-lg <?= $exito ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-600 border border-red-200' ?>">
        <?= h($mensaje) ?>
      </p>
    <?php endif; ?>

    <?php if (!$exito): ?>
      <form method="post" class="space-y-4">
        <?= csrfField() ?>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Nueva contraseña</label>
          <input type="password" name="password" required minlength="8" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Confirmar contraseña</label>
          <input type="password" name="password_confirm" required minlength="8" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
        </div>
        <button type="submit" class="w-full py-3 bg-emerald-600 text-white font-medium rounded-xl hover:bg-emerald-700 transition-colors">
          Guardar contraseña
        </button>
      </form>
    <?php else: ?>
      <a href="login.php" class="block text-center w-full py-3 bg-emerald-600 text-white font-medium rounded-xl hover:bg-emerald-700 transition-colors">
        Ir a Iniciar Sesión
      </a>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
