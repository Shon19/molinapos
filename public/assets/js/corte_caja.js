document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-cancelar-venta]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.cancelarVenta;
      if (!confirm(`¿Cancelar la venta #${id}? El stock se devolverá al inventario y dejará de contar en el corte.`)) return;

      const form = new FormData();
      form.set('venta_id', id);
      const data = await postForm('api/ventas_cancel.php', form);
      if (!data.ok) {
        showError(data.message);
        return;
      }
      window.location.reload();
    });
  });
});
