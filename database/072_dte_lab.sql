-- 072: laboratorio multiformato independiente. No emite ni modifica ventas.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_lab_attempts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 case_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 idempotency_key CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_json MEDIUMTEXT NOT NULL,
 sandbox_rut VARCHAR(16) NOT NULL,
 document_type SMALLINT UNSIGNED NOT NULL,
 reference_id BIGINT UNSIGNED NULL,
 issue_on DATE NOT NULL,
 status ENUM('reserved','provider_confirmed','uncertain') NOT NULL DEFAULT 'reserved',
 http_status SMALLINT UNSIGNED NULL,
 provider_token VARCHAR(250) NULL,
 folio BIGINT UNSIGNED NULL,
 provider_code VARCHAR(30) NULL,
 xml_bytes MEDIUMBLOB NULL,
 xml_sha256 CHAR(64) NULL,
 pdf_bytes MEDIUMBLOB NULL,
 pdf_sha256 CHAR(64) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 finished_at DATETIME NULL,
 UNIQUE KEY uq_lab_request(business_id,request_id),
 UNIQUE KEY uq_lab_case(business_id,case_id),
 UNIQUE KEY uq_lab_idem(idempotency_key),
 UNIQUE KEY uq_lab_reference(business_id,reference_id),
 UNIQUE KEY uq_lab_folio(sandbox_rut,document_type,folio),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 FOREIGN KEY(reference_id) REFERENCES maderas7_ttrazabilidad.dte_lab_attempts(id),
 CHECK(document_type IN (33,34,39,41,52,56,61))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_lab_queries (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 attempt_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 result_json MEDIUMTEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_lab_query(business_id,attempt_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 FOREIGN KEY(attempt_id) REFERENCES maderas7_ttrazabilidad.dte_lab_attempts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('dte_lab_attempts','dte_lab_queries');
