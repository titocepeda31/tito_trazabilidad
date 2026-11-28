-- 041: cotizaciones comerciales CLP/UF, versiones independientes de los valores diarios.
-- Requiere 038, 039 y 040 completos. Respaldar y ejecutar en ventana sin operaciones.
-- Primero actualizar backend de la fase 041: conserva bloqueo legacy aun si falla un trigger.
-- No habilita venta, anticipos ni reservas de cotizaciones comerciales.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.quote_commercial_versions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 quote_id BIGINT UNSIGNED NOT NULL,
 revision INT UNSIGNED NOT NULL,
 operation_unit ENUM('CLP','UF') NOT NULL,
 reference_date DATE NOT NULL,
 uf_rate_id BIGINT UNSIGNED NOT NULL,
 clp_per_uf DECIMAL(12,2) NOT NULL,
 total_clp BIGINT UNSIGNED NOT NULL,
 total_uf DECIMAL(23,6) NOT NULL,
 snapshot_json LONGTEXT NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_quote_commercial_revision(business_id,quote_id,revision),
 KEY idx_quote_commercial_current(quote_id,id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (quote_id) REFERENCES maderas7_ttrazabilidad.quotes(id),
 FOREIGN KEY (uf_rate_id) REFERENCES maderas7_ttrazabilidad.business_uf_rates(id),
 FOREIGN KEY (actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Protección adicional: las cotizaciones comerciales no pueden originar reserva/venta aún.
DELIMITER //
CREATE TRIGGER maderas7_ttrazabilidad.tito_uf_quote_block_settlement BEFORE UPDATE ON maderas7_ttrazabilidad.quotes
FOR EACH ROW
BEGIN
 IF NEW.status<>OLD.status AND NEW.status IN ('reserved','converted','partial_closed') AND EXISTS(
  SELECT 1 FROM maderas7_ttrazabilidad.quote_commercial_versions v WHERE v.business_id=OLD.business_id AND v.quote_id=OLD.id
 ) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cotizacion comercial: liquidacion pendiente de integracion.';
 END IF;
 IF OLD.status='draft' AND NEW.status='draft' AND NEW.revision<>OLD.revision
 AND EXISTS(SELECT 1 FROM maderas7_ttrazabilidad.quote_commercial_versions v WHERE v.business_id=OLD.business_id AND v.quote_id=OLD.id)
 AND NOT EXISTS(SELECT 1 FROM maderas7_ttrazabilidad.quote_commercial_versions v WHERE v.business_id=OLD.business_id AND v.quote_id=OLD.id AND v.revision=NEW.revision) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cotizacion comercial: requiere nueva version de precios.';
 END IF;
END//
DELIMITER ;
-- Instalar primero el nuevo trigger; la antigua protección permanece activa hasta el DROP final.
DELIMITER //
CREATE TRIGGER maderas7_ttrazabilidad.tito_uf_quote_require_snapshot BEFORE INSERT ON maderas7_ttrazabilidad.quote_items
FOR EACH ROW
BEGIN
 IF COALESCE((SELECT price_unit FROM maderas7_ttrazabilidad.product_commercial_prices WHERE product_id=NEW.product_id ORDER BY id DESC LIMIT 1),'CLP')='UF'
 AND NOT EXISTS(SELECT 1 FROM maderas7_ttrazabilidad.quote_commercial_versions v WHERE v.quote_id=NEW.quote_id) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Producto UF: requiere cotizacion comercial con snapshot.';
 END IF;
END//
DELIMITER ;
DROP TRIGGER IF EXISTS maderas7_ttrazabilidad.tito_uf_catalog_block_quote_item;
-- Debe devolver 4: protecciones de ventas, catálogo, cotización y liquidación.
SELECT COUNT(*) AS protecciones_instaladas FROM information_schema.TRIGGERS
 WHERE TRIGGER_SCHEMA='maderas7_ttrazabilidad'
 AND TRIGGER_NAME IN ('tito_uf_catalog_block_sale_item','tito_uf_catalog_block_legacy_update','tito_uf_quote_require_snapshot','tito_uf_quote_block_settlement');
