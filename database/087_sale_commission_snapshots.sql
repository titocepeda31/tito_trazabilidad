-- RT-002.2A. Ejecutar después de 086, ANTES de desplegar la API.
-- Sin backfill: las ventas anteriores no tienen comisión histórica verificable.
CREATE TABLE IF NOT EXISTS sale_commission_snapshots (
 business_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 seller_id BIGINT UNSIGNED NOT NULL,
 seller_email VARCHAR(254) NOT NULL,
 quote_id BIGINT UNSIGNED NULL,
 rate_version_id BIGINT UNSIGNED NULL,
 rate_bps SMALLINT UNSIGNED NULL,
 base_total_clp BIGINT UNSIGNED NOT NULL,
 commission_clp BIGINT UNSIGNED NULL,
 recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (sale_id),
 KEY idx_sale_commission_seller (business_id,seller_id,recorded_at,sale_id),
 CONSTRAINT fk_sale_commission_business FOREIGN KEY (business_id) REFERENCES businesses(id),
 CONSTRAINT fk_sale_commission_sale FOREIGN KEY (sale_id) REFERENCES sales(id),
 CONSTRAINT fk_sale_commission_seller FOREIGN KEY (seller_id) REFERENCES users(id),
 CONSTRAINT fk_sale_commission_quote FOREIGN KEY (quote_id) REFERENCES quotes(id),
 CONSTRAINT fk_sale_commission_version FOREIGN KEY (rate_version_id) REFERENCES seller_commission_history(id),
 CONSTRAINT chk_sale_commission_rate CHECK (rate_bps IS NULL OR rate_bps BETWEEN 0 AND 10000),
 CONSTRAINT chk_sale_commission_config CHECK ((rate_version_id IS NULL AND rate_bps IS NULL AND commission_clp IS NULL) OR (rate_version_id IS NOT NULL AND rate_bps IS NOT NULL AND commission_clp IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SHOW COLUMNS FROM sale_commission_snapshots;
SHOW INDEX FROM sale_commission_snapshots;
