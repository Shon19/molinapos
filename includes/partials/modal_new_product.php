<?php
/** @var array $categorias */
/** @var array $proveedores */
?>
<div id="modal-new-product" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-lg overflow-hidden max-h-[90vh] flex flex-col">
    <form id="form-new-product" class="flex flex-col overflow-hidden" novalidate>
      <!-- Vacío = alta nueva; con id = edición del producto (Paso 3). -->
      <input type="hidden" name="id" id="np-id" value="">
      <input type="hidden" name="accion" value="guardar">
      <div class="p-6 border-b border-slate-100">
        <h2 id="np-titulo" class="text-xl font-bold text-slate-800">Agregar Nuevo Producto</h2>
      </div>
      <div class="p-6 space-y-4 overflow-y-auto">
        <p id="new-product-error" class="hidden text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2"></p>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Código de Barras</label>
          <input type="text" name="codigo" id="np-codigo" required maxlength="50" autocomplete="off" pattern="[A-Za-z0-9]+" title="Solo números y letras" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Ej. 7501234567890">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Nombre del Artículo</label>
          <input type="text" name="nombre" required maxlength="150" autocomplete="off" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Ej. Cuaderno Profesional">
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Categoría</label>
            <select name="categoria_id" id="np-categoria" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all bg-white">
              <option value="">Selecciona una categoría</option>
              <?php foreach ($categorias as $c): ?>
                <option value="<?= (int)$c['id'] ?>" data-tipo="<?= h($c['tipo']) ?>"><?= h($c['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Proveedor</label>
            <select name="proveedor_id" id="np-proveedor" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all bg-white">
              <option value="">Selecciona un proveedor</option>
              <?php foreach ($proveedores as $p): ?>
                <option value="<?= (int)$p['id'] ?>"><?= h($p['empresa']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Precio Compra</label>
            <div class="relative">
              <span class="absolute left-3 top-2.5 text-slate-400">$</span>
              <input type="number" name="precio_compra" min="0" step="0.01" inputmode="decimal" class="w-full pl-7 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="0.00">
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Precio Venta</label>
            <div class="relative">
              <span class="absolute left-3 top-2.5 text-slate-400">$</span>
              <input type="number" name="precio" required min="0" step="0.01" inputmode="decimal" class="w-full pl-7 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="0.00">
            </div>
          </div>
        </div>
        <div>
          <label id="np-stock-label" class="block text-sm font-medium text-slate-700 mb-1">Stock Inicial</label>
          <input type="number" name="stock" min="0" step="1" inputmode="numeric" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="0">
        </div>

        <div id="np-campo-papeleria" class="hidden border-t border-slate-100 pt-4">
          <label class="block text-sm font-medium text-slate-700 mb-1">Material</label>
          <select name="material" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all bg-white">
            <option value="papel">Papel</option>
            <option value="plastico">Plástico</option>
            <option value="carton">Cartón</option>
            <option value="metal">Metal</option>
            <option value="otro">Otro</option>
          </select>
        </div>

        <div id="np-campo-electronica" class="hidden border-t border-slate-100 pt-4 space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Modelo</label>
            <input type="text" name="modelo" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Ej. FX-991LA X">
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Número de Serie</label>
              <input type="text" name="numero_serie" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Opcional">
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Garantía (meses)</label>
              <input type="number" name="garantia_meses" min="0" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Ej. 12">
            </div>
          </div>
        </div>

        <div id="np-campo-perfumeria" class="hidden border-t border-slate-100 pt-4 space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Marca</label>
              <input type="text" name="perf_marca" maxlength="80" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Ej. Carolina Herrera">
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Contenido (ml)</label>
              <input type="number" name="contenido_ml" min="1" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Ej. 100">
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Concentración</label>
              <select name="concentracion" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all bg-white">
                <option value="">Sin especificar</option>
                <option value="edt">Eau de Toilette (EDT)</option>
                <option value="edp">Eau de Parfum (EDP)</option>
                <option value="parfum">Parfum</option>
                <option value="otro">Otro</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Género</label>
              <select name="genero" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all bg-white">
                <option value="">Sin especificar</option>
                <option value="dama">Dama</option>
                <option value="caballero">Caballero</option>
                <option value="unisex">Unisex</option>
              </select>
            </div>
          </div>
        </div>

        <div id="np-campo-joyeria" class="hidden border-t border-slate-100 pt-4 space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Material</label>
              <select name="joya_material" id="np-joya-material" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all bg-white">
                <option value="">Sin especificar</option>
                <option value="oro">Oro</option>
                <option value="plata">Plata</option>
                <option value="acero">Acero</option>
                <option value="fantasia">Fantasía</option>
                <option value="otro">Otro</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Quilataje (solo oro)</label>
              <input type="number" name="quilataje" id="np-quilataje" min="1" max="24" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Ej. 14">
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Peso (gramos)</label>
              <input type="number" name="peso_gramos" min="0" step="0.01" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Ej. 3.50">
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Talla / Medida</label>
              <input type="text" name="talla" maxlength="10" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all" placeholder="Ej. 7 o 45 cm">
            </div>
          </div>
        </div>
      </div>
      <div class="p-6 border-t border-slate-100 bg-slate-50 flex justify-end gap-3">
        <button type="button" onclick="closeModal('modal-new-product')" class="px-4 py-2 font-medium text-slate-500 hover:text-slate-700 transition-colors">
          Cancelar
        </button>
        <button type="submit" class="px-6 py-2 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors flex items-center gap-2">
          <i data-lucide="check-circle" class="w-4.5 h-4.5"></i> <span id="np-guardar-texto">Guardar Producto</span>
        </button>
      </div>
    </form>
  </div>
</div>
