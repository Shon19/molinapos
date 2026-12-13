<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pdo = getDbConnection();
asegurarEsquemaV2($pdo);
$user = currentUser();
$currentView = 'apartados';

$hoy = date('Y-m-d');
$limiteAviso = date('Y-m-d', strtotime($hoy . ' +' . DIAS_AVISO_APARTADO . ' days'));

$apartados = $pdo->query(
    "SELECT a.id, a.cliente_nombre, a.cliente_telefono, a.total, a.anticipo, a.saldo_pendiente,
            a.fecha_limite, a.estado, a.fecha, u.nombre_completo AS usuario
     FROM apartados a
     JOIN usuarios u ON u.id = a.usuario_id
     ORDER BY a.estado = 'pendiente' DESC, a.fecha_limite ASC"
)->fetchAll();

/**
 * Situación de un apartado pendiente según su fecha límite:
 * 'vencido' (ya pasó), 'por_vencer' (dentro de DIAS_AVISO_APARTADO días) o 'al_corriente'.
 */
function situacionApartado(array $a, string $hoy, string $limiteAviso): string
{
    if ($a['estado'] !== 'pendiente') {
        return '';
    }
    if ($a['fecha_limite'] < $hoy) {
        return 'vencido';
    }
    return $a['fecha_limite'] <= $limiteAviso ? 'por_vencer' : 'al_corriente';
}

$vencidos = 0;
$porVencer = 0;
foreach ($apartados as $a) {
    $sit = situacionApartado($a, $hoy, $limiteAviso);
    if ($sit === 'vencido') $vencidos++;
    if ($sit === 'por_vencer') $porVencer++;
}

$title = 'MolinaPOS - Apartados';
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="min-h-screen bg-slate-50 flex">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

  <main class="ml-64 flex-1 h-screen overflow-hidden flex flex-col">
    <div class="flex-1 flex flex-col h-full bg-white">
      <div class="p-6 border-b border-slate-200 bg-slate-50">
        <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
          <i data-lucide="clock" class="w-6 h-6 text-emerald-600"></i> Apartados
        </h1>
        <?php if ($vencidos || $porVencer): ?>
          <div class="mt-4 flex flex-wrap gap-3" id="avisos-apartados">
            <?php if ($vencidos): ?>
              <div class="flex items-center gap-2 px-4 py-2 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
                <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                <?= $vencidos ?> apartado<?= $vencidos === 1 ? '' : 's' ?> vencido<?= $vencidos === 1 ? '' : 's' ?>: ya pasó la fecha límite y no se ha liquidado.
              </div>
            <?php endif; ?>
            <?php if ($porVencer): ?>
              <div class="flex items-center gap-2 px-4 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-700 text-sm font-medium">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <?= $porVencer ?> apartado<?= $porVencer === 1 ? '' : 's' ?> por vencer en los próximos <?= (int)DIAS_AVISO_APARTADO ?> días.
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="flex-1 overflow-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 sticky top-0 border-b border-slate-200 z-10">
            <tr>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Cliente</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Total</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Anticipo</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-right">Saldo</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Fecha límite</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider">Estado</th>
              <th class="py-4 px-6 font-semibold text-slate-600 text-sm uppercase tracking-wider text-center">Acciones</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (!$apartados): ?>
              <tr><td colspan="7" class="text-center text-slate-400 py-10">No hay apartados registrados.</td></tr>
            <?php endif; ?>
            <?php foreach ($apartados as $a): ?>
              <tr class="hover:bg-slate-50/80 transition-colors" data-apartado-row="<?= (int)$a['id'] ?>">
                <td class="py-4 px-6">
                  <p class="font-medium text-slate-800"><?= h($a['cliente_nombre']) ?></p>
                  <?php if ($a['cliente_telefono']): ?>
                    <p class="text-xs text-slate-500"><?= h($a['cliente_telefono']) ?></p>
                  <?php endif; ?>
                </td>
                <td class="py-4 px-6 text-right font-medium text-slate-800"><?= money((float)$a['total']) ?></td>
                <td class="py-4 px-6 text-right text-slate-600"><?= money((float)$a['anticipo']) ?></td>
                <td class="py-4 px-6 text-right text-slate-600"><?= money((float)$a['saldo_pendiente']) ?></td>
                <?php $sit = situacionApartado($a, $hoy, $limiteAviso); ?>
                <td class="py-4 px-6 text-sm <?= $sit === 'vencido' ? 'text-red-600 font-semibold' : ($sit === 'por_vencer' ? 'text-amber-700 font-semibold' : 'text-slate-600') ?>">
                  <?= h(date('d/m/Y', strtotime($a['fecha_limite']))) ?>
                </td>
                <td class="py-4 px-6">
                  <?php
                  $badge = match ($a['estado']) {
                      'pendiente' => 'bg-amber-50 text-amber-700',
                      'liquidado' => 'bg-emerald-50 text-emerald-700',
                      default => 'bg-slate-100 text-slate-500',
                  };
                  ?>
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $badge ?>"><?= h(ucfirst($a['estado'])) ?></span>
                  <?php if ($sit === 'vencido'): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700 ml-1">Vencido</span>
                  <?php elseif ($sit === 'por_vencer'): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 ml-1">Por vencer</span>
                  <?php endif; ?>
                </td>
                <td class="py-4 px-6 text-center">
                  <?php if ($a['estado'] === 'pendiente'): ?>
                    <button type="button"
                      data-liquidar="<?= (int)$a['id'] ?>"
                      data-cliente="<?= h($a['cliente_nombre']) ?>"
                      data-saldo="<?= h(number_format((float)$a['saldo_pendiente'], 2, '.', '')) ?>"
                      class="text-emerald-600 hover:underline text-sm font-medium mr-3">Liquidar</button>
                    <?php if (isAdmin()): ?>
                      <button type="button"
                        data-cancelar="<?= (int)$a['id'] ?>"
                        data-cliente="<?= h($a['cliente_nombre']) ?>"
                        data-anticipo="<?= h(number_format((float)$a['anticipo'], 2, '.', '')) ?>"
                        class="text-red-500 hover:underline text-sm font-medium">Cancelar</button>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="text-slate-300 text-sm">—</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<!-- Modal liquidar / cancelar -->
