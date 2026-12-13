<!-- Confirmación reutilizable (desactivar producto / proveedor / usuario). Se usa con confirmar() de common.js. -->
<div id="modal-confirm" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-sm overflow-hidden">
    <div class="p-6 text-center">
      <div class="mx-auto w-12 h-12 rounded-full bg-red-50 flex items-center justify-center mb-4">
        <i data-lucide="alert-triangle" class="w-6 h-6 text-red-600"></i>
      </div>
      <h3 id="modal-confirm-titulo" class="text-lg font-bold text-slate-800 mb-2">¿Estás seguro?</h3>
      <p id="modal-confirm-mensaje" class="text-slate-500 text-sm"></p>
    </div>
    <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end gap-3">
      <button type="button" id="modal-confirm-no" class="px-4 py-2 font-medium text-slate-500 hover:text-slate-700">Cancelar</button>
      <button type="button" id="modal-confirm-si" class="px-6 py-2 bg-red-600 whitespace-nowrap text-white font-medium rounded-lg hover:bg-red-700">Sí, continuar</button>
    </div>
  </div>
</div>
