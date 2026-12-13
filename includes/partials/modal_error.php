<div id="modal-error" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-sm overflow-hidden text-center border-t-8 border-t-red-500">
    <div class="p-8">
      <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
        <i data-lucide="alert-triangle" class="w-8 h-8 text-red-600"></i>
      </div>
      <h2 class="text-2xl font-bold text-slate-800 mb-2">Error</h2>
      <p class="text-slate-600 mb-8" id="modal-error-message"></p>
      <button type="button" onclick="closeModal('modal-error')" class="w-full px-6 py-3 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors">
        Entendido
      </button>
    </div>
  </div>
</div>
