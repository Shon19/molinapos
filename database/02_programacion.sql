-- =====================================================================
-- BD_MOLINAPOS · Script 02 · ACTIVIDAD 1.2 — Programación de la base de datos
-- Funciones, procedimientos almacenados y disparadores.
-- Ejecutar DESPUÉS del script 01 (los objetos dependen de las tablas).
-- =====================================================================
USE BD_MOLINAPOS;

-- ---------------------------------------------------------------------
-- 6.1 FUNCIONES
-- ---------------------------------------------------------------------
DROP FUNCTION IF EXISTS fn_total_venta;
DROP FUNCTION IF EXISTS fn_saldo_apartado;
DROP FUNCTION IF EXISTS fn_margen_producto;

DELIMITER $$

-- Total de una venta = suma de los subtotales de su detalle.
CREATE FUNCTION fn_total_venta(p_venta_id INT)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(10,2);
  SELECT COALESCE(SUM(subtotal), 0) INTO v_total
  FROM venta_detalle
  WHERE venta_id = p_venta_id;
  RETURN v_total;
END$$

-- Saldo pendiente de un apartado = total - (anticipo + liquidaciones + devoluciones).
CREATE FUNCTION fn_saldo_apartado(p_apartado_id INT)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(10,2);
  DECLARE v_pagado DECIMAL(10,2);
  SELECT total INTO v_total FROM apartados WHERE id = p_apartado_id;
  SELECT COALESCE(SUM(monto), 0) INTO v_pagado
  FROM apartado_pagos
  WHERE apartado_id = p_apartado_id AND tipo IN ('anticipo', 'liquidacion');
  RETURN GREATEST(COALESCE(v_total, 0) - v_pagado, 0);
END$$

-- Margen de ganancia (%) de un producto = (precio venta - precio compra) / precio venta * 100.
CREATE FUNCTION fn_margen_producto(p_producto_id INT)
RETURNS DECIMAL(6,2)
READS SQL DATA
BEGIN
  DECLARE v_precio DECIMAL(10,2);
  DECLARE v_compra DECIMAL(10,2);
  SELECT precio, precio_compra INTO v_precio, v_compra FROM productos WHERE id = p_producto_id;
  IF v_precio IS NULL OR v_precio = 0 OR v_compra IS NULL THEN
    RETURN NULL;
  END IF;
  RETURN ROUND((v_precio - v_compra) / v_precio * 100, 2);
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- 6.3 DISPARADORES (se crean antes que los procedimientos porque
--     los procedimientos de venta y apartado se apoyan en ellos)
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_validar_stock_venta;
DROP TRIGGER IF EXISTS trg_descontar_stock_venta;
DROP TRIGGER IF EXISTS trg_cancelar_venta_restituye;
DROP TRIGGER IF EXISTS trg_apartado_reserva_stock;
DROP TRIGGER IF EXISTS trg_auditar_precio;

DELIMITER $$

-- BEFORE INSERT venta_detalle: impide vender más de lo que hay en existencia
-- y calcula el subtotal de la línea.
CREATE TRIGGER trg_validar_stock_venta
BEFORE INSERT ON venta_detalle
FOR EACH ROW
BEGIN
  DECLARE v_stock INT;
  SELECT stock INTO v_stock FROM productos WHERE id = NEW.producto_id FOR UPDATE;
  IF v_stock IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto no existe.';
  END IF;
  IF NEW.cantidad > v_stock THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Existencias insuficientes para la venta.';
  END IF;
  SET NEW.subtotal = ROUND(NEW.precio_unitario * NEW.cantidad - NEW.descuento_aplicado, 2);
END$$

-- AFTER INSERT venta_detalle: descuenta el stock y recalcula el total de la venta.
CREATE TRIGGER trg_descontar_stock_venta
AFTER INSERT ON venta_detalle
FOR EACH ROW
BEGIN
  UPDATE productos SET stock = stock - NEW.cantidad WHERE id = NEW.producto_id;
  UPDATE ventas SET total = fn_total_venta(NEW.venta_id) WHERE id = NEW.venta_id;
