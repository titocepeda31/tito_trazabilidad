-- SOLO LECTURA. Seleccionar maderas7_ttrazabilidad en phpMyAdmin y respaldar antes de migrar.
-- Esquema literal: DATABASE() puede apuntar a information_schema en phpMyAdmin.
SELECT 'Tablas padre InnoDB' AS control, COUNT(*) AS resultado, 4 AS esperado
FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND ENGINE='InnoDB'
AND TABLE_NAME IN ('businesses','sales','serial_reservations','users')
UNION ALL
SELECT 'PK BIGINT UNSIGNED compatibles',COUNT(*),4 FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND COLUMN_NAME='id' AND DATA_TYPE='bigint' AND COLUMN_TYPE LIKE '%unsigned%' AND COLUMN_KEY='PRI'
AND TABLE_NAME IN ('businesses','sales','serial_reservations','users')
UNION ALL
SELECT 'Tablas SQL 101 y 102 InnoDB',COUNT(*),4 FROM information_schema.TABLES
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND ENGINE='InnoDB'
AND TABLE_NAME IN ('advance_dispatches','advance_dispatch_items','advance_dispatch_units','advance_warranty_terms')
UNION ALL
SELECT 'Tabla SQL 103 existente',COUNT(*),0 FROM information_schema.TABLES
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='advance_reversal_plans';
