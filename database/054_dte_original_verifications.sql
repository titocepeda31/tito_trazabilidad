-- 054: historial administrativo de verificación; no declara aceptación automática SII.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_original_verifications (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 original_id BIGINT UNSIGNED NOT NULL,
 original_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 previous_id BIGINT UNSIGNED NULL,
 local_status ENUM('pending','matched','observed') NOT NULL,
 reported_status ENUM('not_checked','accepted','accepted_with_observations','rejected','other') NOT NULL,
 reported_source ENUM('none','sii','provider') NOT NULL,
 checked_on DATE NOT NULL,
 evidence_reference VARCHAR(250) NOT NULL,
 notes VARCHAR(500) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_dte_verification_request(business_id,request_id),
 KEY idx_dte_verification_original(business_id,original_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(original_id) REFERENCES maderas7_ttrazabilidad.dte_original_documents(id),
 FOREIGN KEY(previous_id) REFERENCES maderas7_ttrazabilidad.dte_original_verifications(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK((reported_status='not_checked' AND reported_source='none') OR (reported_status<>'not_checked' AND reported_source IN ('sii','provider')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_original_verifications';
