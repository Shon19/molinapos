-- =====================================================================
-- BD_MOLINAPOS · Script 01 · ACTIVIDAD 1.1 — Creación de la base de datos
-- Proyecto: MolinaPOS (punto de venta de Novedades Molina)
-- Motor: MySQL 8.0 · Herramienta: MySQL Workbench · Puerto 3306 (MySQL80)
-- IMPORTANTE: el script inicia con DROP DATABASE IF EXISTS BD_MOLINAPOS.
-- No afecta a la base `molinapos` que usa la aplicación en XAMPP (puerto 3307).
-- =====================================================================

DROP DATABASE IF EXISTS BD_MOLINAPOS;

CREATE DATABASE BD_MOLINAPOS
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_0900_ai_ci;

USE BD_MOLINAPOS;

SET NAMES utf8mb4;

-- Categorías de productos
-- `tipo` decide qué subtabla de detalle usa la categoría. Así el código no
-- depende de cómo esté escrito el nombre ("Papelería" con o sin acento).
CREATE TABLE categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE,
  tipo ENUM('general', 'papeleria', 'electronica', 'perfumeria', 'joyeria') NOT NULL DEFAULT 'general'
) ENGINE=InnoDB;

-- Proveedores (RF-04)
CREATE TABLE proveedores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa VARCHAR(100) NOT NULL,
  nombre_contacto VARCHAR(100) NULL,
  telefono VARCHAR(20) NULL,
  correo VARCHAR(100) NULL
) ENGINE=InnoDB;

-- Usuarios del sistema (RF-01). "administrador" / "auxiliar" tal como los
-- nombra Fase II. La contraseña se guarda con password_hash() (bcrypt),
-- nunca en texto plano.
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nombre_completo VARCHAR(150) NOT NULL,
  rol ENUM('administrador', 'auxiliar') NOT NULL DEFAULT 'auxiliar',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Catálogo de productos / inventario (RF-03)
CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(50) NOT NULL UNIQUE,
  nombre VARCHAR(150) NOT NULL,
  categoria_id INT NOT NULL,
  proveedor_id INT NULL,
  stock INT NOT NULL DEFAULT 0,
  precio_compra DECIMAL(10,2) NULL,
  precio DECIMAL(10,2) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id)
    REFERENCES categorias(id) ON UPDATE CASCADE,
  CONSTRAINT fk_productos_proveedor FOREIGN KEY (proveedor_id)
    REFERENCES proveedores(id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_productos_nombre ON productos(nombre);

-- Atributos propios de productos de Electrónica (RF-10: modelo, número de
-- serie y periodo de garantía). Relación 1 a 1 con productos.
CREATE TABLE detalle_electronica (
  producto_id INT PRIMARY KEY,
  modelo VARCHAR(100) NULL,
  numero_serie VARCHAR(100) NULL,
  garantia_meses INT NULL,
  CONSTRAINT fk_detalle_electronica_producto FOREIGN KEY (producto_id)
    REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Atributos propios de productos de Papelería.
CREATE TABLE detalle_papeleria (
  producto_id INT PRIMARY KEY,
  material ENUM('papel', 'plastico', 'carton', 'metal', 'otro') NULL,
  CONSTRAINT fk_detalle_papeleria_producto FOREIGN KEY (producto_id)
    REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Atributos propios de productos de Perfumería.
CREATE TABLE detalle_perfumeria (
  producto_id INT PRIMARY KEY,
  marca VARCHAR(80) NULL,
  contenido_ml INT NULL,
  concentracion ENUM('edt', 'edp', 'parfum', 'otro') NULL,
  genero ENUM('dama', 'caballero', 'unisex') NULL,
  CONSTRAINT fk_detalle_perfumeria_producto FOREIGN KEY (producto_id)
    REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Atributos propios de productos de Joyería (quilataje solo aplica al oro).
CREATE TABLE detalle_joyeria (
  producto_id INT PRIMARY KEY,
  material ENUM('oro', 'plata', 'acero', 'fantasia', 'otro') NULL,
  quilataje INT NULL,
  peso_gramos DECIMAL(6,2) NULL,
  talla VARCHAR(10) NULL,
  CONSTRAINT fk_detalle_joyeria_producto FOREIGN KEY (producto_id)
    REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Ventas directas, cobradas de inmediato (RF-06). Los apartados son una
-- entidad separada (ver tabla `apartados`), tal como se modeló en Fase III.
CREATE TABLE ventas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  metodo_pago ENUM('efectivo', 'transferencia') NOT NULL DEFAULT 'efectivo',
  total DECIMAL(10,2) NOT NULL,
  estado ENUM('cobrada', 'cancelada') NOT NULL DEFAULT 'cobrada',
  fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_cancelacion TIMESTAMP NULL DEFAULT NULL,
  cancelada_por INT NULL,
  CONSTRAINT fk_ventas_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON UPDATE CASCADE,
  CONSTRAINT fk_ventas_cancelada_por FOREIGN KEY (cancelada_por)
    REFERENCES usuarios(id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_ventas_fecha ON ventas(fecha);

-- Detalle de cada venta, con descuento por línea (RF-06).
CREATE TABLE venta_detalle (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venta_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  descuento_aplicado DECIMAL(10,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_detalle_venta FOREIGN KEY (venta_id)
    REFERENCES ventas(id) ON DELETE CASCADE,
  CONSTRAINT fk_detalle_producto FOREIGN KEY (producto_id)
    REFERENCES productos(id) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Apartados de mercancía (RF-09): anticipo, saldo pendiente y fecha límite.
-- Al registrarse se descuenta el stock igual que una venta (la mercancía
-- queda reservada); si se cancela, el stock se restituye.
CREATE TABLE apartados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  cliente_nombre VARCHAR(150) NOT NULL,
  cliente_telefono VARCHAR(20) NULL,
  total DECIMAL(10,2) NOT NULL,
  anticipo DECIMAL(10,2) NOT NULL,
  saldo_pendiente DECIMAL(10,2) NOT NULL,
  fecha_limite DATE NOT NULL,
  estado ENUM('pendiente', 'liquidado', 'cancelado') NOT NULL DEFAULT 'pendiente',
  fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_liquidacion TIMESTAMP NULL DEFAULT NULL,
  fecha_cancelacion TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT fk_apartados_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE apartado_detalle (
  id INT AUTO_INCREMENT PRIMARY KEY,
  apartado_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_apartado_detalle_apartado FOREIGN KEY (apartado_id)
    REFERENCES apartados(id) ON DELETE CASCADE,
  CONSTRAINT fk_apartado_detalle_producto FOREIGN KEY (producto_id)
    REFERENCES productos(id) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Movimientos de dinero de los apartados: anticipo al registrarlo, pago del
-- saldo al liquidarlo y devolución del anticipo si se cancela. Cada uno con su
-- fecha y método de pago, para que el corte de caja cuadre por día y por
-- efectivo/transferencia. Las devoluciones se guardan con monto negativo.
CREATE TABLE apartado_pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  apartado_id INT NOT NULL,
  usuario_id INT NOT NULL,
  tipo ENUM('anticipo', 'liquidacion', 'devolucion') NOT NULL,
  metodo_pago ENUM('efectivo', 'transferencia') NOT NULL DEFAULT 'efectivo',
  monto DECIMAL(10,2) NOT NULL,
  fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_apartado_pagos_apartado FOREIGN KEY (apartado_id)
    REFERENCES apartados(id) ON DELETE CASCADE,
  CONSTRAINT fk_apartado_pagos_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_apartado_pagos_fecha ON apartado_pagos(fecha);

-- Intentos fallidos de inicio de sesión (bloqueo temporal por fuerza bruta).
CREATE TABLE login_intentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_intentos_username (username, fecha),
  INDEX idx_login_intentos_ip (ip, fecha)
) ENGINE=InnoDB;

-- Bitácora de cambios de precio (la llena el disparador trg_auditar_precio, Actividad 1.2).
CREATE TABLE bitacora_precios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  precio_anterior DECIMAL(10,2) NOT NULL,
  precio_nuevo DECIMAL(10,2) NOT NULL,
  usuario_mysql VARCHAR(100) NOT NULL,
  fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bitacora_precios_producto FOREIGN KEY (producto_id)
    REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Restricciones de dominio (CHECK, disponibles desde MySQL 8.0.16).
ALTER TABLE productos
  ADD CONSTRAINT chk_productos_stock CHECK (stock >= 0),
  ADD CONSTRAINT chk_productos_precio CHECK (precio >= 0);
ALTER TABLE venta_detalle
  ADD CONSTRAINT chk_venta_detalle_cantidad CHECK (cantidad > 0);
ALTER TABLE apartado_detalle
  ADD CONSTRAINT chk_apartado_detalle_cantidad CHECK (cantidad > 0);

-- =====================================================================
-- DATOS INICIALES
-- =====================================================================
INSERT INTO categorias (nombre, tipo) VALUES
  ('Papelería', 'papeleria'),
  ('Electrónica', 'electronica'),
  ('Perfumería', 'perfumeria'),
  ('Joyería', 'joyeria');

INSERT INTO proveedores (empresa, nombre_contacto, telefono, correo) VALUES
  ('Distribuidora Escolar del Sur', 'Marisol Pérez', '2331234567', 'ventas@distescolar.mx'),
  ('TecnoImport de Puebla', 'Raúl Sánchez', '2229876543', 'contacto@tecnoimport.mx');

-- Usuarios de la APLICACIÓN (no son usuarios de MySQL; ver Actividad 1.3).
-- El hash es un valor de relleno: la contraseña real la define la app.
INSERT INTO usuarios (username, password_hash, nombre_completo, rol) VALUES
  ('admin', '$2y$10$invalidinvalidinvalidueYQXhPvLhV0i8QJHmS8p1r1o1r1o1r1', 'Héctor Ramiro Molina', 'administrador'),
  ('cajero1', '$2y$10$invalidinvalidinvalidueYQXhPvLhV0i8QJHmS8p1r1o1r1o1r1', 'Auxiliar de Caja', 'auxiliar');

-- 4 productos de ejemplo del sistema
INSERT INTO productos (codigo, nombre, categoria_id, proveedor_id, stock, precio_compra, precio) VALUES
  ('7501234567890', 'Cuaderno Profesional Scribe', 1, 1, 15, 28.00, 45.00),
  ('7509876543210', 'Lápiz HB Mirado', 1, 1, 2, 2.50, 5.00),
  ('4549526607831', 'Calculadora Científica Casio', 2, 2, 5, 260.00, 350.00),
  ('7501002345678', 'Borrador Pelikan', 1, 1, 1, 4.00, 8.00);

INSERT INTO detalle_papeleria (producto_id, material) VALUES (1, 'papel'), (2, 'metal'), (4, 'plastico');
INSERT INTO detalle_electronica (producto_id, modelo, numero_serie, garantia_meses) VALUES (3, 'FX-991LA X', 'SN-CASIO-0001', 12);

-- 30 productos reales importados del Excel Productos_15_Papeleria_Electronica_1.xlsx
INSERT INTO productos (codigo, nombre, categoria_id, proveedor_id, stock, precio_compra, precio) VALUES
  ('1060077', 'CARTULINA CASCARON APSA ENTERO 69 X 1', 1, 1, 25, 27.23, 41.00),
  ('1060079', 'CARTULINA CASCARON APSA 1/4 34.5 X 56 58', 1, 1, 50, 6.81, 11.00),
  ('1972374', 'ROLLO DE PELICULA AUTOADHERIBLE DELT', 1, 1, 3, 121.60, 183.00),
  ('1640089', 'LAPIZ ADHESIVO DIXON 8 GR 2959', 1, 1, 30, 6.80, 18.00),
  ('2110001', 'LAPIZ ADHESIVO PRITT 11 GRS PS-914866', 1, 1, 24, 11.14, 22.00),
  ('1060602', 'FOLDER DE CARTULINA T/CARTA CREMA FIL', 1, 1, 100, 1.67, 5.00),
  ('3060602', 'JUEGO DE GEOMETRIA MAPED IRROMPIBLE', 1, 1, 2, 139.23, 209.00),
  ('6370612', 'CUADERNO TORRE 29862 PROFESIONAL LIS', 1, 1, 7, 37.60, 57.00),
  ('1280013', 'COLORES NORMA 12 LARGOS 547072', 1, 1, 3, 84.17, 127.00),
  ('1220120', 'COLORES BIC CONTE EVOLUTION C/12 + 2 6', 1, 1, 3, 79.04, 119.00),
  ('1060080', 'CARTULINA CASCARON APSA 1/8 34.5 X 28', 1, 1, 50, 3.40, 6.00),
  ('6500447', 'COLORES MENDOZA REDONDO MINA 4MM C', 1, 1, 5, 38.89, 59.00),
  ('2940309', 'GOMA PELIKAN MIGAJON STRIKE 20 0603080', 1, 1, 20, 7.58, 14.00),
  ('1971305', 'SACAPUNTAS BARRILITO PLASTICO ESCOLA', 1, 1, 50, 2.17, 5.00),
  ('2940118', 'COLORES PELIKAN DE 12 LARGOS 30330300', 1, 1, 3, 53.67, 81.00),
  ('6977362010364', 'Audífonos inalámbricos G-TiDE OWS 8 Negro', 2, 2, 4, 200.00, 400.00),
  ('6977362011057', 'Audífonos inalámbricos G-TiDE DWS1 Negro', 2, 2, 7, 200.00, 400.00),
  ('6977362011064', 'Audífonos inalámbricos G-TiDE DWS1 Blanco', 2, 2, 3, 200.00, 400.00),
  ('6977362012672', 'Audífonos inalámbricos G-TiDE Colorbeats Negro', 2, 2, 9, 175.00, 350.00),
  ('6977362012689', 'Audífonos inalámbricos G-TiDE Colorbeats Plata', 2, 2, 2, 175.00, 350.00),
  ('6977362013754', 'Audífonos inalámbricos G-TiDE L21 Negro', 2, 2, 6, 75.00, 150.00),
  ('6977362013761', 'Audífonos inalámbricos G-TiDE L21 Blanco', 2, 2, 5, 75.00, 150.00),
  ('6972287016835', 'Audífonos inalámbricos G-TiDE L21 Blanco (lote PRC)', 2, 2, 1, 75.00, 150.00),
  ('6977362012245', 'Audífonos inalámbricos G-TiDE Clip 1 Negro', 2, 2, 8, 100.00, 200.00),
  ('6977362013440', 'Audífonos inalámbricos G-TiDE Future Clip Negro', 2, 2, 8, 209.50, 419.00),
  ('6977362010074', 'Reloj inteligente G-TiDE Power Negro', 2, 2, 1, 549.50, 1099.00),
  ('6977362010081', 'Reloj inteligente G-TiDE Power Plata', 2, 2, 1, 549.50, 1099.00),
  ('6977362010142', 'Bocina con sintonizador G-TiDE SH80 Gris', 2, 2, 4, 749.50, 1499.00),
  ('6977362010258', 'Bocina con sintonizador FM G-TiDE SV30 Gris', 2, 2, 2, 174.50, 349.00),
  ('6977362010111', 'Bocina con sintonizador G-TiDE SV80 Negro', 2, 2, 7, 674.50, 1349.00);

INSERT INTO detalle_papeleria (producto_id, material)
SELECT p.id, x.material FROM productos p JOIN (
SELECT '1060077' AS codigo, 'carton' AS material
  UNION ALL SELECT '1060079' AS codigo, 'carton' AS material
  UNION ALL SELECT '1972374' AS codigo, 'plastico' AS material
  UNION ALL SELECT '1640089' AS codigo, 'otro' AS material
  UNION ALL SELECT '2110001' AS codigo, 'otro' AS material
  UNION ALL SELECT '1060602' AS codigo, 'carton' AS material
  UNION ALL SELECT '3060602' AS codigo, 'plastico' AS material
  UNION ALL SELECT '6370612' AS codigo, 'papel' AS material
  UNION ALL SELECT '1280013' AS codigo, 'otro' AS material
  UNION ALL SELECT '1220120' AS codigo, 'otro' AS material
  UNION ALL SELECT '1060080' AS codigo, 'carton' AS material
  UNION ALL SELECT '6500447' AS codigo, 'otro' AS material
  UNION ALL SELECT '2940309' AS codigo, 'otro' AS material
  UNION ALL SELECT '1971305' AS codigo, 'plastico' AS material
  UNION ALL SELECT '2940118' AS codigo, 'otro' AS material
) x ON x.codigo = p.codigo;

INSERT INTO detalle_electronica (producto_id, modelo, numero_serie, garantia_meses)
SELECT p.id, x.modelo, NULL, x.garantia FROM productos p JOIN (
SELECT '6977362010364' AS codigo, 'OWS 8' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362011057' AS codigo, 'DWS1' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362011064' AS codigo, 'DWS1' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362012672' AS codigo, 'Colorbeats' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362012689' AS codigo, 'Colorbeats' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362013754' AS codigo, 'L21' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362013761' AS codigo, 'L21' AS modelo, 12 AS garantia
  UNION ALL SELECT '6972287016835' AS codigo, 'L21' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362012245' AS codigo, 'Clip 1' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362013440' AS codigo, 'Future Clip' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362010074' AS codigo, 'Power' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362010081' AS codigo, 'Power' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362010142' AS codigo, 'SH80' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362010258' AS codigo, 'SV30' AS modelo, 12 AS garantia
  UNION ALL SELECT '6977362010111' AS codigo, 'SV80' AS modelo, 12 AS garantia
) x ON x.codigo = p.codigo;

-- =====================================================================
-- COMPROBACIÓN (Evidencia 1.1)
-- =====================================================================
-- SHOW DATABASES;
-- USE BD_MOLINAPOS;
-- SHOW TABLES;
-- DESCRIBE productos;
-- DESCRIBE ventas;
-- DESCRIBE apartados;
-- SELECT * FROM categorias;
-- SELECT * FROM proveedores;
-- SELECT id, username, nombre_completo, rol FROM usuarios;
-- SELECT c.nombre AS categoria, COUNT(*) AS productos FROM productos p JOIN categorias c ON c.id = p.categoria_id GROUP BY c.nombre;
