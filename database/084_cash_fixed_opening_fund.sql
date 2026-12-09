-- RT-001.2: MariaDB. Ejecutar sobre maderas7_ttrazabilidad, después de respaldo
-- y revisión de triggers. DDL aditivo: no modifica ni rellena fondos históricos.
-- NULL = no configurado. Cero es válido solo si el administrador lo autoriza.
ALTER TABLE cash_drawers
 ADD COLUMN IF NOT EXISTS default_opening_clp BIGINT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS opening_fund_set_by BIGINT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS opening_fund_set_at DATETIME NULL;
ALTER TABLE cash_sessions
 ADD COLUMN IF NOT EXISTS opening_authorized_by BIGINT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS opening_authorized_at DATETIME NULL;
SELECT COUNT(*) AS fixed_fund_columns
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND
 ((TABLE_NAME='cash_drawers' AND COLUMN_NAME IN ('default_opening_clp','opening_fund_set_by','opening_fund_set_at'))
 OR (TABLE_NAME='cash_sessions' AND COLUMN_NAME IN ('opening_authorized_by','opening_authorized_at')));
