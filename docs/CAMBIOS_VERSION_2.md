# MolinaPOS - Cambios de la versión 2.0

## Qué se agregó

1. **Cobro por transferencia**
   - Ventas: en *Nueva venta* se elige "Transferencia" en Método de pago. El cobro es por el total exacto (no hay cambio) y se puede escribir la referencia (folio o clave de rastreo), que es opcional.
   - Apartados: el anticipo y la liquidación se pueden pagar por transferencia, también con referencia opcional.
   - La referencia aparece en el ticket y en la lista de ventas del corte de caja.
2. **Panel "Ventas de hoy" corregido** (BUG-REP-001): ahora suma las ventas directas y el dinero de los apartados del día, igual que el corte de caja.
3. **Avisos de apartados**: en *Apartados* y en el *Panel de resumen* se marcan los apartados vencidos (ya pasó la fecha límite) y los que vencen en los próximos 3 días. Los días se cambian en `config/app.php` (`DIAS_AVISO_APARTADO`).
4. **Categorías nuevas**: Bebidas, Dulces y Productos de madera. Funcionan igual que las demás (con existencias, se venden y se apartan).

## Cómo actualizar tu base de datos

No necesitas borrar nada. La primera vez que abras Ventas, Inventario, Apartados o el Panel de resumen, el sistema agrega solo la columna de referencia y las tres categorías.

Si prefieres hacerlo a mano: haz un respaldo y ejecuta `sql/migracion_005.sql` en MySQL Workbench o phpMyAdmin.

## Archivos modificados

- `public/api/cart.php`, `public/api/apartados_action.php` (cobro y anticipo por transferencia)
- `public/sales.php`, `public/assets/js/sales.js`, `includes/partials/modal_cobrar.php`, `includes/partials/modal_apartar.php`
- `public/apartados.php`, `public/assets/js/apartados.js` (avisos y referencia al liquidar)
- `public/dashboard.php` (ventas de hoy y avisos), `public/corte_caja.php`, `public/ticket.php`
- `includes/validaciones.php` (`asegurarEsquemaV2()` y `referenciaPagoValida()`), `config/app.php`
- `sql/schema.sql`, `sql/seed.sql`, `sql/migracion_005.sql` (nuevo)
- `public/assets/css/tailwind.css` (regenerado con las clases nuevas)

## Pruebas realizadas (ambiente de pruebas con datos ficticios)

- Alta de productos en Bebidas, Dulces y Productos de madera: correcto.
- Venta en efectivo con cambio: correcto (sin cambios respecto a la versión 1.0).
- Venta por transferencia con referencia: se registra con método y referencia; el ticket muestra la referencia.
- Referencia con símbolos no permitidos: rechazada con mensaje.
- Apartado con anticipo por transferencia y referencia: correcto.
- Liquidación de un apartado por transferencia con referencia: correcto.
- Avisos de apartado vencido y por vencer en Apartados y en el panel: correctos.
- "Ventas de hoy" del panel igual al total del corte de caja: correcto.
- Auxiliar: también puede cobrar por transferencia y ve los avisos.
- Base creada con la versión 1.0: se actualiza sola al abrir el sistema y con `migracion_005.sql`.
