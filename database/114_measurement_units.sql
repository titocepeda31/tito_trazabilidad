-- #183 phase1. Apply only after backup and checking the actual metadata.
-- Authorized QA baseline: products/quote_items.sale_unit enum('unidad','kg','litro').
-- Appends metro without rewriting existing values. No historical backfill.
-- MySQL DDL commits implicitly: inspect any partial failure before resuming.
DROP PROCEDURE IF EXISTS tito_m114_measure_units;
DELIMITER $$
CREATE PROCEDURE tito_m114_measure_units()
BEGIN
 IF (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
     AND TABLE_NAME IN ('products','quote_items') AND COLUMN_NAME='sale_unit'
     AND COLUMN_TYPE IN ('enum(''unidad'',''kg'',''litro'')','enum(''unidad'',''kg'',''litro'',''metro'')')
     AND IS_NULLABLE='NO' AND REPLACE(COLUMN_DEFAULT,CHAR(39),'')='unidad')<>2 THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='114: unexpected sale_unit metadata; inspect before altering';
 END IF;
 IF EXISTS(SELECT 1 FROM products WHERE sale_unit NOT IN ('unidad','kg','litro','metro'))
    OR EXISTS(SELECT 1 FROM quote_items WHERE sale_unit NOT IN ('unidad','kg','litro','metro')) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='114: unknown units require manual review';
 END IF;
 ALTER TABLE products MODIFY COLUMN sale_unit ENUM('unidad','kg','litro','metro') NOT NULL DEFAULT 'unidad';
 ALTER TABLE quote_items MODIFY COLUMN sale_unit ENUM('unidad','kg','litro','metro') NOT NULL DEFAULT 'unidad';
END$$
DELIMITER ;
CALL tito_m114_measure_units();
DROP PROCEDURE tito_m114_measure_units;
-- Unit changes already unsupported by the API. Preserve that historical invariant in DB.
DROP TRIGGER IF EXISTS tito_measure_unit_immutable;
DELIMITER $$
CREATE TRIGGER tito_measure_unit_immutable BEFORE UPDATE ON products FOR EACH ROW
BEGIN
 IF NEW.sale_unit<>OLD.sale_unit THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Product base unit is immutable; create a separate product';
 END IF;
END$$
DELIMITER ;
