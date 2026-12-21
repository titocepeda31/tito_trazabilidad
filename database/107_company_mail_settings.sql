-- 107: SMTP por empresa. Ejecutar después de SQL 106 con respaldo y autorización.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.company_mail_settings (
 business_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 smtp_host VARCHAR(253) CHARACTER SET ascii NOT NULL,
 smtp_port SMALLINT UNSIGNED NOT NULL,
 smtp_user VARCHAR(254) NOT NULL,
 password_box TEXT NOT NULL,
 sender_email VARCHAR(254) NOT NULL,
 sender_name VARCHAR(120) NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 enabled TINYINT(1) NOT NULL DEFAULT 0,
 test_status ENUM('pending','accepted','failed') NULL,
 last_test_at DATETIME NULL,
 updated_by BIGINT UNSIGNED NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_company_mail_business FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 CONSTRAINT fk_company_mail_actor FOREIGN KEY(updated_by) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