END$$

-- AFTER UPDATE ventas: si la venta pasa a 'cancelada', regresa la mercancía al inventario.
CREATE TRIGGER trg_cancelar_venta_restituye
AFTER UPDATE ON ventas
FOR EACH ROW
BEGIN
  IF OLD.estado = 'cobrada' AND NEW.estado = 'cancelada' THEN
    UPDATE productos p
    JOIN venta_detalle d ON d.producto_id = p.id
    SET p.stock = p.stock + d.cantidad
    WHERE d.venta_id = NEW.id;
  END IF;
END$$

-- BEFORE INSERT apartado_detalle: valida existencias y reserva (descuenta) el stock.
CREATE TRIGGER trg_apartado_reserva_stock
BEFORE INSERT ON apartado_detalle
FOR EACH ROW
BEGIN
  DECLARE v_stock INT;
  SELECT stock INTO v_stock FROM productos WHERE id = NEW.producto_id FOR UPDATE;
  IF v_stock IS NULL OR NEW.cantidad > v_stock THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Existencias insuficientes para apartar.';
  END IF;
  SET NEW.subtotal = ROUND(NEW.precio_unitario * NEW.cantidad, 2);
  UPDATE productos SET stock = stock - NEW.cantidad WHERE id = NEW.producto_id;
END$$

-- AFTER UPDATE productos: deja registro en la bitácora cada vez que cambia el precio.
CREATE TRIGGER trg_auditar_precio
AFTER UPDATE ON productos
FOR EACH ROW
BEGIN
  IF OLD.precio <> NEW.precio THEN
    INSERT INTO bitacora_precios (producto_id, precio_anterior, precio_nuevo, usuario_mysql)
    VALUES (NEW.id, OLD.precio, NEW.precio, CURRENT_USER());
  END IF;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- 6.2 PROCEDIMIENTOS ALMACENADOS
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_registrar_producto;
DROP PROCEDURE IF EXISTS sp_registrar_venta;
DROP PROCEDURE IF EXISTS sp_agregar_detalle_venta;
DROP PROCEDURE IF EXISTS sp_cancelar_venta;
DROP PROCEDURE IF EXISTS sp_registrar_apartado;
DROP PROCEDURE IF EXISTS sp_liquidar_apartado;
DROP PROCEDURE IF EXISTS sp_cancelar_apartado;
DROP PROCEDURE IF EXISTS sp_productos_bajo_stock;
DROP PROCEDURE IF EXISTS sp_corte_caja;

DELIMITER $$

-- Registra un producto nuevo validando código único y precios.
CREATE PROCEDURE sp_registrar_producto(
  IN p_codigo VARCHAR(50), IN p_nombre VARCHAR(150), IN p_categoria_id INT,
  IN p_proveedor_id INT, IN p_stock INT, IN p_precio_compra DECIMAL(10,2),
  IN p_precio DECIMAL(10,2), OUT p_producto_id INT)
BEGIN
  IF EXISTS (SELECT 1 FROM productos WHERE codigo = p_codigo) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ya existe un producto con ese código.';
  END IF;
  IF p_precio < 0 OR p_stock < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Precio y stock deben ser mayores o iguales a 0.';
  END IF;
  INSERT INTO productos (codigo, nombre, categoria_id, proveedor_id, stock, precio_compra, precio)
  VALUES (p_codigo, p_nombre, p_categoria_id, p_proveedor_id, p_stock, p_precio_compra, p_precio);
  SET p_producto_id = LAST_INSERT_ID();
END$$

-- Abre una venta (encabezado). El total lo va calculando el disparador del detalle.
CREATE PROCEDURE sp_registrar_venta(
  IN p_usuario_id INT, IN p_metodo_pago VARCHAR(20), OUT p_venta_id INT)
BEGIN
  IF p_metodo_pago NOT IN ('efectivo', 'transferencia') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Método de pago no válido.';
  END IF;
  INSERT INTO ventas (usuario_id, metodo_pago, total) VALUES (p_usuario_id, p_metodo_pago, 0);
  SET p_venta_id = LAST_INSERT_ID();
