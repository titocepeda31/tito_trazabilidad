-- 056: descarte auditado de propuestas NC, después de 055 y con respaldo.
-- Ejecutar en mantenimiento, antes de actualizar el backend.
-- El ALTER conserva el índice único anterior hasta crear su reemplazo en la misma operación.
SET @old_index = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_credit_note_drafts' AND INDEX_NAME='uq_nc_source');
SET @active_col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_credit_note_drafts' AND COLUMN_NAME='active_slot');
SET @ddl = IF(@old_index>0 AND @active_col=0,
 'ALTER TABLE maderas7_ttrazabilidad.dte_credit_note_drafts ADD COLUMN active_slot TINYINT UNSIGNED NULL DEFAULT 1, ADD UNIQUE KEY uq_nc_active_source(business_id,source_kind,source_id,active_slot), DROP INDEX uq_nc_source, ADD CHECK(active_slot IS NULL OR active_slot=1)',
 'SELECT ''Verificar estructura existente; no se modifica'' AS aviso');
PREPARE tito_nc_ddl FROM @ddl;
EXECUTE tito_nc_ddl;
DEALLOCATE PREPARE tito_nc_ddl;

CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_credit_note_discards (
 draft_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 original_id BIGINT UNSIGNED NOT NULL,
 draft_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(250) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_nc_discard_request(business_id,request_id),
 KEY idx_nc_discard_original(business_id,original_id),
 FOREIGN KEY(draft_id) REFERENCES maderas7_ttrazabilidad.dte_credit_note_drafts(id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(original_id) REFERENCES maderas7_ttrazabilidad.dte_original_documents(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT
 (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_credit_note_discards') AS tablas_instaladas,
 (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_credit_note_drafts' AND COLUMN_NAME='active_slot') AS columna_activa,
 (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_credit_note_drafts' AND INDEX_NAME='uq_nc_active_source' AND NON_UNIQUE=0) AS columnas_indice_nuevo,
 (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_credit_note_drafts' AND INDEX_NAME='uq_nc_source') AS columnas_indice_antiguo;
