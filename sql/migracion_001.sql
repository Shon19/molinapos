-- MolinaPOS - Migración 001
-- Aplica los cambios de esquema a una base `molinapos` que YA existe (creada
-- con la versión anterior de schema.sql), sin perder datos.
-- Si vas a crear la base desde cero, NO corras esto: usa schema.sql + seed.sql.
--
-- Haz un respaldo antes (MySQL Workbench > Server > Data Export).

SET NAMES utf8mb4;
USE molinapos;

-- 1) Tipo de categoría (reemplaza la comparación por nombre "Papelería").
ALTER TABLE categorias
  ADD COLUMN tipo ENUM('general', 'papeleria', 'electronica') NOT NULL DEFAULT 'general';

UPDATE categorias SET tipo = 'papeleria'   WHERE nombre IN ('Papelería', 'Papeleria');
UPDATE categorias SET tipo = 'electronica' WHERE nombre IN ('Electrónica', 'Electronica');

-- 2) Cancelación de ventas.
ALTER TABLE ventas
  ADD COLUMN fecha_cancelacion TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN cancelada_por INT NULL,
  ADD CONSTRAINT fk_ventas_cancelada_por FOREIGN KEY (cancelada_por)
    REFERENCES usuarios(id) ON UPDATE CASCADE;

CREATE INDEX idx_ventas_fecha ON ventas(fecha);

-- 3) Fechas de liquidación / cancelación de apartados.
ALTER TABLE apartados
  ADD COLUMN fecha_liquidacion TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN fecha_cancelacion TIMESTAMP NULL DEFAULT NULL;

-- 4) Pagos de apartados.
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

-- 5) Intentos de login.
CREATE TABLE login_intentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_intentos_username (username, fecha),
  INDEX idx_login_intentos_ip (ip, fecha)
) ENGINE=InnoDB;

-- 6) Pasar los apartados existentes al nuevo registro de pagos.
--    La versión anterior no guardaba el método de pago ni la fecha en que se
--    liquidó, así que se asume "efectivo" y la fecha del apartado. Revisa estos
--    registros si necesitas cortes históricos exactos.

-- Anticipos de todos los apartados.
INSERT INTO apartado_pagos (apartado_id, usuario_id, tipo, metodo_pago, monto, fecha)
SELECT id, usuario_id, 'anticipo', 'efectivo', anticipo, fecha FROM apartados;

-- Saldo cobrado de los liquidados.
INSERT INTO apartado_pagos (apartado_id, usuario_id, tipo, metodo_pago, monto, fecha)
SELECT id, usuario_id, 'liquidacion', 'efectivo', total - anticipo, fecha
FROM apartados WHERE estado = 'liquidado' AND total > anticipo;

UPDATE apartados SET fecha_liquidacion = fecha WHERE estado = 'liquidado';

-- Los cancelados no contaban en el corte anterior: se registra la devolución
-- del anticipo en la misma fecha para que los cortes pasados no cambien.
INSERT INTO apartado_pagos (apartado_id, usuario_id, tipo, metodo_pago, monto, fecha)
SELECT id, usuario_id, 'devolucion', 'efectivo', -anticipo, fecha
FROM apartados WHERE estado = 'cancelado';

UPDATE apartados SET fecha_cancelacion = fecha WHERE estado = 'cancelado';
