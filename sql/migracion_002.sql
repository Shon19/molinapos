-- MolinaPOS - Migración 002: quitar la categoría "Regalos".
-- Solo para bases creadas con el seed anterior. Si la categoría todavía tiene
-- productos, el DELETE no borra nada (primero reasígnalos a otra categoría).
SET NAMES utf8mb4;
USE molinapos;

DELETE FROM categorias
WHERE nombre = 'Regalos'
  AND NOT EXISTS (SELECT 1 FROM productos p WHERE p.categoria_id = categorias.id);
