<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $pdo = getDbConnection();
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if (loginBloqueado($pdo, $username)) {
        $error = 'Demasiados intentos fallidos. Espera ' . LOGIN_BLOQUEO_MINUTOS . ' minutos e intenta de nuevo.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE username = ? AND activo = 1');
        $stmt->execute([$username]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            limpiarIntentos($pdo, $username);
            loginUsuario($usuario);
            header('Location: dashboard.php');
            exit;
        }

        registrarIntentoFallido($pdo, $username);
        $error = 'Usuario o contraseña incorrectos. (Intenta de nuevo)';
    }
}

$title = 'MolinaPOS - Iniciar Sesión';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen bg-slate-100 flex items-center justify-center p-4 relative overflow-hidden">
  <div class="absolute inset-0 z-0">
    <div class="absolute inset-0 bg-slate-900/40"></div>
  </div>

  <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden z-10 relative">
    <div class="p-8 sm:p-12">
      <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 rounded-2xl mb-4 text-emerald-600">
          <i data-lucide="shopping-cart" class="w-8 h-8"></i>
        </div>
        <h1 class="text-3xl font-bold text-slate-900 tracking-tight">MolinaPOS</h1>
        <p class="text-slate-500 mt-2">Acceso al sistema de punto de venta</p>
      </div>

      <form method="post" class="space-y-5">
        <?= csrfField() ?>
        <div>
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <i data-lucide="user" class="w-5 h-5 text-slate-400"></i>
            </div>
            <input
              type="text"
              name="username"
              class="block w-full pl-10 pr-3 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all bg-slate-50 focus:bg-white"
              placeholder="Usuario"
              autofocus
              required
            />
          </div>
        </div>

        <div>
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <i data-lucide="lock" class="w-5 h-5 text-slate-400"></i>
            </div>
            <input
              type="password"
              name="password"
              id="password"
              class="block w-full pl-10 pr-10 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all bg-slate-50 focus:bg-white"
              placeholder="Contraseña"
              required
            />
            <button
              type="button"
              onclick="const p = document.getElementById('password'); p.type = p.type === 'password' ? 'text' : 'password';"
              class="absolute inset-y-0 right-0 pr-3 flex items-center"
            >
              <i data-lucide="eye" class="w-5 h-5 text-slate-400 hover:text-slate-600"></i>
            </button>
          </div>
        </div>

        <button
          type="submit"
          class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-lg font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-colors mt-2"
        >
          Iniciar Sesión
        </button>

        <?php if ($error): ?>
          <p class="text-red-500 text-sm text-center flex items-center justify-center gap-1 mt-4">
            <i data-lucide="alert-triangle" class="w-4 h-4"></i> <?= h($error) ?>
          </p>
        <?php endif; ?>
      </form>
    </div>
  </div>
</div>
<script src="<?= asset('assets/js/common.js') ?>"></script>
</body>
</html>