<div id="modal-apartado-accion" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-sm overflow-hidden">
    <div class="p-6 border-b border-slate-100">
      <h2 class="text-xl font-bold text-slate-800" id="aa-titulo">Liquidar apartado</h2>
      <p class="text-sm text-slate-500 mt-1" id="aa-descripcion"></p>
    </div>
    <div class="p-6 space-y-4">
      <label id="aa-devolver-wrap" class="hidden items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" id="aa-devolver"> Se le devuelve el anticipo al cliente
      </label>
      <div id="aa-metodo-wrap" class="flex items-center gap-4">
        <span class="text-sm font-medium text-slate-700" id="aa-metodo-label">Pagado con:</span>
        <label class="flex items-center gap-1.5 text-sm text-slate-700">
          <input type="radio" name="aa_metodo_pago" value="efectivo" checked> Efectivo
        </label>
        <label class="flex items-center gap-1.5 text-sm text-slate-700">
          <input type="radio" name="aa_metodo_pago" value="transferencia"> Transferencia
        </label>
      </div>
      <div id="aa-referencia-wrap" class="hidden">
        <label for="aa-referencia" class="block text-sm font-medium text-slate-700 mb-1">Referencia de la transferencia (opcional)</label>
        <input type="text" id="aa-referencia" maxlength="40" autocomplete="off" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Folio o clave de rastreo">
      </div>
    </div>
    <div class="p-6 border-t border-slate-100 bg-slate-50 flex justify-end gap-3">
      <button type="button" onclick="closeModal('modal-apartado-accion')" class="px-4 py-2 font-medium text-slate-500 hover:text-slate-700 transition-colors">Cerrar</button>
      <button type="button" id="aa-confirmar" class="px-6 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors">Confirmar</button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/partials/modal_error.php'; ?>

<script src="<?= asset('assets/js/common.js') ?>"></script>
<script src="<?= asset('assets/js/apartados.js') ?>"></script>
</body>
</html>
