-- 077: historial de intentos, una reserva activa por operación.
-- MariaDB. Respaldar antes. No modifica el estado de los intentos ni emite.
ALTER TABLE maderas7_ttrazabilidad.dte_commercial_attempts
 ADD COLUMN IF NOT EXISTS active_slot TINYINT UNSIGNED NULL DEFAULT 1,
 ADD COLUMN IF NOT EXISTS previous_attempt_id BIGINT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS retry_id BIGINT UNSIGNED NULL,
 ADD UNIQUE INDEX IF NOT EXISTS uq_commercial_retry(retry_id),
 ADD UNIQUE INDEX IF NOT EXISTS uq_commercial_previous(previous_attempt_id),
 ADD UNIQUE INDEX IF NOT EXISTS uq_commercial_active_sale_id(business_id,sale_id,active_slot),
 ADD UNIQUE INDEX IF NOT EXISTS uq_commercial_active_draft_id(business_id,draft_id,active_slot);
ALTER TABLE maderas7_ttrazabilidad.dte_commercial_attempts
 DROP INDEX IF EXISTS uq_commercial_sale,
 DROP INDEX IF EXISTS uq_commercial_draft;
ALTER TABLE maderas7_ttrazabilidad.dte_nc_attempts
 ADD COLUMN IF NOT EXISTS active_slot TINYINT UNSIGNED NULL DEFAULT 1,
 ADD COLUMN IF NOT EXISTS previous_attempt_id BIGINT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS retry_id BIGINT UNSIGNED NULL,
 ADD UNIQUE INDEX IF NOT EXISTS uq_nc_retry(retry_id),
 ADD UNIQUE INDEX IF NOT EXISTS uq_nc_previous(previous_attempt_id),
 ADD UNIQUE INDEX IF NOT EXISTS uq_nc_active_draft_id(business_id,draft_id,active_slot);
ALTER TABLE maderas7_ttrazabilidad.dte_nc_attempts
 DROP INDEX IF EXISTS uq_nc_attempt_draft;
ALTER TABLE maderas7_ttrazabilidad.dte_nd_attempts
 ADD COLUMN IF NOT EXISTS active_slot TINYINT UNSIGNED NULL DEFAULT 1,
 ADD COLUMN IF NOT EXISTS previous_attempt_id BIGINT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS retry_id BIGINT UNSIGNED NULL,
 ADD UNIQUE INDEX IF NOT EXISTS uq_nd_retry(retry_id),
 ADD UNIQUE INDEX IF NOT EXISTS uq_nd_previous(previous_attempt_id),
 ADD UNIQUE INDEX IF NOT EXISTS uq_nd_active_draft_id(business_id,draft_id,active_slot);
ALTER TABLE maderas7_ttrazabilidad.dte_nd_attempts
 DROP INDEX IF EXISTS uq_nd_attempt_draft;
ALTER TABLE maderas7_ttrazabilidad.dte_guide_attempts
 ADD COLUMN IF NOT EXISTS active_slot TINYINT UNSIGNED NULL DEFAULT 1,
 ADD COLUMN IF NOT EXISTS previous_attempt_id BIGINT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS retry_id BIGINT UNSIGNED NULL,
 ADD UNIQUE INDEX IF NOT EXISTS uq_guide_retry(retry_id),
 ADD UNIQUE INDEX IF NOT EXISTS uq_guide_previous(previous_attempt_id),
 ADD UNIQUE INDEX IF NOT EXISTS uq_guide_active_dispatch_id(business_id,dispatch_id,active_slot),
 ADD UNIQUE INDEX IF NOT EXISTS uq_guide_active_draft_id(business_id,draft_id,active_slot);
ALTER TABLE maderas7_ttrazabilidad.dte_guide_attempts
 DROP INDEX IF EXISTS uq_guide_attempt_dispatch,
 DROP INDEX IF EXISTS uq_guide_attempt_draft;
SELECT COUNT(*) AS tablas_actualizadas FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('dte_commercial_attempts','dte_nc_attempts','dte_nd_attempts','dte_guide_attempts') AND COLUMN_NAME='active_slot';
