-- 046: cierres operativos mensuales de cobranza, versionados por empresa.
-- Después de 045; respaldo previo. No modifica ni bloquea operaciones existentes.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.monthly_collection_closures (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 period_month CHAR(7) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 revision INT UNSIGNED NOT NULL,
 report_json LONGTEXT NOT NULL,
 report_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 closed_by BIGINT UNSIGNED NOT NULL,
 close_reason VARCHAR(250) NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_monthly_collection_revision(business_id,period_month,revision),
 UNIQUE KEY uq_monthly_collection_request(business_id,request_id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(closed_by) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(revision>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.monthly_collection_reopenings (
 closure_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 reopened_by BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(250) NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_monthly_reopen_request(business_id,request_id),
 FOREIGN KEY(closure_id) REFERENCES maderas7_ttrazabilidad.monthly_collection_closures(id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(reopened_by) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('monthly_collection_closures','monthly_collection_reopenings');
