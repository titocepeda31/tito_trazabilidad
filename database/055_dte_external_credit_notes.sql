-- 055: registro de NC externas declaradas, vinculadas a propuestas 053.
-- Aplicar después de 054, con respaldo. Sin emisión ni movimientos comerciales.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_external_credit_notes (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 original_id BIGINT UNSIGNED NOT NULL,
 draft_id BIGINT UNSIGNED NOT NULL,
 verification_id BIGINT UNSIGNED NOT NULL,
 issuer_rut VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 folio BIGINT UNSIGNED NOT NULL,
 issue_on DATE NOT NULL,
 net_clp BIGINT UNSIGNED NOT NULL,
 exempt_clp BIGINT UNSIGNED NOT NULL,
 vat_clp BIGINT UNSIGNED NOT NULL,
 total_clp BIGINT UNSIGNED NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL,
 snapshot_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 evidence_reference VARCHAR(250) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_external_nc_draft(business_id,draft_id),
 UNIQUE KEY uq_external_nc_folio(issuer_rut,folio),
 UNIQUE KEY uq_external_nc_request(business_id,request_id),
 KEY idx_external_nc_original(business_id,original_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(original_id) REFERENCES maderas7_ttrazabilidad.dte_original_documents(id),
 FOREIGN KEY(draft_id) REFERENCES maderas7_ttrazabilidad.dte_credit_note_drafts(id),
 FOREIGN KEY(verification_id) REFERENCES maderas7_ttrazabilidad.dte_original_verifications(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(folio>0 AND total_clp>0 AND total_clp=net_clp+exempt_clp+vat_clp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_external_credit_notes';
