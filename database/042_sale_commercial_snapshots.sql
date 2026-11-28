-- 042: conversión íntegra al contado de cotización comercial.
-- Respaldar, actualizar backend primero, ejecutar sin operaciones.
-- Instalar ambos nuevos triggers ANTES de retirar los anteriores.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.sale_commercial_snapshots (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 quote_id BIGINT UNSIGNED NOT NULL,
 quote_version_id BIGINT UNSIGNED NOT NULL,
 operation_unit ENUM('CLP','UF') NOT NULL,
 settlement_date DATE NOT NULL,
 uf_rate_id BIGINT UNSIGNED NULL,
 clp_per_uf DECIMAL(12,2) NULL,
 total_clp BIGINT UNSIGNED NOT NULL,
 agreed_total_uf DECIMAL(23,6) NOT NULL,
 snapshot_json LONGTEXT NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_sale_commercial_sale(sale_id),
 UNIQUE KEY uq_sale_commercial_quote(quote_id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (sale_id) REFERENCES maderas7_ttrazabilidad.sales(id),
 FOREIGN KEY (quote_id) REFERENCES maderas7_ttrazabilidad.quotes(id),
 FOREIGN KEY (quote_version_id) REFERENCES maderas7_ttrazabilidad.quote_commercial_versions(id),
 FOREIGN KEY (uf_rate_id) REFERENCES maderas7_ttrazabilidad.business_uf_rates(id),
 FOREIGN KEY (actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
DELIMITER //
CREATE TRIGGER maderas7_ttrazabilidad.tito_uf_sale_require_snapshot BEFORE INSERT ON maderas7_ttrazabilidad.sale_items
FOR EACH ROW
BEGIN
 IF COALESCE((SELECT price_unit FROM maderas7_ttrazabilidad.product_commercial_prices WHERE product_id=NEW.product_id ORDER BY id DESC LIMIT 1),'CLP')='UF'
 AND NOT EXISTS(SELECT 1 FROM maderas7_ttrazabilidad.sale_commercial_snapshots v JOIN maderas7_ttrazabilidad.sales s ON s.id=v.sale_id AND s.business_id=v.business_id JOIN maderas7_ttrazabilidad.quote_items i ON i.quote_id=v.quote_id AND i.product_id=NEW.product_id WHERE v.sale_id=NEW.sale_id) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Producto UF: requiere snapshot de venta comercial.';
 END IF;
END//
CREATE TRIGGER maderas7_ttrazabilidad.tito_uf_quote_require_sale_snapshot BEFORE UPDATE ON maderas7_ttrazabilidad.quotes
FOR EACH ROW
BEGIN
 IF EXISTS(SELECT 1 FROM maderas7_ttrazabilidad.quote_commercial_versions v WHERE v.business_id=OLD.business_id AND v.quote_id=OLD.id) THEN
  IF NEW.status<>OLD.status AND (NEW.status IN ('reserved','partial_closed') OR (NEW.status='converted' AND NOT EXISTS(
   SELECT 1 FROM maderas7_ttrazabilidad.sale_commercial_snapshots v JOIN maderas7_ttrazabilidad.sales s ON s.id=v.sale_id AND s.business_id=v.business_id WHERE v.business_id=OLD.business_id AND v.quote_id=OLD.id AND v.sale_id=NEW.converted_sale_id AND v.total_clp=s.total_clp
  ))) THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cotizacion comercial: requiere liquidacion registrada.';
  END IF;
  IF OLD.status='draft' AND NEW.status='draft' AND NEW.revision<>OLD.revision AND NOT EXISTS(
   SELECT 1 FROM maderas7_ttrazabilidad.quote_commercial_versions v WHERE v.business_id=OLD.business_id AND v.quote_id=OLD.id AND v.revision=NEW.revision
  ) THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cotizacion comercial: requiere nueva version de precios.';
  END IF;
 END IF;
END//
DELIMITER ;
DROP TRIGGER IF EXISTS maderas7_ttrazabilidad.tito_uf_catalog_block_sale_item;
DROP TRIGGER IF EXISTS maderas7_ttrazabilidad.tito_uf_quote_block_settlement;
-- Debe devolver 4.
SELECT COUNT(*) AS protecciones_instaladas FROM information_schema.TRIGGERS
 WHERE TRIGGER_SCHEMA='maderas7_ttrazabilidad'
 AND TRIGGER_NAME IN ('tito_uf_sale_require_snapshot','tito_uf_catalog_block_legacy_update','tito_uf_quote_require_snapshot','tito_uf_quote_require_sale_snapshot');
