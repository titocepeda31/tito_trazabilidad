-- #117: preparado para revisión. No ejecutar en negocio sin autorización.
-- Importante: no modifica ni rellena las recepciones históricas.
CREATE TABLE IF NOT EXISTS receipt_cost_snapshots (
 receipt_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 source ENUM('manual','xml') NOT NULL,
 base_clp BIGINT UNSIGNED NOT NULL,
 vat_clp BIGINT UNSIGNED NOT NULL,
 gross_clp BIGINT UNSIGNED NOT NULL,
 effective_cost_clp BIGINT UNSIGNED NULL,
 lines_json MEDIUMTEXT NOT NULL CHECK (JSON_VALID(lines_json)),
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY ix_receipt_cost_business(business_id,receipt_id),
 FOREIGN KEY(receipt_id) REFERENCES goods_receipts(id),
 FOREIGN KEY(business_id) REFERENCES businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
