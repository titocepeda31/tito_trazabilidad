-- 043: ventas directas CLP/UF; reutiliza historial de ventas comerciales del 042.
-- Respaldar. Actualizar backend primero. Ejecutar sin operaciones, después de 042.
-- Si falla alguna sentencia, detener y revisar; no retirar protecciones manualmente.
ALTER TABLE maderas7_ttrazabilidad.sale_commercial_snapshots
 MODIFY COLUMN quote_id BIGINT UNSIGNED NULL,
 MODIFY COLUMN quote_version_id BIGINT UNSIGNED NULL;
-- NULL identifica venta directa; la clave UNIQUE permite varias ventas sin cotización.
DELIMITER //
CREATE TRIGGER maderas7_ttrazabilidad.tito_uf_sale_require_commercial_snapshot BEFORE INSERT ON maderas7_ttrazabilidad.sale_items
FOR EACH ROW
BEGIN
 IF COALESCE((SELECT price_unit FROM maderas7_ttrazabilidad.product_commercial_prices WHERE product_id=NEW.product_id ORDER BY id DESC LIMIT 1),'CLP')='UF'
 AND NOT EXISTS(
 SELECT 1 FROM maderas7_ttrazabilidad.sale_commercial_snapshots v
 JOIN maderas7_ttrazabilidad.sales s ON s.id=v.sale_id AND s.business_id=v.business_id
 WHERE v.sale_id=NEW.sale_id AND (
 (v.quote_id IS NULL AND v.quote_version_id IS NULL AND JSON_CONTAINS(v.snapshot_json,JSON_OBJECT('product_id',CAST(NEW.product_id AS UNSIGNED)), '$.lines')=1)
 OR EXISTS(SELECT 1 FROM maderas7_ttrazabilidad.quote_items i WHERE i.quote_id=v.quote_id AND i.product_id=NEW.product_id)
 )) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Producto UF: requiere snapshot comercial de venta.';
 END IF;
END//
DELIMITER ;
-- IMPORTANTE: comprobar que el nuevo trigger se creó antes de retirar el antiguo.
-- Ejecutar la segunda parte (043b) por separado.
SELECT COUNT(*) AS nueva_proteccion FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='maderas7_ttrazabilidad' AND TRIGGER_NAME='tito_uf_sale_require_commercial_snapshot';
SELECT COUNT(*) AS columnas_habilitadas FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='sale_commercial_snapshots' AND COLUMN_NAME IN ('quote_id','quote_version_id') AND IS_NULLABLE='YES';
