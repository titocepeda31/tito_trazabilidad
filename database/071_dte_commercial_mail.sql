-- 071: historial de correo comercial, separado de envíos de prueba.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.dte_commercial_mail (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 document_type SMALLINT UNSIGNED NOT NULL,
 issuer_rut VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 folio BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 sender VARCHAR(254) NOT NULL,
 recipient VARCHAR(254) NOT NULL,
 pdf_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 xml_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 message_id VARCHAR(254) NOT NULL,
 status ENUM('reserved','submitted','uncertain') NOT NULL DEFAULT 'reserved',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 finished_at DATETIME NULL,
 UNIQUE KEY uq_commercial_mail_dte(business_id,issuer_rut,document_type,folio),
 UNIQUE KEY uq_commercial_mail_request(business_id,request_id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(sale_id) REFERENCES maderas7_ttrazabilidad.sales(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='dte_commercial_mail';
