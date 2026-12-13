-- MolinaPOS - Migración 004: proveedores se pueden desactivar sin borrarlos.
-- La app también la aplica sola la primera vez que se abre Proveedores o
-- Inventario (asegurarColumnaActivoProveedores en includes/validaciones.php).
-- Correrla a mano es opcional. Si la columna ya existe, MySQL marca error
-- "Duplicate column" y no pasa nada.
SET NAMES utf8mb4;
USE molinapos;

ALTER TABLE proveedores
  ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1;
