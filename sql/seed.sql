-- MolinaPOS - Datos de ejemplo
-- Ejecutar después de schema.sql.

SET NAMES utf8mb4;
USE molinapos;

INSERT INTO categorias (nombre, tipo) VALUES
  ('Papelería', 'papeleria'),
  ('Electrónica', 'electronica'),
  ('Perfumería', 'perfumeria'),
  ('Joyería', 'joyeria'),
  ('Bebidas', 'general'),
  ('Dulces', 'general'),
  ('Productos de madera', 'general');

INSERT INTO proveedores (empresa, nombre_contacto, telefono, correo) VALUES
  ('Distribuidora Escolar del Sur', 'Marisol Pérez', '2331234567', 'ventas@distescolar.mx'),
  ('TecnoImport de Puebla', 'Raúl Sánchez', '2229876543', 'contacto@tecnoimport.mx');

INSERT INTO productos (codigo, nombre, categoria_id, proveedor_id, stock, precio_compra, precio) VALUES
  ('7501234567890', 'Cuaderno Profesional Scribe', 1, 1, 15, 28.00, 45.00),
  ('7509876543210', 'Lápiz HB Mirado', 1, 1, 2, 2.50, 5.00),
  ('4549526607831', 'Calculadora Científica Casio', 2, 2, 5, 260.00, 350.00),
  ('7501002345678', 'Borrador Pelikan', 1, 1, 1, 4.00, 8.00);

INSERT INTO detalle_papeleria (producto_id, material) VALUES
  (1, 'papel'),
  (2, 'metal'),
  (4, 'plastico');

INSERT INTO detalle_electronica (producto_id, modelo, numero_serie, garantia_meses) VALUES
  (3, 'FX-991LA X', 'SN-CASIO-0001', 12);

-- Usuario administrador de arranque. La contraseña real se define
-- corriendo public/setup.php una sola vez (ver AGENTS.md) — el hash de
-- abajo es solo un valor de relleno hasta que hagas ese paso. setup.php
-- solo funciona mientras el admin conserve este valor de relleno.
INSERT INTO usuarios (username, password_hash, nombre_completo, rol) VALUES
  ('admin', '$2y$10$invalidinvalidinvalidueYQXhPvLhV0i8QJHmS8p1r1o1r1o1r1', 'Héctor Ramiro Molina', 'administrador');
