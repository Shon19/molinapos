<div id="modal-apartar" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-sm overflow-hidden">
    <div class="p-6 border-b border-slate-100">
      <h2 class="text-xl font-bold text-slate-800">Apartar venta</h2>
      <p class="text-sm text-slate-500 mt-1">
        Total del apartado a precio de lista: <strong id="apartar-total" class="text-slate-700">$0.00</strong><br>
        Anticipo mínimo (<?= (int)ANTICIPO_MINIMO_PCT ?>%): <strong id="apartar-minimo" class="text-slate-700">$0.00</strong>
      </p>
      <p class="text-xs text-slate-400 mt-1">Los descuentos por línea solo aplican a venta directa, no a apartados.</p>
    </div>
    <div class="p-6 space-y-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Nombre del cliente</label>
        <input type="text" id="apartar-cliente-nombre" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Nombre completo">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Teléfono (opcional)</label>
        <input type="text" id="apartar-cliente-telefono" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="10 dígitos">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Monto de anticipo</label>
        <div class="relative">
          <span class="absolute left-3 top-2.5 text-slate-400">$</span>
          <input type="number" id="apartar-anticipo" min="0" step="0.01" class="w-full pl-7 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="0.00">
        </div>
      </div>
      <div class="flex items-center gap-4">
        <span class="text-sm font-medium text-slate-700">Anticipo pagado con:</span>
        <label class="flex items-center gap-1.5 text-sm text-slate-700">
          <input type="radio" name="apartar_metodo_pago" value="efectivo" checked> Efectivo
        </label>
        <label class="flex items-center gap-1.5 text-sm text-slate-700">
          <input type="radio" name="apartar_metodo_pago" value="transferencia"> Transferencia
        </label>
      </div>
      <div id="apartar-referencia-wrap" class="hidden">
        <label for="apartar-referencia" class="block text-sm font-medium text-slate-700 mb-1">Referencia de la transferencia (opcional)</label>
        <input type="text" id="apartar-referencia" maxlength="40" autocomplete="off" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Folio o clave de rastreo">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Fecha límite de pago</label>
        <input type="date" id="apartar-fecha-limite" required min="<?= h(date('Y-m-d')) ?>" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all">
      </div>
    </div>
    <div class="p-6 border-t border-slate-100 bg-slate-50 flex justify-end gap-3">
      <button type="button" onclick="closeModal('modal-apartar')" class="px-4 py-2 font-medium text-slate-500 hover:text-slate-700 transition-colors">
        Cancelar
      </button>
      <button type="button" id="btn-confirmar-apartar" class="px-6 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors">
        Confirmar apartado
      </button>
    </div>
  </div>
</div>
