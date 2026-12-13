-- =====================================================================
-- BD_MOLINAPOS · Script 03 · Pruebas de la Actividad 1.2
-- Ejecutar bloque por bloque y guardar la captura de cada resultado.
-- =====================================================================
USE BD_MOLINAPOS;

-- 6.4 Funciones -------------------------------------------------------
SELECT nombre, precio_compra, precio, fn_margen_producto(id) AS margen_pct
FROM productos WHERE codigo IN ('6977362010142', '1060077', '7501234567890');

-- 6.5 Venta completa: procedimiento + disparadores --------------------
SELECT id, nombre, stock FROM productos WHERE codigo IN ('6977362013754', '1640089');  -- stock ANTES

CALL sp_registrar_venta(1, 'efectivo', @venta);
CALL sp_agregar_detalle_venta(@venta, (SELECT id FROM productos WHERE codigo = '6977362013754'), 2, 0);      -- 2 audífonos L21
CALL sp_agregar_detalle_venta(@venta, (SELECT id FROM productos WHERE codigo = '1640089'), 3, 4.00);     -- 3 lápiz adhesivo, $4 desc.

SELECT @venta AS venta_id, fn_total_venta(@venta) AS total_funcion, total AS total_tabla FROM ventas WHERE id = @venta;
SELECT * FROM venta_detalle WHERE venta_id = @venta;
SELECT id, nombre, stock FROM productos WHERE codigo IN ('6977362013754', '1640089');  -- stock DESPUÉS (bajó)

-- 6.6 Disparador que impide vender sin existencias (debe dar ERROR 1644) --
CALL sp_agregar_detalle_venta(@venta, (SELECT id FROM productos WHERE codigo = '6977362010074'), 5, 0);  -- solo hay 1 reloj

-- 6.7 Apartado: registrar, consultar saldo y liquidar ------------------
CALL sp_registrar_apartado(1, 'Cliente de Prueba', '2331112233',
     (SELECT id FROM productos WHERE codigo = '6977362010142'), 1, 750.00, 'efectivo', CURRENT_DATE + INTERVAL 15 DAY, @ap);
SELECT id, cliente_nombre, total, anticipo, fn_saldo_apartado(id) AS saldo, estado FROM apartados WHERE id = @ap;
CALL sp_liquidar_apartado(@ap, 1, 'transferencia');
SELECT id, total, saldo_pendiente, estado, fecha_liquidacion FROM apartados WHERE id = @ap;
SELECT * FROM apartado_pagos WHERE apartado_id = @ap;

-- Anticipo menor al 50 % (debe dar ERROR 1644)
CALL sp_registrar_apartado(1, 'Cliente X', NULL,
     (SELECT id FROM productos WHERE codigo = '6977362010142'), 1, 100.00, 'efectivo', CURRENT_DATE + INTERVAL 5 DAY, @ap2);

-- 6.8 Cancelación de venta: el disparador regresa el stock -------------
CALL sp_cancelar_venta(@venta, 1);
SELECT id, estado, fecha_cancelacion FROM ventas WHERE id = @venta;
SELECT id, nombre, stock FROM productos WHERE codigo IN ('6977362013754', '1640089');  -- stock restituido

-- 6.9 Disparador de bitácora de precios ---------------------------------
UPDATE productos SET precio = 45.00 WHERE codigo = '1060077';
SELECT * FROM bitacora_precios;

-- 6.10 Reportes ----------------------------------------------------------
CALL sp_productos_bajo_stock(3);
CALL sp_corte_caja(CURRENT_DATE, CURRENT_DATE);
