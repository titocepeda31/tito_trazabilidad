-- Recuperación automática. Aplicar con respaldo/autorización después de 107.
-- No cambia usuarios ni sesiones; la cola contiene el token cifrado solo hasta el envío.
CREATE TABLE IF NOT EXISTS password_reset_tokens (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 credential_fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 email_snapshot VARCHAR(190) NOT NULL,
 delivery_box TEXT NULL,
 delivery_status ENUM('queued','sending','sent','failed') NOT NULL DEFAULT 'queued',
 requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 expires_at DATETIME NOT NULL,
 consumed_at DATETIME NULL,
 revoked_at DATETIME NULL,
 UNIQUE KEY uq_password_reset_hash(token_hash),
 KEY idx_password_reset_user(business_id,user_id,requested_at),
 KEY idx_password_reset_expiry(expires_at),
 KEY idx_password_reset_queue(delivery_status,expires_at,id),
 CONSTRAINT fk_password_reset_business FOREIGN KEY(business_id) REFERENCES businesses(id),
 CONSTRAINT fk_password_reset_user FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