END$$

-- Agrega un producto a la venta con el precio vigente y un descuento por línea.
CREATE PROCEDURE sp_agregar_detalle_venta(
  IN p_venta_id INT, IN p_producto_id INT, IN p_cantidad INT, IN p_descuento DECIMAL(10,2))
BEGIN
  DECLARE v_precio DECIMAL(10,2);
  SELECT precio INTO v_precio FROM productos WHERE id = p_producto_id AND activo = 1;
  IF v_precio IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Producto no encontrado o inactivo.';
  END IF;
  IF p_descuento > v_precio * p_cantidad THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El descuento no puede ser mayor al importe de la línea.';
  END IF;
  INSERT INTO venta_detalle (venta_id, producto_id, cantidad, precio_unitario, descuento_aplicado, subtotal)
  VALUES (p_venta_id, p_producto_id, p_cantidad, v_precio, p_descuento, 0);
END$$

-- Cancela una venta del día (el disparador regresa el stock).
CREATE PROCEDURE sp_cancelar_venta(IN p_venta_id INT, IN p_usuario_id INT)
BEGIN
  DECLARE v_estado VARCHAR(20);
  DECLARE v_dia DATE;
  SELECT estado, DATE(fecha) INTO v_estado, v_dia FROM ventas WHERE id = p_venta_id;
  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Venta no encontrada.';
  ELSEIF v_estado <> 'cobrada' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La venta ya estaba cancelada.';
  ELSEIF v_dia <> CURRENT_DATE THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se pueden cancelar ventas del día.';
  END IF;
  UPDATE ventas SET estado = 'cancelada', fecha_cancelacion = NOW(), cancelada_por = p_usuario_id
  WHERE id = p_venta_id;
END$$

-- Registra un apartado de un producto con anticipo mínimo del 50 %.
CREATE PROCEDURE sp_registrar_apartado(
  IN p_usuario_id INT, IN p_cliente VARCHAR(150), IN p_telefono VARCHAR(20),
  IN p_producto_id INT, IN p_cantidad INT, IN p_anticipo DECIMAL(10,2),
  IN p_metodo_pago VARCHAR(20), IN p_fecha_limite DATE, OUT p_apartado_id INT)
BEGIN
  DECLARE v_precio DECIMAL(10,2);
  DECLARE v_total DECIMAL(10,2);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT precio INTO v_precio FROM productos WHERE id = p_producto_id AND activo = 1;
  IF v_precio IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Producto no encontrado.';
  END IF;
  SET v_total = ROUND(v_precio * p_cantidad, 2);
  IF TRIM(COALESCE(p_cliente, '')) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El nombre del cliente es obligatorio.';
  ELSEIF p_fecha_limite < CURRENT_DATE THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fecha límite no puede ser anterior a hoy.';
  ELSEIF p_anticipo < ROUND(v_total * 0.50, 2) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El anticipo debe ser de al menos el 50 % del total.';
  ELSEIF p_anticipo > v_total THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El anticipo no puede ser mayor al total.';
  END IF;

  START TRANSACTION;
  INSERT INTO apartados (usuario_id, cliente_nombre, cliente_telefono, total, anticipo, saldo_pendiente, fecha_limite)
  VALUES (p_usuario_id, p_cliente, p_telefono, v_total, p_anticipo, v_total - p_anticipo, p_fecha_limite);
  SET p_apartado_id = LAST_INSERT_ID();
  INSERT INTO apartado_detalle (apartado_id, producto_id, cantidad, precio_unitario, subtotal)
  VALUES (p_apartado_id, p_producto_id, p_cantidad, v_precio, 0);
  INSERT INTO apartado_pagos (apartado_id, usuario_id, tipo, metodo_pago, monto)
  VALUES (p_apartado_id, p_usuario_id, 'anticipo', p_metodo_pago, p_anticipo);
  COMMIT;
END$$

