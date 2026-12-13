-- MolinaPOS - Migración 005 (versión 2.0)
-- 1) Referencia de pago para cobros por transferencia (ventas y pagos de apartados).
-- 2) Categorías Bebidas, Dulces y Productos de madera (tipo 'general', con existencias).
-- La app también la aplica sola la primera vez que se abre Ventas, Inventario,
-- Apartados o el Panel de resumen (asegurarEsquemaV2 en includes/validaciones.php).
-- Correrla a mano es opcional. Si las columnas ya existen, MySQL marca error
-- "Duplicate column" en esas líneas y lo demás se aplica igual.
-- Haz un respaldo antes (MySQL Workbench > Server > Data Export).
SET NAMES utf8mb4;
USE molinapos;

ALTER TABLE ventas
  ADD COLUMN referencia_pago VARCHAR(40) NULL AFTER metodo_pago;

ALTER TABLE apartado_pagos
  ADD COLUMN referencia_pago VARCHAR(40) NULL AFTER metodo_pago;

INSERT IGNORE INTO categorias (nombre, tipo) VALUES
  ('Bebidas', 'general'),
  ('Dulces', 'general'),
  ('Productos de madera', 'general');
