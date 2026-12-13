-- =====================================================================
-- BD_MOLINAPOS · Script 05 · ACTIVIDAD 1.4 — Respaldo y recuperación
-- =====================================================================
-- 8.1 RESPALDO (se hace FUERA del editor SQL):
--   Opción A · MySQL Workbench: Server > Data Export > BD_MOLINAPOS
--             [x] Dump Stored Procedures and Functions  [x] Dump Events  [x] Dump Triggers
--             Export to Self-Contained File: ...\respaldos\BD_MOLINAPOS_backup.sql
--   Opción B · CMD/PowerShell:
--     cd "C:\Program Files\MySQL\MySQL Server 8.0\bin"
--     mysqldump -u root -p --routines --triggers --events --databases BD_MOLINAPOS > BD_MOLINAPOS_backup.sql
--     mysqldump -u root -p --no-data --routines --triggers --events BD_MOLINAPOS > BD_MOLINAPOS_estructura.sql
--     mysqldump -u root -p --no-create-info BD_MOLINAPOS > BD_MOLINAPOS_datos.sql
--     mysqldump -u root -p BD_MOLINAPOS productos > productos_backup.sql
--
-- 8.2 RECUPERACIÓN CONTROLADA (no sobre la base original):
CREATE DATABASE IF NOT EXISTS BD_MOLINAPOS_RESTAURADA
  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
--   Workbench: Server > Data Import > Import from Self-Contained File (BD_MOLINAPOS_backup.sql)
--              Default Target Schema: BD_MOLINAPOS_RESTAURADA > Start Import
--   o CMD:     mysql -u root -p BD_MOLINAPOS_RESTAURADA < BD_MOLINAPOS_backup.sql

-- 8.3 COMPROBACIÓN DE LA RECUPERACIÓN (Evidencia 1.4)
SHOW DATABASES LIKE 'bd_molinapos%';
USE BD_MOLINAPOS_RESTAURADA;
SHOW TABLES;

SELECT 'original' AS base,
       (SELECT COUNT(*) FROM BD_MOLINAPOS.productos)  AS productos,
       (SELECT COUNT(*) FROM BD_MOLINAPOS.ventas)     AS ventas,
       (SELECT COUNT(*) FROM BD_MOLINAPOS.apartados)  AS apartados,
       (SELECT COUNT(*) FROM BD_MOLINAPOS.bitacora_precios) AS bitacora
UNION ALL
SELECT 'restaurada',
       (SELECT COUNT(*) FROM BD_MOLINAPOS_RESTAURADA.productos),
       (SELECT COUNT(*) FROM BD_MOLINAPOS_RESTAURADA.ventas),
       (SELECT COUNT(*) FROM BD_MOLINAPOS_RESTAURADA.apartados),
       (SELECT COUNT(*) FROM BD_MOLINAPOS_RESTAURADA.bitacora_precios);

-- 8.4 Objetos programados después de restaurar
SHOW FUNCTION STATUS WHERE Db = 'BD_MOLINAPOS_RESTAURADA';
SHOW PROCEDURE STATUS WHERE Db = 'BD_MOLINAPOS_RESTAURADA';
SHOW TRIGGERS FROM BD_MOLINAPOS_RESTAURADA;
SELECT BD_MOLINAPOS_RESTAURADA.fn_margen_producto(1) AS prueba_funcion_restaurada;
