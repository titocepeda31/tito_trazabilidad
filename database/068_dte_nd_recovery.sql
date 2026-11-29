-- 068: conciliación y recuperación de ND. No transmite ni cambia saldos comerciales.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_nd_reconciliations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 attempt_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 xml_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 xml_bytes MEDIUMBLOB NOT NULL,
 byte_size INT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_nd_reconcile_attempt(business_id,attempt_id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(attempt_id) REFERENCES maderas7_ttrazabilidad.dte_nd_attempts(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(byte_size BETWEEN 1 AND 2097152)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_nd_queries (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 attempt_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 page_number INT UNSIGNED NOT NULL,
 result_status VARCHAR(32) NOT NULL,
 http_status SMALLINT UNSIGNED NULL,
 result_json MEDIUMTEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_nd_query_history(business_id,attempt_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(attempt_id) REFERENCES maderas7_ttrazabilidad.dte_nd_attempts(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('dte_nd_reconciliations','dte_nd_queries');
