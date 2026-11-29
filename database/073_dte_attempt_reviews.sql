-- 073: expediente de revisión administrativa, sin borrar intentos ni emitir.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_attempt_reviews (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 attempt_kind ENUM('sale','nc','nd','guide','lab','sandbox') NOT NULL,
 attempt_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 attempt_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 attempt_status VARCHAR(32) NOT NULL,
 decision ENUM('escalated','provider_issued','provider_no_issue','lab_release_approved') NOT NULL,
 ticket VARCHAR(160) NOT NULL,
 evidence MEDIUMTEXT NOT NULL,
 reported_folio BIGINT UNSIGNED NULL,
 review_of_id BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_attempt_review_approval(business_id,review_of_id),
 UNIQUE KEY uq_attempt_review_request(business_id,request_id),
 KEY idx_attempt_review(business_id,attempt_kind,attempt_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(review_of_id) REFERENCES maderas7_ttrazabilidad.dte_attempt_reviews(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_attempt_reviews';
