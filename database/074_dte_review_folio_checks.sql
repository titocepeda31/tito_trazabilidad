-- 074: evidence of manually reported folio. Does not emit or release an attempt.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_review_folio_checks (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 attempt_kind ENUM('sale','nc','nd','guide') NOT NULL,
 attempt_id BIGINT UNSIGNED NOT NULL,
 review_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 attempt_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 issuer_rut VARCHAR(16) NOT NULL,
 document_type SMALLINT UNSIGNED NOT NULL,
 folio BIGINT UNSIGNED NOT NULL,
 xml_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 xml_bytes MEDIUMBLOB NOT NULL,
 byte_size INT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_folio_check_review(business_id,review_id),
 KEY idx_folio_check_attempt(business_id,attempt_kind,attempt_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(review_id) REFERENCES maderas7_ttrazabilidad.dte_attempt_reviews(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(byte_size BETWEEN 1 AND 2097152)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_review_folio_checks';
