-- #161: aplicar después de 023 y de las migraciones pendientes, con respaldo.
-- Seleccionar la base del negocio. No ejecutar hasta autorización.
-- Conserva filas, claves foráneas y hashes existentes.
ALTER TABLE quote_followups MODIFY quote_id BIGINT UNSIGNED NULL;
SET @tito112_ddl=IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='quote_followups' AND COLUMN_NAME='due_time'),'SELECT 1','ALTER TABLE quote_followups ADD COLUMN due_time TIME NULL AFTER due_on');
PREPARE tito112_stmt FROM @tito112_ddl;
EXECUTE tito112_stmt;
DEALLOCATE PREPARE tito112_stmt;
SET @tito112_ddl=IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='quote_followups' AND COLUMN_NAME='revision'),'SELECT 1','ALTER TABLE quote_followups ADD COLUMN revision INT UNSIGNED NOT NULL DEFAULT 0');
PREPARE tito112_stmt FROM @tito112_ddl;
EXECUTE tito112_stmt;
DEALLOCATE PREPARE tito112_stmt;
CREATE TABLE IF NOT EXISTS quote_followup_edits (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 followup_id BIGINT UNSIGNED NOT NULL,
 edited_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 before_data TEXT NOT NULL,
 after_data TEXT NOT NULL,
 edited_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_followup_edit_request(business_id,request_id),
 KEY idx_followup_edit_history(business_id,followup_id,id),
 CONSTRAINT fk_followup_edit_followup FOREIGN KEY(followup_id) REFERENCES quote_followups(id),
 CONSTRAINT fk_followup_edit_user FOREIGN KEY(edited_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
