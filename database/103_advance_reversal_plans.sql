-- RT003 draft: audit of reversal plans only. No operational execution.
USE maderas7_ttrazabilidad;
CREATE TABLE IF NOT EXISTS advance_reversal_plans (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 reservation_id BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL,
 snapshot_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 reason VARCHAR(250) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_adv_reversal_request(business_id,request_id),
 KEY ix_adv_reversal_sale(business_id,sale_id,id),
 FOREIGN KEY(business_id) REFERENCES businesses(id),
 FOREIGN KEY(sale_id) REFERENCES sales(id),
 FOREIGN KEY(reservation_id) REFERENCES serial_reservations(id),
 FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
