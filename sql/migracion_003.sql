-- MolinaPOS - Migración 003: categorías Perfumería y Joyería.
-- Agrega los tipos 'perfumeria' y 'joyeria', sus subtablas de detalle (1 a 1
-- con productos, igual que papelería y electrónica) y las dos categorías.
-- Se puede correr más de una vez sin duplicar nada.
SET NAMES utf8mb4;
USE molinapos;

ALTER TABLE categorias
  MODIFY tipo ENUM('general', 'papeleria', 'electronica', 'perfumeria', 'joyeria')
  NOT NULL DEFAULT 'general';

CREATE TABLE IF NOT EXISTS detalle_perfumeria (
  producto_id INT PRIMARY KEY,
  marca VARCHAR(80) NULL,
  contenido_ml INT NULL,
  concentracion ENUM('edt', 'edp', 'parfum', 'otro') NULL,
  genero ENUM('dama', 'caballero', 'unisex') NULL,
  CONSTRAINT fk_detalle_perfumeria_producto FOREIGN KEY (producto_id)
    REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detalle_joyeria (
  producto_id INT PRIMARY KEY,
  material ENUM('oro', 'plata', 'acero', 'fantasia', 'otro') NULL,
  quilataje INT NULL,
  peso_gramos DECIMAL(6,2) NULL,
  talla VARCHAR(10) NULL,
  CONSTRAINT fk_detalle_joyeria_producto FOREIGN KEY (producto_id)
    REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO categorias (nombre, tipo) VALUES
  ('Perfumería', 'perfumeria'),
  ('Joyería', 'joyeria');
