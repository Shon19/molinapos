<div id="modal-cobrar" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden">
    <div class="p-6 border-b border-slate-100">
      <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
        <i data-lucide="banknote" class="w-5 h-5 text-emerald-600"></i> <span id="cobrar-titulo">Cobrar en efectivo</span>
      </h2>
      <div class="flex justify-between items-end mt-4">
        <span class="text-slate-500 font-medium">Total a pagar:</span>
        <span id="cobrar-total" class="text-3xl font-bold text-slate-900">$0.00</span>
      </div>
    </div>

    <div class="p-6 space-y-4">
      <div id="cobrar-transferencia" class="hidden space-y-3">
        <p class="text-sm text-slate-600">Antes de confirmar, verifica en la banca del negocio que la transferencia por el total ya llegó. Por transferencia no hay cambio.</p>
        <div>
          <label for="cobrar-referencia" class="block text-sm font-medium text-slate-700 mb-1">Referencia de la transferencia (opcional)</label>
          <input type="text" id="cobrar-referencia" maxlength="40" autocomplete="off"
            class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all"
            placeholder="Folio o clave de rastreo">
        </div>
      </div>
      <div id="cobrar-efectivo-campos">
        <label for="cobrar-recibido" class="block text-sm font-medium text-slate-700 mb-1">¿Con cuánto paga el cliente?</label>
        <div class="relative">
          <span class="absolute left-3 top-3 text-slate-400 text-lg">$</span>
          <input type="text" id="cobrar-recibido" inputmode="decimal" autocomplete="off"
            class="w-full pl-8 pr-3 py-3 text-2xl font-semibold border-2 border-slate-300 rounded-lg focus:border-emerald-500 outline-none transition-all"
            placeholder="0.00">
        </div>
        <div id="cobrar-rapidos" class="flex flex-wrap gap-2 mt-3">
          <button type="button" data-rapido="exacto" class="px-3 py-1.5 text-sm bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg hover:bg-emerald-100">Exacto</button>
          <button type="button" data-rapido="50" class="px-3 py-1.5 text-sm bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200">$50</button>
          <button type="button" data-rapido="100" class="px-3 py-1.5 text-sm bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200">$100</button>
          <button type="button" data-rapido="200" class="px-3 py-1.5 text-sm bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200">$200</button>
          <button type="button" data-rapido="500" class="px-3 py-1.5 text-sm bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200">$500</button>
          <button type="button" data-rapido="1000" class="px-3 py-1.5 text-sm bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200">$1000</button>
        </div>
      </div>

      <div id="cobrar-alerta" class="hidden items-start gap-2 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
        <i data-lucide="alert-triangle" class="w-4 h-4 mt-0.5 shrink-0"></i>
        <span id="cobrar-alerta-texto"></span>
      </div>

      <div id="cobrar-cambio-wrap" class="flex justify-between items-center p-4 rounded-lg bg-slate-50 border border-slate-200">
        <span class="text-slate-600 font-medium">Cambio:</span>
        <span id="cobrar-cambio" class="text-3xl font-bold text-slate-400">$0.00</span>
      </div>
    </div>

    <div class="p-6 border-t border-slate-100 bg-slate-50 flex justify-end gap-3">
      <button type="button" onclick="closeModal('modal-cobrar')" class="px-4 py-2 font-medium text-slate-500 hover:text-slate-700 transition-colors">
        Cancelar
      </button>
      <button type="button" id="btn-confirmar-cobro" disabled
        class="px-6 py-2 bg-emerald-600 text-white font-semibold rounded-lg hover:bg-emerald-700 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
        Confirmar cobro
      </button>
    </div>
  </div>
</div>
