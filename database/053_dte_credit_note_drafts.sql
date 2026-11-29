-- 053: propuestas internas NC, sin emisión ni modificación comercial.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_credit_note_drafts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 original_id BIGINT UNSIGNED NOT NULL,
 source_kind ENUM('customer_return','credit_adjustment') NOT NULL,
 source_id BIGINT UNSIGNED NOT NULL,
 reference_code TINYINT UNSIGNED NOT NULL,
 total_clp BIGINT UNSIGNED NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL,
 snapshot_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_nc_source(business_id,source_kind,source_id),
 UNIQUE KEY uq_nc_request(business_id,request_id),
 KEY idx_nc_original(business_id,original_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(original_id) REFERENCES maderas7_ttrazabilidad.dte_original_documents(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(reference_code IN (1,3)),
 CHECK(total_clp>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_credit_note_drafts';
