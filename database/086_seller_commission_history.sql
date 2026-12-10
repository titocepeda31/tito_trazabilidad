-- RT-002.1: configuración individual; ejecutar en la base de Tito tras respaldo.
-- La última fila por vendedor es la configuración vigente. No modifica ventas previas.
CREATE TABLE IF NOT EXISTS seller_commission_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 business_id BIGINT UNSIGNED NOT NULL,
 seller_id BIGINT UNSIGNED NOT NULL,
 previous_bps SMALLINT UNSIGNED NULL,
 new_bps SMALLINT UNSIGNED NOT NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 actor_email VARCHAR(254) NOT NULL,
 reason VARCHAR(250) NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_seller_commission (business_id,seller_id,id),
 CONSTRAINT fk_seller_commission_business FOREIGN KEY (business_id) REFERENCES businesses(id),
 CONSTRAINT fk_seller_commission_user FOREIGN KEY (seller_id) REFERENCES users(id),
 CONSTRAINT fk_seller_commission_actor FOREIGN KEY (changed_by) REFERENCES users(id),
 CONSTRAINT chk_seller_commission_new CHECK (new_bps BETWEEN 0 AND 10000),
 CONSTRAINT chk_seller_commission_previous CHECK (previous_bps IS NULL OR previous_bps BETWEEN 0 AND 10000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SHOW COLUMNS FROM seller_commission_history;
SHOW INDEX FROM seller_commission_history;
