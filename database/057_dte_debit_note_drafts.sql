-- 057: propuestas internas de notas de débito, sin emisión ni cambios comerciales.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_debit_note_drafts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 original_id BIGINT UNSIGNED NOT NULL,
 verification_id BIGINT UNSIGNED NOT NULL,
 active_slot TINYINT UNSIGNED NULL DEFAULT 1,
 total_clp BIGINT UNSIGNED NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL,
 snapshot_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_nd_active(business_id,original_id,active_slot),
 UNIQUE KEY uq_nd_request(business_id,request_id),
 KEY idx_nd_original(business_id,original_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(original_id) REFERENCES maderas7_ttrazabilidad.dte_original_documents(id),
 FOREIGN KEY(verification_id) REFERENCES maderas7_ttrazabilidad.dte_original_verifications(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(active_slot IS NULL OR active_slot=1),
 CHECK(total_clp>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_debit_note_discards (
 draft_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(250) NOT NULL,
 draft_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_nd_discard_request(business_id,request_id),
 FOREIGN KEY(draft_id) REFERENCES maderas7_ttrazabilidad.dte_debit_note_drafts(id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('dte_debit_note_drafts','dte_debit_note_discards');
