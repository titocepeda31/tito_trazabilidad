-- 064: reserva de emisión de NC por propuesta. No emite ni altera operaciones comerciales.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_nc_attempts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 original_id BIGINT UNSIGNED NOT NULL,
 draft_id BIGINT UNSIGNED NOT NULL,
 verification_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 idempotency_key CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_json MEDIUMTEXT NOT NULL,
 issuer_rut VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 issue_on DATE NOT NULL,
 status ENUM('reserved','provider_confirmed','uncertain','rejected_review') NOT NULL DEFAULT 'reserved',
 folio BIGINT UNSIGNED NULL,
 http_status SMALLINT UNSIGNED NULL,
 provider_token VARCHAR(250) NULL,
 provider_code VARCHAR(30) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 finished_at DATETIME NULL,
 UNIQUE KEY uq_nc_attempt_draft(business_id,draft_id),
 UNIQUE KEY uq_nc_attempt_request(business_id,request_id),
 UNIQUE KEY uq_nc_attempt_idem(idempotency_key),
 UNIQUE KEY uq_nc_attempt_folio(issuer_rut,folio),
 KEY idx_nc_attempt_original(business_id,original_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(original_id) REFERENCES maderas7_ttrazabilidad.dte_original_documents(id),
 FOREIGN KEY(draft_id) REFERENCES maderas7_ttrazabilidad.dte_credit_note_drafts(id),
 FOREIGN KEY(verification_id) REFERENCES maderas7_ttrazabilidad.dte_original_verifications(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_nc_attempts';
