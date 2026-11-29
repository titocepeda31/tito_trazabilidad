-- 063: historial de búsqueda de emisiones comerciales inciertas.
-- Aplicar después de 062 con respaldo. No emite ni libera intentos.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_commercial_queries (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 attempt_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 page_number INT UNSIGNED NOT NULL,
 result_status VARCHAR(32) NOT NULL,
 http_status SMALLINT UNSIGNED NULL,
 result_json MEDIUMTEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_commercial_query_history(business_id,attempt_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(attempt_id) REFERENCES maderas7_ttrazabilidad.dte_commercial_attempts(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_commercial_queries';
