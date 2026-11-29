-- 059: archivos de prueba privados, separados de originales reales.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_sandbox_files (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 attempt_id BIGINT UNSIGNED NOT NULL,
 file_kind ENUM('xml','pdf') NOT NULL,
 content MEDIUMBLOB NOT NULL,
 byte_size INT UNSIGNED NOT NULL,
 sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 origin_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 sandbox_folio BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_sandbox_file(business_id,attempt_id,file_kind),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(attempt_id) REFERENCES maderas7_ttrazabilidad.dte_sandbox_attempts(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(byte_size>0 AND byte_size<=2097152)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_sandbox_files';
