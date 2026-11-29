-- 065: conciliación de notas de crédito emitidas por OpenFactura.
-- Aplicar después de 064 con respaldo. Conserva el registro y saldo de SQL 055.
ALTER TABLE maderas7_ttrazabilidad.dte_external_credit_notes
 ADD COLUMN IF NOT EXISTS source ENUM('external_manual','openfactura') NOT NULL DEFAULT 'external_manual';
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_nc_reconciliations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 attempt_id BIGINT UNSIGNED NOT NULL,
 external_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 xml_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 xml_bytes MEDIUMBLOB NOT NULL,
 byte_size INT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_nc_reconcile_attempt(business_id,attempt_id),
 UNIQUE KEY uq_nc_reconcile_document(business_id,external_id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(attempt_id) REFERENCES maderas7_ttrazabilidad.dte_nc_attempts(id),
 FOREIGN KEY(external_id) REFERENCES maderas7_ttrazabilidad.dte_external_credit_notes(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(byte_size BETWEEN 1 AND 2097152)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_nc_reconciliations';
