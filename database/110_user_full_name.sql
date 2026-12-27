-- PREPARADA PARA REVISIÓN. No ejecutar en el negocio sin autorización y respaldo.
-- Seleccionar la base de Tito Trazabilidad antes de ejecutar. Compatible MySQL/MariaDB.
-- Aditiva e idempotente: no infiere nombres desde correos ni modifica cuentas/relaciones.
SET @tito110_ddl = IF(EXISTS(
 SELECT 1 FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='full_name'
), 'SELECT ''users.full_name ya existe''',
 'ALTER TABLE users ADD COLUMN full_name VARCHAR(160) NULL DEFAULT NULL AFTER email');
PREPARE tito110_stmt FROM @tito110_ddl;
EXECUTE tito110_stmt;
DEALLOCATE PREPARE tito110_stmt;