-- Cobra el saldo pendiente y marca el apartado como liquidado.
CREATE PROCEDURE sp_liquidar_apartado(IN p_apartado_id INT, IN p_usuario_id INT, IN p_metodo_pago VARCHAR(20))
BEGIN
  DECLARE v_estado VARCHAR(20);
  DECLARE v_saldo DECIMAL(10,2);
  SELECT estado INTO v_estado FROM apartados WHERE id = p_apartado_id;
  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Apartado no encontrado.';
  ELSEIF v_estado <> 'pendiente' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este apartado ya fue procesado.';
  END IF;
  SET v_saldo = fn_saldo_apartado(p_apartado_id);
  IF v_saldo > 0 THEN
    INSERT INTO apartado_pagos (apartado_id, usuario_id, tipo, metodo_pago, monto)
    VALUES (p_apartado_id, p_usuario_id, 'liquidacion', p_metodo_pago, v_saldo);
  END IF;
  UPDATE apartados SET estado = 'liquidado', saldo_pendiente = 0, fecha_liquidacion = NOW()
  WHERE id = p_apartado_id;
END$$

-- Cancela un apartado: regresa el stock y, si se pide, devuelve el anticipo.
CREATE PROCEDURE sp_cancelar_apartado(IN p_apartado_id INT, IN p_usuario_id INT, IN p_devolver TINYINT)
BEGIN
  DECLARE v_estado VARCHAR(20);
  DECLARE v_anticipo DECIMAL(10,2);
  SELECT estado, anticipo INTO v_estado, v_anticipo FROM apartados WHERE id = p_apartado_id;
  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Apartado no encontrado.';
  ELSEIF v_estado <> 'pendiente' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este apartado ya fue procesado.';
  END IF;
  UPDATE productos p
  JOIN apartado_detalle d ON d.producto_id = p.id
  SET p.stock = p.stock + d.cantidad
  WHERE d.apartado_id = p_apartado_id;
  IF p_devolver = 1 AND v_anticipo > 0 THEN
    INSERT INTO apartado_pagos (apartado_id, usuario_id, tipo, metodo_pago, monto)
    VALUES (p_apartado_id, p_usuario_id, 'devolucion', 'efectivo', -v_anticipo);
  END IF;
  UPDATE apartados SET estado = 'cancelado', fecha_cancelacion = NOW() WHERE id = p_apartado_id;
END$$

-- Lista los productos activos con existencias por debajo del umbral.
CREATE PROCEDURE sp_productos_bajo_stock(IN p_umbral INT)
BEGIN
  SELECT p.codigo, p.nombre, c.nombre AS categoria, p.stock
  FROM productos p JOIN categorias c ON c.id = p.categoria_id
  WHERE p.activo = 1 AND p.stock < p_umbral
  ORDER BY p.stock, p.nombre;
END$$

-- Corte de caja de un periodo: ventas cobradas + movimientos de apartados, por método de pago.
CREATE PROCEDURE sp_corte_caja(IN p_desde DATE, IN p_hasta DATE)
BEGIN
  SELECT metodo_pago,
         SUM(CASE WHEN origen = 'venta' THEN monto ELSE 0 END) AS ventas,
         SUM(CASE WHEN origen = 'apartado' THEN monto ELSE 0 END) AS apartados,
         SUM(monto) AS total
  FROM (
    SELECT 'venta' AS origen, metodo_pago, total AS monto
    FROM ventas
    WHERE estado = 'cobrada' AND fecha >= p_desde AND fecha < p_hasta + INTERVAL 1 DAY
    UNION ALL
    SELECT 'apartado', metodo_pago, monto
    FROM apartado_pagos
    WHERE fecha >= p_desde AND fecha < p_hasta + INTERVAL 1 DAY
  ) m
  GROUP BY metodo_pago WITH ROLLUP;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- COMPROBACIÓN (Evidencia 1.2)
-- ---------------------------------------------------------------------
-- SHOW FUNCTION STATUS WHERE Db = 'BD_MOLINAPOS';
-- SHOW PROCEDURE STATUS WHERE Db = 'BD_MOLINAPOS';
-- SHOW TRIGGERS FROM BD_MOLINAPOS;
