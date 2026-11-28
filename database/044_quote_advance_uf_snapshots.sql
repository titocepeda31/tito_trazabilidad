-- 044: historial de anticipos en UF. Aplicar después de 043/043b.
-- Respaldar y actualizar backend primero. No modifica anticipos existentes.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.quote_advance_uf_snapshots (
 movement_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 quote_id BIGINT UNSIGNED NOT NULL,
 quote_version_id BIGINT UNSIGNED NOT NULL,
 movement_date DATE NOT NULL,
 uf_rate_id BIGINT UNSIGNED NOT NULL,
 reference_date DATE NOT NULL,
 clp_per_uf DECIMAL(12,2) NOT NULL,
 amount_uf DECIMAL(23,6) NOT NULL,
 reverses_movement_id BIGINT UNSIGNED NULL,
 UNIQUE KEY uq_advance_uf_reversal(reverses_movement_id),
 KEY idx_advance_uf_quote(business_id,quote_id,movement_id),
 FOREIGN KEY(movement_id) REFERENCES maderas7_ttrazabilidad.quote_advance_movements(id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(quote_id) REFERENCES maderas7_ttrazabilidad.quotes(id),
 FOREIGN KEY(quote_version_id) REFERENCES maderas7_ttrazabilidad.quote_commercial_versions(id),
 FOREIGN KEY(uf_rate_id) REFERENCES maderas7_ttrazabilidad.business_uf_rates(id),
 FOREIGN KEY(reverses_movement_id) REFERENCES maderas7_ttrazabilidad.quote_advance_uf_snapshots(movement_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tabla_instalada FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='quote_advance_uf_snapshots';
