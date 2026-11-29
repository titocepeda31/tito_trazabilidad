-- 075: resolución administrativa de folio existente. No emite documentos.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_review_associations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 attempt_kind ENUM('sale','nc','nd','guide') NOT NULL,
 attempt_id BIGINT UNSIGNED NOT NULL,
 check_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 request_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 attempt_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 prior_status VARCHAR(32) NOT NULL,
 issuer_rut VARCHAR(16) NOT NULL,
 document_type SMALLINT UNSIGNED NOT NULL,
 folio BIGINT UNSIGNED NOT NULL,
 xml_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 evidence MEDIUMTEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_review_assoc_attempt(business_id,attempt_kind,attempt_id),
 UNIQUE KEY uq_review_assoc_request(business_id,request_id),
 UNIQUE KEY uq_review_assoc_folio(issuer_rut,document_type,folio),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(check_id) REFERENCES maderas7_ttrazabilidad.dte_review_folio_checks(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_review_associations';
