<div id="modal-success" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-sm overflow-hidden text-center border-t-8 border-t-emerald-500">
    <div class="p-8">
      <div class="mx-auto w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mb-6">
        <i data-lucide="check-circle" class="w-8 h-8 text-emerald-600"></i>
      </div>
      <h2 class="text-2xl font-bold text-slate-800 mb-2">¡Éxito!</h2>
      <p class="text-slate-600 mb-8" id="modal-success-message">Operación completada correctamente.</p>
      <!-- Botones de ticket: solo se muestran después de cobrar una venta (showSuccess(msg, true)). -->
      <div id="modal-success-ticket-actions" class="hidden flex-col gap-3">
        <button type="button" id="modal-success-print" class="w-full px-6 py-3 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors">
          Imprimir Ticket
        </button>
        <button type="button" onclick="closeModal('modal-success')" class="w-full px-6 py-3 font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">
          Finalizar sin imprimir
        </button>
      </div>
      <!-- Botón genérico para cualquier otro aviso (producto, usuario, apartado...). -->
      <div id="modal-success-ok-actions" class="flex flex-col gap-3">
        <button type="button" onclick="closeModal('modal-success')" class="w-full px-6 py-3 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors">
          Aceptar
        </button>
      </div>
    </div>
  </div>
</div>
