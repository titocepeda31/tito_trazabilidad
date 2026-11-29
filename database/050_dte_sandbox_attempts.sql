-- 050: registro aislado de intentos de emisión de desarrollo; no modifica ventas.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_sandbox_attempts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 idempotency_key CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_json MEDIUMTEXT NOT NULL,
 sandbox_rut VARCHAR(16) NOT NULL,
 document_type SMALLINT UNSIGNED NOT NULL DEFAULT 33,
 issue_on DATE NOT NULL,
 status ENUM('reserved','provider_confirmed','uncertain') NOT NULL DEFAULT 'reserved',
 http_status SMALLINT UNSIGNED NULL,
 provider_token VARCHAR(250) NULL,
 sandbox_folio BIGINT UNSIGNED NULL,
 provider_code VARCHAR(30) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 finished_at DATETIME NULL,
 UNIQUE KEY uq_sandbox_request(business_id,request_id),
 UNIQUE KEY uq_sandbox_payload(business_id,payload_sha256),
 UNIQUE KEY uq_sandbox_idempotency(idempotency_key),
 KEY idx_sandbox_history(business_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(document_type=33)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_sandbox_attempts';
