-- RT-014: comprobación de solo lectura, NO es la migración 100.
-- Ejecutar antes de considerar la instalación en un entorno de pruebas.
SELECT 'Base seleccionada' AS control,
       IF(DATABASE()='maderas7_ttrazabilidad','OK','REVISAR') AS estado,
       COALESCE(DATABASE(),'Sin base seleccionada') AS detalle
UNION ALL
SELECT 'Tablas padre InnoDB',
       IF(COUNT(*)=7,'OK','REVISAR'), CONCAT(COUNT(*),'/7')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND ENGINE='InnoDB'
  AND TABLE_NAME IN ('businesses','users','habitual_clients','bank_statement_entries','credit_accounts','credit_payments','sales')
UNION ALL
SELECT 'Tipos de llaves padre',
       IF(COUNT(*)=7,'OK','REVISAR'), CONCAT(COUNT(*),'/7')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND COLUMN_NAME='id'
  AND DATA_TYPE='bigint' AND COLUMN_TYPE LIKE '%unsigned%' AND COLUMN_KEY='PRI'
  AND TABLE_NAME IN ('businesses','users','habitual_clients','bank_statement_entries','credit_accounts','credit_payments','sales')
UNION ALL
SELECT 'Conciliación y liquidaciones',
       IF(COUNT(*)=2,'OK','REVISAR'), CONCAT(COUNT(*),'/2')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND ENGINE='InnoDB'
  AND TABLE_NAME IN ('bank_reconciliation_matches','bank_card_settlements')
UNION ALL
SELECT 'Enum antes de SQL 100',
       IF(COUNT(*)=1,'OK','REVISAR'), CONCAT(COUNT(*),'/1')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='bank_reconciliation_matches'
  AND COLUMN_NAME='source_kind'
  AND COLUMN_TYPE='enum(''sale'',''credit_payment'',''advance_receipt'',''advance_refund'',''credit_refund'',''customer_refund'',''sale_payment_line'',''sale_refund_line'')'
  AND IS_NULLABLE='NO'
UNION ALL
SELECT 'Tablas de SQL 100 aún no instaladas',
       IF(COUNT(*)=0,'OK','REVISAR'), CONCAT(COUNT(*),' existentes')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad'
  AND TABLE_NAME IN ('bank_transfer_receipts','bank_transfer_batches','bank_transfer_allocations','bank_transfer_sale_references');
