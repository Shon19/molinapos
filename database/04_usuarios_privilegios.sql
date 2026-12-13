-- =====================================================================
-- BD_MOLINAPOS · Script 04 · ACTIVIDAD 1.3 — Usuarios y privilegios
-- Roles y cuentas de MySQL (distintos de la tabla `usuarios` de la app).
-- Ejecutar con una cuenta administrativa (root).
-- Las contraseñas son de ejemplo para la práctica: cambiarlas antes de un uso real.
-- =====================================================================

-- 7.1 Roles ------------------------------------------------------------
DROP ROLE IF EXISTS 'rol_admin', 'rol_cajero', 'rol_almacen', 'rol_gerente';
CREATE ROLE 'rol_admin', 'rol_cajero', 'rol_almacen', 'rol_gerente';

-- 7.2 Privilegios por rol ----------------------------------------------
-- Administrador: control total de la base.
GRANT ALL PRIVILEGES ON BD_MOLINAPOS.* TO 'rol_admin';

-- Cajero (auxiliar de mostrador): consulta catálogo y registra ventas/apartados
-- solo a través de los procedimientos; no puede modificar productos ni precios.
GRANT SELECT ON BD_MOLINAPOS.productos   TO 'rol_cajero';
GRANT SELECT ON BD_MOLINAPOS.categorias  TO 'rol_cajero';
GRANT SELECT ON BD_MOLINAPOS.ventas      TO 'rol_cajero';
GRANT SELECT ON BD_MOLINAPOS.venta_detalle TO 'rol_cajero';
GRANT SELECT ON BD_MOLINAPOS.apartados   TO 'rol_cajero';
GRANT SELECT ON BD_MOLINAPOS.apartado_pagos TO 'rol_cajero';
GRANT EXECUTE ON PROCEDURE BD_MOLINAPOS.sp_registrar_venta       TO 'rol_cajero';
GRANT EXECUTE ON PROCEDURE BD_MOLINAPOS.sp_agregar_detalle_venta TO 'rol_cajero';
GRANT EXECUTE ON PROCEDURE BD_MOLINAPOS.sp_registrar_apartado    TO 'rol_cajero';
GRANT EXECUTE ON PROCEDURE BD_MOLINAPOS.sp_liquidar_apartado     TO 'rol_cajero';
GRANT EXECUTE ON FUNCTION  BD_MOLINAPOS.fn_total_venta           TO 'rol_cajero';
GRANT EXECUTE ON FUNCTION  BD_MOLINAPOS.fn_saldo_apartado        TO 'rol_cajero';

-- Almacén: administra el inventario (productos, detalles y proveedores).
GRANT SELECT, INSERT, UPDATE ON BD_MOLINAPOS.productos           TO 'rol_almacen';
GRANT SELECT, INSERT, UPDATE ON BD_MOLINAPOS.detalle_papeleria   TO 'rol_almacen';
GRANT SELECT, INSERT, UPDATE ON BD_MOLINAPOS.detalle_electronica TO 'rol_almacen';
GRANT SELECT, INSERT, UPDATE ON BD_MOLINAPOS.detalle_perfumeria  TO 'rol_almacen';
GRANT SELECT, INSERT, UPDATE ON BD_MOLINAPOS.detalle_joyeria     TO 'rol_almacen';
GRANT SELECT, INSERT, UPDATE ON BD_MOLINAPOS.proveedores         TO 'rol_almacen';
GRANT SELECT ON BD_MOLINAPOS.categorias                          TO 'rol_almacen';
GRANT EXECUTE ON PROCEDURE BD_MOLINAPOS.sp_registrar_producto    TO 'rol_almacen';
GRANT EXECUTE ON PROCEDURE BD_MOLINAPOS.sp_productos_bajo_stock  TO 'rol_almacen';

-- Gerente: solo consulta y reportes (no modifica datos).
GRANT SELECT ON BD_MOLINAPOS.* TO 'rol_gerente';
GRANT EXECUTE ON PROCEDURE BD_MOLINAPOS.sp_corte_caja           TO 'rol_gerente';
GRANT EXECUTE ON PROCEDURE BD_MOLINAPOS.sp_productos_bajo_stock TO 'rol_gerente';
GRANT EXECUTE ON FUNCTION  BD_MOLINAPOS.fn_margen_producto      TO 'rol_gerente';

-- 7.3 Cuentas ------------------------------------------------------------
DROP USER IF EXISTS 'molina_admin'@'localhost', 'molina_cajero'@'localhost',
                    'molina_almacen'@'localhost', 'molina_gerente'@'localhost';

CREATE USER 'molina_admin'@'localhost'   IDENTIFIED BY 'CAMBIA_ESTA_CONTRASENA';
CREATE USER 'molina_cajero'@'localhost'  IDENTIFIED BY 'CAMBIA_ESTA_CONTRASENA';
CREATE USER 'molina_almacen'@'localhost' IDENTIFIED BY 'CAMBIA_ESTA_CONTRASENA';
CREATE USER 'molina_gerente'@'localhost' IDENTIFIED BY 'CAMBIA_ESTA_CONTRASENA';

GRANT 'rol_admin'   TO 'molina_admin'@'localhost';
GRANT 'rol_cajero'  TO 'molina_cajero'@'localhost';
GRANT 'rol_almacen' TO 'molina_almacen'@'localhost';
GRANT 'rol_gerente' TO 'molina_gerente'@'localhost';

-- Activa el rol automáticamente al iniciar sesión.
SET DEFAULT ROLE ALL TO 'molina_admin'@'localhost', 'molina_cajero'@'localhost',
                        'molina_almacen'@'localhost', 'molina_gerente'@'localhost';

-- 7.4 Verificación (Evidencia 1.3) ---------------------------------------
SELECT user, host FROM mysql.user WHERE user LIKE 'rol_%' OR user LIKE 'molina_%' ORDER BY user;
SHOW GRANTS FOR 'molina_admin'@'localhost';
SHOW GRANTS FOR 'molina_cajero'@'localhost' USING 'rol_cajero';
SHOW GRANTS FOR 'molina_almacen'@'localhost' USING 'rol_almacen';
SHOW GRANTS FOR 'molina_gerente'@'localhost' USING 'rol_gerente';

-- 7.5 Prueba por usuario (conectarse en Workbench como molina_cajero):
--   Permitido:  SELECT codigo, nombre, precio, stock FROM BD_MOLINAPOS.productos LIMIT 5;
--   Rechazado:  UPDATE BD_MOLINAPOS.productos SET precio = 1 WHERE id = 1;   -> ERROR 1142
--   Rechazado:  DROP TABLE BD_MOLINAPOS.ventas;                              -> ERROR 1142
