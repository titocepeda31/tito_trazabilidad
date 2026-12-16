-- 094: ampliar fuentes de conciliación existentes para líneas de venta mixta.
-- Aplicar después de 047, 048 y 093, en pruebas y con respaldo.
-- Se conservan los valores y el orden de los ENUM históricos; se añade uno al final.
-- DDL MySQL/MariaDB: cada ALTER confirma por separado. Verificar ambas columnas.
ALTER TABLE maderas7_ttrazabilidad.bank_reconciliation_matches
 MODIFY COLUMN source_kind ENUM('sale','credit_payment','advance_receipt','advance_refund','credit_refund','customer_refund','sale_payment_line') NOT NULL;
ALTER TABLE maderas7_ttrazabilidad.bank_card_settlement_lines
 MODIFY COLUMN source_kind ENUM('sale','credit_payment','advance_receipt','sale_payment_line') NOT NULL;
SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE
 FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND COLUMN_NAME='source_kind'
 AND TABLE_NAME IN ('bank_reconciliation_matches','bank_card_settlement_lines');
