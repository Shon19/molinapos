-- MolinaPOS - Esquema de base de datos
-- Alineado con el ERD de Fase I y los requisitos funcionales de Fase II.
-- Ejecutar este script completo en MySQL Workbench (o en phpMyAdmin) para crear la base.

-- Asegura que los acentos se guarden bien sin importar el cliente usado.
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS molinapos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE molinapos;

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
  correo VARCHAR(100) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1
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
  -- Folio o clave de rastreo cuando se paga por transferencia (opcional).
  referencia_pago VARCHAR(40) NULL,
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
  referencia_pago VARCHAR(40) NULL,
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
