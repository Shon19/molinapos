<?php /** @var array $item */ ?>
<tr class="hover:bg-slate-50/80 transition-colors" data-id="<?= (int)$item['id'] ?>">
  <td class="py-4 px-6 text-slate-500 font-mono text-sm"><?= h($item['codigo']) ?></td>
  <td class="py-4 px-6 font-medium text-slate-800"><?= h($item['nombre']) ?></td>
  <td class="py-4 px-6">
    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800"><?= h($item['categoria']) ?></span>
  </td>
  <td class="py-4 px-6 text-slate-600 text-sm"><?= h($item['proveedor'] ?? '—') ?></td>
  <td class="py-4 px-6 text-right font-medium">
    <?php if ((int)$item['stock'] < STOCK_BAJO): ?>
      <span class="text-red-600 bg-red-50 px-2.5 py-1 rounded-lg inline-flex items-center justify-end gap-1 w-fit ml-auto">
        <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> <?= (int)$item['stock'] ?>
      </span>
    <?php else: ?>
      <span class="text-slate-800"><?= (int)$item['stock'] ?></span>
    <?php endif; ?>
  </td>
  <td class="py-4 px-6 text-right font-medium text-slate-800"><?= money((float)$item['precio']) ?></td>
  <?php if (isAdmin()): ?>
    <td class="py-4 px-6 acciones-celda">
      <button type="button" class="btn-accion btn-accion-editar" data-accion="editar" data-id="<?= (int)$item['id'] ?>" title="Editar producto" aria-label="Editar producto">
        <i data-lucide="pencil"></i>
      </button>
      <button type="button" class="btn-accion btn-accion-borrar" data-accion="desactivar" data-id="<?= (int)$item['id'] ?>" data-nombre="<?= h($item['nombre']) ?>" title="Desactivar producto" aria-label="Desactivar producto">
        <i data-lucide="trash-2"></i>
      </button>
    </td>
  <?php endif; ?>
</tr>
